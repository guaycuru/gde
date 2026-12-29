<?php

namespace GDE;

use Doctrine\Common\Collections\ArrayCollection;
use Doctrine\ORM\Mapping as ORM;

/**
 * CurriculosEletiva
 *
 * @ORM\Table(name="gde_curriculos_eletivas")
 * @ORM\Entity
 */
class CurriculoEletiva extends Base {
	/**
	 * @var integer
	 *
	 * @ORM\Column(type="integer", options={"unsigned"=true}, nullable=false)
	 * @ORM\Id
	 * @ORM\GeneratedValue
	 */
	protected $id_eletivas;

	/**
	 * @var ArrayCollection|CurriculoEletivaConjunto[]
	 *
	 * @ORM\OneToMany(targetEntity="CurriculoEletivaConjunto", mappedBy="eletiva", cascade={"persist", "remove"}, orphanRemoval=true)
	 */
	protected $conjuntos;

	/**
	 * @var Curso
	 *
	 * @ORM\ManyToOne(targetEntity="Curso")
	 * @ORM\JoinColumn(name="id_curso", referencedColumnName="id_curso")
	 */
	protected $curso;

	/**
	 * @var Modalidade
	 *
	 * @ORM\ManyToOne(targetEntity="Modalidade")
	 * @ORM\JoinColumn(name="id_modalidade", referencedColumnName="id_modalidade")
	 */
	protected $modalidade;

	/**
	 * @var integer
	 *
	 * @ORM\Column(type="smallint", options={"unsigned"=true}, nullable=false)
	 */
	protected $catalogo;

	/**
	 * @var integer
	 *
	 * @ORM\Column(type="smallint", options={"unsigned"=true}, nullable=false)
	 */
	protected $creditos;

	// Determina se esta eh uma copia da entidade original, que pode ser modificada
	private $_copia = false;

	const TIPO_FECHADA = 1;
	const TIPO_SEMI_LIVRE = 2;
	const TIPO_LIVRE = 3;

	/**
	 * Consultar
	 *
	 * @param $param
	 * @return CurriculoEletiva[]
	 */
	public static function Consultar($param) {
		// O cursao usa so os 3 primeiros semestres do curso 28 (ver Curriculo::Consultar), que nao
		// tem creditos de eletivas: os blocos do curso 28 sao dos semestres seguintes
		if($param['curso'] == 51)
			return array();
		$dql = 'SELECT E, C, D FROM '.static::class.' E LEFT JOIN E.conjuntos C LEFT JOIN C.disciplina D INNER JOIN E.curso U LEFT JOIN E.modalidade M WHERE U.numero = :curso ';
		if(empty($param['modalidade'])) {
			$dql .= 'AND M.id_modalidade IS NULL ';
			unset($param['modalidade']);
		} else
			$dql .= 'AND M.sigla = :modalidade ';
		$dql .= 'AND E.catalogo = :catalogo ';
		$dql .= 'ORDER BY E.id_eletivas ASC';
		return self::_EM()->createQuery($dql)
			->setParameters($param)
			->getResult();
	}

	/**
	 * Bate_Eletiva
	 *
	 * Determina se uma $sigla pode ser contada para $eletiva
	 *
	 * @param $eletiva
	 * @param $sigla
	 * @param string $semi
	 * @return bool
	 */
	public static function Bate_Eletiva($eletiva, $sigla, $semi = '?') {
		if($semi === '?')
			$semi = (strpos($eletiva, '-') !== false);
		if($semi === false)
			return ($sigla == $eletiva);
		$len = strlen($eletiva);
		if(strlen($sigla) < $len)
			return false;
		for($i = 0; $i < $len; $i++) {
			if($eletiva[$i] == '-')
				continue;
			if($eletiva[$i] != $sigla[$i])
				return false;
		}
		return true;
	}

	/**
	 * getConjuntos
	 *
	 * @param bool $vazio
	 * @return ArrayCollection
	 */
	public function getConjuntos($vazio = false) {
		$Conjuntos = parent::getConjuntos();
		if(($Conjuntos->isEmpty() === false) || ($vazio === false))
			return $Conjuntos;
		$Conjunto = new CurriculoEletivaConjunto();
		$Conjunto->setSigla('-----');
		return new ArrayCollection(array($Conjunto));
	}

	/**
	 * getTipo
	 *
	 * Determina se eh uma eletiva fechada, livre ou semi livre. A DAC manda os
	 * blocos livres com um conjunto so de hifens.
	 *
	 * @return int
	 */
	public function getTipo() {
		if($this->getConjuntos(false)->isEmpty())
			return self::TIPO_LIVRE;
		$tipo = self::TIPO_SEMI_LIVRE;
		foreach($this->getConjuntos(false) as $Conjunto) {
			if(trim($Conjunto->getSigla(false), '-') === '')
				return self::TIPO_LIVRE;
			if($Conjunto->Fechada())
				$tipo = self::TIPO_FECHADA;
		}
		return $tipo;
	}

	/**
	 * getCuringas
	 *
	 * Quantas posicoes da sigla sao livres no conjunto mais abrangente deste
	 * bloco: 3 para 'MC---' e 4 para 'M----'
	 *
	 * @return int
	 */
	public function getCuringas() {
		$curingas = 0;
		foreach($this->getConjuntos(false) as $Conjunto)
			$curingas = max($curingas, substr_count($Conjunto->getSigla(false), '-'));
		return $curingas;
	}

	/**
	 * Copia
	 *
	 * Se esta ja eh uma copia, retorna-a, caso contraria, cria uma copia e retorna-a
	 *
	 * @return $this|CurriculoEletiva
	 */
	public function Copia() {
		// ToDo: Remover isto
		if($this->_copia === true)
			return $this;
		$Copia = clone $this;
		Base::_EM()->detach($Copia);
		$Copia->_copia = true;
		return $Copia;
	}

}
