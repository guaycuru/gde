<?php

use Doctrine\ORM\EntityManager;
use Doctrine\Common\Proxy\AbstractProxyFactory;
use GDE\EchoSQLLogger;
use GDE\VersaoRealMiddleware;
use Doctrine\ORM\ORMSetup;
use Symfony\Component\Cache\Adapter\ArrayAdapter;
use Symfony\Component\Cache\Adapter\RedisAdapter;

// Composer Autoload
require_once(__DIR__.'/../vendor/autoload.php');

// Configuration
require_once(__DIR__.'/config.inc.php');

// Uncaught exception handler
require_once(__DIR__.'/exceptions.inc.php');

// Default namespace
$_namespace = 'GDE';

// Initialize the Redis caching mechanism
$resultCache = null;
$metadataCache = null;
$queryCache = null;
if((defined('CONFIG_REDIS_ENABLED')) && (CONFIG_REDIS_ENABLED === true) && (class_exists('\Redis', false))) {
	try {
		$redis = new \Redis();
		$redis->connect(CONFIG_REDIS_HOST, CONFIG_REDIS_PORT);
		// O Redis nao reinicia no deploy. Com a versao das entidades no namespace,
		// um deploy que muda o mapeamento nao le o metadata nem o SQL antigos, e o
		// pod velho nao le os novos durante o rollout. A versao usa a data dos
		// arquivos, que e a mesma em todos os pods da mesma imagem.
		$versao = '';
		foreach(glob(__DIR__.'/../classes/GDE/*.php') as $arquivo)
			$versao .= basename($arquivo).filesize($arquivo).filemtime($arquivo);
		$versao = substr(md5($versao), 0, 12);
		// As versoes antigas saem sozinhas do Redis depois deste prazo (7 dias)
		$metadataCache = new RedisAdapter($redis, 'doctrine_metadata_'.$versao, 604800);
		$queryCache = new RedisAdapter($redis, 'doctrine_queries_'.$versao, 604800);
		unset($versao, $arquivo);
		$resultCache = new RedisAdapter($redis, 'doctrine_results');
		GDE\Tentativas::Usar_Redis($redis);
		unset($redis);
	} catch(\Exception $e) {
		// Nao foi possivel conectar ao REDIS
	}
}

// Sem Redis, cache de metadata em memoria. Passar null faria o ORMSetup (fora
// do modo dev) procurar sozinho um Redis em 127.0.0.1 e lancar RedisException,
// derrubando o site inteiro quando o Redis cai (aconteceu em 2026-09-15).
if($metadataCache === null)
	$metadataCache = new ArrayAdapter();

// Create the configuration, set the Metadata and Query caches and the Proxy dir
$modelsDir = array(__DIR__.'/../classes/GDE');
$proxyDir = __DIR__.'/../proxies';
$config = ORMSetup::createAnnotationMetadataConfiguration($modelsDir, CONFIG_DEV_MODE, $proxyDir, $metadataCache);
unset($metadataCache);
if($queryCache !== null)
	$config->setQueryCache($queryCache);
unset($queryCache);
$config->setProxyNamespace('Proxies');

// Descobre a versao do servidor pelo SELECT VERSION(), nao pelo handshake do
// protocolo, que em producao vem de um proxy anunciando 5.5.30 no lugar do
// MariaDB 10.11 real - ver GDE\VersaoRealMiddleware. Inerte onde o handshake
// e honesto (MySQL local, MariaDB do docker-compose e da CI).
$config->setMiddlewares(array(new VersaoRealMiddleware()));
if((defined('CONFIG_RESULT_CACHE')) && (CONFIG_RESULT_CACHE === true) && ($resultCache !== null)) {
	$config->setResultCache($resultCache);
	define('RESULT_CACHE_AVAILABLE', true);
} else
	define('RESULT_CACHE_AVAILABLE', false);
unset($modelsDir, $proxyDir, $resultCache);

