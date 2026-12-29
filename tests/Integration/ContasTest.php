<?php

namespace GDE\Tests\Integration;

use GDE\Aluno;
use GDE\Base;
use GDE\Professor;
use GDE\Usuario;
use GDE\UsuarioAmigo;
use GDE\UsuarioToken;

/** Contas desativadas, sessoes e a ligacao da conta com o registro de docente */
class ContasTest extends IntegrationTestCase {

	private function usuario($login, $ativo = true) {
		$U = new Usuario();
		$U->setLogin($login);
		$U->setNome($login);
		$U->setSobrenome('da Silva');
		$U->setAtivo($ativo);
		$U->Save(true);
		return $U;
	}

	private function amizade(Usuario $A, Usuario $B, $ativa = true, $reciproca = true) {
		$UA = new UsuarioAmigo();
		$UA->setUsuario($A);
		$UA->setAmigo($B);
		$UA->setAtivo($ativa);
		$UA->Save(true);
		if($reciproca)
			$this->amizade($B, $A, $ativa, false);
	}

	private function logins($Usuarios) {
		$logins = array();
		foreach($Usuarios as $U)
			$logins[] = ($U instanceof UsuarioAmigo) ? $U->getAmigo()->getLogin(false) : $U->getLogin(false);
		sort($logins);
		return $logins;
	}

	public function testQuemDesativouAContaSomeParaOsOutros() {
		$Eu = $this->usuario('eu');
		$Ana = $this->usuario('ana');
		$Beto = $this->usuario('beto');
		$Saiu = $this->usuario('saiu', false);
		$Comum = $this->usuario('comum');
		$Comum_Saiu = $this->usuario('comum_saiu', false);
		foreach(array($Ana, $Beto, $Saiu) as $Amigo)
			$this->amizade($Eu, $Amigo);
		foreach(array($Ana, $Beto) as $Amigo)
			foreach(array($Comum, $Comum_Saiu) as $Outro)
				$this->amizade($Amigo, $Outro);
		$this->amizade($this->usuario('quer'), $Eu, false, false);
		$this->amizade($this->usuario('queria', false), $Eu, false, false);
		$id = $Eu->getID();
		Base::_EM()->clear();

		$Eu = Usuario::Load($id);
		$this->assertSame(array('ana', 'beto'), $this->logins($Eu->Amigos(true)));
		$this->assertSame(array('comum'), $this->logins($Eu->Amigos_Recomendacoes(2, 15)));
		$pendentes = array_map(function($UA) { return $UA->getUsuario()->getLogin(false); }, $Eu->getAmigos_Pendentes());
		$this->assertSame(array('quer'), $pendentes);
	}

	public function testCarregarAmigosNaoPerdeUmaAmizadeAindaNaoGravada() {
		$Eu = $this->usuario('eu');
		$this->amizade($Eu, $this->usuario('ana'));
		$Beto = $this->usuario('beto');
		$id = $Eu->getID();
		$id_beto = $Beto->getID();
		Base::_EM()->clear();

		$Eu = Usuario::Load($id);
		$UA = new UsuarioAmigo();
		$UA->setAmigo(Usuario::Load($id_beto));
		$UA->setAtivo(true);
		$Eu->addAmigos($UA);
		$Eu->Carregar_Amigos();
		$this->assertSame(array('ana', 'beto'), $this->logins($Eu->Amigos()));
	}

	public function testExcluirOutrosMantemASessaoAtual() {
		$Eu = $this->usuario('eu');
		$Outro = $this->usuario('outro');
		$Atual = UsuarioToken::Novo($Eu);
		$ids = array(UsuarioToken::Novo($Eu)->getID(), UsuarioToken::Novo($Outro)->getID());
		$cookie = implode(UsuarioToken::SEPARADOR, array($Atual->getID(), $Eu->getID(), $Atual->getToken(false)));

		UsuarioToken::Excluir_Outros($Eu, $cookie);
		$sobraram = array_column(Base::_EM()->createQuery('SELECT T.id_token FROM GDE\UsuarioToken T WHERE T.usuario IN (?1) ORDER BY T.id_token')
			->setParameter(1, array($Eu->getID(), $Outro->getID()))->getScalarResult(), 'id_token');
		$this->assertEquals(array($Atual->getID(), $ids[1]), $sobraram);

		UsuarioToken::Excluir_Outros($Eu);
		$this->assertEquals(0, Base::_EM()->createQuery('SELECT COUNT(T.id_token) FROM GDE\UsuarioToken T WHERE T.usuario = ?1')
			->setParameter(1, $Eu->getID())->getSingleScalarResult());
	}

