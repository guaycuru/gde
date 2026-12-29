<?php

namespace GDE\Tests\Integration;

use DAC\Disciplina as DACDisciplina;
use DAC\OferecimentoDimensao;

class DACSincronizacaoTest extends IntegrationTestCase {

	protected function setUp(): void {
		parent::setUp();
		DACDisciplina::Definir_Catalogos_Recentes(array(array('ZZ999', 'G', 2027)));
	}

	protected function tearDown(): void {
		DACDisciplina::Definir_Catalogos_Recentes(null);
		(new \ReflectionProperty(DACDisciplina::class, '_novas'))->setValue(null, array());
		parent::tearDown();
	}

	private function disciplina($catalogo) {
		$D = new DACDisciplina();
		foreach(array('sigla' => 'ZZ999', 'nivel' => 'G', 'catalogo' => $catalogo, 'nome' => 'Nova '.$catalogo, 'creditos' => 4) as $campo => $valor)
			(new \ReflectionProperty(DACDisciplina::class, $campo))->setValue($D, $valor);
		return $D;
	}

	/** Duas linhas da DAC inseriam a disciplina duas vezes, e a chave unica derrubava o periodo inteiro */
	public function testDisciplinaNovaEmDoisCatalogosEUmaSo() {
		$Antiga = $this->disciplina(2026)->Dado_GDE();
		$Nova = $this->disciplina(2027)->Dado_GDE();
		$this->assertSame($Antiga, $Nova);
		$this->assertSame('Nova 2027', $Nova->getNome(false), 'vale a versao do catalogo mais recente');
		$this->assertSame($Nova, $this->disciplina(2026)->Dado_GDE());
		$this->assertSame('Nova 2027', $Nova->getNome(false));
		$Nova->Save(true);
		$this->assertNotNull($Nova->getID());
	}

	public function testHorarioSemSalaInedito() {
		$D = new OferecimentoDimensao();
		foreach(array('dia' => 7, 'horario' => '21.00', 'nome_sala' => null) as $campo => $valor)
			(new \ReflectionProperty(OferecimentoDimensao::class, $campo))->setValue($D, $valor);
		$Dimensao = $D->Dado_GDE();
		$this->assertNull($Dimensao->getSala(false));
		$this->assertEquals(7, $Dimensao->getDia(false));
		$this->assertEquals(21, $Dimensao->getHorario(false));
		$Dimensao->Save(true);
		$this->assertNotNull($Dimensao->getID());
	}
}
