<?php

namespace GDE;

use Doctrine\Common\Collections\ArrayCollection;
use Doctrine\Common\Collections\Criteria;
use Doctrine\ORM\Mapping as ORM;
use Doctrine\ORM\Query\ResultSetMappingBuilder;

/**
 * Professor
 *
 * @ORM\Table(
 *   name="gde_professores",
 *   indexes={
 *     @ORM\Index(name="nome", columns={"nome"}, flags={"fulltext"})
 *   }
 * )
 * @ORM\Entity
 */
class Professor extends Base {
	/**
	 * @var integer
	 *
	 * @ORM\Column(type="integer", options={"unsigned"=true}, nullable=false)
	 * @ORM\Id
	 * @ORM\GeneratedValue
	 */
	protected $id_professor;

	/**
	 * @var Usuario
	 *
	 * @ORM\OneToOne(targetEntity="Usuario", mappedBy="professor")
	 */
	protected $usuario;

	/**
	 * @var ArrayCollection|Oferecimento[]
	 *
	 * @ORM\ManyToMany(targetEntity="Oferecimento", mappedBy="professores")
	 */
	protected $oferecimentos;

	/**
	 * @var Instituto
	 *
	 * @ORM\ManyToOne(targetEntity="Instituto")
	 * @ORM\JoinColumn(name="id_instituto", referencedColumnName="id_instituto")
	 */
	protected $instituto;

	/**
	 * @var integer
	 *
	 * @ORM\Column(type="integer", unique=true, options={"unsigned"=true}, nullable=true)
	 */
	protected $matricula;

	/**
	 * @var integer
	 *
	 * @ORM\Column(type="integer", unique=true, options={"unsigned"=true}, nullable=true)
	 */
	protected $matricula_dac;

	/**
	 * @var string
	 *
	 * @ORM\Column(type="string", nullable=false)
	 */
	protected $nome;

	/**
	 * @var string
	 *
	 * @ORM\Column(type="string", nullable=true)
	 */
	protected $sala;

	/**
	 * @var string
	 *
	 * @ORM\Column(type="string", nullable=true)
	 */
	protected $email;

	/**
	 * @var string
	 *
	 * @ORM\Column(type="string", nullable=true)
	 */
	protected $pagina;

	/**
	 * @var string
	 *
	 * @ORM\Column(type="string", nullable=true)
	 */
	protected $lattes;

	// ToDo: Remover isso!
	public static $ordens_nome = array('Relev&acirc;ncia', 'Nome');
	public static $ordens_inte = array('`rank`', 'P.nome');

	/**
	 * @param $matricula
	 * @return Professor|null|false
	 */
	public static function Por_Matricula($matricula) {
		return self::FindOneBy(array('matricula' => $matricula));
	}

	/**
	 * Nome_Unico
	 *
	 * Acha o registro sem dono de quem tem exatamente este nome. Um nome contido no
	 * de outra pessoa nao serve: "Jose Silva" ficava com o registro da "Maria Jose
	 * da Silva".
	 *
	 * @param string $nome
	 * @return Professor|false
	 * @throws \Doctrine\ORM\Query\QueryException
	 */
	public static function Nome_Unico($nome) {
		$Professores = self::_EM()
			->createQuery('SELECT P FROM '.static::class.' P WHERE P.nome = ?1 AND P.matricula IS NULL')
			->setParameter(1, trim($nome))
			->setMaxResults(2)
			->getResult();
		return (count($Professores) == 1) ? $Professores[0] : false;
	}

	/**
	 * Sem_Matricula_DAC
	 *
	 * Acha o registro antigo, anterior a sincronizacao com a DAC, de quem tem este
	 * nome. Um nome so parecido, ou de mais de uma pessoa, nao serve: a docente
	 * nova ficaria com o historico, as avaliacoes e a conta da outra.
	 *
	 * @param string $nome Comparado sem diferenciar acentos e maiusculas (collation da coluna)
	 * @return Professor|null
	 */
	public static function Sem_Matricula_DAC($nome) {
		$nome = trim((string)$nome);
		if($nome === '')
			return null;
		$Professores = self::_EM()
			->createQuery('SELECT P FROM '.static::class.' P WHERE P.nome = ?1 AND P.matricula_dac IS NULL')
			->setParameter(1, $nome)
			->setMaxResults(2)
			->getResult();
		// Um homonimo pode ter acabado de ficar com ele, sem ter sido gravado ainda
		if((count($Professores) != 1) || ($Professores[0]->getMatricula_Dac(false) !== null))
			return null;
		return $Professores[0];
	}

