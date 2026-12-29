<?php

namespace GDE\Tests\Unit;

use GDE\Usuario;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

/**
 * Senhas nao podem aparecer nos stack traces gravados em errors/: um
 * "Network is unreachable" no login de 2026-11 gravou a senha do usuario em
 * texto puro, porque o trace inclui os argumentos de cada chamada.
 */
class UsuarioSenhaSensivelTest extends TestCase {

	public static function parametrosDeSenha(): array {
		return array(
			array('setSenha', 'senha'),
			array('Codificar_Senha', 'senha'),
			array('Verificar_Senha_Antiga', 'senha'),
			array('Verificar_Senha_Antiga', 'hash'),
			array('Verificar_Senha', 'senha'),
			array('Verificar_Login', 'senha'),
		);
	}

	#[DataProvider('parametrosDeSenha')]
	public function testParametroDeSenhaEMarcadoComoSensivel(string $metodo, string $parametro) {
		$Metodo = new \ReflectionMethod(Usuario::class, $metodo);
		foreach($Metodo->getParameters() as $Parametro) {
			if($Parametro->getName() !== $parametro)
				continue;
			$this->assertCount(1, $Parametro->getAttributes(\SensitiveParameter::class), "$metodo(\$$parametro)");
			return;
		}
		$this->fail("$metodo nao tem o parametro \$$parametro");
	}
}
