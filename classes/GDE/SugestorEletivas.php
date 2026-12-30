<?php

namespace GDE;

/**
 * SugestorEletivas
 *
 * Sugere disciplinas eletivas (com suas turmas disponiveis no periodo planejado)
 * que efetivamente encaixam na grade atual do aluno, respeitando:
 *  - o campus do aluno (Campinas / Barao Geraldo, Limeira ou Piracicaba);
 *  - horarios ocupados por oferecimentos ja planejados (incluindo regra de
 *    disciplinas quinzenais) e por compromissos extras (PlanejadoExtra);
 *  - pre-requisitos, disciplinas ja cursadas, obrigatorias e ja planejadas;
 *  - blocos de eletivas faltantes no curriculo (fechadas, semi-livres, livres);
 *  - reservas de vaga, turno, instituto, creditos, busca e janela dia/hora.
 */
class SugestorEletivas {

	const TIPO_CURRICULO = 'curriculo';
	const TIPO_FECHADA_SEMI = 'fechada_semi';
	const TIPO_TODAS = 'todas';

	const TURNO_MANHA = 'manha';
	const TURNO_TARDE = 'tarde';
	const TURNO_NOITE = 'noite';

	const ORDEM_RELEVANCIA = 'relevancia';
	const ORDEM_SIGLA = 'sigla';
	const ORDEM_CREDITOS = 'creditos';
	const ORDEM_AVALIACAO = 'avaliacao';

	const LIMITE_PADRAO = 50;
	const LIMITE_MAXIMO = 100;

	private static $_dias_curtos = array(
		1 => 'Dom',
		2 => 'Seg',
		3 => 'Ter',
		4 => 'Qua',
		5 => 'Qui',
		6 => 'Sex',
		7 => 'Sáb',
	);

	private static $_faixas_turno = array(
		self::TURNO_MANHA => array(7, 12),
		self::TURNO_TARDE => array(13, 18),
		self::TURNO_NOITE => array(19, 23),
	);

	/**
	 * Converte um compromisso extra (PlanejadoExtra) para a lista de pares
	 * [dia_dimensao, hora] ocupados por ele.
	 *
	 * Atencao a convencao de dias do GDE:
	 *  - PlanejadoExtra.dia: 1 = Segunda .. 6 = Sabado (ver views/planejador.php)
	 *  - Dimensao.dia:       2 = Segunda .. 7 = Sabado (ver Oferecimento::Eventos)
	 *
	 * Um bloco horario h ocupa [h*60, (h+1)*60) minutos; qualquer sobreposicao
	 * parcial (ex.: 12:30-13:30) bloqueia os blocos atingidos (12 e 13).
	 *
	 * @param PlanejadoExtra $Extra
	 * @return array<int, array{0: int, 1: int}>
	 */
	public static function Horarios_Extra(PlanejadoExtra $Extra) {
		$dia_extra = intval($Extra->getDia(false));
		if(($dia_extra < 1) || ($dia_extra > 7))
			return array();

		$dia_dimensao = ($dia_extra === 7) ? 1 : ($dia_extra + 1);

		$inicio = $Extra->getInicio('H:i:s');
		$fim = $Extra->getFim('H:i:s');
		if(($inicio === null) || ($fim === null))
			return array();

		$ini_parts = explode(':', $inicio);
		$fim_parts = explode(':', $fim);
		$ini_seg = (intval($ini_parts[0]) * 3600)
			+ (intval(isset($ini_parts[1]) ? $ini_parts[1] : 0) * 60)
			+ intval(isset($ini_parts[2]) ? $ini_parts[2] : 0);
		$fim_seg = (intval($fim_parts[0]) * 3600)
			+ (intval(isset($fim_parts[1]) ? $fim_parts[1] : 0) * 60)
			+ intval(isset($fim_parts[2]) ? $fim_parts[2] : 0);

		if($fim_seg <= $ini_seg)
			return array();

		$slots = array();
		$hora_ini = max(0, intval(floor($ini_seg / 3600)));
		$hora_fim = min(23, intval(ceil($fim_seg / 3600)) - 1);
		for($h = $hora_ini; $h <= $hora_fim; $h++) {
			if(($ini_seg < (($h + 1) * 3600)) && ($fim_seg > ($h * 3600)))
				$slots[] = array($dia_dimensao, $h);
		}
		return $slots;
	}

	/**
	 * Monta o mapa de horarios ocupados do Planejado, unindo oferecimentos ja
	 * adicionados e compromissos extras.
	 *
	 * Formato: $ocupados[$dia][$hora] = array('bloqueado' => bool, 'quinzenais' => int)
	 *
	 * @param Planejado $Planejado
	 * @return array
	 */
	public static function Mapa_Horarios_Ocupados(Planejado $Planejado) {
		$ocupados = array();

		foreach($Planejado->getOferecimentos() as $Of) {
			$quinzenal = ($Of->getDisciplina(false) !== null) && ($Of->getDisciplina()->getQuinzenal(false) === true);
			$vistos_of = array();
			foreach($Of->getDimensoes() as $Dim) {
				$d = intval($Dim->getDia(false));
				$h = intval($Dim->getHorario(false));
				// Multiplas salas na mesma turma e horario contam apenas uma vez
				if(isset($vistos_of[$d][$h]))
					continue;
				$vistos_of[$d][$h] = true;
				if(!isset($ocupados[$d][$h]))
					$ocupados[$d][$h] = array('bloqueado' => false, 'quinzenais' => 0);
				if($quinzenal)
					$ocupados[$d][$h]['quinzenais']++;
				else
					$ocupados[$d][$h]['bloqueado'] = true;
			}
		}

		foreach($Planejado->getExtras() as $Extra) {
			foreach(self::Horarios_Extra($Extra) as $slot) {
				$d = $slot[0];
				$h = $slot[1];
				if(!isset($ocupados[$d][$h]))
					$ocupados[$d][$h] = array('bloqueado' => false, 'quinzenais' => 0);
				// Compromissos pessoais/estagios bloqueiam inclusive quinzenais
				$ocupados[$d][$h]['bloqueado'] = true;
			}
		}

		return $ocupados;
	}

