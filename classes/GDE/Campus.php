<?php

namespace GDE;

/**
 * Campus
 *
 * Identifica o campus da Unicamp (Campinas / Barao Geraldo, Limeira ou
 * Piracicaba) a partir de cursos, institutos, disciplinas, salas e
 * oferecimentos.
 *
 * O banco atual do GDE nao possui coluna explicita de campus nas tabelas
 * gde_cursos / gde_institutos / gde_salas, entao o mapeamento combina:
 *  - metadados fisicos de sala (id_unidade, id_predio, descricao);
 *  - reservas de vaga por curso do oferecimento (sinal especifico da turma);
 *  - instituto responsavel pela disciplina (gde_institutos);
 *  - prefixo oficial da sigla da disciplina (para registros sem instituto ou
 *    vinculados a REIT).
 */
class Campus {

	const CAMPINAS = 'campinas';
	const LIMEIRA = 'limeira';
	const PIRACICABA = 'piracicaba';

	private static $_nomes = array(
		self::CAMPINAS => 'Campinas (Barão Geraldo)',
		self::LIMEIRA => 'Limeira (FCA / FT)',
		self::PIRACICABA => 'Piracicaba (FOP)',
	);

	/**
	 * Cursos de graduacao (nivel G) sediados em Limeira (FT e FCA).
	 * Cursos superiores de tecnologia (nivel T) sao todos de Limeira (FT/CESET).
	 */
	private static $_cursos_limeira_grad = array(
		88,  // Engenharia de Telecomunicacoes (FT)
		89,  // Engenharia Ambiental (FT)
		94,  // Sistemas de Informacao (FT)
		100, // Ciencias do Esporte (FCA)
		101, // Engenharia de Manufatura (FCA)
		102, // Engenharia de Producao (FCA)
		103, // Gestao do Agronegocio (FCA)
		104, // Gestao de Comercio Internacional (FCA)
		105, // Gestao de Empresas (FCA)
		106, // Gestao de Politicas Publicas (FCA)
		107, // Nutricao (FCA)
		109, // Administracao (FCA)
		110, // Administracao Publica (FCA)
		111, // Engenharia de Transportes (FT)
		113, // Inteligencia Artificial e Ciencia de Dados (FCA/FT)
		114, // Relacoes Internacionais (FCA)
	);

	/**
	 * Cursos de graduacao sediados em Piracicaba (FOP).
	 */
	private static $_cursos_piracicaba_grad = array(
		14, // Odontologia (FOP)
	);

	/**
	 * Cursos de graduacao conhecidos de Campinas (Barao Geraldo).
	 * Cursos novos fora desta lista caem no fallback por curriculo antes de
	 * assumir Campinas, evitando classificar errado um curso novo de Limeira
	 * ou Piracicaba.
	 */
	private static $_cursos_campinas_grad = array(
		1, 2, 3, 4, 5, 6, 7, 8, 9, 10, 11, 12, 13,
		15, 16, 17, 18, 19, 20, 21, 22, 23, 24, 25, 26, 27, 28, 29, 30,
		34, 35, 38, 39, 40, 41, 42, 43, 44, 45, 46, 47, 48, 49, 50, 51,
		52, 53, 54, 55, 56, 57, 58, 59, 63, 64, 65, 66, 67, 70, 71, 72,
		75, 90, 91, 92, 93, 108, 200, 201,
	);

	/**
	 * Siglas de institutos/unidades (gde_institutos.sigla) por campus.
	 * REIT fica propositalmente de fora (multi-campus: exige resolucao por
	 * sala, reserva ou prefixo).
	 */
	private static $_institutos_limeira = array(
		'FCA', 'FT', 'CESET', 'COTIL',
	);

	private static $_institutos_piracicaba = array(
		'FOP',
	);

	private static $_institutos_campinas = array(
		'CEL', 'FCM', 'FE', 'FEA', 'FEAGRI', 'FEAGR', 'FEC', 'FECFAU',
		'FEEC', 'FEF', 'FEM', 'FEQ', 'IA', 'IB', 'IC', 'IE', 'IEL',
		'IFCH', 'IFGW', 'IG', 'IMECC', 'IQ', 'BC', 'CC', 'CB', 'PB',
		'COTUCA', 'HC', 'CLE', 'FENF', 'FCF',
	);

