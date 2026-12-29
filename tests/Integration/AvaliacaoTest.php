<?php

namespace GDE\Tests\Integration;

use GDE\Aluno;
use GDE\AvaliacaoPergunta;
use GDE\AvaliacaoRanking;
use GDE\AvaliacaoResposta;
use GDE\Base;
use GDE\Disciplina;
use GDE\Professor;
use GDE\Usuario;

class AvaliacaoTest extends IntegrationTestCase {

	private $Disciplina;

	private function salvar($classe, array $campos) {
		$Objeto = new $classe();
		foreach($campos as $campo => $valor)
			$Objeto->{'set'.$campo}($valor);
		$Objeto->Save(true);
		return $Objeto;
	}

	private function pergunta($tipo) {
		return $this->salvar(AvaliacaoPergunta::class, array('Pergunta' => 'Pergunta '.$tipo, 'Tipo' => $tipo));
	}

	protected function setUp(): void {
		parent::setUp();
		$this->Disciplina = $this->salvar(Disciplina::class, array('Sigla' => 'MC102', 'Nivel' => 'G', 'Nome' => 'Algoritmos', 'Creditos' => 6));
	}

	/** Mostrava a nota de um professor qualquer como se fosse a da disciplina */
	public function testMediaDaDisciplinaJuntaTodosOsProfessores() {
		$P = $this->pergunta(AvaliacaoPergunta::TIPO_OFERECIMENTO);
		foreach(array(array('Ana', 1.5, 10), array('Beto', 4.5, 20)) as list($nome, $nota, $votos))
			$this->salvar(AvaliacaoRanking::class, array(
				'Pergunta' => $P, 'Professor' => $this->salvar(Professor::class, array('Nome' => $nome)),
				'Disciplina' => $this->Disciplina, 'Ranking' => 1, 'Nota' => $nota, 'Votos' => $votos
			));

		$Media = $P->getMedia(null, $this->Disciplina->getID());
		$this->assertSame(30, $Media['v']);
		$this->assertEqualsWithDelta(3.5, $Media['w'], 0.001);

		$Outra = $this->salvar(Disciplina::class, array('Sigla' => 'MC202', 'Nivel' => 'G', 'Nome' => 'Estruturas', 'Creditos' => 6));
		$this->assertSame(0, $P->getMedia(null, $Outra->getID())['v']);
	}

	public function testVotoContaComAsRespostasJaCarregadasOuNao() {
		$P = $this->pergunta(AvaliacaoPergunta::TIPO_PROFESSOR);
		$Ana = $this->salvar(Professor::class, array('Nome' => 'Ana'));
		$Beto = $this->salvar(Professor::class, array('Nome' => 'Beto'));
		$Aluno = $this->salvar(Aluno::class, array('RA' => 111111, 'Nome' => 'Eu'));
		$Eu = $this->salvar(Usuario::class, array('Login' => 'eu', 'Aluno' => $Aluno));
		$this->salvar(AvaliacaoResposta::class, array('Pergunta' => $P, 'Usuario' => $Eu, 'Professor' => $Ana, 'Resposta' => 4, 'Data' => new \DateTime()));
		$ids = array($P->getID(), $Ana->getID(), $Beto->getID(), $Eu->getID());

		foreach(array(false, true) as $carregadas) {
			Base::_EM()->clear();
			$P = AvaliacaoPergunta::Load($ids[0]);
			$Eu = Usuario::Load($ids[3]);
			if($carregadas)
				$Eu->getAvaliacao_Respostas()->toArray();
			$this->assertEquals(4, $P->Meu_Voto($Eu, Professor::Load($ids[1])));
			$this->assertSame(AvaliacaoPergunta::ERRO_JA_VOTOU, $P->Pode_Votar($Eu, Professor::Load($ids[1]), null, true));
			$this->assertTrue($P->Pode_Votar($Eu, Professor::Load($ids[2]), null, true));
			$this->assertSame(AvaliacaoPergunta::ERRO_NAO_CURSOU, $P->Pode_Votar($Eu, Professor::Load($ids[2])));
		}
	}
}
