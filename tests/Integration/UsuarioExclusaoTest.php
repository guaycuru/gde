<?php

namespace GDE\Tests\Integration;

use GDE\Acontecimento;
use GDE\AvaliacaoPergunta;
use GDE\AvaliacaoResposta;
use GDE\Base;
use GDE\ColaboracaoProfessor;
use GDE\Disciplina;
use GDE\Evento;
use GDE\Mensagen;
use GDE\Nota;
use GDE\Oferecimento;
use GDE\Periodo;
use GDE\Planejado;
use GDE\Professor;
use GDE\Usuario;
use GDE\UsuarioAmigo;

/**
 * Exclusao de conta. Varias tabelas apontam para gde_usuarios sem cascade, e
 * bastava uma nota, um status no mural ou uma avaliacao para o DELETE bater na
 * chave estrangeira: a conta continuava ativa e a tela dizia que tinha sido
 * excluida.
 */
class UsuarioExclusaoTest extends IntegrationTestCase {

	/** @var Usuario */
	private $Ana;
	/** @var Usuario */
	private $Bruno;

	private function usuario($login) {
		$U = new Usuario();
		$U->setLogin($login);
		$U->setNome(ucfirst($login));
		$U->setSobrenome('Silva');
		$U->Save(false);
		return $U;
	}

	private function amizade(Usuario $De, Usuario $Para) {
		$UA = new UsuarioAmigo();
		$UA->setUsuario($De);
		$UA->setAmigo($Para);
		$UA->setAtivo(true);
		$UA->Save(false);
	}

	private function acontecimento($tipo, Usuario $Origem, ?Usuario $Destino = null, ?Acontecimento $Original = null) {
		$A = new Acontecimento();
		$A->setTipo($tipo);
		$A->setOrigem($Origem);
		if($Destino !== null)
			$A->setDestino($Destino);
		if($Original !== null)
			$A->setOriginal($Original);
		$A->setTexto('texto');
		$A->setData(new \DateTime());
		$A->Save(false);
		return $A;
	}

	private function seed() {
		$this->Ana = $this->usuario('ana');
		$this->Bruno = $this->usuario('bruno');
		$this->amizade($this->Ana, $this->Bruno);
		$this->amizade($this->Bruno, $this->Ana);
		Base::_EM_Flush();
	}

	private function contar($classe, $onde = '1 = 1') {
		return intval(Base::_EM()->createQuery('SELECT COUNT(X) FROM GDE\\'.$classe.' X WHERE '.$onde)->getSingleScalarResult());
	}

	private function excluirAna() {
		$id = $this->Ana->getID();
		Base::_EM()->clear();
		$ok = Usuario::Load($id)->Delete(true);
		Base::_EM()->clear();
		return $ok && (Usuario::Load($id)->getID() === null);
	}

	public function testExcluiQuemSoTemAmigos() {
		$this->seed();

		$this->assertTrue($this->excluirAna());
		$this->assertSame(0, $this->contar('UsuarioAmigo'));
		$this->assertSame(1, $this->contar('Usuario'));
	}

	public function testExcluiNotasEMensagens() {
		$this->seed();
		foreach(array($this->Ana, $this->Bruno) as $U) {
			$N = new Nota();
			$N->setUsuario($U);
			$N->setSigla('P1');
			$N->setNota(7);
			$N->Save(false);
		}
		foreach(array(array($this->Ana, $this->Bruno), array($this->Bruno, $this->Ana), array($this->Bruno, $this->Bruno)) as $par) {
			$M = new Mensagen();
			$M->setOrigem($par[0]);
			$M->setDestino($par[1]);
			$M->setTexto('oi');
			$M->setData(new \DateTime());
			$M->Save(false);
		}
		Base::_EM_Flush();

		$this->assertTrue($this->excluirAna());
		$this->assertSame(1, $this->contar('Nota'), 'a nota do Bruno fica');
		$this->assertSame(1, $this->contar('Mensagen'), 'so fica a mensagem que nao envolve a Ana');
	}