	/**
	 * Verifica se um Oferecimento encaixa na grade sem conflito de horario.
	 *
	 * @param Oferecimento $Oferecimento
	 * @param array $ocupados Mapa retornado por Mapa_Horarios_Ocupados()
	 * @param bool $incluir_sem_horario Se turmas sem dimensoes devem ser aceitas
	 * @return bool
	 */
	public static function Oferecimento_Encaixa(Oferecimento $Oferecimento, array $ocupados, $incluir_sem_horario = false) {
		if($Oferecimento->getFechado(false) === true)
			return false;

		$dimensoes = $Oferecimento->getDimensoes();
		if(count($dimensoes) === 0)
			return (bool)$incluir_sem_horario;

		$quinzenal = ($Oferecimento->getDisciplina(false) !== null) && ($Oferecimento->getDisciplina()->getQuinzenal(false) === true);

		foreach($dimensoes as $Dim) {
			$d = intval($Dim->getDia(false));
			$h = intval($Dim->getHorario(false));
			if(!isset($ocupados[$d][$h]))
				continue;
			$slot = $ocupados[$d][$h];
			if($slot['bloqueado'] === true)
				return false;
			if((!$quinzenal) && ($slot['quinzenais'] > 0))
				return false;
			if(($quinzenal) && ($slot['quinzenais'] >= 2))
				return false;
		}

		return true;
	}

	/**
	 * Verifica se um Oferecimento atende aos filtros opcionais de turno e
	 * janela de dia/horario (ex.: ao arrastar um horario livre no calendario).
	 *
	 * - Turno: TODAS as aulas da turma precisam estar dentro do turno escolhido.
	 * - Dia / hora_inicio / hora_fim: pelo menos uma aula da turma precisa cair
	 *   na janela selecionada.
	 *
	 * @param Oferecimento $Oferecimento
	 * @param array $filtros
	 * @return bool
	 */
	public static function Atende_Filtro_Horario(Oferecimento $Oferecimento, array $filtros) {
		$turno = (isset($filtros['turno']) && is_string($filtros['turno'])) ? trim($filtros['turno']) : '';
		$dia = (isset($filtros['dia'])) ? intval($filtros['dia']) : 0;
		$hora_inicio = (isset($filtros['hora_inicio']) && $filtros['hora_inicio'] !== '' && $filtros['hora_inicio'] !== null)
			? intval($filtros['hora_inicio']) : null;
		$hora_fim = (isset($filtros['hora_fim']) && $filtros['hora_fim'] !== '' && $filtros['hora_fim'] !== null)
			? intval($filtros['hora_fim']) : null;

		$tem_turno = isset(self::$_faixas_turno[$turno]);
		$tem_janela = ($dia > 0) || ($hora_inicio !== null) || ($hora_fim !== null);

		if((!$tem_turno) && (!$tem_janela))
			return true;

		$dimensoes = $Oferecimento->getDimensoes();
		if(count($dimensoes) === 0)
			return false;

		if($tem_turno) {
			list($t_ini, $t_fim) = self::$_faixas_turno[$turno];
			foreach($dimensoes as $Dim) {
				$h = intval($Dim->getHorario(false));
				if(($h < $t_ini) || ($h > $t_fim))
					return false;
			}
		}

		if($tem_janela) {
			$bateu = false;
			foreach($dimensoes as $Dim) {
				$d = intval($Dim->getDia(false));
				$h = intval($Dim->getHorario(false));
				if(($dia > 0) && ($d !== $dia))
					continue;
				if(($hora_inicio !== null) && ($h < $hora_inicio))
					continue;
				if(($hora_fim !== null) && ($h > $hora_fim))
					continue;
				$bateu = true;
				break;
			}
			if(!$bateu)
				return false;
		}

		return true;
	}

	/**
	 * Classifica uma Disciplina em relacao aos blocos de eletivas faltantes
	 * do curriculo do aluno (fechada > semi_livre > livre > extra).
	 *
	 * @param Disciplina $Disciplina
	 * @param CurriculoEletiva[] $eletivas_faltantes
	 * @return array{categoria: string, label: string, prioridade: int, regra: string|null}
	 */
	public static function Classificar_Eletiva(Disciplina $Disciplina, array $eletivas_faltantes) {
		$sigla = strtoupper(trim((string)$Disciplina->getSigla(false)));

		// 1. Eletiva fechada (sigla listada explicitamente no bloco)
		foreach($eletivas_faltantes as $Elet) {
			foreach($Elet->getConjuntos(false) as $Conj) {
				if(($Conj->Fechada() === true) && (strtoupper(trim((string)$Conj->getSigla(false))) === $sigla)) {
					return array(
						'categoria' => 'fechada',
						'label' => 'Eletiva Fechada',
						'prioridade' => 1,
						'regra' => $Conj->getSigla(false),
					);
				}
			}
		}

		// 2. Eletiva semi-livre (padrao com '-', ex.: MC---, SI---, LE---)
		foreach($eletivas_faltantes as $Elet) {
			foreach($Elet->getConjuntos(false) as $Conj) {
				if($Conj->Fechada() === false) {
					$padrao = strtoupper(trim((string)$Conj->getSigla(false)));
					if(($padrao !== '-----') && (CurriculoEletiva::Bate_Eletiva($padrao, $sigla, true))) {
						return array(
							'categoria' => 'semi_livre',
							'label' => 'Eletiva Semi-livre',
							'prioridade' => 2,
							'regra' => $Conj->getSigla(false),
						);
					}
				}
			}
		}

		// 3. Eletiva livre (bloco sem conjuntos ou com '-----')
		foreach($eletivas_faltantes as $Elet) {
			if($Elet->getTipo() === CurriculoEletiva::TIPO_LIVRE) {
				return array(
					'categoria' => 'livre',
					'label' => 'Eletiva Livre',
					'prioridade' => 3,
					'regra' => null,
				);
			}
			foreach($Elet->getConjuntos(false) as $Conj) {
				if(trim((string)$Conj->getSigla(false)) === '-----') {
					return array(
						'categoria' => 'livre',
						'label' => 'Eletiva Livre',
						'prioridade' => 3,
						'regra' => null,
					);
				}
			}
		}

		// 4. Extra-curricular (curriculo nao tem bloco pendente compativel)
		return array(
			'categoria' => 'extra',
			'label' => 'Extra-curricular',
			'prioridade' => 4,
			'regra' => null,
		);
	}

