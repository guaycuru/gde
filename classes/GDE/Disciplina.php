<?php

namespace GDE;

use Doctrine\Common\Collections\ArrayCollection;
use Doctrine\Common\Collections\Criteria;
use Doctrine\ORM\Mapping as ORM;
use Doctrine\ORM\PersistentCollection;
use Doctrine\ORM\Query\ResultSetMappingBuilder;

/**
 * Disciplina
 *
 * @ORM\Table(
 *  name="gde_disciplinas",
 *  uniqueConstraints={
 *     @ORM\UniqueConstraint(name="sigla_nivel", columns={"sigla", "nivel"})
 *  },
 *  indexes={
 *     @ORM\Index(name="sigla_nome", columns={"sigla", "nome"}, flags={"fulltext"}),
 *     @ORM\Index(name="nome", columns={"nome"}),
 *     @ORM\Index(name="creditos", columns={"creditos"}),
 *     @ORM\Index(name="periodicidade", columns={"periodicidade"}),
 *     @ORM\Index(name="nivel", columns={"nivel"})
 *  }
 * )
 * @ORM\Entity
 */
class Disciplina extends Base {
	/**
	 * @var integer
	 *
	 * @ORM\Column(type="integer", options={"unsigned"=true}, nullable=false)
	 * @ORM\Id
	 * @ORM\GeneratedValue
	 */
	protected $id_disciplina;

	/**
	 * @var string
	 *
	 * @ORM\Column(type="string", length=5, nullable=false)
	 */
	protected $sigla;

	/**
	 * @var Instituto
	 *
	 * @ORM\ManyToOne(targetEntity="Instituto")
	 * @ORM\JoinColumn(name="id_instituto", referencedColumnName="id_instituto")
	 */
	protected $instituto;

	/**
	 * @var ArrayCollection|Oferecimento[]
	 *
	 * @ORM\OneToMany(targetEntity="Oferecimento", mappedBy="disciplina")
	 */
	protected $oferecimentos;

	/**
	 * @var ArrayCollection|PreConjunto[]
	 *
	 * @ORM\OneToMany(targetEntity="PreConjunto", mappedBy="disciplina", orphanRemoval=true)
	 * @ORM\JoinColumn(name="id_disciplina", referencedColumnName="id_disciplina")
	 * @ORM\OrderBy({"catalogo" = "ASC"})
	 */
	protected $pre_conjuntos;

	/**
	 * @var ArrayCollection|Equivalencia[]
	 *
	 * @ORM\OneToMany(targetEntity="Equivalencia", mappedBy="disciplina", orphanRemoval=true)
	 * @ORM\JoinColumn(name="id_disciplina", referencedColumnName="id_disciplina")
	 */
	protected $equivalencias;

	/**
	 * @var string
	 *
	 * @ORM\Column(type="string", nullable=true)
	 */
	protected $nome;

	/**
	 * @var boolean
	 *
	 * @ORM\Column(type="smallint", options={"unsigned"=true}, nullable=true)
	 */
	protected $creditos;

	/**
	 * Creditos por catalogo, so para disciplinas em que eles mudam: guarda
	 * apenas os catalogos em que o valor muda, ex.: {"2015":4,"2023":2} quer
	 * dizer 4 creditos de 2015 a 2022 e 2 de 2023 em diante. NULL quando os
	 * creditos sao os mesmos em todos os catalogos (vale $creditos).
	 * Preenchido por cron/dac_creditos.php.
	 *
	 * @var array|null
	 *
	 * @ORM\Column(type="json", nullable=true)
	 */
	protected $creditos_catalogos;

	/**
	 * @var string
	 *
	 * @ORM\Column(type="string", length=1, nullable=true)
	 */
	protected $nivel;

	/**
	 * @var boolean
	 *
	 * @ORM\Column(type="smallint", nullable=true)
	 */
	protected $periodicidade;

	/**
	 * @var integer
	 *
	 * @ORM\Column(type="smallint", options={"default"=0}, nullable=false)
	 */
	protected $parte = 0;

	/**
	 * @var string
	 *
	 * @ORM\Column(type="text", nullable=true)
	 */
	protected $ementa;

	/**
	 * @var string
	 *
	 * @ORM\Column(type="text", nullable=true)
	 */
	protected $bibliografia;

	/**
	 * @var boolean
	 *
	 * @ORM\Column(type="boolean", options={"default"=0}, nullable=false)
	 */
	protected $quinzenal = false;

	/**
	 * @var integer
	 *
	 * @ORM\Column(type="integer", options={"unsigned"=true, "default"=0}, nullable=false)
	 */
	protected $cursacoes = 0;

	/**
	 * @var integer
	 *
	 * @ORM\Column(type="integer", options={"unsigned"=true, "default"=0}, nullable=false)
	 */
	protected $reprovacoes = 0;

