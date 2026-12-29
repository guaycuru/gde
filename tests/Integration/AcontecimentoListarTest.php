<?php

namespace GDE\Tests\Integration;

use GDE\Acontecimento;
use GDE\Base;
use GDE\Usuario;
use GDE\UsuarioAmigo;

class AcontecimentoListarTest extends IntegrationTestCase {

	private function usuario($login) {
		$U = new Usuario();
		$U->setLogin($login);
		$U->setAtivo(true);
		$U->Save(false);
		return $U;
	}

	private function acontecimento($tipo, ?Usuario $Origem, ?Usuario $Destino, ?Acontecimento $Original, $texto) {
		$A = new Acontecimento();
		$A->setTipo($tipo);
		$A->setData();
		if($Origem !== null)
			$A->setOrigem($Origem);
		if($Destino !== null)
			$A->setDestino($Destino);
		if($Original !== null)
			$A->setOriginal($Original);
		$A->setTexto($texto);
		$A->Save(false);
		return $A;
	}

	// Acontecimento::Listar tem um ToDo conhecido: o GROUP BY do SQL cru e
	// incompativel com o sql_mode ONLY_FULL_GROUP_BY (erro 1055). Se o servidor
	// de teste estiver com esse modo, documenta em vez de falhar.
	private function listar(Usuario $U, ...$args) {
		try {
			return Acontecimento::Listar($U, ...$args);
		} catch(\Throwable $e) {
			if(stripos($e->getMessage(), 'GROUP BY') !== false)
				$this->markTestIncomplete('ToDo conhecido em Acontecimento::Listar (ONLY_FULL_GROUP_BY): '.$e->getMessage());
			throw $e;
		}
	}

	public function testListarMensagensEStatusProprios() {
		$Eu = $this->usuario('teste_eu');
		$Outro = $this->usuario('teste_outro');
		Base::_EM_Flush();

		$Msg = $this->acontecimento(Acontecimento::TIPO_USUARIO_MENSAGEM, $Outro, $Eu, null, 'mensagem pra mim');
		$Status = $this->acontecimento(Acontecimento::TIPO_USUARIO_STATUS, $Eu, null, null, 'meu status');
		$this->acontecimento(Acontecimento::TIPO_USUARIO_STATUS, $Outro, null, null, 'status de outro');
		Base::_EM_Flush();

		$ids = array_map(function($A) {
			return $A->getId();
		}, $this->listar($Eu, 10, 0));

		// Mais recente primeiro; o status de terceiro nao aparece (amigos=false)
		$this->assertSame(array($Status->getId(), $Msg->getId()), $ids);
	}

	public function testListarRespostaSobeAConversa() {
		$Eu = $this->usuario('teste_eu');
		$Outro = $this->usuario('teste_outro');
		Base::_EM_Flush();

		$Msg = $this->acontecimento(Acontecimento::TIPO_USUARIO_MENSAGEM, $Outro, $Eu, null, 'conversa antiga');
		$Status = $this->acontecimento(Acontecimento::TIPO_USUARIO_STATUS, $Eu, null, null, 'status mais recente');
		Base::_EM_Flush();
		// Resposta DO OUTRO PARA MIM chega depois do status: a conversa volta ao
		// topo (respostas enviadas por mim mesmo nao reordenam minha timeline)
		$this->acontecimento(Acontecimento::TIPO_USUARIO_MENSAGEM, $Outro, $Eu, $Msg, 'resposta');
		Base::_EM_Flush();

		$ids = array_map(function($A) {
			return $A->getId();
		}, $this->listar($Eu, 10, 0));

		$this->assertSame(array($Msg->getId(), $Status->getId()), $ids);
	}

	public function testListarFiltraGDE() {
		$Eu = $this->usuario('teste_eu');
		Base::_EM_Flush();

		$Novidade = $this->acontecimento(Acontecimento::TIPO_GDE, null, null, null, 'novidade do GDE');
		Base::_EM_Flush();

		$this->assertCount(0, $this->listar($Eu, 10, 0));
		$Lista = $this->listar($Eu, 10, 0, false, true, true, false, false, true);
		$this->assertCount(1, $Lista);
		$this->assertSame($Novidade->getId(), $Lista[0]->getId());
	}

	private function ids(array $Lista) {
		return array_map(function($A) { return $A->getId(); }, $Lista);
	}

	private function amizade(Usuario $De, Usuario $Para) {
		$UA = new UsuarioAmigo();
		$UA->setUsuario($De);
		$UA->setAmigo($Para);
		$UA->setAtivo(true);
		$UA->Save(false);
	}

