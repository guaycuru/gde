<?php

namespace GDE\Tests\Unit;

use GDE\CalendarioDAC;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

class CalendarioDACTest extends TestCase {

	private static function pagina($ano) {
		return CalendarioDAC::Extrair_Eventos(file_get_contents(__DIR__.'/../Fixtures/calendario_dac_'.$ano.'.html'));
	}

	public static function formatosDeData() {
		return array(
			'dia unico' => array('07', 2, 2026, array('2026-02-07', '2026-02-07')),
			'dois dias' => array('12 e 13', 2, 2026, array('2026-02-12', '2026-02-13')),
			'intervalo no mes' => array('20 a 25', 7, 2026, array('2026-07-20', '2026-07-25')),
			'fim em outro mes' => array('23 a 27.04', 2, 2026, array('2026-02-23', '2026-04-27')),
			'fim no ano seguinte' => array('28 a 03.01', 12, 2026, array('2026-12-28', '2027-01-03')),
			'com quebra de linha' => array("\n 01 a 28", 7, 2026, array('2026-07-01', '2026-07-28')),
		);
	}

	#[DataProvider('formatosDeData')]
	public function testInterpretarDatas($celula, $mes, $ano, $esperado) {
		$this->assertSame($esperado, CalendarioDAC::Interpretar_Datas($celula, $mes, $ano));
	}

	public function testInterpretarDatasSemNumero() {
		$this->assertNull(CalendarioDAC::Interpretar_Datas('A definir', 3, 2026));
	}

	public function testInterpretarDatasInvalida() {
		$this->assertNull(CalendarioDAC::Interpretar_Datas('31', 2, 2026));
	}

	public function testIdentificarPeriodo() {
		$this->assertSame('20271', CalendarioDAC::Identificar_Periodo('Início das aulas do 1º período letivo de 2027 e Turmas Especiais I e II.'));
		$this->assertSame('20262', CalendarioDAC::Identificar_Periodo('Matrícula em disciplina para o 2º Período letivo de 2026, no e-DAC'));
		$this->assertSame('20270', CalendarioDAC::Identificar_Periodo('Exame final do período de Férias de Verão - 2027.'));
		$this->assertSame('20260', CalendarioDAC::Identificar_Periodo('Término das aulas do período de Férias de Verão -2026.'));
		$this->assertNull(CalendarioDAC::Identificar_Periodo('Início das aulas das disciplinas de clínica da Faculdade de Odontologia de Piracicaba.'));
	}

	public function testRowspanHerdaADataDaLinhaAnterior() {
		$html = '<table>
			<tr><td colspan="3"><p><strong>Junho de 2026</strong></p></td></tr>
			<tr><td rowspan="2"><p>22 a 30</p></td><td>Desistência</td><td><p>Primeiro evento.</p></td></tr>
			<tr><td>Trancamento</td><td><p>Segundo evento.</p></td></tr>
		</table>';
		$eventos = CalendarioDAC::Extrair_Eventos($html);
		$this->assertCount(2, $eventos);
		$this->assertSame('2026-06-22', $eventos[1]['inicio']);
		$this->assertSame('2026-06-30', $eventos[1]['fim']);
		$this->assertSame('Segundo evento.', $eventos[1]['descricao']);
	}

	public function testIgnoraLinhasAntesDoPrimeiroMes() {
		$html = '<table><tr><td>01</td><td>Menu</td><td>Nada a ver</td></tr></table>';
		$this->assertSame(array(), CalendarioDAC::Extrair_Eventos($html));
	}

	public function testSoContaDescricaoQueComecaComAFrase() {
		$eventos = array(
			array('inicio' => '2026-04-27', 'fim' => '2026-04-27', 'categoria' => '', 'descricao' => 'Último dia para solicitação de Desistência de Matrícula em Disciplina do 1º Período letivo de 2026 no e-DAC.'),
			array('inicio' => '2026-07-21', 'fim' => '2026-07-30', 'categoria' => '', 'descricao' => 'Coordenadoria de Curso atua no pedido de matrícula em disciplina do 2º período letivo de 2026.'),
		);
		$this->assertSame(array(), CalendarioDAC::Datas_Da_Pagina($eventos));
	}