	/**
	 * @var integer
	 *
	 * @ORM\Column(type="integer", options={"unsigned"=true, "default"=0}, nullable=false)
	 */
	protected $max_reprovacoes = 0;

	// Niveis
	const NIVEL_GRAD = 'G';
	const NIVEL_POS = 'P';
	const NIVEL_MP = 'S';
	public static $NIVEIS_GRAD = array(self::NIVEL_GRAD);
	public static $NIVEIS_POS = array(self::NIVEL_POS, self::NIVEL_MP);
	private static $_niveis = array(
		self::NIVEL_GRAD => 'Gradua&ccedil;&atilde;o / Tecnologia',
		self::NIVEL_POS => 'P&oacute;s-Gradua&ccedil;&atilde;o',
		self::NIVEL_MP => 'Mestrado Profissional'
	);

	// Periodicidades
	const PERIODICIDADE_DESCONHECIDA = 0;
	const PERIODICIDADE_PRIMEIRO = 1;
	const PERIODICIDADE_SEGUNDO = 2;
	const PERIODICIDADE_AMBOS = 5;
	const PERIODICIDADE_CRITERIO = 6;
	private static $_periodicidades = array(
		self::PERIODICIDADE_DESCONHECIDA => "Desconhecido",
		self::PERIODICIDADE_PRIMEIRO => "Primeiro Semestre do Ano",
		self::PERIODICIDADE_SEGUNDO => "Segundo Semestre do Ano",
		self::PERIODICIDADE_AMBOS => "Os Dois Semestres do Ano",
		self::PERIODICIDADE_CRITERIO => "A Crit&eacute;rio do Instituto"
	);

	// Pre-requisitos ja organizados, por catalogo (ver Carregar_Pre_Requisitos)
	private $_pre_organizados = array();

	const NOME_VAZIO = '(Desconhecido)';
	const CREDITOS_VAZIO = '?';

	// ToDo: Remover isto!
	static $ordens_nome = array('Relev&acirc;ncia', 'Sigla', 'Nome', 'Cr&eacute;ditos');
	static $ordens_inte = array('`rank`', 'D.sigla', 'D.nome', 'D.creditos');

	/**
	 * @return array
	 */
	public static function Listar_Periodicidades() {
		return self::$_periodicidades;
	}

	/**
	 * @return array
	 */
	public static function Listar_Niveis() {
		return self::$_niveis;
	}

	/**
	 * Por_Sigla
	 *
	 * Carrega uma Disciplina pela sigla e, opcionamente, nivel
	 *
	 * @param $sigla
	 * @param string|array|null $nivel
	 * @param bool $vazio
	 * @return Disciplina|null|false
	 * @throws \Doctrine\ORM\NonUniqueResultException
	 */
	public static function Por_Sigla($sigla, $nivel = null, $vazio = true) {
		if(empty($nivel)) {
			// Se o nivel nao foi fornecido, pegamos a "primeira" encontrada
			$Disciplinas = self::FindBy(array('sigla' => $sigla));
			if(count($Disciplinas) > 0)
				return $Disciplinas[0];
			elseif($vazio == true) {
				$Disciplina = new self;
				$Disciplina->setSigla($sigla);
				return $Disciplina;
			} else
				return null;
		} elseif((is_array($nivel)) && (count($nivel) > 1)) {
			// Se temos uma lista de niveis, fazemos uma consulta e retornamos a primeira encontrada
			$total = null;
			$Disciplinas = self::Consultar(array(
				'sigla' => $sigla,
				'nivel' => $nivel
			), null, $total, 1);
			if(count($Disciplinas) == 0) {
				if($vazio === true) {
					$Disciplina = new self;
					$Disciplina->markReadOnly();
					$Disciplina->setSigla($sigla);
					return $Disciplina;
				} else
					return null;
			} else
				return $Disciplinas[0];
		} else {
			if(is_array(($nivel)))
				$nivel = $nivel[0];
			// Se temos nivel podemos fazer a busca por unique
			$Disciplina = self::FindOneBy(array('sigla' => $sigla, 'nivel' => $nivel));
			if(($Disciplina === null) && ($vazio === true)) {
				$Disciplina = new self;
				$Disciplina->markReadOnly();
				$Disciplina->setSigla($sigla);
				return $Disciplina;
			}
			return $Disciplina;
		}
	}

