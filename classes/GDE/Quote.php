<?php

namespace GDE;

use Doctrine\ORM\Mapping as ORM;
use Doctrine\ORM\Query\ResultSetMappingBuilder;

/**
 * Quote
 *
 * @ORM\Table(
 *  name="gde_quotes",
 *  indexes={
 *     @ORM\Index(name="tipo", columns={"tipo"}),
 *     @ORM\Index(name="hash", columns={"hash"})
 *  }
 * )
 * @ORM\Entity
 */
class Quote extends Base {
	/**
	 * @var integer
	 *
	 * @ORM\Column(type="integer", options={"unsigned"=true}, nullable=false)
	 * @ORM\Id
	 * @ORM\GeneratedValue
	 */
	protected $id;

	/**
	 * @var string
	 *
	 * @ORM\Column(type="string", length=32, nullable=false)
	 */
	protected $hash;

	/**
	 * @var integer
	 *
	 * @ORM\Column(type="string", length=1, nullable=false)
	 */
	protected $tipo;

	/**
	 * @var string
	 *
	 * @ORM\Column(type="text", nullable=false)
	 */
	protected $texto;

	const CACHE_DIR = '/../../cache/rss';
	const CACHE_TIME = 900;
	// Tempo maximo de espera pelo feed, em segundos: a busca e feita no meio da pagina
	const RSS_TIMEOUT = 2;

	private static $_urls = array(
		'http://www.brainyquote.com/link/quotefu.rss',
		//'http://feeds.feedburner.com/frasedodia?format=xml',
		'http://www.quotedb.com/quote/quote.php?action=random_quote_rss',
		//'http://quoteoftheday.wordpress.com/feed/',
		'http://quotes4all.net/rss/440010300/quotes.xml'
	);

	/**
	 * @param bool $html
	 * @return string
	 */
	public static function Qualquer_Uma($html = true) {
		$urls = self::$_urls;
		$onde = mt_rand(0, 3);
		$qual = mt_rand(0, count($urls)-1);
		$quote = "";
		if(($onde == 1) || ($onde == 2)) {
			$Quote = self::Aleatoria($onde);
			if($Quote === null)
				return '';
			return $Quote->getTexto($html);
		}
		if(($rs = self::Buscar_RSS($urls[$qual])) && ($rs['items_count'] > 0)) {
			$n = mt_rand(0, $rs['items_count']-1);
			// strip_tags mantem os atributos das tags liberadas, entao o <br> e refeito
			$quote = preg_replace('/<br\b[^>]*>/i', '<br />', mb_convert_encoding(strip_tags(html_entity_decode($rs['items'][$n]['title'].((isset($rs['items'][$n]['description']))?": ".$rs['items'][$n]['description']:null)), "<br>"), 'UTF-8', 'ISO-8859-1'));
		}
		return $quote;
	}

	/**
	 * Buscar_RSS
	 *
	 * Le o feed, com cache em arquivo. A falha tambem fica em cache, para um site
	 * fora do ar nao atrasar toda pagina. Se nao der para gravar o cache, nem
	 * tenta: sem ele, cada pagina faria uma requisicao externa.
	 *
	 * @param string $url
	 * @return array|false
	 */
	private static function Buscar_RSS($url) {
		$dir = __DIR__.self::CACHE_DIR;
		if(!is_dir($dir))
			@mkdir($dir, 0775, true);
		if(!is_writable($dir))
			return false;

		require_once(__DIR__."/../../common/lastRSS.php");
		$rss = new \lastRSS;
		$rss->cache_dir = $dir;
		$rss->cache_time = self::CACHE_TIME;
		$anterior = ini_set('default_socket_timeout', (string)self::RSS_TIMEOUT);
		try {
			return $rss->get($url);
		} finally {
			if($anterior !== false)
				ini_set('default_socket_timeout', $anterior);
		}
	}

	/**
	 * @param integer $tipo
	 * @return Quote|null
	 */
	public static function Aleatoria($tipo) {
		$sql = "SELECT Q.* FROM `gde_quotes` AS Q WHERE `tipo` = :tipo ORDER BY RAND() LIMIT 1";
		$rsm = new ResultSetMappingBuilder(self::_EM());
		$rsm->addRootEntityFromClassMetadata(static::class, 'Q');
		$query = self::_EM()->createNativeQuery($sql, $rsm);
		$query->setParameter('tipo', $tipo);
		return $query->getOneOrNullResult();
	}

}
