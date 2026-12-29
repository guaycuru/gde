<?php

namespace GDE\Tests\Unit;

use Doctrine\DBAL\Driver;
use Doctrine\DBAL\Driver\ServerInfoAwareConnection;
use Doctrine\DBAL\Driver\PDO\MySQL\Driver as PDOMySQLDriver;
use Doctrine\DBAL\Driver\Result;
use Doctrine\DBAL\Platforms\MariaDb1027Platform;
use Doctrine\DBAL\Platforms\MySQLPlatform;
use GDE\VersaoRealMiddleware;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;
use ReflectionMethod;

/**
 * O banco de producao fica atras de um proxy que anuncia "5.5.30" no handshake
 * do protocolo, enquanto o servidor real e um MariaDB 10.11. Como o DBAL
 * escolhe a platform pela versao do handshake, ele cai no MySQLPlatform
 * generico e deixa de normalizar o COLUMN_DEFAULT que o MariaDB 10.2+ devolve
 * citado ('NULL' em vez de NULL) - o que gera 17 diferencas de schema que nunca
 * somem, por mais que se apliquem.
 *
 * O middleware troca a fonte da versao para SELECT VERSION(). Estes testes
 * fixam as tres pontas dessa corrente: o middleware devolve o que a consulta
 * disse, cai no handshake quando ela nao ajuda, e as strings envolvidas
 * resolvem para as platforms que motivaram a mudanca.
 */
class VersaoRealMiddlewareTest extends TestCase {

	/**
	 * Monta uma conexao ja embrulhada pelo middleware, com o SELECT VERSION()
	 * devolvendo $versao_consulta e o handshake devolvendo $versao_handshake.
	 *
	 * @param mixed $versao_consulta O que fetchOne() devolve
	 * @param string $versao_handshake O que o driver anuncia
	 * @return ServerInfoAwareConnection
	 */
	private function conexao($versao_consulta, $versao_handshake = '5.5.30') {
		$Result = $this->createStub(Result::class);
		$Result->method('fetchOne')->willReturn($versao_consulta);

		// Precisa ser ServerInfoAwareConnection e nao Connection: getServerVersion()
		// so existe naquela interface, e o AbstractConnectionMiddleware lanca
		// LogicException se a conexao embrulhada nao a implementar
		$Conexao = $this->createStub(ServerInfoAwareConnection::class);
		$Conexao->method('query')->willReturn($Result);
		$Conexao->method('getServerVersion')->willReturn($versao_handshake);

		$Driver = $this->createStub(Driver::class);
		$Driver->method('connect')->willReturn($Conexao);

		$Middleware = new VersaoRealMiddleware();
		return $Middleware->wrap($Driver)->connect(array());
	}

	public function testUsaAVersaoDoSelectVersionEmVezDoHandshake() {
		$Conexao = $this->conexao('10.11.14-MariaDB-log');
		$this->assertSame('10.11.14-MariaDB-log', $Conexao->getServerVersion());
	}

	/**
	 * A consulta pode falhar em devolver algo util (driver exotico, coluna
	 * vazia). Nesse caso o comportamento tem que ser o de antes do middleware,
	 * nunca uma exception: o handshake mentiroso ainda e melhor que derrubar a
	 * conexao.
	 */
	#[DataProvider('valoresInuteis')]
	public function testCaiNoHandshakeQuandoAConsultaNaoDevolveString($inutil) {
		$Conexao = $this->conexao($inutil, '5.5.30');
		$this->assertSame('5.5.30', $Conexao->getServerVersion());
	}

	public static function valoresInuteis() {
		return array(
			'null' => array(null),
			'false' => array(false),
			'inteiro' => array(10),
		);
	}

	/**
	 * Onde o handshake e honesto - MySQL local, MariaDB do docker-compose e da
	 * CI - o middleware devolve exatamente o mesmo valor de antes. E esta a
	 * garantia de que ligar isso nao muda nada nesses ambientes.
	 */
	public function testEInerteQuandoOsDoisCanaisConcordam() {
		$Conexao = $this->conexao('8.0.30', '8.0.30');
		$this->assertSame('8.0.30', $Conexao->getServerVersion());
	}

	/**
	 * O ganho so existe porque as duas strings resolvem para platforms
	 * diferentes. Se o DBAL mudar esse mapeamento, o middleware continua
	 * funcionando mas deixa de ter proposito - e este teste avisa.
	 */
	public function testAsDuasVersoesResolvemParaPlatformsDiferentes() {
		$Driver = new PDOMySQLDriver();
		// O metodo e protected; desde o PHP 8.1 a Reflection ja o acessa sem
		// setAccessible(), que virou no-op e foi deprecado no 8.5
		$metodo = new ReflectionMethod($Driver, 'createDatabasePlatformForVersion');

		$pelo_handshake = $metodo->invoke($Driver, '5.5.30');
		$pela_consulta = $metodo->invoke($Driver, '10.11.14-MariaDB-log');

		$this->assertInstanceOf(MySQLPlatform::class, $pelo_handshake);
		$this->assertNotInstanceOf(MariaDb1027Platform::class, $pelo_handshake);

		// MySQLSchemaManager so normaliza o COLUMN_DEFAULT do MariaDB quando a
		// platform e um MariaDb1027Platform - e por isso que a troca resolve os
		// diffs fantasma
		$this->assertInstanceOf(MariaDb1027Platform::class, $pela_consulta);
		// A cadeia de heranca passa por MySQLPlatform, entao nada do
		// comportamento anterior se perde
		$this->assertInstanceOf(MySQLPlatform::class, $pela_consulta);
	}
}