	/**
	 * @param $param
	 * @param null $ordem
	 * @param int $total
	 * @param int $limit
	 * @param int $start
	 * @param string $tipo
	 * @return Disciplina[]
	 * @throws \Doctrine\ORM\NonUniqueResultException
	 */
	public static function Consultar($param, $ordem = null, &$total = null, $limit = -1, $start = -1, $tipo = 'AND') {
		$qrs = $jns = array();
		if($ordem == null)
			$ordem = "D.sigla ASC";
		if(isset($param['sigla'])) {
			if(strpos($param['sigla'], '-') !== false) {
				$qrs[] = "D.sigla LIKE :sigla";
				$param['sigla'] = preg_replace('/[\-]+/', '%', $param['sigla']);
			} elseif(strlen($param['sigla']) == 5)
				$qrs[] = "D.sigla = :sigla";
			else {
				$qrs[] = "D.sigla LIKE :sigla";
				$param['sigla'] = '%'.$param['sigla'].'%';
			}
		}
		if(isset($param['nome'])) {
			$qrs[] = "D.nome LIKE :nome";
			$param['nome'] = '%'.str_replace(' ', '%', $param['nome']).'%';
		}
		if(isset($param['nivel'])) {
			if(is_array($param['nivel']))
				$qrs[] = "D.nivel IN (:nivel)";
			else
				$qrs[] = "D.nivel = :nivel";
		}
		if(isset($param['instituto']))
			$qrs[] = "D.instituto = :instituto";
		if(isset($param['creditos']))
			$qrs[] = "D.creditos = :creditos";
		if(isset($param['periodicidade']))
			$qrs[] = "D.periodicidade = :periodicidade";
		if(isset($param['ementa'])) {
			$qrs[] = "D.ementa LIKE :ementa";
			$param['ementa'] = '%'.$param['ementa'].'%';
		}
		$joins = (count($jns) > 0) ? implode(" ", $jns) : null;
		$where = (count($qrs) > 0) ? " WHERE ".implode(" ".$tipo." ", $qrs) : "";

		if($total !== null) {
			$dqlt = "SELECT COUNT(DISTINCT D.id_disciplina) FROM ".static::class." AS D ".$joins.$where;
			$queryt = self::_EM()->createQuery($dqlt)->setParameters($param);
			if((!defined('FORCE_NO_CACHE')) && (defined('CONFIG_RESULT_CACHE')) && (CONFIG_RESULT_CACHE === true) && (RESULT_CACHE_AVAILABLE === true))
				$queryt->enableResultCache(CONFIG_RESULT_CACHE_TTL);
			$total = $queryt->getSingleScalarResult();
		}
		$dql = "SELECT DISTINCT D FROM ".static::class." AS D ".$joins.$where." ORDER BY ".$ordem;
		$query = self::_EM()->createQuery($dql)->setParameters($param);
		if($limit > 0)
			$query->setMaxResults($limit);
		if($start > -1)
			$query->setFirstResult($start);
		if((!defined('FORCE_NO_CACHE')) && (defined('CONFIG_RESULT_CACHE')) && (CONFIG_RESULT_CACHE === true) && (RESULT_CACHE_AVAILABLE === true))
			$query->enableResultCache(CONFIG_RESULT_CACHE_TTL);
		return $query->getResult();
	}