	/**
	 * Formata os horarios de um Oferecimento de forma legivel, agrupando aulas
	 * consecutivas no mesmo dia/sala (ex.: "Seg 14h-16h (CB01), Qua 14h-16h (CB01)").
	 *
	 * @param Oferecimento $Oferecimento
	 * @return string
	 */
	public static function Formatar_Horarios_Legiveis(Oferecimento $Oferecimento) {
		$por_dia = array();
		foreach($Oferecimento->getDimensoes() as $Dim) {
			$d = intval($Dim->getDia(false));
			$h = intval($Dim->getHorario(false));
			$sala = ($Dim->getSala(false) !== null) ? trim((string)$Dim->getSala()->getNome(false)) : '';
			$por_dia[$d][$h] = $sala;
		}
		if(count($por_dia) === 0)
			return 'Sem horário definido';

		ksort($por_dia);
		$partes = array();
		foreach($por_dia as $dia => $horas) {
			ksort($horas);
			$dia_nome = isset(self::$_dias_curtos[$dia]) ? self::$_dias_curtos[$dia] : ('Dia '.$dia);
			$chaves = array_keys($horas);
			$n = count($chaves);

			$inicio = $chaves[0];
			$fim = $chaves[0];
			$sala = $horas[$chaves[0]];

			for($i = 1; $i < $n; $i++) {
				$h = $chaves[$i];
				$s = $horas[$h];
				if(($h === ($fim + 1)) && (strtoupper($s) === strtoupper($sala))) {
					$fim = $h;
				} else {
					$partes[] = self::Formatar_Bloco_Horario($dia_nome, $inicio, $fim + 1, $sala);
					$inicio = $fim = $h;
					$sala = $s;
				}
			}
			$partes[] = self::Formatar_Bloco_Horario($dia_nome, $inicio, $fim + 1, $sala);
		}

		return implode(', ', $partes);
	}

	/**
	 * @param string $dia_nome
	 * @param int $hora_ini
	 * @param int $hora_fim
	 * @param string $sala
	 * @return string
	 */
	private static function Formatar_Bloco_Horario($dia_nome, $hora_ini, $hora_fim, $sala) {
		$txt = $dia_nome.' '.sprintf('%02dh-%02dh', $hora_ini, $hora_fim);
		if(($sala !== '') && ($sala !== Oferecimento::SALA_DESCONHECIDA))
			$txt .= ' ('.$sala.')';
		return $txt;
	}

	/**
	 * Resume os blocos de eletivas faltantes na Arvore para exibicao no painel.
	 *
	 * @param Arvore $Arvore
	 * @return array
	 */
	public static function Resumo_Eletivas_Faltantes(Arvore $Arvore) {
		$creditos_restantes = $Arvore->getCreditos_Eletivas_Faltantes();
		$resumo = array();

		foreach($Arvore->getEletivas_Faltantes() as $Elet) {
			$id = $Elet->getId();
			$cred = (($id !== null) && isset($creditos_restantes[$id])) ? intval($creditos_restantes[$id]) : intval($Elet->getCreditos(false));
			$tipo = $Elet->getTipo();

			$siglas = array();
			$eh_livre = ($tipo === CurriculoEletiva::TIPO_LIVRE);
			if(!$eh_livre) {
				foreach($Elet->getConjuntos(false) as $Conj) {
					$s = trim((string)$Conj->getSigla(false));
					if($s !== '-----')
						$siglas[] = $s;
				}
				// DAC\CurriculoPleno grava blocos livres como um conjunto com sigla '-----'
				if(count($siglas) === 0)
					$eh_livre = true;
			}

			if($eh_livre)
				$tipo_str = 'livre';
			elseif($tipo === CurriculoEletiva::TIPO_FECHADA)
				$tipo_str = 'fechada';
			else
				$tipo_str = 'semi_livre';

			$resumo[] = array(
				'tipo' => $tipo_str,
				'creditos' => $cred,
				'siglas' => $siglas,
			);
		}

		return $resumo;
	}

