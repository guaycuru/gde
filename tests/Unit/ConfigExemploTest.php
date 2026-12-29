<?php

namespace GDE\Tests\Unit;

use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

/**
 * As configuracoes de exemplo precisam definir tudo que o codigo usa sem checar,
 * senao a instalacao documentada morre com "Undefined constant". So le os
 * arquivos: carregar definiria as constantes no processo do PHPUnit.
 */
class ConfigExemploTest extends TestCase {

	private static function fontes() {
		$raiz = __DIR__.'/../../';
		// Os config*.inc.php ficam de fora: os que nao sao exemplo tem credenciais
		$arquivos = array($raiz.'common/common.inc.php', $raiz.'common/doctrine.inc.php', $raiz.'common/doctrine_dac.inc.php', $raiz.'common/exceptions.inc.php');
		foreach(array('ajax', 'views', 'classes/GDE', 'classes/DAC') as $pasta)
			$arquivos = array_merge($arquivos, glob($raiz.$pasta.'/*.php'));
		return implode("\n", array_map('file_get_contents', $arquivos));
	}

	public static function exemplos() {
		return array(array('config-sample.inc.php'), array('config-docker.inc.php'));
	}

	#[DataProvider('exemplos')]
	public function testDefineTudoQueOCodigoUsaSemChecar($arquivo) {
		$fontes = '';
		foreach(token_get_all(self::fontes()) as $token)
			if(!is_array($token) || !in_array($token[0], array(T_COMMENT, T_DOC_COMMENT)))
				$fontes .= (is_array($token)) ? $token[1] : $token;
		preg_match_all('/\bCONFIG_[A-Z_]+\b/', $fontes, $usadas);
		preg_match_all('/defined\([\'"](CONFIG_[A-Z_]+)[\'"]\)/', $fontes, $checadas);
		preg_match_all('/^define\(\'(CONFIG_[A-Z_]+)\'/m', file_get_contents(__DIR__.'/../../common/'.$arquivo), $definidas);

		$faltam = array_diff(array_unique($usadas[0]), $checadas[1], $definidas[1]);
		$this->assertSame(array(), array_values($faltam));
		$this->assertContains('CONFIG_DAC_DB_DRIVER', $definidas[1]);
	}
}
