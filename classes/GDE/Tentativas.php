<?php

namespace GDE;

/**
 * Tentativas
 *
 * Conta tentativas de login por chave (conta, conta + IP) numa janela de tempo.
 * Usa o Redis direto, porque o INCR e atomico: com varias requisicoes ao mesmo
 * tempo, um contador lido e regravado pelo PHP perderia tentativas. Sem Redis
 * (desenvolvimento, ou Redis fora do ar) nada e bloqueado.
 */
class Tentativas {
	const PREFIXO = 'gde_tentativas_';

	/** @var \Redis|null */
	private static $redis = null;

	/**
	 * @param \Redis|null $Redis Qualquer objeto com get, incr, ttl, expire e del
	 * @return void
	 */
	public static function Usar_Redis($Redis) {
		self::$redis = $Redis;
	}

	/**
	 * @param string $chave
	 * @param int $maximo
	 * @return bool Se $chave ja falhou $maximo vezes na janela atual
	 */
	public static function Bloqueado($chave, $maximo) {
		return (intval(self::Chamar('get', $chave)) >= $maximo);
	}

	/**
	 * @param string $chave
	 * @param int $janela Em segundos, contada a partir da primeira falha
	 * @return void
	 */
	public static function Falhou($chave, $janela) {
		// Pelo ttl, e nao so na primeira falha: se a conexao cair entre o incr e o
		// expire, a chave ficaria sem validade e a conta, bloqueada para sempre
		if((self::Chamar('incr', $chave) !== false) && (self::Chamar('ttl', $chave) === -1))
			self::Chamar('expire', $chave, $janela);
	}

	/**
	 * @param string $chave
	 * @return void
	 */
	public static function Limpar($chave) {
		self::Chamar('del', $chave);
	}

	private static function Chamar($comando, $chave, ...$args) {
		if(self::$redis === null)
			return false;
		try {
			return self::$redis->{$comando}(self::PREFIXO.sha1($chave), ...$args);
		} catch(\Exception $e) {
			// Redis caiu no meio da requisicao: melhor deixar entrar do que travar o login
			return false;
		}
	}
}