	/**
	 * Sugere eletivas compativeis com a grade, o curriculo e o campus do aluno.
	 *
	 * @param Planejado $Planejado
	 * @param Usuario $Usuario
	 * @param array $filtros
	 * @return array|null null se a arvore nao puder ser montada
	 */
	public static function Sugerir(Planejado $Planejado, Usuario $Usuario, array $filtros = array()) {
		$Arvore = $Planejado->Montar_Arvore($Usuario);
		if($Arvore->getErro() === true)
			return null;

		$periodo_id = $Planejado->getPeriodo()->getId();
		$periodo_nome = html_entity_decode((string)$Planejado->getPeriodo()->getNome(), ENT_QUOTES | ENT_SUBSTITUTE | ENT_HTML401, 'UTF-8');

		$campus = Campus::Do_Usuario($Usuario, $Arvore);
		if($campus === null) {
			return array(
				'ok' => false,
				'erro' => 'Não foi possível identificar o campus do seu curso no perfil.',
				'periodo' => $periodo_id,
				'periodo_nome' => $periodo_nome,
				'periodo_sem_oferecimentos' => false,
				'campus' => null,
				'campus_nome' => 'Desconhecido',
				'tem_eletivas_curriculo' => false,
				'eletivas_faltantes' => array(),
				'institutos' => array(),
				'total_disciplinas' => 0,
				'total_turmas' => 0,
				'offset' => 0,
				'limite' => self::LIMITE_PADRAO,
				'tem_mais' => false,
				'sugestoes' => array(),
			);
		}

		$simulado = ($Planejado->getSimulado(false) === true);

		// Normaliza filtros recebidos
		$tipo = (isset($filtros['tipo']) && in_array($filtros['tipo'], array(self::TIPO_CURRICULO, self::TIPO_FECHADA_SEMI, self::TIPO_TODAS), true))
			? $filtros['tipo'] : self::TIPO_CURRICULO;
		$instituto_id = isset($filtros['instituto']) ? intval($filtros['instituto']) : 0;
		$creditos_filtro = (isset($filtros['creditos']) && is_scalar($filtros['creditos'])) ? trim((string)$filtros['creditos']) : '';
		$busca = (isset($filtros['busca']) && is_scalar($filtros['busca'])) ? mb_substr(trim((string)$filtros['busca']), 0, 100, 'UTF-8') : '';
		$ocultar_viola_reserva = isset($filtros['ocultar_viola_reserva']) ? (bool)$filtros['ocultar_viola_reserva'] : true;
		$ocultar_aa200 = isset($filtros['ocultar_aa200']) ? (bool)$filtros['ocultar_aa200'] : false;
		$incluir_sem_horario = isset($filtros['incluir_sem_horario']) ? (bool)$filtros['incluir_sem_horario'] : false;
		$ordem = (isset($filtros['ordem']) && in_array($filtros['ordem'], array(self::ORDEM_RELEVANCIA, self::ORDEM_SIGLA, self::ORDEM_CREDITOS, self::ORDEM_AVALIACAO), true))
			? $filtros['ordem'] : self::ORDEM_RELEVANCIA;
		$offset = isset($filtros['offset']) ? max(0, intval($filtros['offset'])) : 0;
		$limite = isset($filtros['limite']) ? max(1, min(self::LIMITE_MAXIMO, intval($filtros['limite']))) : self::LIMITE_PADRAO;

		// Mapa de horarios ocupados e exclusoes do aluno
		$ocupados = self::Mapa_Horarios_Ocupados($Planejado);

		$ja_planejadas_ids = array();
		foreach($Planejado->getOferecimentos() as $Of) {
			if($Of->getDisciplina(false) !== null)
				$ja_planejadas_ids[$Of->getDisciplina()->getId()] = true;
		}

		$siglas_obrigatorias = array();
		foreach($Arvore->getSiglas_Obrigatorias() as $sigla_obr)
			$siglas_obrigatorias[strtoupper(trim((string)$sigla_obr))] = true;
		// Obrigatorias ja eliminadas por equivalencia saem de siglas_obrigatorias na Arvore,
		// mas nao podem voltar a ser sugeridas como eletivas
		foreach($Arvore->getSiglas_Por_Equivalencia() as $sigla_eq)
			$siglas_obrigatorias[strtoupper(trim((string)$sigla_eq))] = true;

		$eliminadas_ids = array();
		foreach($Usuario->getEliminadas() as $UE) {
			if(($UE->getParcial(false) === false) && ($UE->getDisciplina(false) !== null))
				$eliminadas_ids[$UE->getDisciplina()->getId()] = true;
		}

		$eletivas_faltantes = $Arvore->getEletivas_Faltantes();
		$tem_eletivas_curriculo = (count($eletivas_faltantes) > 0);
		$resumo_eletivas = self::Resumo_Eletivas_Faltantes($Arvore);

		// Lista institutos com oferecimentos compativeis com o campus do aluno no periodo
		$institutos_campus = self::Listar_Institutos_Campus_Periodo($campus, $periodo_id);

		// Query 1: busca em lote dos oferecimentos abertos do periodo + disciplina + instituto + dimensoes + sala
		$join_dim = ($incluir_sem_horario) ? 'LEFT JOIN O.dimensoes D' : 'INNER JOIN O.dimensoes D';
		$dql = 'SELECT O, DI, I, D, S FROM GDE\\Oferecimento O '
			.'INNER JOIN O.disciplina DI '
			.'LEFT JOIN DI.instituto I '
			.$join_dim.' '
			.'LEFT JOIN D.sala S '
			.'WHERE O.periodo = :periodo AND O.fechado = FALSE AND DI.nivel IN (:niveis)';
		$params = array(
			'periodo' => $periodo_id,
			'niveis' => Disciplina::$NIVEIS_GRAD,
		);

		if($instituto_id > 0) {
			$dql .= ' AND DI.instituto = :instituto';
			$params['instituto'] = $instituto_id;
		}
		if($creditos_filtro !== '') {
			if(substr($creditos_filtro, -1) === '+') {
				$min_cred = intval($creditos_filtro);
				if($min_cred > 0) {
					$dql .= ' AND DI.creditos >= :creditos';
					$params['creditos'] = $min_cred;
				}
			} else {
				$cred_val = intval($creditos_filtro);
				if($cred_val > 0) {
					$dql .= ' AND DI.creditos = :creditos';
					$params['creditos'] = $cred_val;
				}
			}
		}
		if($busca !== '') {
			$busca_escapada = str_replace(array('\\', '%', '_'), array('\\\\', '\\%', '\\_'), $busca);
			$dql .= ' AND (DI.sigla LIKE :busca OR DI.nome LIKE :busca)';
			$params['busca'] = '%'.$busca_escapada.'%';
		}
		$dql .= ' ORDER BY DI.sigla ASC, O.turma ASC';

		$Oferecimentos = Base::_EM()->createQuery($dql)->setParameters($params)->getResult();

		$periodo_sem_oferecimentos = false;
		if(count($Oferecimentos) === 0) {
			$qtd_periodo = intval(Base::_EM()->createQuery(
				'SELECT COUNT(O.id_oferecimento) FROM GDE\\Oferecimento O INNER JOIN O.disciplina DI WHERE O.periodo = :periodo AND O.fechado = FALSE AND DI.nivel IN (:niveis)'
			)->setParameters(array('periodo' => $periodo_id, 'niveis' => Disciplina::$NIVEIS_GRAD))->getSingleScalarResult());
			$periodo_sem_oferecimentos = ($qtd_periodo === 0);
		}

		// Pre-filtragem em memoria (grade, obrigatorias, eliminadas, tipo de eletiva)
		$candidatos = array();
		$classificacoes = array();

		foreach($Oferecimentos as $Of) {
			$Disc = $Of->getDisciplina(false);
			if($Disc === null)
				continue;
			$id_disc = $Disc->getId();
			$sigla_up = strtoupper(trim((string)$Disc->getSigla(false)));

			if(isset($ja_planejadas_ids[$id_disc]))
				continue;
			if(isset($siglas_obrigatorias[$sigla_up]))
				continue;
			// Pseudo-codigos de curriculo/autorizacao nao sao disciplinas eletivas reais
			if(($sigla_up === Curriculo::ELETIVA) || ($sigla_up === Curriculo::LINGUAS) || ($sigla_up === 'AA200') || (substr($sigla_up, 0, 3) === 'AA4'))
				continue;
			if((!$simulado) && (isset($eliminadas_ids[$id_disc])))
				continue;

			if(!self::Oferecimento_Encaixa($Of, $ocupados, $incluir_sem_horario))
				continue;
			if(!self::Atende_Filtro_Horario($Of, $filtros))
				continue;

			if(!isset($classificacoes[$id_disc]))
				$classificacoes[$id_disc] = self::Classificar_Eletiva($Disc, $eletivas_faltantes);
			$classif = $classificacoes[$id_disc];

			if(($tipo === self::TIPO_FECHADA_SEMI) && (!in_array($classif['categoria'], array('fechada', 'semi_livre'), true)))
				continue;
			// No modo curriculo, NUNCA sugere extra-curriculares (mesmo se o aluno ja zerou todos os blocos)
			if(($tipo === self::TIPO_CURRICULO) && ($classif['categoria'] === 'extra'))
				continue;
			// Disciplinas com 0 creditos nao abatem creditos de blocos livres ou semi-livres
			if(($tipo !== self::TIPO_TODAS) && ($classif['categoria'] !== 'fechada') && (intval($Disc->getCreditos(false)) <= 0))
				continue;

			$candidatos[] = $Of;
		}

		// Query 2: hidrata reservas + curso em lote apenas para os candidatos que encaixam
		if(count($candidatos) > 0) {
			$ids_of = array();
			foreach($candidatos as $Of)
				$ids_of[] = $Of->getId();
			foreach(array_chunk($ids_of, 500) as $lote) {
				Base::_EM()->createQuery(
					'SELECT O, R, RC FROM GDE\\Oferecimento O LEFT JOIN O.reservas R LEFT JOIN R.curso RC WHERE O.id_oferecimento IN (:ids)'
				)->setParameter('ids', $lote)->getResult();
			}
		}

		// Para oferecimentos sem evidencia de sala/reserva/disciplina (ex.: disciplina
		// nova sincronizada via DAC sem id_instituto, sem reservas e com prefixo
		// novo), tenta inferir dinamicamente pelo curriculo dos cursos no banco
		$disc_indeterminadas = array();
		foreach($candidatos as $Of) {
			if((count(Campus::Campi_Das_Salas($Of)) === 0) && (Campus::Do_Oferecimento($Of) === null) && (count(Campus::Campi_Das_Reservas($Of)) === 0)) {
				$disc_indeterminadas[$Of->getDisciplina()->getId()] = true;
			}
		}
		$campus_dinamico_disc = (count($disc_indeterminadas) > 0)
			? self::Inferir_Campus_Dinamico_Disciplinas(array_keys($disc_indeterminadas))
			: array();

		// Filtro rigoroso de CAMPUS + reserva de vagas
		$por_disciplina = array();
		foreach($candidatos as $Of) {
			$Disc = $Of->getDisciplina();
			$id_disc = $Disc->getId();

			$compativel_campus = Campus::Oferecimento_Do_Campus($Of, $campus, false);
			if((!$compativel_campus) && (count(Campus::Campi_Das_Salas($Of)) === 0) && (Campus::Do_Oferecimento($Of) === null) && (count(Campus::Campi_Das_Reservas($Of)) === 0)) {
				if(isset($campus_dinamico_disc[$id_disc]))
					$compativel_campus = ($campus_dinamico_disc[$id_disc] === $campus);
			}
			if(!$compativel_campus)
				continue;

			$viola = $Of->Viola_Reserva($Usuario);
			if(($ocultar_viola_reserva) && ($viola === true))
				continue;

			if(!isset($por_disciplina[$id_disc])) {
				$por_disciplina[$id_disc] = array(
					'Disciplina' => $Disc,
					'classif' => $classificacoes[$id_disc],
					'oferecimentos' => array(),
					'viola_todos' => true,
				);
			}
			$por_disciplina[$id_disc]['oferecimentos'][] = array(
				'Oferecimento' => $Of,
				'viola_reserva' => $viola,
			);
			if(!$viola)
				$por_disciplina[$id_disc]['viola_todos'] = false;
		}

		// Query 3: verifica pre-requisitos e equivalencias em lote (evita queries extras por disciplina)
		$disc_ids = array_keys($por_disciplina);
		$com_pre = array();
		$com_equiv = array();
		if((!$simulado) && (count($disc_ids) > 0)) {
			if($Usuario->getCatalogo(false) !== null) {
				$catalogo_str = (string)$Usuario->getCatalogo(false);
				foreach(array_chunk($disc_ids, 500) as $lote) {
					$rows = Base::_EM()->createQuery(
						'SELECT DISTINCT IDENTITY(PC.disciplina) AS id_disc FROM GDE\\PreConjunto PC WHERE PC.disciplina IN (:ids) AND PC.catalogo = :catalogo'
					)->setParameters(array('ids' => $lote, 'catalogo' => $catalogo_str))->getScalarResult();
					foreach($rows as $row)
						$com_pre[intval($row['id_disc'])] = true;
				}
			}
			foreach(array_chunk($disc_ids, 500) as $lote) {
				$discs_eq = Base::_EM()->createQuery(
					'SELECT D, EQ, EQE FROM GDE\\Disciplina D INNER JOIN D.equivalencias EQ LEFT JOIN EQ.equivalentes EQE WHERE D.id_disciplina IN (:ids)'
				)->setParameter('ids', $lote)->getResult();
				foreach($discs_eq as $DEq)
					$com_equiv[$DEq->getId()] = true;
			}
		}

		$elegiveis = array();
		foreach($por_disciplina as $id_disc => $grupo) {
			// Evita sugerir disciplina que o aluno ja eliminou por equivalencia
			if((!$simulado) && isset($com_equiv[$id_disc]) && ($Usuario->Eliminou($grupo['Disciplina'], false) !== false))
				continue;

			$obs = null;
			if($simulado) {
				$pode = true;
			} elseif(!isset($com_pre[$id_disc])) {
				// Ja filtramos eliminadas acima e nao ha PreConjunto para o catalogo
				$pode = true;
			} else {
				$pode = $Arvore->Pode_Cursar($grupo['Disciplina'], $obs);
			}

			if(!$pode)
				continue;
			if(($ocultar_aa200) && ($obs === 'AA200'))
				continue;

			$grupo['aa200'] = ($obs === 'AA200');
			$grupo['melhor_nota'] = -1;
			$elegiveis[$id_disc] = $grupo;
		}

		// Conta totais antes da paginacao
		$total_disciplinas = count($elegiveis);
		$total_turmas = 0;
		foreach($elegiveis as $grupo)
			$total_turmas += count($grupo['oferecimentos']);

		$lista = array_values($elegiveis);

		// Se a ordenacao for por avaliacao, precisa hidratar professores/notas em lote antes de ordenar
		$Perguntas = array();
		$professores_hidratados = false;

		if(($ordem === self::ORDEM_AVALIACAO) && (count($lista) > 0)) {
			$Perguntas = AvaliacaoPergunta::Listar();
			self::Hidratar_Professores_Em_Lote($lista);
			list($media_professor, $media_prof_disci) = self::Carregar_Medias_Em_Lote($lista, $Perguntas);
			$professores_hidratados = true;
			foreach($lista as &$grupo) {
				self::Anexar_Professores_Grupo($grupo, $media_professor, $media_prof_disci);
			}
			unset($grupo);
		}

		// Ordena os grupos de disciplinas
		usort($lista, function($a, $b) use ($ordem) {
			if($ordem === SugestorEletivas::ORDEM_SIGLA) {
				return strcmp($a['Disciplina']->getSigla(false), $b['Disciplina']->getSigla(false));
			}
			if($ordem === SugestorEletivas::ORDEM_CREDITOS) {
				$ca = intval($a['Disciplina']->getCreditos(false));
				$cb = intval($b['Disciplina']->getCreditos(false));
				if($ca !== $cb)
					return $cb - $ca;
				return strcmp($a['Disciplina']->getSigla(false), $b['Disciplina']->getSigla(false));
			}
			if($ordem === SugestorEletivas::ORDEM_AVALIACAO) {
				if($a['melhor_nota'] !== $b['melhor_nota'])
					return $b['melhor_nota'] - $a['melhor_nota'];
				return strcmp($a['Disciplina']->getSigla(false), $b['Disciplina']->getSigla(false));
			}
			// ORDEM_RELEVANCIA (padrao): categoria curriculo > sem violacao de reserva > sem AA200 > sigla
			if($a['classif']['prioridade'] !== $b['classif']['prioridade'])
				return $a['classif']['prioridade'] - $b['classif']['prioridade'];
			if($a['viola_todos'] !== $b['viola_todos'])
				return ($a['viola_todos']) ? 1 : -1;
			if($a['aa200'] !== $b['aa200'])
				return ($a['aa200']) ? 1 : -1;
			return strcmp($a['Disciplina']->getSigla(false), $b['Disciplina']->getSigla(false));
		});

		// Pagina resultados
		$pagina = array_slice($lista, $offset, $limite);

		// Hidrata professores e notas em lote apenas para a pagina retornada (quando ainda nao hidratados)
		if((!$professores_hidratados) && (count($pagina) > 0)) {
			$Perguntas = AvaliacaoPergunta::Listar();
			self::Hidratar_Professores_Em_Lote($pagina);
			list($media_professor, $media_prof_disci) = self::Carregar_Medias_Em_Lote($pagina, $Perguntas);
			foreach($pagina as &$grupo) {
				self::Anexar_Professores_Grupo($grupo, $media_professor, $media_prof_disci);
			}
			unset($grupo);
		}

		// Monta payload final para JSON
		$sugestoes = array();
		foreach($pagina as $grupo) {
			$Disc = $grupo['Disciplina'];
			$Inst = $Disc->getInstituto(false);

			// Dentro da disciplina, turmas sem violacao de reserva vem primeiro
			$oferecimentos = $grupo['oferecimentos'];
			usort($oferecimentos, function($x, $y) {
				if($x['viola_reserva'] !== $y['viola_reserva'])
					return ($x['viola_reserva']) ? 1 : -1;
				return strcmp($x['Oferecimento']->getTurma(false), $y['Oferecimento']->getTurma(false));
			});

			$turmas = array();
			foreach($oferecimentos as $item) {
				$Of = $item['Oferecimento'];
				$turmas[] = array(
					'id' => $Of->getId(),
					'turma' => $Of->getTurma(false),
					'vagas' => intval($Of->getVagas(false)),
					'matriculados' => intval($Of->getMatriculados(false)),
					'viola_reserva' => $item['viola_reserva'],
					'horarios_texto' => self::Formatar_Horarios_Legiveis($Of),
					'horarios' => $Of->Lista_Horarios(true),
					'professores' => isset($item['professores']) ? $item['professores'] : array(),
					'events' => $Of->Eventos(true),
				);
			}

			$sugestoes[] = array(
				'id' => $Disc->getId(),
				'sigla' => $Disc->getSigla(false),
				'nome' => $Disc->getNome(false, true),
				'creditos' => intval($Disc->getCreditos(false)),
				'instituto_sigla' => ($Inst !== null) ? $Inst->getSigla(false) : null,
				'instituto_nome' => ($Inst !== null) ? $Inst->getNome(false) : null,
				'quinzenal' => ($Disc->getQuinzenal(false) === true),
				'categoria' => $grupo['classif']['categoria'],
				'categoria_label' => $grupo['classif']['label'],
				'regra' => $grupo['classif']['regra'],
				'aa200' => $grupo['aa200'],
				'url' => Disciplina::URL_Disciplina($Disc->getId(), $Disc->getSigla(false)),
				'melhor_nota' => $grupo['melhor_nota'],
				'turmas' => $turmas,
			);
		}

		return array(
			'ok' => true,
			'periodo' => $periodo_id,
			'periodo_nome' => $periodo_nome,
			'periodo_sem_oferecimentos' => $periodo_sem_oferecimentos,
			'campus' => $campus,
			'campus_nome' => Campus::Nome($campus),
			'tem_eletivas_curriculo' => $tem_eletivas_curriculo,
			'eletivas_faltantes' => $resumo_eletivas,
			'institutos' => $institutos_campus,
			'total_disciplinas' => $total_disciplinas,
			'total_turmas' => $total_turmas,
			'offset' => $offset,
			'limite' => $limite,
			'tem_mais' => ($offset + count($sugestoes)) < $total_disciplinas,
			'sugestoes' => $sugestoes,
		);
	}

