<?php

namespace GDE;

use Doctrine\DBAL\Driver;
use Doctrine\DBAL\Driver\Connection as DriverConnection;
use Doctrine\DBAL\Driver\Middleware;
use Doctrine\DBAL\Driver\Middleware\AbstractConnectionMiddleware;
use Doctrine\DBAL\Driver\Middleware\AbstractDriverMiddleware;

/**
 * VersaoRealMiddleware
 *
 * Faz o DBAL descobrir a versao do servidor perguntando "SELECT VERSION()" em
 * vez de ler o handshake do protocolo.
 *
 * O banco de producao fica atras de um proxy que anuncia "5.5.30" no
 * handshake, enquanto o servidor de verdade e um MariaDB 10.11. Com a versao
 * errada o DBAL escolhe o MySQLPlatform generico e deixa de aplicar a
 * normalizacao do COLUMN_DEFAULT que o MariaDB 10.2+ exige - o
 * information_schema devolve o default como expressao citada ('NULL' em vez de
 * NULL, '\'1\'' em vez de 1), e o comparador de schema acusa 17 diferencas
 * inexistentes que nunca somem, por mais que se apliquem.
 *
 * O middleware nao "forca" MariaDB: ele so deixa de confiar num canal que
 * mente. Onde o handshake e honesto (MySQL local, MariaDB direto do
 * docker-compose e da CI) o valor devolvido e o mesmo de antes e nada muda.
 *
 * Nao dispara conexao por conta propria: se a platform for informada
 * explicitamente nos parametros - como no build da imagem, que roda sem banco
 * - o DBAL nunca chega a pedir a versao.
 */
final class VersaoRealMiddleware implements Middleware {

	public function wrap(Driver $driver): Driver {
		return new class($driver) extends AbstractDriverMiddleware {
			public function connect(array $params): DriverConnection {
				return new class(parent::connect($params)) extends AbstractConnectionMiddleware {
					public function getServerVersion(): string {
						$versao = $this->query('SELECT VERSION()')->fetchOne();
						// Cai no handshake se a consulta nao devolver algo util
						return is_string($versao) ? $versao : parent::getServerVersion();
					}
				};
			}
		};
	}
}
