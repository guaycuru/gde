<?php

namespace GDE\Tests\Unit;

use DAC\Disciplina as DACDisciplina;
use PHPUnit\Framework\TestCase;

/**
 * Versao da disciplina que o GDE guarda: a DAC tem uma linha por catalogo
 */
class DACDisciplinaTest extends TestCase {

	protected function setUp(): void {
		DACDisciplina::Definir_Catalogos_Recentes(array(
			array('CP707', 'G', 2028),
			array('MC102', 'G', 2026),
		));
	}

	protected function tearDown(): void {
		DACDisciplina::Definir_Catalogos_Recentes(null);
	}

	private function dacDisciplina($sigla, $nivel, $catalogo) {
		$R = new \ReflectionClass(DACDisciplina::class);
		$D = new DACDisciplina();
		foreach(array('sigla' => $sigla, 'nivel' => $nivel, 'catalogo' => $catalogo, 'nome' => 'Disciplina '.$sigla, 'creditos' => 4) as $prop => $valor)
			$R->getProperty($prop)->setValue($D, $valor);
		return $D;
	}

	public function testCatalogoMaisRecente() {
		$this->assertSame(2028, DACDisciplina::Catalogo_Mais_Recente('CP707', 'G'));
		$this->assertNull(DACDisciplina::Catalogo_Mais_Recente('CP707', 'P'));
	}

	public function testSoOCatalogoMaisRecenteAtualiza() {
		$this->assertTrue($this->dacDisciplina('CP707', 'G', 2028)->E_Catalogo_Mais_Recente());
		$this->assertTrue($this->dacDisciplina('CP707', 'G', '2028')->E_Catalogo_Mais_Recente());
		$this->assertFalse($this->dacDisciplina('CP707', 'G', 2022)->E_Catalogo_Mais_Recente());
	}

	public function testDisciplinaForaDaListaAtualiza() {
		// Sem informacao, melhor atualizar do que congelar a disciplina
		$this->assertTrue($this->dacDisciplina('XX999', 'G', 2010)->E_Catalogo_Mais_Recente());
	}

	public function testDisciplinaNovaECriadaComQualquerCatalogo() {
		// Sem $load nao ha disciplina no GDE: e criada mesmo de um catalogo antigo
		$dirty = false;
		$Disciplina = $this->dacDisciplina('CP707', 'G', 2015)->Dado_GDE(false, null, $dirty);
		$this->assertTrue($dirty);
		$this->assertSame('CP707', $Disciplina->getSigla(false));
		$this->assertSame('Disciplina CP707', $Disciplina->getNome(false));
	}
}
