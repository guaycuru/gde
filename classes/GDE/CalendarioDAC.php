<?php

namespace GDE;

/**
 * CalendarioDAC
 *
 * Le o calendario de graduacao publicado pela DAC em
 * https://www.dac.unicamp.br/portal/calendario/ANO/graduacao e extrai as datas
 * que o GDE guarda em Periodo.
 *
 * A pagina e uma tabela de tres colunas (data, categoria, descricao) com uma
 * linha de cabecalho por mes ("Fevereiro de 2026"). A celula de data pode ter
 * rowspan, e entao as linhas seguintes vem so com categoria e descricao. A
 * pagina de um ano tambem traz eventos do comeco do ano seguinte (ex.: a de
 * 2026 vai ate marco de 2027), e e so nela que aparece a matricula do 1o
 * semestre do ano seguinte.
 *
 * As regras abaixo foram tiradas comparando o calendario de 2026 com as datas
 * cadastradas a mao: cada campo corresponde a uma frase fixa no comeco da
 * descricao, que sempre nomeia o periodo ("do 1º período letivo de 2027",
 * "do período de Férias de Verão - 2027"). A unica excecao e a Semana de
 * Estudos, que nao diz o periodo e e atribuida pelas datas de aula.
 *
 * Classe sem banco: so recebe HTML e devolve arrays, para poder ser testada.
 */
class CalendarioDAC {

	const URL = 'https://www.dac.unicamp.br/portal/calendario/%d/graduacao';

	const MESES = array(
		'janeiro' => 1, 'fevereiro' => 2, 'marco' => 3, 'março' => 3, 'abril' => 4,
		'maio' => 5, 'junho' => 6, 'julho' => 7, 'agosto' => 8, 'setembro' => 9,
		'outubro' => 10, 'novembro' => 11, 'dezembro' => 12
	);

	// "do 1º período letivo de 2027", "para o 2º Período letivo de 2026",
	// "do período de Férias de Verão - 2027"
	const RE_PERIODO = '(?:do|para o)\s+(?:(\d)\s*[º°o]\.?\s*per[íi]odo\s+letivo\s+de\s+(\d{4})|per[íi]odo\s+de\s+f[ée]rias\s+de\s+ver[ãa]o\s*[-–]\s*(\d{4}))';

	/**
	 * Campo do Periodo => [regex do comeco da descricao, usa inicio e/ou fim do evento]
	 * Para campos *_inicio/*_fim, o mesmo evento preenche os dois.
	 */
	const REGRAS = array(
		'caderno_horarios' => array('Divulga[çc][ãa]o\s+do\s+Caderno\s+de\s+Hor[áa]rios', 'inicio'),
		'inicio_aulas' => array('In[íi]cio\s+das\s+aulas', 'inicio'),
		'fim_aulas' => array('T[ée]rmino\s+das\s+aulas', 'fim'),
		'exames' => array('Exame\s+final', 'intervalo'),
		'desistencia' => array('Desist[êe]ncia\s+de\s+Matr[íi]cula\s+em\s+Disciplina', 'intervalo'),
		'matricula' => array('Matr[íi]cula\s+em\s+disciplina', 'intervalo'),
		'alteracao' => array('Altera[çc][ãa]o\s+de\s+Matr[íi]cula\s+em\s+disciplina', 'intervalo'),
	);

	const RE_SEMANA_ESTUDOS = '/^Semana\s+de\s+Estudos\.?$/iu';