	/**
	 * Infere dinamicamente o campus de disciplinas novas/indeterminadas a partir
	 * dos cursos que as incluem em gde_curriculos (sincronizado com a DAC).
	 * So retorna um campus quando TODOS os cursos que referenciam a disciplina
	 * pertencem ao mesmo campus (fail-closed em caso de ambiguidade).
	 *
	 * @param int[] $disc_ids
	 * @return array<int, string>
	 */
	private static function Inferir_Campus_Dinamico_Disciplinas(array $disc_ids) {
		$campi_por_disc = array();
		$indefinidas = array();

		foreach(array_chunk($disc_ids, 500) as $lote) {
			$rows = Base::_EM()->createQuery(
				'SELECT IDENTITY(C.disciplina) AS id_disc, CU.numero AS numero, CU.nivel AS nivel, CU.nome AS nome '
				.'FROM GDE\\Curriculo C '
				.'INNER JOIN C.curso CU '
				.'WHERE C.disciplina IN (:ids)'
			)->setParameter('ids', $lote)->getScalarResult();

			foreach($rows as $row) {
				$id = intval($row['id_disc']);
				$CursoTmp = new Curso();
				$CursoTmp->setNumero(intval($row['numero']));
				$CursoTmp->setNivel($row['nivel']);
				$CursoTmp->setNome($row['nome']);
				$c = Campus::Do_Curso($CursoTmp, false);
				if($c === null)
					// Qualquer curso nao mapeado que referencie a disciplina torna a inferencia inconclusiva
					$indefinidas[$id] = true;
				else
					$campi_por_disc[$id][$c] = true;
			}
		}

		$resultado = array();
		foreach($campi_por_disc as $id => $campi) {
			if(isset($indefinidas[$id]))
				continue;
			if(count($campi) === 1) {
				$lista = array_keys($campi);
				$resultado[$id] = $lista[0];
			}
		}
		return $resultado;
	}