// Set the appropriated Proxy auto-generating method
if((!defined('CONFIG_DEV_MODE')) || (CONFIG_DEV_MODE === true))
	$config->setAutoGenerateProxyClasses(AbstractProxyFactory::AUTOGENERATE_ALWAYS);
else
	$config->setAutoGenerateProxyClasses(AbstractProxyFactory::AUTOGENERATE_NEVER);

// Set the query logger
if(
	((defined('CONFIG_DB_LOGGER')) && (CONFIG_DB_LOGGER === true)) ||
	((defined('DEBUG_DB_LOGGER')) && (DEBUG_DB_LOGGER === true))
) {
	$config->setSQLLogger(new EchoSQLLogger());
}

// Resolucao do host do banco (ver abaixo)
const DB_HOST_TENTATIVAS_DNS = 3;
const DB_HOST_ESPERA_DNS_US = 200000;

// DB connection options
$connection = array(
	'driver' => CONFIG_DB_DRIVER,
	'user' => CONFIG_DB_USER,
	'password' => CONFIG_DB_PASS,
	'dbname' => CONFIG_DB_NAME,
	'charset' => 'utf8'
);
if((defined('CONFIG_DB_SOCKET')) && (!empty(CONFIG_DB_SOCKET)))
	$connection['unix_socket'] = CONFIG_DB_SOCKET;
elseif((defined('CONFIG_DB_HOST')) && (!empty(CONFIG_DB_HOST))) {
	// CONFIG_DB_HOST costuma ter registro DNS dual-stack (A e AAAA) cujo AAAA nao
	// e roteavel a partir dos pods (sem rota IPv6 real, so link-local) - o resolver
	// as vezes devolve o AAAA na frente do A em lookups de host unico, causando
	// PDOException "Network is unreachable" intermitente ao conectar. gethostbyname()
	// so consulta registro A, entao forca IPv4 e evita a ambiguidade. Em caso de
	// falha de resolucao ela devolve o hostname original sem alterar - mesmo
	// comportamento de antes, deixando o driver tentar resolver na conexao.
	// Essa falha acontece: todos os "Network is unreachable" registrados em prod
	// entre 2026-08 e 2026-11 tinham o hostname (e nao o IP) no DSN, ou seja, o
	// gethostbyname() falhou de forma transitoria e o driver caiu no AAAA. Por
	// isso tenta de novo algumas vezes antes de desistir.
	$host_ip = CONFIG_DB_HOST;
	for($tentativa = 0; $tentativa < DB_HOST_TENTATIVAS_DNS; $tentativa++) {
		if($tentativa > 0)
			usleep(DB_HOST_ESPERA_DNS_US);
		$host_ip = gethostbyname(CONFIG_DB_HOST);
		if($host_ip !== CONFIG_DB_HOST)
			break;
	}
	$connection['host'] = $host_ip;
	unset($host_ip, $tentativa);
	if((defined('CONFIG_DB_PORT')) && (!empty(CONFIG_DB_PORT)))
		$connection['port'] = CONFIG_DB_PORT;
} else {
	// Sem host/socket configurado (ex.: build da imagem Docker, onde as env vars
	// de runtime ainda nao existem) - informa a platform explicitamente para que
	// comandos somente-metadados (orm:generate-proxies) nao tentem abrir uma
	// conexao real so para descobrir a versao do servidor.
	$connection['platform'] = new \Doctrine\DBAL\Platforms\MySQLPlatform();
}

// Create the Entity Manager
$_EM = EntityManager::create($connection, $config);

// Set the Entity Manager in the Base class
$_Base = ($_namespace != null) ? '\\'.$_namespace.'\\Base' : 'Base';
$_Base::_EM($_EM);

// Unset non-global variables
unset($config, $connection);

// DAC (conexao somente-leitura com o banco institucional)
require_once(__DIR__.'/doctrine_dac.inc.php');