	/**
	 * IDs de unidade/predio (gde_salas.id_unidade / id_predio, correspondentes
	 * a gde_institutos.id_unidade) por campus.
	 */
	private static $_unidades_limeira = array(23, 33);
	private static $_unidades_piracicaba = array(35);
	private static $_unidades_campinas = array(
		1, 2, 3, 4, 5, 6, 7, 8, 9, 10, 11, 12, 13, 14, 15, 16, 17, 18,
		19, 20, 21, 22, 24, 25, 28, 29,
	);

	/**
	 * Prefixos de sigla de disciplina exclusivos de cada campus (usados quando
	 * a disciplina nao tem instituto vinculado ou esta sob REIT).
	 * Prefixos multi-campus/genericos (ex.: AA, AM, CD) ficam de fora.
	 */
	private static $_prefixos_limeira = array(
		// FT / antigo CESET
		'EB', 'FT', 'SI', 'ST', 'TT',
		// FCA
		'CG', 'CP', 'ER', 'EU', 'GL', 'LE', 'MG', 'NC', 'NT', 'SL',
	);

	private static $_prefixos_piracicaba = array(
		// FOP
		'DB', 'DC', 'DM', 'DO', 'DP', 'DS',
	);

	private static $_prefixos_campinas = array(
		'AC', 'AD', 'AP', 'AR', 'AU',
		'BA', 'BB', 'BD', 'BE', 'BF', 'BG', 'BH', 'BI', 'BM', 'BP', 'BS', 'BT', 'BV', 'BZ',
		'CE', 'CS', 'CV',
		'EA', 'EC', 'ED', 'EE', 'EF', 'EG', 'EL', 'EM', 'EN', 'EP', 'EQ', 'ES', 'ET', 'EX',
		'F', 'FA', 'FN', 'FR',
		'GE', 'GN',
		'HG', 'HH', 'HL', 'HZ',
		'LA',
		'MA', 'MC', 'MD', 'ME', 'MH', 'ML', 'MP', 'MS', 'MU',
		'QA', 'QF', 'QG', 'QI', 'QO',
		'TA', 'TL',
	);

	/**
	 * Lista todos os campi suportados (id => nome).
	 *
	 * @return array<string, string>
	 */
	public static function Todos() {
		return self::$_nomes;
	}

	/**
	 * Verifica se o identificador de campus e valido.
	 *
	 * @param mixed $campus
	 * @return bool
	 */
	public static function Valido($campus) {
		return (is_string($campus)) && (isset(self::$_nomes[$campus]));
	}

	/**
	 * Nome legivel do campus.
	 *
	 * @param string|null $campus
	 * @return string
	 */
	public static function Nome($campus) {
		return (self::Valido($campus)) ? self::$_nomes[$campus] : 'Desconhecido';
	}

	/**
	 * Determina o campus de um Curso de graduacao/tecnologia.
	 * Retorna null para cursos especiais (0, 99), pos-graduacao ou cursos
	 * desconhecidos fora das tabelas conhecidas.
	 *
	 * @param Curso|null $Curso
	 * @param bool $assumir_campinas Se true, cursos de graduacao nao listados caem em Campinas
	 * @return string|null
	 */
	public static function Do_Curso(?Curso $Curso, $assumir_campinas = false) {
		if($Curso === null)
			return null;

		$numero = $Curso->getNumero(false);
		if($numero === null)
			return null;
		$numero = intval($numero);

		if(in_array($numero, Curso::NUMEROS_ESPECIAIS, true))
			return null;

		$nivel = strtoupper(trim((string)$Curso->getNivel(false)));

		// Todos os cursos superiores de tecnologia (nivel T) sao de Limeira (FT/CESET)
		if($nivel === Curso::NIVEL_TEC)
			return self::LIMEIRA;

		// Para cursos de pos-graduacao (M/D/S), os numeros colidem com os de graduacao
		if(($nivel !== '') && (!in_array($nivel, Curso::$NIVEIS_GRAD, true)))
			return null;

		if(in_array($numero, self::$_cursos_piracicaba_grad, true))
			return self::PIRACICABA;

		if(in_array($numero, self::$_cursos_limeira_grad, true))
			return self::LIMEIRA;

		if(in_array($numero, self::$_cursos_campinas_grad, true))
			return self::CAMPINAS;

		// Fallback por nome do curso (caso apareca um curso novo no banco)
		$nome = mb_strtolower((string)$Curso->getNome(false), 'UTF-8');
		if($nome !== '') {
			if(mb_strpos($nome, 'odontologia') !== false || mb_strpos($nome, 'piracicaba') !== false)
				return self::PIRACICABA;
			if(mb_strpos($nome, 'limeira') !== false)
				return self::LIMEIRA;
		}

		return ($assumir_campinas) ? self::CAMPINAS : null;
	}