	public function testPrimeiraJanelaDeDesistenciaVence() {
		$eventos = array(
			array('inicio' => '2026-02-23', 'fim' => '2026-04-27', 'categoria' => '', 'descricao' => 'Desistência de Matrícula em Disciplina do 1º período letivo de 2026 no e-DAC.'),
			array('inicio' => '2026-06-22', 'fim' => '2026-06-30', 'categoria' => '', 'descricao' => 'Desistência de Matrícula em Disciplina do 1º período letivo de 2026 no e-DAC.'),
		);
		$datas = CalendarioDAC::Datas_Da_Pagina($eventos);
		$this->assertSame('2026-02-23', $datas['20261']['desistencia_inicio']);
		$this->assertSame('2026-04-27', $datas['20261']['desistencia_fim']);
	}

	/**
	 * As datas que o GDE tinha cadastradas a mao para 2026, conferidas contra
	 * o calendario publicado. As que diferiam do banco (inicio das aulas e
	 * matricula de 2026/2, fim das aulas de 2026/1) estao aqui com o valor do
	 * calendario.
	 */
	public function testPagina2026() {
		$datas = CalendarioDAC::Datas_Por_Periodo(array(2026 => self::pagina(2026)));

		$this->assertEquals(array(
			'alteracao_inicio' => '2026-02-11',
			'alteracao_fim' => '2026-02-13',
			'inicio_aulas' => '2026-02-23',
			'desistencia_inicio' => '2026-02-23',
			'desistencia_fim' => '2026-04-27',
			'fim_aulas' => '2026-07-18',
			'exames_inicio' => '2026-07-20',
			'exames_fim' => '2026-07-25',
		), $datas['20261']);

		$this->assertEquals(array(
			'caderno_horarios' => '2026-06-24',
			'matricula_inicio' => '2026-07-20',
			'matricula_fim' => '2026-07-29',
			'alteracao_inicio' => '2026-08-09',
			'alteracao_fim' => '2026-08-14',
			'inicio_aulas' => '2026-08-10',
			'desistencia_inicio' => '2026-08-19',
			'desistencia_fim' => '2026-10-02',
			'fim_aulas' => '2026-12-05',
			'exames_inicio' => '2026-12-09',
			'exames_fim' => '2026-12-15',
		), $datas['20262']);

		$this->assertEquals(array(
			'inicio_aulas' => '2026-01-07',
			'fim_aulas' => '2026-02-11',
			'exames_inicio' => '2026-02-12',
			'exames_fim' => '2026-02-13',
		), $datas['20260']);

		// O 1o semestre de 2027 comeca a aparecer na pagina de 2026
		$this->assertSame('2026-11-19', $datas['20271']['caderno_horarios']);
		$this->assertSame('2026-12-01', $datas['20271']['matricula_inicio']);
		$this->assertSame('2026-12-18', $datas['20271']['matricula_fim']);
		$this->assertSame('2026-12-16', $datas['20270']['matricula_inicio']);
	}

	public function testJuntaPaginasESemanaDeEstudos() {
		$datas = CalendarioDAC::Datas_Por_Periodo(array(
			2026 => self::pagina(2026),
			2027 => self::pagina(2027),
		));

		// Matricula so existe na pagina de 2026; o resto vem da de 2027
		$this->assertSame('2026-12-01', $datas['20271']['matricula_inicio']);
		$this->assertSame('2027-02-22', $datas['20271']['inicio_aulas']);
		$this->assertSame('2027-07-03', $datas['20271']['fim_aulas']);

		// A Semana de Estudos nao diz o periodo: vai para o que tem aulas nela
		$this->assertSame('2027-06-28', $datas['20271']['semana_estudos_inicio']);
		$this->assertSame('2027-07-03', $datas['20271']['semana_estudos_fim']);
		$this->assertSame('2027-12-07', $datas['20272']['semana_estudos_inicio']);
		$this->assertArrayNotHasKey('semana_estudos_inicio', $datas['20270']);

		$this->assertSame(array_keys($datas), array_values(array_unique(array_keys($datas))));
		$ids = array_map('strval', array_keys($datas));
		$ordenados = $ids;
		sort($ordenados);
		$this->assertSame($ordenados, $ids);
	}

	public function testPaginaDoProprioAnoVence() {
		$evento = function($inicio, $descricao) {
			return array('inicio' => $inicio, 'fim' => $inicio, 'categoria' => '', 'descricao' => $descricao);
		};
		$datas = CalendarioDAC::Datas_Por_Periodo(array(
			2027 => array($evento('2027-02-22', 'Início das aulas do 1º período letivo de 2027.')),
			2026 => array($evento('2027-02-15', 'Início das aulas do 1º período letivo de 2027.')),
		));
		$this->assertSame('2027-02-22', $datas['20271']['inicio_aulas']);
	}
}