	/**
	 * Lista institutos que possuem pelo menos um oferecimento aberto de graduacao
	 * compativel com o campus do aluno no periodo (baseado no campus da turma,
	 * permitindo institutos como CEL que oferecem turmas em mais de um campus).
	 *
	 * @param string $campus
	 * @param int $periodo_id
	 * @return array
	 */
	private static function Listar_Institutos_Campus_Periodo($campus, $periodo_id) {
		$dql = 'SELECT O, DI, I, D, S FROM GDE\\Oferecimento O '
			.'INNER JOIN O.disciplina DI '
			.'INNER JOIN DI.instituto I '
			.'LEFT JOIN O.dimensoes D '
			.'LEFT JOIN D.sala S '
			.'WHERE O.periodo = :periodo AND O.fechado = FALSE AND DI.nivel IN (:niveis)';
		$Oferecimentos = Base::_EM()->createQuery($dql)->setParameters(array(
			'periodo' => $periodo_id,
			'niveis' => Disciplina::$NIVEIS_GRAD,
		))->getResult();

		$ids_sem_sala_campus = array();
		foreach($Oferecimentos as $Of) {
			if(count(Campus::Campi_Das_Salas($Of)) === 0)
				$ids_sem_sala_campus[] = $Of->getId();
		}
		if(count($ids_sem_sala_campus) > 0) {
			foreach(array_chunk($ids_sem_sala_campus, 500) as $lote) {
				Base::_EM()->createQuery(
					'SELECT O, R, RC FROM GDE\\Oferecimento O LEFT JOIN O.reservas R LEFT JOIN R.curso RC WHERE O.id_oferecimento IN (:ids)'
				)->setParameter('ids', $lote)->getResult();
			}
		}

		$institutos = array();
		foreach($Oferecimentos as $Of) {
			$Inst = $Of->getDisciplina()->getInstituto(false);
			if($Inst === null)
				continue;
			$id_inst = $Inst->getId();
			if(isset($institutos[$id_inst]))
				continue;
			if(Campus::Oferecimento_Do_Campus($Of, $campus, false)) {
				$institutos[$id_inst] = array(
					'id' => $id_inst,
					'sigla' => $Inst->getSigla(false),
					'nome' => $Inst->getNome(false),
				);
			}
		}

		$saida = array_values($institutos);
		usort($saida, function($a, $b) {
			return strcmp((string)$a['sigla'], (string)$b['sigla']);
		});
		return $saida;
	}