	/**
	 * @param $q
	 * @param null $ordem
	 * @param null $total
	 * @param int $limit
	 * @param int $start
	 * @return Disciplina[]
	 * @throws \Doctrine\ORM\NonUniqueResultException
	 */
	public static function Consultar_Simples($q, $ordem = null, &$total = null, $limit = -1, $start = -1) {
		// ToDo: Pegar nome da tabela das annotations
		$limit = intval($limit);
		$start = intval($start);
		if((preg_match('/^[a-z ]{2}\d{3}$/i', $q) > 0) || (mb_strlen($q) < CONFIG_FT_MIN_LENGTH)) {
			if($ordem == null || $ordem == '`rank` ASC' || $ordem == '`rank` DESC')
				$ordem = ($ordem == '`rank` DESC') ? 'D.`sigla` ASC' : 'D.`sigla` DESC';
			if($total !== null)
				$sqlt = "SELECT COUNT(*) AS `total` FROM `gde_disciplinas` AS D WHERE D.`sigla` LIKE :q";
			$sql = "SELECT D.* FROM `gde_disciplinas` AS D WHERE D.`sigla` LIKE :q ORDER BY " . $ordem;
			if($limit > 0) {
				if($start > 0)
					$sql .= " LIMIT " . $start . "," . $limit;
				else
					$sql .= " LIMIT " . $limit;
			}
			$q = $q . '%';
		} elseif(CONFIG_FTS_ENABLED === false) {
			$q = '%' . str_replace(' ', '%', $q) . '%';
			if($ordem == null)
				$ordem = '`rank` DESC';
			if($ordem == null || $ordem == '`rank` ASC' || $ordem == '`rank` DESC')
				$ordem = ($ordem != '`rank` DESC') ? 'D.`sigla` ASC' : 'D.`sigla` DESC';
			if($total !== null)
				$sqlt = "SELECT COUNT(*) AS `total` FROM `gde_disciplinas` AS D WHERE D.`sigla` LIKE :q OR D.`nome` LIKE :q";
			$sql = "SELECT D.* FROM `gde_disciplinas` AS D WHERE D.`sigla` LIKE :q OR D.`nome` LIKE :q ORDER BY ".$ordem;
			if($limit > 0) {
				if($start > 0)
					$sql .= " LIMIT ".$start.",".$limit;
				else
					$sql .= " LIMIT ".$limit;
			}
		} else {
			$q = Util::String_FTS($q);
			if($ordem == null)
				$ordem = '`rank` DESC';
			if($ordem == '`rank` ASC' || $ordem == '`rank` DESC') {
				$extra_select = ", MATCH(D.`sigla`, D.`nome`) AGAINST(:q) AS `rank`";
				if($ordem == '`rank` ASC')
					$ordem = '`rank` ASC, D.`sigla` DESC';
				else
					$ordem = '`rank` DESC, D.`sigla` ASC';
			} else
				$extra_select = "";
			if($total !== null)
				$sqlt = "SELECT COUNT(*) AS `total` FROM `gde_disciplinas` AS D WHERE MATCH(D.`sigla`, D.`nome`) AGAINST(:q IN BOOLEAN MODE)";
			$sql = "SELECT D.*".$extra_select." FROM `gde_disciplinas` AS D WHERE MATCH(D.`sigla`, D.`nome`) AGAINST(:q IN BOOLEAN MODE) ORDER BY ".$ordem;
			if($limit > 0) {
				if($start > 0)
					$sql .= " LIMIT ".$start.",".$limit;
				else
					$sql .= " LIMIT ".$limit;
			}
		}

		if($total !== null) {
			$rsmt = new ResultSetMappingBuilder(self::_EM());
			$rsmt->addScalarResult('total', 'total');
			$queryt = self::_EM()->createNativeQuery($sqlt, $rsmt);
			$queryt->setParameter('q', $q);
			if((!defined('FORCE_NO_CACHE')) && (defined('CONFIG_RESULT_CACHE')) && (CONFIG_RESULT_CACHE === true) && (RESULT_CACHE_AVAILABLE === true))
				$queryt->enableResultCache(CONFIG_RESULT_CACHE_TTL);
			$total = $queryt->getSingleScalarResult();
		}

		$rsm = new ResultSetMappingBuilder(self::_EM());
		$rsm->addRootEntityFromClassMetadata(static::class, 'D');
		$query = self::_EM()->createNativeQuery($sql, $rsm);
		$query->setParameter('q', $q);
		if((!defined('FORCE_NO_CACHE')) && (defined('CONFIG_RESULT_CACHE')) && (CONFIG_RESULT_CACHE === true) && (RESULT_CACHE_AVAILABLE === true))
			$query->enableResultCache(CONFIG_RESULT_CACHE_TTL);
		return $query->getResult();
	}

	/**
	 * @param Disciplina $A
	 * @param Disciplina $B
	 * @return int
	 */
	public static function Organiza($A, $B) {
		if(
			(($A instanceof Disciplina) || ($A instanceof CurriculoEletivaConjunto)) &&
			(($B instanceof Disciplina) || ($B instanceof CurriculoEletivaConjunto))
		)
			return strnatcasecmp($A->getSigla(), $B->getSigla());
		else
			return 0;
	}

	/**
	 * @param $Conjuntos
	 * @return array
	 * @throws \Doctrine\ORM\Query\QueryException
	 */
	private static function Organiza_Pre_Conjuntos($Conjuntos) {
		$siglas = array();
		foreach($Conjuntos as $Conjunto)
			foreach($Conjunto->getLista() as $Lista)
				$siglas[$Lista->getSigla(false)] = $Lista->getSigla(false);
		$Por_Sigla = self::Por_Siglas($siglas);

		$Pre_Requisitos = array();
		foreach($Conjuntos as $Conjunto) {
			if(!isset($Pre_Requisitos[$Conjunto->getCatalogo(false)]))
				$Pre_Requisitos[$Conjunto->getCatalogo(false)] = array();
			$Pre_Requisitos[$Conjunto->getCatalogo(false)][$Conjunto->getID()] = array();
			foreach($Conjunto->getLista() as $Lista) {
				$sigla = $Lista->getSigla(false);
				$Pre_Requisitos[$Conjunto->getCatalogo(false)][$Conjunto->getID()][] = array($Por_Sigla[$sigla], $Lista->getParcial(), $sigla);
			}
		}
		return $Pre_Requisitos;
	}

	/**
	 * Por_Siglas
	 *
	 * Carrega as disciplinas de graduacao de varias siglas numa consulta so
	 *
	 * @param string[] $siglas
	 * @return Disciplina[] Por sigla; as que nao temos no DB vem vazias, so com a sigla
	 */
	private static function Por_Siglas(array $siglas) {
		$Por_Sigla = array();
		if(count($siglas) == 0)
			return $Por_Sigla;
		foreach(self::FindBy(array('sigla' => array_values($siglas), 'nivel' => self::$NIVEIS_GRAD)) as $Disciplina)
			$Por_Sigla[$Disciplina->getSigla(false)] = $Disciplina;
		foreach($siglas as $sigla) {
			if(isset($Por_Sigla[$sigla]))
				continue;
			$Disciplina = new self;
			$Disciplina->markReadOnly();
			$Disciplina->setSigla($sigla);
			$Por_Sigla[$sigla] = $Disciplina;
		}
		return $Por_Sigla;
	}