	/**
	 * Determina o campus de um Usuario a partir do seu curso (ou do curriculo
	 * completo na Arvore quando o numero do curso e novo/desconhecido).
	 *
	 * @param Usuario $Usuario
	 * @param Arvore|null $Arvore
	 * @return string|null
	 */
	public static function Do_Usuario(Usuario $Usuario, ?Arvore $Arvore = null) {
		$Curso = $Usuario->getCurso(false);
		if(($Curso === null) && ($Usuario->getAluno(false) !== null))
			$Curso = $Usuario->getAluno()->getCurso(false);

		$campus = self::Do_Curso($Curso, false);
		if($campus !== null)
			return $campus;

		// Fallback via curriculo completo (nao podado por disciplinas ja cursadas)
		// para cursos novos cujo numero ainda nao esteja na lista estatica
		if($Arvore !== null) {
			$contagem = array();
			$curriculos = $Arvore->getCurriculos();
			if(count($curriculos) > 0) {
				foreach($curriculos as $Cur) {
					if(!($Cur instanceof Curriculo))
						continue;
					$sigla = strtoupper(trim((string)$Cur->getSigla(false)));
					if(($sigla === Curriculo::ELETIVA) || ($sigla === Curriculo::LINGUAS))
						continue;
					$Disc = $Cur->getDisciplina(false);
					$c = ($Disc !== null) ? self::Da_Disciplina($Disc) : null;
					if($c === null)
						$c = self::Do_Prefixo_Disciplina($sigla);
					if($c !== null) {
						if(!isset($contagem[$c]))
							$contagem[$c] = 0;
						$contagem[$c]++;
					}
				}
			} else {
				foreach($Arvore->getDisciplinas() as $lista) {
					foreach($lista as $Disciplina) {
						if(!($Disciplina instanceof Disciplina))
							continue;
						$c = self::Da_Disciplina($Disciplina);
						if($c !== null) {
							if(!isset($contagem[$c]))
								$contagem[$c] = 0;
							$contagem[$c]++;
						}
					}
				}
			}

			if(count($contagem) > 0) {
				arsort($contagem);
				$campi = array_keys($contagem);
				// Em caso de empate entre campi, falha fechado (retorna null)
				if((count($campi) > 1) && ($contagem[$campi[0]] === $contagem[$campi[1]]))
					return null;
				return $campi[0];
			}
		}

		// Curso nao mapeado e sem evidencia clara no curriculo -> fail-closed
		return null;
	}

	/**
	 * Determina o campus de um Instituto.
	 * Retorna null para REIT (multi-campus) ou institutos nao mapeados.
	 *
	 * @param Instituto|null $Instituto
	 * @return string|null
	 */
	public static function Do_Instituto(?Instituto $Instituto) {
		if($Instituto === null)
			return null;

		$sigla = strtoupper(trim((string)$Instituto->getSigla(false)));
		if($sigla === 'REIT')
			return null;

		if(in_array($sigla, self::$_institutos_limeira, true))
			return self::LIMEIRA;

		if(in_array($sigla, self::$_institutos_piracicaba, true))
			return self::PIRACICABA;

		if(in_array($sigla, self::$_institutos_campinas, true))
			return self::CAMPINAS;

		if($Instituto->getTecnologia(false) === true)
			return self::LIMEIRA;

		$nome = mb_strtolower((string)$Instituto->getNome(false), 'UTF-8');
		if($nome !== '') {
			if(mb_strpos($nome, 'limeira') !== false)
				return self::LIMEIRA;
			if(mb_strpos($nome, 'piracicaba') !== false || mb_strpos($nome, 'odontologia') !== false)
				return self::PIRACICABA;
		}

		$id_unidade = $Instituto->getId_Unidade(false);
		if($id_unidade !== null)
			return self::Da_Unidade(intval($id_unidade));

		return null;
	}