	/**
	 * Hidrata a colecao professores dos oferecimentos em lote para evitar N+1.
	 *
	 * @param array $grupos
	 * @return void
	 */
	private static function Hidratar_Professores_Em_Lote(array $grupos) {
		$ids = array();
		foreach($grupos as $grupo) {
			foreach($grupo['oferecimentos'] as $item)
				$ids[] = $item['Oferecimento']->getId();
		}
		if(count($ids) === 0)
			return;
		foreach(array_chunk($ids, 500) as $lote) {
			Base::_EM()->createQuery(
				'SELECT O, P FROM GDE\\Oferecimento O LEFT JOIN O.professores P WHERE O.id_oferecimento IN (:ids)'
			)->setParameter('ids', $lote)->getResult();
		}
	}

	/**
	 * Carrega em lote as medias pre-calculadas em gde_avaliacao_rankings para
	 * todos os professores/disciplinas dos grupos, evitando N+1 queries.
	 *
	 * @param array $grupos
	 * @param AvaliacaoPergunta[] $Perguntas
	 * @return array{0: array, 1: array} [$media_professor, $media_prof_disci]
	 */
	private static function Carregar_Medias_Em_Lote(array $grupos, array $Perguntas) {
		$media_professor = array();
		$media_prof_disci = array();

		if(count($Perguntas) < 4)
			return array($media_professor, $media_prof_disci);

		$prof_ids = array();
		$disc_ids = array();
		foreach($grupos as $grupo) {
			$disc_ids[$grupo['Disciplina']->getId()] = true;
			foreach($grupo['oferecimentos'] as $item) {
				foreach($item['Oferecimento']->getProfessores(false) as $Professor) {
					$prof_ids[$Professor->getId()] = true;
				}
			}
		}

		if((count($prof_ids) === 0) || (count($disc_ids) === 0))
			return array($media_professor, $media_prof_disci);

		$id_p0 = intval($Perguntas[0]->getID());
		$mapa_disc_perg = array(
			intval($Perguntas[1]->getID()) => 1,
			intval($Perguntas[2]->getID()) => 2,
			intval($Perguntas[3]->getID()) => 3,
		);
		$perg_ids = array($id_p0, intval($Perguntas[1]->getID()), intval($Perguntas[2]->getID()), intval($Perguntas[3]->getID()));
		$minimo = defined('CONFIG_AVALIACAO_MINIMO') ? intval(CONFIG_AVALIACAO_MINIMO) : 0;
		$lista_disc_ids = array_keys($disc_ids);

		foreach(array_chunk(array_keys($prof_ids), 500) as $lote_profs) {
			foreach(array_chunk($lista_disc_ids, 500) as $lote_discs) {
				$rows = Base::_EM()->createQuery(
					'SELECT IDENTITY(A.pergunta) AS id_perg, IDENTITY(A.professor) AS id_prof, '
					.'IDENTITY(A.disciplina) AS id_disc, A.nota AS nota, A.votos AS votos '
					.'FROM GDE\\AvaliacaoRanking A '
					.'WHERE A.pergunta IN (:pergs) AND A.professor IN (:profs) '
					.'AND (A.disciplina IS NULL OR A.disciplina IN (:discs))'
				)->setParameters(array(
					'pergs' => $perg_ids,
					'profs' => $lote_profs,
					'discs' => $lote_discs,
				))->getScalarResult();

				foreach($rows as $row) {
					$votos = intval($row['votos']);
					$val = ($votos >= $minimo) ? intval(round(floatval($row['nota']) * 10)) : -1;
					$id_perg = intval($row['id_perg']);
					$id_prof = intval($row['id_prof']);
					$id_disc = ($row['id_disc'] !== null) ? intval($row['id_disc']) : null;

					if(($id_perg === $id_p0) && ($id_disc === null)) {
						$media_professor[$id_prof] = $val;
					} elseif(($id_disc !== null) && isset($mapa_disc_perg[$id_perg])) {
						$media_prof_disci[$id_prof][$id_disc][$mapa_disc_perg[$id_perg]] = $val;
					}
				}
			}
		}

		return array($media_professor, $media_prof_disci);
	}