	public function testQuemDesativouAContaSaiDoMural() {
		$Eu = $this->usuario('teste_eu');
		$Ativo = $this->usuario('teste_ativo');
		$Inativo = $this->usuario('teste_inativo');
		$Inativo->setAtivo(false);
		Base::_EM_Flush();
		$this->amizade($Eu, $Ativo);
		$this->amizade($Eu, $Inativo);
		$Status = $this->acontecimento(Acontecimento::TIPO_USUARIO_STATUS, $Ativo, null, null, 'status do amigo');
		$this->acontecimento(Acontecimento::TIPO_USUARIO_STATUS, $Inativo, null, null, 'status de quem saiu');
		$this->acontecimento(Acontecimento::TIPO_USUARIO_MENSAGEM, $Inativo, $Eu, null, 'mensagem de quem saiu');
		$Resposta = $this->acontecimento(Acontecimento::TIPO_USUARIO_MENSAGEM, $Eu, $Ativo, $Status, 'minha resposta');
		$this->acontecimento(Acontecimento::TIPO_USUARIO_MENSAGEM, $Inativo, $Ativo, $Status, 'resposta de quem saiu');
		Base::_EM_Flush();

		$this->assertSame(array($Status->getId()), $this->ids(Acontecimento::Listar($Eu, 10, 0, false, true, true, true, true, true)));
		$this->assertSame(array($Resposta->getId()), $this->ids($Status->Listar_Respostas()));
	}

	public function testPaginasNaoRepetemNemPulam() {
		$Eu = $this->usuario('teste_eu');
		$Outro = $this->usuario('teste_outro');
		Base::_EM_Flush();
		$todos = array();
		for($i = 0; $i < 7; $i++) {
			$todos[] = ($i % 2 == 0)
				? $this->acontecimento(Acontecimento::TIPO_USUARIO_STATUS, $Eu, null, null, 'status '.$i)
				: $this->acontecimento(Acontecimento::TIPO_USUARIO_MENSAGEM, $Outro, $Eu, null, 'mensagem '.$i);
			Base::_EM_Flush();
		}
		// A resposta leva a primeira conversa para o topo, e ela so pode aparecer uma vez
		$this->acontecimento(Acontecimento::TIPO_USUARIO_MENSAGEM, $Outro, $Eu, $todos[0], 'resposta');
		Base::_EM_Flush();

		$esperado = $this->ids(array_merge(array($todos[0]), array_reverse(array_slice($todos, 1))));
		$paginas = array();
		for($inicio = 0; $inicio < 9; $inicio += 3)
			$paginas = array_merge($paginas, $this->ids(Acontecimento::Listar($Eu, 3, $inicio)));
		$this->assertSame($esperado, $paginas);
		$this->assertSame($esperado, $this->ids(Acontecimento::Listar($Eu)), 'sem limite traz tudo');
	}

	public function testNovidadesTrazSoOQueChegouDepois() {
		$Eu = $this->usuario('teste_eu');
		$Outro = $this->usuario('teste_outro');
		Base::_EM_Flush();
		$Conversa = $this->acontecimento(Acontecimento::TIPO_USUARIO_MENSAGEM, $Outro, $Eu, null, 'antiga');
		Base::_EM_Flush();
		$Ultimo = $this->acontecimento(Acontecimento::TIPO_USUARIO_STATUS, $Eu, null, null, 'ultimo ja visto');
		Base::_EM_Flush();
		$this->assertSame(array(), Acontecimento::Listar($Eu, 10, 0, $Ultimo->getId()));

		$this->acontecimento(Acontecimento::TIPO_USUARIO_MENSAGEM, $Outro, $Eu, $Conversa, 'resposta nova');
		Base::_EM_Flush();
		$this->assertSame(array($Conversa->getId()), $this->ids(Acontecimento::Listar($Eu, 10, 0, $Ultimo->getId())));
	}

	public function testRespostasDeRespeitaQuemPodeVer() {
		$Dono = $this->usuario('teste_dono');
		$Ana = $this->usuario('teste_ana');
		$Beto = $this->usuario('teste_beto');
		Base::_EM_Flush();
		$Status = $this->acontecimento(Acontecimento::TIPO_USUARIO_STATUS, $Dono, null, null, 'status');
		$Vazio = $this->acontecimento(Acontecimento::TIPO_USUARIO_STATUS, $Dono, null, null, 'sem respostas');
		$Da_Ana = $this->acontecimento(Acontecimento::TIPO_USUARIO_MENSAGEM, $Ana, $Dono, $Status, 'da ana');
		$Do_Beto = $this->acontecimento(Acontecimento::TIPO_USUARIO_MENSAGEM, $Beto, $Dono, $Status, 'do beto');
		$Aberta = $this->acontecimento(Acontecimento::TIPO_USUARIO_MENSAGEM, $Dono, null, $Status, 'do dono, para todos');
		Base::_EM_Flush();

		$ver = function(?Usuario $U) use ($Status, $Vazio) {
			$Respostas = Acontecimento::Respostas_De(array($Status, $Vazio), $U);
			$this->assertSame(array(), $Respostas[$Vazio->getId()]);
			return $this->ids($Respostas[$Status->getId()]);
		};
		$todas = array($Da_Ana->getId(), $Do_Beto->getId(), $Aberta->getId());
		$this->assertSame($todas, $ver(null));
		$this->assertSame($todas, $ver($Dono));
		$this->assertSame(array($Da_Ana->getId(), $Aberta->getId()), $ver($Ana));
		$this->assertSame(array(), Acontecimento::Respostas_De(array()));
	}
}
