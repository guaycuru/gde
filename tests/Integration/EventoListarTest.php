<?php

namespace GDE\Tests\Integration;

use GDE\Base;
use GDE\Evento;
use GDE\Usuario;

class EventoListarTest extends IntegrationTestCase {

	private function evento(?Usuario $U, $nome, $inicio, $fim) {
		$E = new Evento();
		if($U !== null)
			$E->setUsuario($U);
		$E->setNome($nome);
		$E->setTipo(Evento::TIPO_PROVA);
		$E->setData_Inicio(new \DateTime($inicio));
		if($fim !== null)
			$E->setData_Fim(new \DateTime($fim));
		$E->Save(false);
	}

	/**
	 * Arrastar um evento gravava data_fim NULL, e ele sumia do calendario. Os que
	 * ja estao assim no banco precisam voltar a aparecer.
	 */
	public function testEventoSemDataDeFimAparece() {
		$U = new Usuario();
		$U->setLogin('ana');
		$U->setNome('Ana');
		$U->Save(false);
		$this->evento($U, 'com fim', '2026-12-10 14:00', '2026-12-10 16:00');
		$this->evento($U, 'sem fim', '2026-12-11 14:00', null);
		$this->evento($U, 'sem fim, antes', '2026-11-11 14:00', null);
		$this->evento(null, 'global', '2026-12-25 00:00', '2026-12-25 00:00');
		Base::_EM_Flush();

		$nomes = array_map(function($E) {
			return $E->getNome(false);
		}, Evento::Listar_Por_Usuario_Datas($U, new \DateTime('2026-12-01'), new \DateTime('2026-12-31')));
		sort($nomes);

		$this->assertSame(array('com fim', 'global', 'sem fim'), $nomes);
	}
}