	private function professor($nome, $matricula = null, $matricula_dac = null) {
		$P = new Professor();
		$P->setNome($nome);
		if($matricula !== null)
			$P->setMatricula($matricula);
		if($matricula_dac !== null)
			$P->setMatricula_Dac($matricula_dac);
		$P->Save(true);
		return $P;
	}

	public function testNomeUnicoSoServeSeForExato() {
		$this->professor('Maria Jose da Silva');
		$this->assertFalse(Professor::Nome_Unico('Jose Silva'));
		$this->assertFalse(Professor::Nome_Unico('Jose da Silva'));

		$Jose = $this->professor('Jose Silva');
		$this->assertSame($Jose, Professor::Nome_Unico(' Jose Silva '));
		$this->professor('Jose Silva');
		$this->assertFalse(Professor::Nome_Unico('Jose Silva'), 'com homonimo nao da para saber quem e');

		$this->professor('Rui Souza', 123456);
		$this->assertFalse(Professor::Nome_Unico('Rui Souza'), 'ja tem dono');
	}

	private function docente($matricula, $nome) {
		$D = new \DAC\Docente();
		foreach(array('matricula' => $matricula, 'nome' => $nome) as $campo => $valor)
			(new \ReflectionProperty(\DAC\Docente::class, $campo))->setValue($D, $valor);
		return $D;
	}

	public function testDocenteNovaNaoFicaComORegistroDeOutra() {
		$Lima = $this->professor('Ana Paula Souza Lima', null, 111);
		$Antiga = $this->professor('Carla Dias');

		$Nova = $this->docente(222, 'Ana Paula Souza   ')->Dado_GDE();
		$this->assertNull($Nova->getId());
		$this->assertSame('Ana Paula Souza', $Nova->getNome(false));
		$this->assertSame('Ana Paula Souza Lima', $Lima->getNome(false));
		$this->assertEquals(111, $Lima->getMatricula_Dac(false));

		// Registro de antes da sincronizacao, com o mesmo nome: aproveita
		$this->assertSame($Antiga, $this->docente(333, 'CARLA DIAS')->Dado_GDE());
		$this->assertEquals(333, $Antiga->getMatricula_Dac(false));
		// Homonima na mesma execucao, antes do flush: e outra pessoa
		$this->assertNotSame($Antiga, $this->docente(444, 'CARLA DIAS')->Dado_GDE());
		$this->assertEquals(333, $Antiga->getMatricula_Dac(false));
	}

	public function testAutocompletarEscapaOsCuringas() {
		$this->professor('Ana Paula Souza');
		$this->professor('Bruno 100% Lima');
		$total = 0;
		$lista = Professor::Autocompletar('ana souza', 10, $total);
		$this->assertSame(1, $total);
		$this->assertSame('Ana Paula Souza', $lista[0]['nome']);
		$this->assertNull($lista[0]['instituto']);
		$this->assertCount(1, Professor::Autocompletar('100%', 10, $total));
		$this->assertCount(0, Professor::Autocompletar('a_a', 10, $total));
	}

	public function testCarregarPorUsuarios() {
		$Eu = $this->usuario('eu');
		$Aluno = new Aluno();
		$Aluno->setRA(111111);
		$Aluno->setNome('Eu');
		$Aluno->Save(false);
		$Eu->setAluno($Aluno);
		$Eu->Save(true);
		$id = $Eu->getID();
		Base::_EM()->clear();

		Aluno::Carregar_Por_Usuarios(array());
		Aluno::Carregar_Por_Usuarios(array($id));
		$this->assertEquals(111111, Usuario::Load($id)->getAluno()->getRA(false));
	}
}