	/**
	 * Autocompletar
	 *
	 * @param string $q Parte do nome
	 * @param int $limite
	 * @param int $total Preenchido com o total de encontrados
	 * @return array[] Cada item com id, nome e instituto (null se for desconhecido), sem escape
	 */
	public static function Autocompletar($q, $limite, &$total = 0) {
		$param = array('q' => '%'.str_replace(' ', '%', addcslashes($q, '%_\\')).'%');
		$total = intval(self::_EM()
			->createQuery('SELECT COUNT(P.id_professor) FROM '.static::class.' P WHERE P.nome LIKE :q')
			->setParameters($param)
			->getSingleScalarResult());
		$lista = array();
		$linhas = self::_EM()
			->createQuery('SELECT P.id_professor AS id, P.nome AS nome, I.sigla AS sigla, I.nome AS instituto FROM '.static::class.' P LEFT JOIN P.instituto I WHERE P.nome LIKE :q ORDER BY P.nome ASC')
			->setParameters($param)
			->setMaxResults($limite)
			->getScalarResult();
		foreach($linhas as $linha)
			$lista[] = array(
				'id' => intval($linha['id']),
				'nome' => $linha['nome'],
				'instituto' => ($linha['sigla'] === null) ? null : $linha['sigla'].' - '.$linha['instituto']
			);
		return $lista;
	}

	// Metodo que passa no cheap check do ProxyGenerator
	public function getId_Professor() {
		return $this->id_professor;
	}

	/**
	 * @param null|Periodo $Periodo
	 * @param bool $formatado
	 * @param bool $links
	 * @return ArrayCollection|Oferecimento[]|string
	 */
	public function getOferecimentos(?Periodo $Periodo = null, $formatado = false, $links = true) {
		if($Periodo === null) {
			$Oferecimentos = parent::getOferecimentos();
		} else {
			$qb = self::_EM()->createQueryBuilder()
				->select('o')
				->from('GDE\\Oferecimento', 'o')
				->join('o.professores', 'pr')
				->where('pr.id_professor = :id_professor')
				->setParameter('id_professor', $this->getID())
				->join('o.periodo', 'pe')
				->andWhere('pe.id_periodo = :periodo')
				->setParameter('periodo', $Periodo->getID());
			$Oferecimentos = $qb->getQuery()->getResult();
		}
		// ToDo: Vale a pena usar o result cache aqui? Acho que nao...
		if($formatado === false)
			return $Oferecimentos;
		else {
			$lista = array();
			foreach($Oferecimentos as $Oferecimento)
				$lista[] = ($links)
					? "<a href=\"".CONFIG_URL."oferecimento/".$Oferecimento->getID()."/\" title=\"".$Oferecimento->getDisciplina(true)->getNome(true)."\">".$Oferecimento->getSigla().$Oferecimento->getTurma(true)."</a> (".$Oferecimento->getDisciplina(true)->getCreditos(true).")"
					: $Oferecimento->getSigla(true).$Oferecimento->getTurma(true)." (".$Oferecimento->getDisciplina(true)->getCreditos(true).")";
			return (count($lista) > 0) ? implode(", ", $lista) : '-';
		}
	}

	/**
	 * @param null|Periodo $Periodo
	 * @return array
	 */
	public function Monta_Horario(?Periodo $Periodo = null) {
		$Lista = array();
		foreach($this->getOferecimentos($Periodo) as $Oferecimento)
			foreach($Oferecimento->getDimensoes() as $Dimensao)
				$Lista[$Dimensao->getDia()][$Dimensao->getHorario()][] = array($Oferecimento, $Dimensao->getSala(true)->getNome());
		return $Lista;
	}