	/**
	 * Anexa professores e notas de avaliacao (ja carregadas em lote) a cada
	 * turma do grupo, calculando a melhor nota geral do grupo para ordenacao.
	 *
	 * @param array $grupo
	 * @param array $media_professor
	 * @param array $media_prof_disci
	 * @return void
	 */
	private static function Anexar_Professores_Grupo(array &$grupo, array $media_professor, array $media_prof_disci) {
		$id_disc = $grupo['Disciplina']->getId();
		$melhor_nota = -1;

		foreach($grupo['oferecimentos'] as &$item) {
			$Of = $item['Oferecimento'];
			$profs = array();
			foreach($Of->getProfessores(false) as $Professor) {
				$id_prof = $Professor->getId();
				$mediap = isset($media_professor[$id_prof]) ? $media_professor[$id_prof] : -1;
				$media1 = isset($media_prof_disci[$id_prof][$id_disc][1]) ? $media_prof_disci[$id_prof][$id_disc][1] : -1;
				$media2 = isset($media_prof_disci[$id_prof][$id_disc][2]) ? $media_prof_disci[$id_prof][$id_disc][2] : -1;
				$media3 = isset($media_prof_disci[$id_prof][$id_disc][3]) ? $media_prof_disci[$id_prof][$id_disc][3] : -1;

				$profs[] = array(
					'nome' => $Professor->getNome(false),
					'mediap' => $mediap,
					'media1' => $media1,
					'media2' => $media2,
					'media3' => $media3,
				);
				if($mediap > $melhor_nota)
					$melhor_nota = $mediap;
			}
			$item['professores'] = $profs;
		}
		unset($item);

		$grupo['melhor_nota'] = $melhor_nota;
	}

}
