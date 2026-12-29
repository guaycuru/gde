<?php

namespace GDE\Tests\Unit;

use GDE\Evento;
use GDE\Usuario;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

class EventoTest extends TestCase {

	private function usuario($id) {
		$U = new Usuario();
		$U->setId_Usuario($id);
		return $U;
	}

	private function evento($id, ?Usuario $Dono = null) {
		$E = new Evento();
		$E->setId_Evento($id);
		$E->setTipo(Evento::TIPO_PROVA);
		if($Dono !== null)
			$E->setUsuario($Dono);
		return $E;
	}

	public function testDonoPodeVer() {
		$this->assertTrue($this->evento(10, $this->usuario(1))->Pode_Ver($this->usuario(1)));
	}

	// ajax/form_evento.php mostrava o evento de qualquer um so pelo id
	public function testOutroUsuarioNaoPodeVer() {
		$this->assertFalse($this->evento(10, $this->usuario(1))->Pode_Ver($this->usuario(2)));
	}

	public function testEventoGlobalEEventoNovoSaoVisiveis() {
		$this->assertTrue($this->evento(10)->Pode_Ver($this->usuario(2)), 'feriados nao tem usuario');
		$this->assertTrue((new Evento())->Pode_Ver($this->usuario(2)), 'formulario de evento novo');
	}

	// O formato que o gde.calendario.js manda (sem segundos) virava NULL no banco
	public function testIntervaloAceitaOFormatoDoCalendario() {
		list($Inicio, $Fim) = Evento::Intervalo('2026-12-23 14:00', '2026-12-23 16:00');
		$this->assertSame('2026-12-23 14:00:00', $Inicio->format('Y-m-d H:i:s'));
		$this->assertSame('2026-12-23 16:00:00', $Fim->format('Y-m-d H:i:s'));

		$E = new Evento();
		$E->setData_Fim($Fim);
		$this->assertSame('2026-12-23 16:00', $E->getData_Fim('Y-m-d H:i'));
	}

	public static function semFimProvider() {
		return array('vazio' => array(''), 'nao enviado' => array(null));
	}

	#[DataProvider('semFimProvider')]
	public function testIntervaloSemFimUsaOInicio($fim) {
		list($Inicio, $Fim) = Evento::Intervalo('2026-12-23 00:00', $fim);
		$this->assertEquals($Inicio, $Fim);
		$this->assertNotSame($Inicio, $Fim);
	}

	public static function invalidosProvider() {
		return array(
			'inicio ausente' => array(null, '2026-12-23 16:00'),
			'inicio invalido' => array('23/12/2026', '2026-12-23 16:00'),
			'fim invalido' => array('2026-12-23 14:00', 'amanha'),
			'inicio que nao existe' => array('2026-02-30 09:00', ''),
			'fim que nao existe' => array('2026-02-28 09:00', '2026-02-30 09:00'),
			'arrays' => array(array('x'), array('y')),
			'fim array' => array('2026-12-23 14:00', array('y')),
		);
	}

	#[DataProvider('invalidosProvider')]
	public function testIntervaloInvalido($inicio, $fim) {
		$this->assertFalse(Evento::Intervalo($inicio, $fim));
	}
}