	/**
	 * Carregar_Pre_Requisitos
	 *
	 * Traz de uma vez os pre-requisitos de varias disciplinas de graduacao num
	 * catalogo, com as equivalencias deles. Depois disto getPre_Requisitos() e
	 * Usuario::Pode_Cursar() nao precisam ir ao banco para cada uma.
	 *
	 * @param Disciplina[] $Disciplinas
	 * @param integer|string $catalogo
	 * @return void
	 */
	public static function Carregar_Pre_Requisitos(array $Disciplinas, $catalogo) {
		$Faltam = array();
		foreach($Disciplinas as $Disciplina)
			if(($Disciplina->getID() != null) && (!in_array($Disciplina->getNivel(false), self::$NIVEIS_POS)) && (!isset($Disciplina->_pre_organizados[$catalogo])))
				$Faltam[$Disciplina->getID()] = $Disciplina;
		if((count($Faltam) == 0) || ($catalogo == null))
			return;
		$Conjuntos = self::_EM()->createQuery('SELECT C, L FROM GDE\\PreConjunto C LEFT JOIN C.lista L WHERE C.disciplina IN (?1) AND C.catalogo = ?2 ORDER BY C.id_conjunto ASC')
			->setParameter(1, array_keys($Faltam))
			->setParameter(2, $catalogo)
			->getResult();
		foreach($Faltam as $Disciplina)
			$Disciplina->_pre_organizados[$catalogo] = array();
		$Pres = array();
		$organizados = self::Organiza_Pre_Conjuntos($Conjuntos);
		foreach($Conjuntos as $Conjunto) {
			$lista = $organizados[$catalogo][$Conjunto->getID()];
			$Faltam[$Conjunto->getDisciplina()->getID()]->_pre_organizados[$catalogo][$Conjunto->getID()] = $lista;
			foreach($lista as $pre)
				$Pres[] = $pre[0];
		}
		self::Carregar_Equivalencias($Pres);
	}

	/**
	 * Carregar_Equivalencias
	 *
	 * Traz de uma vez as equivalencias de varias disciplinas
	 *
	 * @param Disciplina[] $Disciplinas
	 * @return void
	 */
	public static function Carregar_Equivalencias(array $Disciplinas) {
		$ids = array();
		foreach($Disciplinas as $Disciplina) {
			if($Disciplina->getID() == null)
				continue;
			$Equivalencias = $Disciplina->getEquivalencias();
			if(($Equivalencias instanceof PersistentCollection) && ($Equivalencias->isInitialized() === false) && ($Equivalencias->isDirty() === false))
				$ids[$Disciplina->getID()] = $Disciplina->getID();
		}
		if(count($ids) == 0)
			return;
		self::_EM()->createQuery('SELECT D, E, EE, ED FROM GDE\\Disciplina D LEFT JOIN D.equivalencias E LEFT JOIN E.equivalentes EE LEFT JOIN EE.disciplina ED WHERE D.id_disciplina IN (?1)')
			->setParameter(1, array_values($ids))
			->getResult();
	}

	/**
	 * Lista_Niveis
	 *
	 * Converte o nivel pedido na lista de niveis de disciplina que ele abrange
	 * (a pos-graduacao inclui o mestrado profissional)
	 *
	 * @param string|string[]|null $niveis
	 * @return string[]
	 */
	public static function Lista_Niveis($niveis) {
		if($niveis === self::NIVEL_GRAD)
			return self::$NIVEIS_GRAD;
		if($niveis === self::NIVEL_POS)
			return self::$NIVEIS_POS;
		return (is_array($niveis)) ? $niveis : array($niveis);
	}

	/**
	 * @param $Equivalentes
	 * @return string
	 */
	public static function Formata_Conjuntos($Equivalentes) {
		if(count($Equivalentes) == 0)
			return "-";
		$ret = array();
		foreach($Equivalentes as $Equivalente) {
			$siglas = array();
			foreach($Equivalente as $sigla => $Disciplina) {
				if($Disciplina === null)
					$siglas[] = htmlspecialchars($sigla)." (?)";
				else
					$siglas[] = "<a href=\"".CONFIG_URL."disciplina/".$Disciplina->getId()."/\" title=\"".$Disciplina->getNome()."\">".$Disciplina->getSigla()."</a> (".(($Disciplina->getCreditos() > 0)?$Disciplina->getCreditos():'?').")";
			}
			$ret[] = implode(" e ", $siglas);
		}
		return implode(" ou<br />", $ret);
	}

