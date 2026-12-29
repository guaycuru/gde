<?php

namespace GDE\Tests\Unit;

use GDE\CatalogoDAC;
use PHPUnit\Framework\TestCase;

class CatalogoDACTest extends TestCase {

	public function testSemCatalogoNovoSoReimportaOAtual() {
		$p = CatalogoDAC::Planejar(2027, array(2027 => 5911), array(2027 => 439));
		$this->assertSame(array(2027), $p['importar']);
		$this->assertNull($p['novo']);
	}

	public function testCatalogoNovoCompletoEImportadoELiberado() {
		// Numeros reais da DAC em 2026-12-02
		$p = CatalogoDAC::Planejar(2026, array(2026 => 5715, 2027 => 5911), array(2026 => 437, 2027 => 439));
		$this->assertSame(array(2026, 2027), $p['importar']);
		$this->assertSame(2027, $p['novo']);
	}

	public function testCatalogoNovoIncompletoEspera() {
		$p = CatalogoDAC::Planejar(2026, array(2026 => 5715, 2027 => 3000), array(2026 => 437, 2027 => 439));
		$this->assertSame(array(2026), $p['importar']);
		$this->assertNull($p['novo']);
		$this->assertStringContainsString('incompleto', $p['motivo']);
	}

	public function testModalidadesIncompletasTambemSeguram() {
		$p = CatalogoDAC::Planejar(2026, array(2026 => 5715, 2027 => 5911), array(2026 => 437, 2027 => 100));
		$this->assertNull($p['novo']);
	}

	public function testSoDisciplinasNaoContaComoCatalogo() {
		// 2028 tem disciplinas na DAC, mas nenhum curriculo sugerido
		$p = CatalogoDAC::Planejar(2027, array(2027 => 5911, 2028 => 0), array(2027 => 439));
		$this->assertNull($p['novo']);
	}

	public function testPulaParaOMaiorCatalogoNovo() {
		$p = CatalogoDAC::Planejar(2025, array(2025 => 5767, 2026 => 5715, 2027 => 5911), array(2025 => 441, 2026 => 437, 2027 => 439));
		$this->assertSame(array(2025, 2027), $p['importar']);
		$this->assertSame(2027, $p['novo']);
	}

	public function testCatalogoAtualSemDadosNaDACSeguraONovo() {
		// Sem o atual, qualquer pedaco do novo passaria pelo limiar
		$p = CatalogoDAC::Planejar(2027, array(2028 => 3), array(2028 => 1));
		$this->assertNull($p['novo']);
		$this->assertSame(array(2027), $p['importar']);
	}

	public function testEncolheu() {
		$this->assertTrue(CatalogoDAC::Encolheu(3, 0), 'view vazia');
		$this->assertTrue(CatalogoDAC::Encolheu(1000, 499));
		$this->assertFalse(CatalogoDAC::Encolheu(1000, 500));
		$this->assertFalse(CatalogoDAC::Encolheu(3, 1), 'numeros pequenos variam muito');
		$this->assertFalse(CatalogoDAC::Encolheu(0, 0), 'catalogo novo, ainda sem nada no GDE');
	}
}