	/**
	 * Extrair_Eventos
	 *
	 * @param string $html Pagina do calendario
	 * @return array Lista de ['inicio' => 'Y-m-d', 'fim' => 'Y-m-d', 'categoria' => string, 'descricao' => string]
	 */
	public static function Extrair_Eventos($html) {
		$Doc = new \DOMDocument();
		libxml_use_internal_errors(true);
		$Doc->loadHTML('<?xml encoding="UTF-8">'.$html);
		libxml_clear_errors();
		$XPath = new \DOMXPath($Doc);

		$texto = function(\DOMNode $No) {
			return trim(preg_replace('/\s+/u', ' ', str_replace("\xC2\xA0", ' ', $No->textContent)));
		};

		$eventos = array();
		$mes = $ano = null;
		$datas = null;
		foreach($XPath->query('//tr') as $Tr) {
			$tds = $XPath->query('./td', $Tr);
			if($tds->length == 1) {
				// Cabecalho do mes: "Fevereiro de 2026"
				if(preg_match('/^(\p{L}+)\s+de\s+(\d{4})$/u', $texto($tds->item(0)), $m) && isset(self::MESES[mb_strtolower($m[1])])) {
					$mes = self::MESES[mb_strtolower($m[1])];
					$ano = intval($m[2]);
				}
				$datas = null;
				continue;
			}
			if($mes === null)
				continue;
			if($tds->length == 3) {
				$datas = self::Interpretar_Datas($texto($tds->item(0)), $mes, $ano);
				$categoria = $texto($tds->item(1));
				$descricao = $texto($tds->item(2));
			} elseif($tds->length == 2) {
				// Continuacao de um rowspan na celula de data
				$categoria = $texto($tds->item(0));
				$descricao = $texto($tds->item(1));
			} else
				continue;
			if($datas === null || $descricao === '')
				continue;
			$eventos[] = array(
				'inicio' => $datas[0],
				'fim' => $datas[1],
				'categoria' => $categoria,
				'descricao' => $descricao
			);
		}
		return $eventos;
	}

	/**
	 * Interpretar_Datas
	 *
	 * Formatos vistos: "07", "12 e 13", "20 a 25", "23 a 27.04" (fim em outro
	 * mes), "28 a 03.01" no cabecalho de dezembro (fim no ano seguinte).
	 *
	 * @param string $celula
	 * @param int $mes Mes do cabecalho
	 * @param int $ano Ano do cabecalho
	 * @return array|null [inicio, fim] em Y-m-d
	 */
	public static function Interpretar_Datas($celula, $mes, $ano) {
		if(!preg_match_all('/(\d{1,2})(?:\.(\d{1,2}))?/', $celula, $m, PREG_SET_ORDER))
			return null;
		$primeiro = $m[0];
		$ultimo = $m[count($m) - 1];

		$mes_inicio = !empty($primeiro[2]) ? intval($primeiro[2]) : $mes;
		$ano_inicio = $ano;
		$mes_fim = !empty($ultimo[2]) ? intval($ultimo[2]) : $mes_inicio;
		$ano_fim = ($mes_fim < $mes_inicio) ? $ano + 1 : $ano;

		$inicio = sprintf('%04d-%02d-%02d', $ano_inicio, $mes_inicio, intval($primeiro[1]));
		$fim = sprintf('%04d-%02d-%02d', $ano_fim, $mes_fim, intval($ultimo[1]));
		if(!checkdate($mes_inicio, intval($primeiro[1]), $ano_inicio) || !checkdate($mes_fim, intval($ultimo[1]), $ano_fim))
			return null;
		return array($inicio, $fim);
	}

	/**
	 * Identificar_Periodo
	 *
	 * @param string $descricao
	 * @return string|null id_periodo do GDE (ex.: "20271", "20270" para ferias de verao)
	 */
	public static function Identificar_Periodo($descricao) {
		if(!preg_match('/'.self::RE_PERIODO.'/iu', $descricao, $m))
			return null;
		if(!empty($m[3]))
			return $m[3].Periodo::PERIODO_FERIAS_VERAO;
		return $m[2].$m[1];
	}

	/**
	 * Datas_Da_Pagina
	 *
	 * @param array $eventos Saida de Extrair_Eventos
	 * @return array [id_periodo => [campo => 'Y-m-d']], com campo no formato da
	 * coluna sem o prefixo "data_" (ex.: "inicio_aulas", "matricula_fim")
	 */
	public static function Datas_Da_Pagina(array $eventos) {
		$datas = array();
		foreach($eventos as $evento) {
			foreach(self::REGRAS as $campo => list($regex, $uso)) {
				// Ancorado no comeco: "Último dia para solicitação de Desistência..."
				// e "Coordenadoria de Curso atua no pedido de matrícula..." nao contam.
				if(!preg_match('/^'.$regex.'\s+'.self::RE_PERIODO.'/iu', $evento['descricao']))
					continue;
				$periodo = self::Identificar_Periodo($evento['descricao']);
				if($uso == 'intervalo') {
					$valores = array($campo.'_inicio' => $evento['inicio'], $campo.'_fim' => $evento['fim']);
				} else
					$valores = array($campo => $evento[$uso]);
				foreach($valores as $chave => $valor)
					// Primeiro evento da pagina vence (ex.: a desistencia tem uma
					// segunda janela no fim do semestre, que o GDE nao usa)
					if(!isset($datas[$periodo][$chave]))
						$datas[$periodo][$chave] = $valor;
				break;
			}
		}
		return $datas;
	}