	/**
	 * @param $sigla
	 * @return string
	 */
	public static function URL_Disciplina($id, $sigla) {
		return CONFIG_URL.((strpos($sigla, '-') === false)
			? 'disciplina/'.$id.'/'
			: 'busca/?t=tab_disciplinas&sigla='.urlencode($sigla).'&buscar#tab_disciplinas');
	}

	// Metodo que passa no cheap check do ProxyGenerator
	public function getId_disciplina() {
		return $this->id_disciplina;
	}

	/**
	 * @param bool $html
	 * @param bool $vazio
	 * @return string
	 */
	public function getNome($html = false, $vazio = false) {
		$nome = parent::getNome($html);
		if(($nome == null) && ($html || $vazio))
			return self::NOME_VAZIO;
		return $nome;
	}

	/**
	 * @param bool $html
	 * @param bool $vazio
	 * @return string
	 */
	public function getCreditos($html = false, $vazio = false, $catalogo = null) {
		$creditos = parent::getCreditos($html);
		if($catalogo !== null && $catalogo !== '')
			$creditos = self::Creditos_Do_Catalogo(parent::getCreditos_Catalogos(false), $catalogo, $creditos);
		if(($creditos == null) && ($html || $vazio))
			return self::CREDITOS_VAZIO;
		return $creditos;
	}

	/**
	 * Creditos_Do_Catalogo
	 *
	 * Vale o maior catalogo menor ou igual ao pedido. Se o pedido e anterior
	 * a todos (a disciplina foi criada depois do catalogo do aluno), vale o
	 * primeiro.
	 *
	 * @param array|null $pontos [catalogo => creditos] dos catalogos em que os creditos mudam
	 * @param int $catalogo
	 * @param mixed $padrao Devolvido quando nao ha pontos
	 * @return mixed
	 */
	public static function Creditos_Do_Catalogo($pontos, $catalogo, $padrao) {
		if(!is_array($pontos) || count($pontos) == 0)
			return $padrao;
		ksort($pontos, SORT_NUMERIC);
		$catalogo = intval($catalogo);
		$valor = reset($pontos);
		foreach($pontos as $c => $creditos) {
			if(intval($c) > $catalogo)
				break;
			$valor = $creditos;
		}
		return intval($valor);
	}

	/**
	 * Pontos_De_Mudanca
	 *
	 * @param array $por_catalogo [catalogo => creditos], de todos os catalogos da disciplina
	 * @return array|null Os catalogos em que os creditos mudam, ou null se nunca mudam
	 */
	public static function Pontos_De_Mudanca(array $por_catalogo) {
		ksort($por_catalogo, SORT_NUMERIC);
		$pontos = array();
		$anterior = null;
		foreach($por_catalogo as $catalogo => $creditos) {
			if($creditos === null)
				continue;
			$creditos = intval($creditos);
			if($anterior === null || $creditos !== $anterior)
				$pontos[intval($catalogo)] = $creditos;
			$anterior = $creditos;
		}
		return (count($pontos) > 1) ? $pontos : null;
	}

	/**
	 * @param bool $html
	 * @param bool $no_html
	 * @return string
	 */
	public function getEmenta($html = false, $no_html = true) {
		$ementa = parent::getEmenta(false);
		if($ementa) {
			if($no_html)
				$ementa = strip_tags(html_entity_decode($ementa, ENT_QUOTES | ENT_SUBSTITUTE | ENT_HTML401, 'UTF-8'));
			if($html)
				$ementa = htmlspecialchars($ementa);
		}
		return $ementa;
	}

	/**
	 * @param bool $nome
	 * @return mixed|string
	 */
	public function getNivel($nome = false) {
		if($this->nivel == null)
			return ($nome) ? 'Desconhecido' : '';
		return (($nome) && (isset(self::$_niveis[$this->nivel]))) ? self::$_niveis[$this->nivel] : $this->nivel;
	}

	/**
	 * @param bool $nome
	 * @return bool|mixed|null
	 */
	public function getPeriodicidade($nome = false) {
		if($this->periodicidade == null)
			return ($nome) ? self::$_periodicidades[0] : null;
		else
			return (($nome) && (isset(self::$_periodicidades[$this->periodicidade]))) ? self::$_periodicidades[$this->periodicidade] : $this->periodicidade;
	}