	/**
	 * Determina o campus a partir do codigo numerico de unidade/predio.
	 *
	 * @param int|null $id_unidade
	 * @return string|null
	 */
	public static function Da_Unidade($id_unidade) {
		if($id_unidade === null)
			return null;
		$id_unidade = intval($id_unidade);
		if(in_array($id_unidade, self::$_unidades_limeira, true))
			return self::LIMEIRA;
		if(in_array($id_unidade, self::$_unidades_piracicaba, true))
			return self::PIRACICABA;
		if(in_array($id_unidade, self::$_unidades_campinas, true))
			return self::CAMPINAS;
		return null;
	}

	/**
	 * Determina o campus a partir do prefixo oficial da sigla da disciplina
	 * (ex.: 'MC102' -> campinas, 'F 429' -> campinas, 'SI100' -> limeira,
	 * 'NC103' -> limeira, 'DC101' -> piracicaba).
	 *
	 * @param string|null $sigla
	 * @return string|null
	 */
	public static function Do_Prefixo_Disciplina($sigla) {
		if(!is_string($sigla))
			return null;
		$sigla = strtoupper(trim($sigla));
		if(preg_match('/^([A-Z]{1,2})\s*\d/', $sigla, $m) !== 1)
			return null;
		$prefixo = $m[1];

		if(in_array($prefixo, self::$_prefixos_limeira, true))
			return self::LIMEIRA;
		if(in_array($prefixo, self::$_prefixos_piracicaba, true))
			return self::PIRACICABA;
		if(in_array($prefixo, self::$_prefixos_campinas, true))
			return self::CAMPINAS;

		return null;
	}

	/**
	 * Determina o campus de uma Disciplina (instituto e, se ausente/REIT,
	 * prefixo da sigla).
	 *
	 * @param Disciplina|null $Disciplina
	 * @return string|null
	 */
	public static function Da_Disciplina(?Disciplina $Disciplina) {
		if($Disciplina === null)
			return null;

		$campus = self::Do_Instituto($Disciplina->getInstituto(false));
		if($campus !== null)
			return $campus;

		return self::Do_Prefixo_Disciplina($Disciplina->getSigla(false));
	}

	/**
	 * Determina o campus de uma Sala usando apenas metadados confiaveis
	 * (id_unidade, id_predio e palavras explicitas na descricao).
	 * Evita inferir por prefixo do nome da sala porque siglas como SI, LE e EB
	 * existem como salas em Campinas e como disciplinas em Limeira.
	 *
	 * @param Sala|null $Sala
	 * @return string|null
	 */
	public static function Da_Sala(?Sala $Sala) {
		if($Sala === null)
			return null;

		$campus = self::Da_Unidade($Sala->getId_Unidade(false));
		if($campus !== null)
			return $campus;

		$campus = self::Da_Unidade($Sala->getId_Predio(false));
		if($campus !== null)
			return $campus;

		$desc = mb_strtolower((string)$Sala->getDescricao(false), 'UTF-8');
		if($desc !== '') {
			if(mb_strpos($desc, 'limeira') !== false || preg_match('/\b(fca|ceset)\b/u', $desc) === 1)
				return self::LIMEIRA;
			if(mb_strpos($desc, 'piracicaba') !== false || preg_match('/\bfop\b/u', $desc) === 1)
				return self::PIRACICABA;
			if(mb_strpos($desc, 'barão geraldo') !== false || mb_strpos($desc, 'barao geraldo') !== false || mb_strpos($desc, 'campinas') !== false)
				return self::CAMPINAS;
		}

		return null;
	}