	/**
	 * Por_Nome
	 *
	 * @param $nome
	 * @param null $ordem
	 * @param null $total
	 * @param int $limit
	 * @param int $start
	 * @return Professor[]
	 * @throws \Doctrine\ORM\NonUniqueResultException
	 */
	public static function Por_Nome($nome, $ordem = null, &$total = null, $limit = -1, $start = -1) {
		$param = array(1 => "%".str_replace(' ', '%', $nome)."%");
		if($total !== null) {
			$dqlt = "SELECT COUNT(DISTINCT P.id_professor) FROM ".static::class." AS P WHERE P.nome LIKE ?1";
			$queryt = self::_EM()->createQuery($dqlt)->setParameters($param);
			if((!defined('FORCE_NO_CACHE')) && (defined('CONFIG_RESULT_CACHE')) && (CONFIG_RESULT_CACHE === true) && (RESULT_CACHE_AVAILABLE === true))
				$queryt->enableResultCache(CONFIG_RESULT_CACHE_TTL);
			$total = $queryt->getSingleScalarResult();
		}
		$dql = "SELECT DISTINCT P FROM ".static::class." AS P WHERE P.nome LIKE ?1";
		if($ordem != null)
			$dql .= " ORDER BY ".$ordem;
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
	 * @return Professor[]
	 * @throws \Doctrine\ORM\NonUniqueResultException
	 */
	public static function Consultar_Simples($q, $ordem = null, &$total = null, $limit = -1, $start = -1) {
		// ToDo: Pegar nome da tabela das annotations
		$limit = intval($limit);
		$start = intval($start);
		if((CONFIG_FTS_ENABLED === false) || (strlen($q) < CONFIG_FT_MIN_LENGTH)) {
			if($ordem == null || $ordem == '`rank` ASC' || $ordem == '`rank` DESC')
				$ordem = ($ordem == '`rank` DESC') ? 'P.`nome` ASC' : 'P.`nome` DESC';
			if(CONFIG_FTS_ENABLED === false)
				$q = '%'.$q.'%';
			if($total !== null)
				$sqlt = "SELECT COUNT(*) AS `total` FROM `gde_professores` AS P WHERE P.`nome` LIKE :q";
			$sql = "SELECT P.* FROM `gde_professores` AS P WHERE P.`nome` LIKE :q ORDER BY ".$ordem;
			if($limit > 0) {
				if($start > 0)
					$sql .= " LIMIT ".$start.",".$limit;
				else
					$sql .= " LIMIT ".$limit;
			}
			$q = '%'.str_replace(' ', '%', $q).'%';
		} else {
			$q = Util::String_FTS($q);
			if($ordem == null)
				$ordem = '`rank` DESC';
			if($ordem == '`rank` ASC' || $ordem == '`rank` DESC') {
				$extra_select = ", MATCH(P.`nome`) AGAINST(:q) AS `rank`";
				if($ordem == '`rank` ASC')
					$ordem = '`rank` ASC, P.`nome` DESC';
				else
					$ordem = '`rank` DESC, P.`nome` ASC';
			} else
				$extra_select = "";
			if($total !== null)
				$sqlt = "SELECT COUNT(*) AS `total` FROM `gde_professores` AS P WHERE MATCH(P.`nome`) AGAINST(:q IN BOOLEAN MODE)";
			$sql = "SELECT P.*".$extra_select." FROM `gde_professores` AS P WHERE MATCH(P.`nome`) AGAINST(:q IN BOOLEAN MODE) ORDER BY ".$ordem;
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
		$rsm->addRootEntityFromClassMetadata(static::class, 'P');
		$query = self::_EM()->createNativeQuery($sql, $rsm);
		$query->setParameter('q', $q);
		if((!defined('FORCE_NO_CACHE')) && (defined('CONFIG_RESULT_CACHE')) && (CONFIG_RESULT_CACHE === true) && (RESULT_CACHE_AVAILABLE === true))
			$query->enableResultCache(CONFIG_RESULT_CACHE_TTL);
		return $query->getResult();
	}

}