	/**
	 * @param $Usuario
	 * @param bool $formatado
	 * @param null $catalogo
	 * @return array|mixed|string
	 */
	public function getPre_Requisitos($Usuario, $formatado = false, $catalogo = null) {
		$de_pos = in_array($this->getNivel(false), self::$NIVEIS_POS);

		if($formatado === false) { // Se nao eh formatado, retorna soh os do Catalogo do Usuario
			if($catalogo == null)
				$catalogo = ($de_pos) ? self::NIVEL_POS : $Usuario->getCatalogo(false);
			if(isset($this->_pre_organizados[$catalogo]))
				return $this->_pre_organizados[$catalogo];
			// Carrega apenas os Conjuntos do Catalogo em questao
			$criteria = Criteria::create()->where(Criteria::expr()->eq("catalogo", $catalogo));
			$organizados = self::Organiza_Pre_Conjuntos($this->getPre_Conjuntos()->matching($criteria));
			return (isset($organizados[$catalogo])) ? $organizados[$catalogo] : array();
		}

		if($catalogo == null) {
			$conjuntos = $this->getPre_Conjuntos();
			if(($conjuntos instanceof PersistentCollection) && ($conjuntos->isInitialized() === false) && ($conjuntos->isDirty() === false)) {
				// Os conjuntos de todos os catalogos com as listas, em vez de uma consulta para cada
				self::_EM()->createQuery('SELECT D, C, L FROM GDE\\Disciplina D LEFT JOIN D.pre_conjuntos C LEFT JOIN C.lista L WHERE D.id_disciplina = ?1')
					->setParameter(1, $this->getID())
					->getResult();
			}
		} else {
			$criteria = Criteria::create()->where(Criteria::expr()->eq("catalogo", $catalogo));
			$conjuntos = $this->getPre_Conjuntos()->matching($criteria);
		}
		$organizados = self::Organiza_Pre_Conjuntos($conjuntos);

		// A mesma disciplina se repete de um catalogo para o outro: basta olhar uma vez
		$Pres = $eliminou = array();
		foreach($organizados as $listas)
			foreach($listas as $lista)
				foreach($lista as $pre)
					$Pres[$pre[2]] = $pre[0];
		self::Carregar_Equivalencias($Pres);
		$Cursada = function($pre) use ($Usuario, &$eliminou) {
			$chave = $pre[2].'|'.(($pre[1]) ? 1 : 0);
			if(!isset($eliminou[$chave]))
				$eliminou[$chave] = $Usuario->Eliminou($pre[0], $pre[1]);
			return $eliminou[$chave];
		};
		$pres = array();
		if($de_pos) {
			if(!isset($organizados['P']))
				return 'N&atilde;o h&aacute; pr&eacute;-requisitos cadastrados.';
			foreach($organizados['P'] as $n => $lista) {
				$pres[$n] = array();
				foreach($lista as $pre) {
					if(($pre[0] === null) || ($pre[0]->getID() == null)) {
						$url_sigla = htmlspecialchars($pre[2])." (?)";
					} else {
						$cursada = $Cursada($pre);
						$url_sigla = "<a href=\"" . CONFIG_URL . "disciplina/" . $pre[0]->getId() . "/\" class=\"" . (($cursada !== false) ? "disciplina_eliminada" : null) . "\" title=\"" . $pre[0]->getNome(true) . "\">" . $pre[0]->getSigla(true) . "</a>" . " (" . (($pre[0]->getCreditos() > 0) ? $pre[0]->getCreditos() : '?') . ")";
					}
					if($pre[1] === true)
						$pres[$n][] = "*".$url_sigla;
					else
						$pres[$n][] = $url_sigla;
				}
				$pres[$n] = implode(" e ", $pres[$n]);
			}
			sort($pres);
			return implode(" ou ", $pres);
		} else {
			$subfinal = array();
			$final = array();
			foreach($organizados as $catalogo => $conjuntos) {
				foreach($conjuntos as $n => $lista) {
					$pres[$catalogo][$n] = array();
					foreach($lista as $pre) {
						if(($pre[0] === null) || ($pre[0]->getID() == null)) {
							$url_sigla = htmlspecialchars($pre[2])." (?)";
						} else {
							$cursada = $Cursada($pre);
							$url_sigla = "<a href=\"" . CONFIG_URL . "disciplina/" . $pre[0]->getId() . "/\" class=\"" . (($cursada !== false) ? "disciplina_eliminada" : null) . "\" title=\"" . $pre[0]->getNome(true) . "\">" . $pre[0]->getSigla(true) . "</a>" . " (" . (($pre[0]->getCreditos(false) > 0) ? $pre[0]->getCreditos(true) : '?') . ")";
						}
						if($pre[1] === true)
							$pres[$catalogo][$n][] = "*".$url_sigla;
						else
							$pres[$catalogo][$n][] = $url_sigla;
					}
					$pres[$catalogo][$n] = implode(" e ", $pres[$catalogo][$n]);
				}
				sort($pres[$catalogo]);
				$subfinal[$catalogo] = implode(" ou<br />", $pres[$catalogo]);
			}
			$last = $last_catalogo = $primeiro = null;
			$agrupando = false;
			foreach($subfinal as $catalogo => $lista) {
				// catalogo pode ser um ano (grad) ou uma letra (P/S, nivel pos) - so agrupa anos consecutivos
				$prox_catalogo = (is_numeric($catalogo)) ? ($catalogo + 1) : '';
				if($agrupando === true) {
					if($last != $lista) {
						$final[] = (($Usuario->getCatalogo() >= $primeiro) && ($Usuario->getCatalogo() <= $last_catalogo)) ? "<tr><td nowrap><strong>De ".$primeiro." At&eacute; ".$last_catalogo."</strong></td><td nowrap><strong>".$last."</strong></td></tr>" : "<tr><td nowrap>De ".$primeiro." At&eacute; ".$last_catalogo."</td><td nowrap>".$last."</td></tr>";
						$agrupando = false;
					}
					if((!isset($subfinal[$prox_catalogo])) && ($agrupando === true)) {
						$final[] = (($Usuario->getCatalogo() >= $primeiro) && ($Usuario->getCatalogo() <= $catalogo)) ? "<tr><td nowrap><strong>De ".$primeiro." At&eacute; ".$catalogo."</strong></td><td nowrap><strong>".$lista."</strong>" : "<tr><td nowrap>De ".$primeiro." At&eacute; ".$catalogo."</td><td nowrap>".$lista."</td></tr>";
					}
				}
				if($agrupando === false) {
					if((isset($subfinal[$prox_catalogo])) && ($lista == $subfinal[$prox_catalogo])) {
						$agrupando = true;
						$primeiro = $catalogo;
					} else {
						$final[] = ($Usuario->getCatalogo() == $catalogo) ? "<tr><td nowrap><strong>De ".$catalogo." At&eacute; ".$catalogo."</strong></td><td nowrap><strong>".$lista."</strong></td></tr>" : "<tr><td nowrap>De ".$catalogo." At&eacute; ".$catalogo."</td><td nowrap>".$lista."</td></tr>";
					}
				}
				$last = $lista;
				$last_catalogo = $catalogo;
			}
			return (count($final) > 0) ? "<table border=\"1\">".implode("", $final)."</table>" : 'N&atilde;o h&aacute; pr&eacute;-requisitos cadastrados.';
		}
	}