	/**
	 * Extrai o conjunto de campi fisicos distintos reconhecidos nas salas das
	 * dimensoes de um Oferecimento.
	 *
	 * @param Oferecimento $Oferecimento
	 * @return string[]
	 */
	public static function Campi_Das_Salas(Oferecimento $Oferecimento) {
		$campi = array();
		foreach($Oferecimento->getDimensoes() as $Dimensao) {
			$c = self::Da_Sala($Dimensao->getSala(false));
			if($c !== null)
				$campi[$c] = true;
		}
		return array_keys($campi);
	}

	/**
	 * Extrai o conjunto de campi distintos presentes nas reservas de curso de
	 * um Oferecimento (ignora reservas com curso = null, que indicam turma
	 * sem reserva).
	 *
	 * @param Oferecimento $Oferecimento
	 * @return string[]
	 */
	public static function Campi_Das_Reservas(Oferecimento $Oferecimento) {
		$campi = array();
		foreach($Oferecimento->getReservas(false) as $Reserva) {
			$Curso = $Reserva->getCurso(false);
			if($Curso === null)
				continue;
			$c = self::Do_Curso($Curso, false);
			if($c !== null)
				$campi[$c] = true;
		}
		return array_keys($campi);
	}

	/**
	 * Determina o campus de um Oferecimento especifico (turma).
	 *
	 * Precedencia:
	 *  1. Sala(s) fisica(s) das dimensoes (unanime -> campus; conflitantes -> null
	 *     sem cair em fallbacks de reserva/disciplina);
	 *  2. Reservas de vaga por curso (quando todas apontam para um unico campus,
	 *     capturando turmas da CEL/REIT oferecidas em Limeira ou Piracicaba);
	 *  3. Disciplina (instituto ou prefixo da sigla).
	 *
	 * Retorna null se o campus for indeterminado, conflitante ou multi-campus.
	 *
	 * @param Oferecimento $Oferecimento
	 * @return string|null
	 */
	public static function Do_Oferecimento(Oferecimento $Oferecimento) {
		// 1. Salas das dimensoes
		$campi_salas = self::Campi_Das_Salas($Oferecimento);
		if(count($campi_salas) === 1)
			return $campi_salas[0];
		if(count($campi_salas) > 1)
			// Salas fisicas reconhecidas em campi diferentes -> rejeita sem usar fallback
			return null;

		// 2. Reservas de curso da turma (se todas do mesmo campus)
		$campi_reservas = self::Campi_Das_Reservas($Oferecimento);
		if(count($campi_reservas) === 1)
			return $campi_reservas[0];
		if(count($campi_reservas) > 1)
			// Turma explicitamente reservada para cursos de multiplos campi (ex.: EAD/intercampus)
			return null;

		// 3. Instituto / prefixo da disciplina
		return self::Da_Disciplina($Oferecimento->getDisciplina(false));
	}

	/**
	 * Verifica se um Oferecimento pertence (ou e compativel com) o campus do aluno.
	 *
	 * Fail-closed: quando o campus do oferecimento nao pode ser determinado ou
	 * possui salas fisicas em campi conflitantes, retorna false por padrao para
	 * nunca vazar turmas entre Campinas, Limeira e Piracicaba, exceto quando:
	 *  - nao ha conflito fisico de salas e a turma tem reservas multi-campus que
	 *    incluem explicitamente $campus; ou
	 *  - nao ha conflito fisico de salas e $permitir_indeterminado === true.
	 *
	 * @param Oferecimento $Oferecimento
	 * @param string $campus
	 * @param bool $permitir_indeterminado
	 * @return bool
	 */
	public static function Oferecimento_Do_Campus(Oferecimento $Oferecimento, $campus, $permitir_indeterminado = false) {
		if(!self::Valido($campus))
			return false;

		// Salas fisicas em campi conflitantes nunca pertencem a um unico campus
		if(count(self::Campi_Das_Salas($Oferecimento)) > 1)
			return false;

		$campus_oferecimento = self::Do_Oferecimento($Oferecimento);
		if($campus_oferecimento !== null)
			return ($campus_oferecimento === $campus);

		// Se a turma tem reservas multi-campus (ex.: EAD para Campinas e Limeira),
		// aceita apenas para os campi presentes nas reservas
		$campi_reservas = self::Campi_Das_Reservas($Oferecimento);
		if(count($campi_reservas) > 0)
			return in_array($campus, $campi_reservas, true);

		return $permitir_indeterminado;
	}

}
