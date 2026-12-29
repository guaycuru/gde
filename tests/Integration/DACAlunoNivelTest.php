<?php

namespace GDE\Tests\Integration;

use GDE\Base;
use GDE\Curso;

/**
 * A sincronizacao preenchia curso, modalidade e catalogo, mas nunca o nivel. Sem
 * ele o horario de quem e da pos cai em graduacao e aparece vazio.
 */
class DACAlunoNivelTest extends IntegrationTestCase {

	private function curso($numero, $nivel) {
		$C = new Curso();
		$C->setNumero($numero);
		$C->setNivel($nivel);
		$C->setNome('Curso '.$numero);
		$C->Save(false);
	}

	public function testGravaONivelDaGraduacaoEDaPos() {
		$this->curso(42, 'G');
		$this->curso(53, 'M');
		Base::_EM_Flush();

		$dirty = false;
		$Grad = \DAC\Aluno::Novo(111111, 'Fulano', 'G', 42, 'AA', 2024)->Dado_GDE(true, null, $dirty);
		$this->assertTrue($dirty);
		$this->assertSame('G', $Grad->getNivel(false));
		$this->assertNull($Grad->getNivel_Pos(false));

		$Pos = \DAC\Aluno::Novo(222222, 'Beltrano', 'M', 53, null, 2024)->Dado_GDE();
		$this->assertSame('M', $Pos->getNivel_Pos(false));
		$this->assertNull($Pos->getNivel(false));
	}

	public function testMarcaComoAlteradoSoQuandoONivelMuda() {
		$this->curso(53, 'M');
		$this->curso(53, 'D');
		Base::_EM_Flush();
		\DAC\Aluno::Novo(333333, 'Sicrano', 'M', 53, null, 2024)->Dado_GDE()->Save(true);

		$dirty = false;
		\DAC\Aluno::Novo(333333, 'Sicrano', 'M', 53, null, 2024)->Dado_GDE(true, null, $dirty);
		$this->assertFalse($dirty);

		$Aluno = \DAC\Aluno::Novo(333333, 'Sicrano', 'D', 53, null, 2024)->Dado_GDE(true, null, $dirty);
		$this->assertTrue($dirty);
		$this->assertSame('D', $Aluno->getNivel_Pos(false));
	}
}
