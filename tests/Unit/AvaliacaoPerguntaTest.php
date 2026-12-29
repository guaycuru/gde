<?php

namespace GDE\Tests\Unit;

use GDE\AvaliacaoPergunta;
use GDE\Disciplina;
use GDE\Professor;
use PHPUnit\Framework\TestCase;

class AvaliacaoPerguntaTest extends TestCase {

	private function com_id($classe, $campo, $id) {
		$Objeto = new $classe();
		(new \ReflectionProperty($classe, $campo))->setValue($Objeto, $id);
		return $Objeto;
	}

	private function pergunta($tipo) {
		$P = new AvaliacaoPergunta();
		$P->setTipo($tipo);
		return $P;
	}

	/** A media do professor junta todos os votos dele: um voto por disciplina contaria varias vezes */
	public function testCadaTipoSoAceitaOQueEleAvalia() {
		$Professor = $this->com_id(Professor::class, 'id_professor', 1);
		$Disciplina = $this->com_id(Disciplina::class, 'id_disciplina', 2);

		$P = $this->pergunta(AvaliacaoPergunta::TIPO_PROFESSOR);
		$this->assertTrue($P->Aceita($Professor, null));
		$this->assertFalse($P->Aceita($Professor, $Disciplina));
		$this->assertFalse($P->Aceita(null, null));

		$P = $this->pergunta(AvaliacaoPergunta::TIPO_OFERECIMENTO);
		$this->assertTrue($P->Aceita($Professor, $Disciplina));
		$this->assertFalse($P->Aceita($Professor, null));
		$this->assertFalse($P->Aceita(null, $Disciplina));

		$P = $this->pergunta(AvaliacaoPergunta::TIPO_DISCIPLINA);
		$this->assertTrue($P->Aceita(null, $Disciplina));
		$this->assertFalse($P->Aceita($Professor, $Disciplina));
	}

	public function testNaoAceitaRegistroQueNaoExiste() {
		// Load() de um id inexistente devolve um objeto vazio
		$this->assertFalse($this->pergunta(AvaliacaoPergunta::TIPO_PROFESSOR)->Aceita(new Professor(), null));
	}
}
