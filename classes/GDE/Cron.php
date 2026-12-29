<?php

namespace GDE;

/**
 * Cron
 *
 * Faz um script de cron sair com status 1 quando nao termina. die('texto'), o
 * tratamento de excecoes do GDE e um erro fatal no meio do caminho podem sair com
 * status 0, e ai o Kubernetes registra sucesso.
 */
class Cron {

	private static $terminou = false;

	/**
	 * @param callable|null $ao_falhar Chamado se o script acabar sem passar por Fim()
	 * @return void
	 */
	public static function Vigiar(?callable $ao_falhar = null) {
		register_shutdown_function(function() use ($ao_falhar) {
			if(self::$terminou)
				return;
			if($ao_falhar !== null)
				$ao_falhar();
			exit(1);
		});
	}

	/**
	 * Ultima linha do script. O cron/dac_catalogo.php confere este texto.
	 *
	 * @return void
	 */
	public static function Fim() {
		self::$terminou = true;
		echo "\nFIM!\n";
	}
}
