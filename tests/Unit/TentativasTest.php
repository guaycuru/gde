<?php

namespace GDE\Tests\Unit;

use GDE\Tentativas;
use GDE\Usuario;
use PHPUnit\Framework\TestCase;

/** O bastante do \Redis para a classe Tentativas, em memoria */
class RedisFalso {
	public $valores = array();
	public $validades = array();
	public $fora_do_ar = false;
	public $cai_no_expire = false;

	private function checa() {
		if($this->fora_do_ar)
			throw new \RuntimeException('Redis fora do ar');
	}

	public function get($chave) {
		$this->checa();
		return $this->valores[$chave] ?? false;
	}

	public function incr($chave) {
		$this->checa();
		return $this->valores[$chave] = ($this->valores[$chave] ?? 0) + 1;
	}

	public function ttl($chave) {
		$this->checa();
		if(!isset($this->valores[$chave]))
			return -2;
		return (isset($this->validades[$chave])) ? end($this->validades[$chave]) : -1;
	}

	public function expire($chave, $segundos) {
		$this->checa();
		if($this->cai_no_expire)
			throw new \RuntimeException('Conexao perdida');
		$this->validades[$chave][] = $segundos;
		return true;
	}

	public function del($chave) {
		$this->checa();
		unset($this->valores[$chave]);
		return 1;
	}
}

class TentativasTest extends TestCase {

	/** @var RedisFalso */
	private $Redis;

	protected function setUp(): void {
		$this->Redis = new RedisFalso();
		Tentativas::Usar_Redis($this->Redis);
	}

	protected function tearDown(): void {
		Tentativas::Usar_Redis(null);
		unset($_SERVER['HTTP_X_REAL_IP']);
	}

	private function usuario($id, $senha) {
		$U = new Usuario();
		(new \ReflectionProperty(Usuario::class, 'id_usuario'))->setValue($U, $id);
		// Custo minimo: setSenha() usa o de producao, e aqui sao dezenas de conferencias
		(new \ReflectionProperty(Usuario::class, 'senha'))->setValue($U, password_hash($senha, PASSWORD_BCRYPT, array('cost' => 4)));
		return $U;
	}

	public function testBloqueiaAoChegarNoMaximo() {
		for($i = 0; $i < 3; $i++) {
			$this->assertFalse(Tentativas::Bloqueado('x', 3));
			Tentativas::Falhou('x', 900);
		}
		$this->assertTrue(Tentativas::Bloqueado('x', 3));
		$this->assertFalse(Tentativas::Bloqueado('y', 3), 'cada chave tem a sua conta');
	}

	public function testAJanelaContaAPartirDaPrimeiraFalha() {
		Tentativas::Falhou('x', 900);
		Tentativas::Falhou('x', 900);
		// Renovar a cada falha deixaria a conta bloqueada enquanto alguem insistisse
		$this->assertSame(array(array(900)), array_values($this->Redis->validades));
	}

	public function testAValidadePerdidaVoltaNaFalhaSeguinte() {
		$this->Redis->cai_no_expire = true;
		Tentativas::Falhou('x', 900);
		$this->assertSame(array(), $this->Redis->validades);

		$this->Redis->cai_no_expire = false;
		Tentativas::Falhou('x', 900);
		$this->assertSame(array(array(900)), array_values($this->Redis->validades));
	}

	public function testLimparZeraAConta() {
		Tentativas::Falhou('x', 900);
		Tentativas::Limpar('x');
		$this->assertFalse(Tentativas::Bloqueado('x', 1));
	}

	public function testSemRedisNadaEBloqueado() {
		$this->Redis->fora_do_ar = true;
		Tentativas::Falhou('x', 900);
		$this->assertFalse(Tentativas::Bloqueado('x', 1));

		Tentativas::Usar_Redis(null);
		Tentativas::Falhou('x', 900);
		$this->assertFalse(Tentativas::Bloqueado('x', 1));
	}

	public function testSenhasErradasBloqueiamAContaSoParaAqueleIP() {
		$U = $this->usuario(7, 'senha certa');
		$_SERVER['HTTP_X_REAL_IP'] = '10.0.0.1';
		for($i = 0; $i < Usuario::LOGIN_MAX_FALHAS_IP; $i++) {
			$this->assertFalse($U->Senha_Bloqueada());
			$this->assertFalse($U->Conferir_Senha('errada'));
		}
		$this->assertTrue($U->Senha_Bloqueada());

		// O dono da conta, em outro lugar, continua entrando
		$_SERVER['HTTP_X_REAL_IP'] = '10.0.0.2';
		$this->assertFalse($U->Senha_Bloqueada());
	}

	public function testMuitasFalhasDeVariosIPsBloqueiamAConta() {
		$U = $this->usuario(7, 'senha certa');
		for($i = 0; $i < Usuario::LOGIN_MAX_FALHAS; $i++) {
			$_SERVER['HTTP_X_REAL_IP'] = '10.0.1.'.$i;
			$U->Conferir_Senha('errada');
		}
		$_SERVER['HTTP_X_REAL_IP'] = '10.0.0.2';
		$this->assertTrue($U->Senha_Bloqueada());
		$this->assertFalse($this->usuario(8, 'outra')->Senha_Bloqueada());
	}

	public function testSenhaCertaZeraAsFalhas() {
		$U = $this->usuario(7, 'senha certa');
		for($i = 1; $i < Usuario::LOGIN_MAX_FALHAS_IP; $i++)
			$U->Conferir_Senha('errada');
		$this->assertTrue($U->Conferir_Senha('senha certa'));
		$this->assertSame(array(), $this->Redis->valores);
	}

	public function testSenhaQueNaoEStringContaComoFalha() {
		$this->assertFalse($this->usuario(7, 'senha certa')->Conferir_Senha(array('senha certa')));
		$this->assertCount(2, $this->Redis->valores);
	}
}
