<?php

namespace GDE\Tests\Unit;

use GDE\Periodo;
use PHPUnit\Framework\TestCase;

class PeriodoTest extends TestCase {

	public function testNovoSemestre() {
		$P = Periodo::Novo(2024, 1);
		$this->assertSame('20241', $P->getPeriodo(false));
		$this->assertSame(2024, $P->getAno());
		$this->assertSame(1, $P->getSemestre());
		$this->assertSame('2024 - 1.&ordm; Semestre', $P->getNome());
	}

	public function testNovoFeriasDeVerao() {
		$P = Periodo::Novo(2024, Periodo::PERIODO_FERIAS_VERAO);
		$this->assertSame('20240', $P->getPeriodo(false));
		$this->assertSame(0, $P->getSemestre());
		$this->assertSame('2024 - F&eacute;rias de Ver&atilde;o', $P->getNome());
	}

	public function testNomeDAC() {
		$this->assertSame('1S2024', Periodo::Novo(2024, 1)->getNome_DAC());
		$this->assertSame('2S2023', Periodo::Novo(2023, 2)->getNome_DAC());
		$this->assertSame('VE2024', Periodo::Novo(2024, 0)->getNome_DAC());
	}

	public function testNomeDACDesconhecidoSemId() {
		$P = new Periodo();
		$this->assertSame(Periodo::PERIODO_DESCONHECIDO_DAC, $P->getNome_DAC());
	}

	public function testAnteriorA() {
		$this->assertTrue(Periodo::Novo(2023, 2)->Anterior_A(Periodo::Novo(2024, 1)));
		$this->assertTrue(Periodo::Novo(2024, 1)->Anterior_A(Periodo::Novo(2024, 2)));
		$this->assertFalse(Periodo::Novo(2024, 1)->Anterior_A(Periodo::Novo(2024, 1)));
		$this->assertFalse(Periodo::Novo(2024, 2)->Anterior_A(Periodo::Novo(2024, 1)));
	}

	public function testPosteriorA() {
		$this->assertTrue(Periodo::Novo(2024, 2)->Posterior_A(Periodo::Novo(2024, 1)));
		$this->assertTrue(Periodo::Novo(2025, 0)->Posterior_A(Periodo::Novo(2024, 2)));
		$this->assertFalse(Periodo::Novo(2024, 1)->Posterior_A(Periodo::Novo(2024, 1)));
		$this->assertFalse(Periodo::Novo(2023, 2)->Posterior_A(Periodo::Novo(2024, 1)));
	}

	public function testSomaSemestresDentroDoAno() {
		$this->assertSame('20242', Periodo::Novo(2024, 1)->Soma_Semestres(1));
		$this->assertSame('20241', Periodo::Novo(2024, 1)->Soma_Semestres(0));
	}

	public function testSomaSemestresViraOAno() {
		$this->assertSame('20251', Periodo::Novo(2024, 2)->Soma_Semestres(1));
		$this->assertSame('20252', Periodo::Novo(2024, 2)->Soma_Semestres(2));
		$this->assertSame('20261', Periodo::Novo(2024, 2)->Soma_Semestres(3));
		$this->assertSame('20251', Periodo::Novo(2023, 2)->Soma_Semestres(3));
	}

	public function testSomaSemestresNegativo() {
		$this->assertSame('20232', Periodo::Novo(2024, 1)->Soma_Semestres(-1));
		$this->assertSame('20241', Periodo::Novo(2024, 2)->Soma_Semestres(-1));
	}

	public function testSomaSemestresDeFeriasContaComoPrimeiroSemestre() {
		$this->assertSame('20241', Periodo::Novo(2024, 0)->Soma_Semestres(0));
		$this->assertSame('20242', Periodo::Novo(2024, 0)->Soma_Semestres(1));
	}

	public function testTemInicioEFim() {
		$P = Periodo::Novo(2024, 1);
		$this->assertFalse($P->Tem_Inicio_E_Fim());
		$P->setData_Inicio_Aulas('2024-03-01');
		$this->assertFalse($P->Tem_Inicio_E_Fim());
		$P->setData_Fim_Aulas('2024-07-01');
		$this->assertTrue($P->Tem_Inicio_E_Fim());
	}

	public function testTemCalendario() {
		$P = Periodo::Novo(2024, 1);
		$this->assertFalse($P->Tem_Calendario());
		$P->setData_Matricula_Inicio('2024-01-10');
		$this->assertTrue($P->Tem_Calendario());
	}

	private static function comDatas($ano, $semestre, $inicio_aulas = null, $fim_aulas = null, $exames_fim = null) {
		$P = Periodo::Novo($ano, $semestre);
		if($inicio_aulas !== null)
			$P->setData_Inicio_Aulas($inicio_aulas);
		if($fim_aulas !== null)
			$P->setData_Fim_Aulas($fim_aulas);
		if($exames_fim !== null)
			$P->setData_Exames_Fim($exames_fim);
		return $P;
	}

	private static function periodos2026() {
		return array(
			self::comDatas(2026, 0, '2026-01-07', '2026-02-11'),
			self::comDatas(2026, 1, '2026-02-23', '2026-07-18'),
			self::comDatas(2026, 2, '2026-08-10', '2026-12-05'),
			self::comDatas(2027, 0, '2027-01-06', '2027-02-04'),
			self::comDatas(2027, 1, '2027-02-22', '2027-07-03'),
		);
	}