	/** As respostas caem junto com o original, mesmo escritas por outra pessoa */
	public function testExcluiMuralComRespostas() {
		$this->seed();
		$status = Acontecimento::TIPO_USUARIO_STATUS;
		$mensagem = Acontecimento::TIPO_USUARIO_MENSAGEM;

		$DaAna = $this->acontecimento($status, $this->Ana);
		$Resposta = $this->acontecimento($mensagem, $this->Bruno, null, $DaAna);
		$this->acontecimento($mensagem, $this->Bruno, null, $Resposta);
		$this->acontecimento($mensagem, $this->Ana, null, $DaAna);
		$this->acontecimento($mensagem, $this->Bruno, $this->Ana);

		$DoBruno = $this->acontecimento($status, $this->Bruno);
		$this->acontecimento($mensagem, $this->Ana, null, $DoBruno);
		$this->acontecimento($mensagem, $this->Bruno, null, $DoBruno);
		Base::_EM_Flush();
		$id = $DoBruno->getID();

		$this->assertTrue($this->excluirAna());
		$this->assertSame(2, $this->contar('Acontecimento'), 'sobram o status do Bruno e a resposta dele');
		$this->assertSame(1, $this->contar('Acontecimento', 'X.original = '.$id));
	}

	/** Avaliacoes e colaboracoes continuam valendo, sem o autor */
	public function testMantemAvaliacoesEColaboracoesSemAutor() {
		$this->seed();
		$P = new Professor();
		$P->setNome('Fulano de Tal');
		$P->Save(false);
		$Pergunta = new AvaliacaoPergunta();
		$Pergunta->setPergunta('Como foi?');
		$Pergunta->setTipo('p');
		$Pergunta->Save(false);
		$R = new AvaliacaoResposta();
		$R->setPergunta($Pergunta);
		$R->setUsuario($this->Ana);
		$R->setProfessor($P);
		$R->setResposta(4);
		$R->setData(new \DateTime());
		$R->Save(false);
		$C = new ColaboracaoProfessor();
		$C->setProfessor($P);
		$C->setUsuario($this->Ana);
		$C->setCampo('sala');
		$C->setValor('IC-01');
		$C->setStatus(ColaboracaoProfessor::STATUS_PENDENTE);
		$C->setData(new \DateTime());
		$C->Save(false);
		Base::_EM_Flush();

		$this->assertTrue($this->excluirAna());
		$this->assertSame(1, $this->contar('AvaliacaoResposta', 'X.usuario IS NULL'));
		$this->assertSame(1, $this->contar('ColaboracaoProfessor', 'X.usuario IS NULL'));
	}

	/** O que ja tinha cascade continua caindo junto */
	public function testExcluiEventosEPlanejados() {
		$this->seed();
		$Per = new Periodo();
		$Per->setId_Periodo(20261);
		$Per->setNome('1o semestre de 2026');
		$Per->Save(false);
		$D = new Disciplina();
		$D->setSigla('MC102');
		$D->setNivel('G');
		$D->setNome('Algoritmos');
		$D->setCreditos(6);
		$D->Save(false);
		$O = new Oferecimento();
		$O->setDisciplina($D);
		$O->setPeriodo($Per);
		$O->setTurma('A');
		$O->Save(false);
		$E = new Evento();
		$E->setUsuario($this->Ana);
		$E->setNome('Prova');
		$E->setTipo(Evento::TIPO_PROVA);
		$E->setData_Inicio(new \DateTime());
		$E->Save(false);
		$Pl = new Planejado();
		$Pl->setUsuario($this->Ana);
		$Pl->setPeriodo($Per);
		$Pl->setPeriodo_Atual($Per);
		$Pl->addOferecimentos($O);
		Base::_EM()->persist($Pl);
		Base::_EM_Flush();

		$this->assertTrue($this->excluirAna());
		$this->assertSame(0, $this->contar('Evento'));
		$this->assertSame(0, $this->contar('Planejado'));
		$this->assertSame(1, $this->contar('Oferecimento'));
	}
}