	/**
	 * Semanas_De_Estudos
	 *
	 * @param array $eventos
	 * @return array Lista de [inicio, fim]
	 */
	public static function Semanas_De_Estudos(array $eventos) {
		$semanas = array();
		foreach($eventos as $evento)
			if(preg_match(self::RE_SEMANA_ESTUDOS, $evento['descricao']))
				$semanas[$evento['inicio'].'|'.$evento['fim']] = array($evento['inicio'], $evento['fim']);
		return array_values($semanas);
	}

	/**
	 * Datas_Por_Periodo
	 *
	 * Junta as paginas de varios anos. Quando duas paginas trazem o mesmo campo
	 * do mesmo periodo, vence a pagina do ano do periodo (a do ano anterior so
	 * antecipa o comeco do ano seguinte e pode ter sido revisada depois).
	 *
	 * @param array $paginas [ano_da_pagina => eventos]
	 * @return array [id_periodo => [campo => 'Y-m-d']], ordenado por periodo
	 */
	public static function Datas_Por_Periodo(array $paginas) {
		$por_pagina = array();
		$semanas = array();
		foreach($paginas as $ano => $eventos) {
			$por_pagina[$ano] = self::Datas_Da_Pagina($eventos);
			$semanas = array_merge($semanas, self::Semanas_De_Estudos($eventos));
		}

		$datas = array();
		foreach($por_pagina as $ano_pagina => $periodos) {
			foreach($periodos as $periodo => $campos) {
				$da_propria_pagina = (intval(substr($periodo, 0, 4)) == $ano_pagina);
				foreach($campos as $campo => $valor)
					if(!isset($datas[$periodo][$campo]) || $da_propria_pagina)
						$datas[$periodo][$campo] = $valor;
			}
		}

		// Semana de Estudos: e a do periodo regular cujas aulas a contem
		foreach(array_unique($semanas, SORT_REGULAR) as list($inicio, $fim)) {
			foreach($datas as $periodo => $campos) {
				if(substr($periodo, -1) == Periodo::PERIODO_FERIAS_VERAO)
					continue;
				if(!isset($campos['inicio_aulas'], $campos['fim_aulas']))
					continue;
				if($inicio >= $campos['inicio_aulas'] && $inicio <= $campos['fim_aulas']) {
					$datas[$periodo]['semana_estudos_inicio'] = $inicio;
					$datas[$periodo]['semana_estudos_fim'] = $fim;
					break;
				}
			}
		}

		ksort($datas);
		return $datas;
	}

	/**
	 * Baixar
	 *
	 * @param int $ano
	 * @param int $tentativas
	 * @return string|null HTML, ou null se a pagina nao existe (ano ainda nao publicado)
	 * @throws \RuntimeException Se a DAC nao respondeu
	 */
	public static function Baixar($ano, $tentativas = 3) {
		$url = sprintf(self::URL, $ano);
		$contexto = stream_context_create(array('http' => array(
			'timeout' => 30,
			'ignore_errors' => true,
			'user_agent' => 'GDE'
		)));
		$erro = '';
		for($i = 1; $i <= $tentativas; $i++) {
			$html = @file_get_contents($url, false, $contexto);
			$status = (isset($http_response_header[0]) && preg_match('/\s(\d{3})\s?/', $http_response_header[0], $m)) ? intval($m[1]) : 0;
			if($html !== false && $status == 200)
				return $html;
			if($status == 404)
				return null;
			$erro = ($status > 0) ? 'HTTP '.$status : (error_get_last()['message'] ?? 'sem resposta');
			if($i < $tentativas)
				sleep(5 * $i);
		}
		throw new \RuntimeException('Falha ao baixar '.$url.': '.$erro);
	}
}