	/**
	 * @param bool $formatado
	 * @return array|string
	 */
	public function Equivalencias($formatado = false) {
		$Lista = array();
		foreach(parent::getEquivalencias() as $Equivalencia) {
			if(!isset($Lista[$Equivalencia->getID()]))
				$Lista[$Equivalencia->getID()] = array();
			foreach($Equivalencia->getEquivalentes() as $Equivalente)
				// ToDo: Usar ID da Disciplina ao inves de sigla
				$Lista[$Equivalencia->getID()][$Equivalente->getSigla(false)] = $Equivalente->getDisciplina(true);
		}
		return ($formatado) ? self::Formata_Conjuntos($Lista) : $Lista;
	}

	/**
	 * Desistencias
	 *
	 * Retorna o numero de Alunos que trancaram esta Disciplina
	 *
	 * @return integer
	 * @throws \Doctrine\ORM\NonUniqueResultException
	 */
	public function Desistencias() {
		$dql = 'SELECT COUNT(A.ra) FROM GDE\\Aluno AS A '.
			'INNER JOIN A.trancados AS O '.
			'INNER JOIN O.disciplina AS D '.
			'WHERE D.sigla = ?1';

		$query = self::_EM()->createQuery($dql)
			->setParameter(1, $this->getSigla(false));

		if((!defined('FORCE_NO_CACHE')) && (defined('CONFIG_RESULT_CACHE')) && (CONFIG_RESULT_CACHE === true) && (RESULT_CACHE_AVAILABLE === true))
			$query->enableResultCache(CONFIG_RESULT_CACHE_TTL);

		return $query->getSingleScalarResult();
	}

	/**
	 * Limpar_Pre_Conjuntos
	 *
	 * Remove todos os pre conjuntos para o $catalogo
	 *
	 * @param $catalogo
	 * @param bool $flush
	 * @return bool
	 * @throws \Doctrine\ORM\ORMException
	 */
	public function Limpar_Pre_Conjuntos($catalogo, $flush = false) {
		foreach($this->getPre_Conjuntos() as $Conjunto) {
			if($Conjunto->getCatalogo(false) == $catalogo)
				$Conjunto->Delete(false);
		}
		return $this->Save($flush);
	}

	/**
	 * Limpar_Equivalencias
	 *
	 * Apaga os conjuntos de equivalencia desta disciplina, direto no banco. Usado
	 * antes de recria-los: as equivalencias das outras disciplinas (inclusive as
	 * extintas, que nao estao no catalogo novo) nao podem ser tocadas.
	 *
	 * @return int Quantos conjuntos foram apagados
	 */
	public function Limpar_Equivalencias() {
		if($this->getId() == null)
			return 0;
		self::_EM()
			->createQuery('DELETE FROM GDE\EquivalenciaEquivalente EE WHERE EE.equivalencia IN (SELECT E.id_equivalencia FROM GDE\Equivalencia E WHERE E.disciplina = ?1)')
			->setParameter(1, $this->getId())
			->execute();
		return self::_EM()
			->createQuery('DELETE FROM GDE\Equivalencia E WHERE E.disciplina = ?1')
			->setParameter(1, $this->getId())
			->execute();
	}

}