	private static function idAtual($hoje) {
		$Atual = Periodo::Escolher_Atual(self::periodos2026(), new \DateTime($hoje));
		return ($Atual !== null) ? $Atual->getID(false) : null;
	}

	public function testAtualDuranteAsAulas() {
		$this->assertSame('20262', self::idAtual('2026-09-15'));
		$this->assertSame('20262', self::idAtual('2026-08-10'));
	}

	public function testAtualContinuaNasFeriasAteOProximoComecar() {
		$this->assertSame('20262', self::idAtual('2026-12-20'));
		$this->assertSame('20262', self::idAtual('2027-02-21'));
		$this->assertSame('20271', self::idAtual('2027-02-22'));
	}

	public function testFeriasDeVeraoNuncaViramAtual() {
		$this->assertSame('20262', self::idAtual('2027-01-15'));
	}

	public function testAtualIgnoraPeriodoSemData() {
		$Periodos = array(self::comDatas(2026, 2, '2026-08-10'), Periodo::Novo(2027, 1));
		$this->assertSame('20262', Periodo::Escolher_Atual($Periodos, new \DateTime('2027-03-01'))->getID(false));
	}

	public function testAtualIndefinidoSemNenhumaData() {
		$this->assertNull(Periodo::Escolher_Atual(array(Periodo::Novo(2026, 1)), new \DateTime('2026-03-01')));
	}

	public function testIdDeDAC() {
		$this->assertSame('20271', Periodo::Id_De_DAC(2027, 1));
		$this->assertSame('20262', Periodo::Id_De_DAC('2026', '2'));
		$this->assertSame('20270', Periodo::Id_De_DAC(2027, 5));
		$this->assertNull(Periodo::Id_De_DAC(2026, 6));
	}

	private static function sincronizaveis(array $ids_dac, $hoje) {
		$Periodos = array();
		foreach(self::periodos2026() as $P)
			$Periodos[$P->getID(false)] = $P;
		$Periodos['20261']->setData_Exames_Fim('2026-07-25');
		return Periodo::Sincronizaveis($ids_dac, $Periodos, new \DateTime($hoje), 30);
	}

	public function testSincronizaQuemTemOferecimentoENaoTerminou() {
		$this->assertSame(
			array('20262', '20270', '20271'),
			self::sincronizaveis(array('20271', '20261', '20262', '20270', '20260'), '2026-12-01')
		);
	}

	public function testSincronizaDentroDaMargemDepoisDosExames() {
		// Exames de 2026/1 acabam em 25/07: entra ate 24/08, sai em 25/08
		$this->assertSame(array('20261'), self::sincronizaveis(array('20261'), '2026-08-24'));
		$this->assertSame(array(), self::sincronizaveis(array('20261'), '2026-08-25'));
	}

	public function testSincronizaPeriodoSemDatasOuForaDoGDE() {
		$this->assertSame(array('20272'), self::sincronizaveis(array('20272'), '2027-03-01'));
		$Sem_Datas = array('20281' => Periodo::Novo(2028, 1));
		$this->assertSame(array('20281'), Periodo::Sincronizaveis(array('20281'), $Sem_Datas, new \DateTime('2027-12-01')));
	}

	public function testSincronizaSemRepetir() {
		$this->assertSame(array('20271'), self::sincronizaveis(array('20271', '20271'), '2026-12-01'));
	}

	public function testPlanejadorAbreNoUltimoSemestreComOferecimentos() {
		$this->assertSame(array('20262', '20271'), Periodo::Periodos_Do_Planejador(array(20252, 20261, 20262, '20270', '20271')));
	}

	public function testPlanejadorAntesDoCadernoSair() {
		// Em outubro de 2026 ainda nao ha oferecimentos de 2027/1
		$this->assertSame(array('20261', '20262'), Periodo::Periodos_Do_Planejador(array(20261, 20262)));
	}

	public function testPlanejadorIgnoraFeriasDeVerao() {
		// O caderno de verao sai antes do de 2027/1 e nao pode virar o proximo
		$this->assertSame(array('20261', '20262'), Periodo::Periodos_Do_Planejador(array(20261, 20262, 20270)));
	}

	public function testPlanejadorAtualViraOAno() {
		$this->assertSame(array('20271', '20272'), Periodo::Periodos_Do_Planejador(array(20271, 20272)));
	}

	public function testPlanejadorSemSemestreRegular() {
		$this->assertNull(Periodo::Periodos_Do_Planejador(array(20270)));
		$this->assertNull(Periodo::Periodos_Do_Planejador(array()));
	}

	public function testAplicarDatas() {
		$P = self::comDatas(2026, 2, '2026-08-03', '2026-12-05');
		$P->setData_Caderno_Horarios('2026-06-24');
		$mudancas = $P->Aplicar_Datas(array(
			'inicio_aulas' => '2026-08-10',
			'fim_aulas' => '2026-12-05',
			'matricula_inicio' => '2026-07-20',
		));
		$this->assertSame(array(
			'inicio_aulas' => array('2026-08-03', '2026-08-10'),
			'matricula_inicio' => array(null, '2026-07-20'),
		), $mudancas);
		$this->assertSame('2026-08-10', $P->getData_Inicio_Aulas('Y-m-d'));
		$this->assertSame('2026-07-20', $P->getData_Matricula_Inicio('Y-m-d'));
		// Campo ausente nas datas novas nao apaga o do banco
		$this->assertSame('2026-06-24', $P->getData_Caderno_Horarios('Y-m-d'));
	}
}
