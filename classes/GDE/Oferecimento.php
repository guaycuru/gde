<?php

namespace GDE;

use Doctrine\Common\Collections\ArrayCollection;
use Doctrine\ORM\Mapping as ORM;
use Doctrine\ORM\Query\ResultSetMappingBuilder;

/**
 * Oferecimento
 *
 * @ORM\Table(
 *   name="gde_oferecimentos",
 *   indexes={
 *     @ORM\Index(name="turma", columns={"turma"}),
 *     @ORM\Index(name="fechado", columns={"fechado"}),
 *     @ORM\Index(name="periodo_fechado", columns={"id_periodo", "fechado"})
 *   },
 *   uniqueConstraints={
 *     @ORM\UniqueConstraint(name="disciplina_periodo_turma", columns={"id_disciplina", "id_periodo", "turma"})
 *   }
 * )
 * @ORM\Entity
 */
class Oferecimento extends Base {
	/**
	 * @var integer
	 *
	 * @ORM\Column(type="integer", options={"unsigned"=true}, nullable=false)
	 * @ORM\Id
	 * @ORM\GeneratedValue
	 */
	protected $id_oferecimento;

	/**
	 * @var Disciplina
	 *
	 * @ORM\ManyToOne(targetEntity="Disciplina", inversedBy="oferecimentos", cascade={"persist"})
	 * @ORM\JoinColumn(name="id_disciplina", referencedColumnName="id_disciplina")
	 */
	protected $disciplina;

	/**
	 * @var Periodo
	 *
	 * @ORM\ManyToOne(targetEntity="Periodo")
	 * @ORM\JoinColumn(name="id_periodo", referencedColumnName="id_periodo")
	 */
	protected $periodo;

	/**
	 * @var ArrayCollection|Professor[]
	 *
	 * @ORM\ManyToMany(targetEntity="Professor", inversedBy="oferecimentos")
	 * @ORM\JoinTable(name="gde_r_oferecimentos_professores",
	 *      joinColumns={@ORM\JoinColumn(name="id_oferecimento", referencedColumnName="id_oferecimento")},
	 *      inverseJoinColumns={@ORM\JoinColumn(name="id_professor", referencedColumnName="id_professor")}
	 * )
	 */
	protected $professores;

	/**
	 * @var ArrayCollection|OferecimentoReserva[]
	 *
	 * @ORM\OneToMany(targetEntity="OferecimentoReserva", mappedBy="oferecimento", cascade={"persist", "remove"}, orphanRemoval=true)
	 */
	protected $reservas;

	/**
	 * @var ArrayCollection|Dimensao[]
	 *
	 * @ORM\ManyToMany(targetEntity="Dimensao", inversedBy="oferecimentos")
	 * @ORM\JoinTable(name="gde_r_oferecimentos_dimensoes",
	 *      joinColumns={@ORM\JoinColumn(name="id_oferecimento", referencedColumnName="id_oferecimento")},
	 *      inverseJoinColumns={@ORM\JoinColumn(name="id_dimensao", referencedColumnName="id_dimensao")}
	 * )
	 */
	protected $dimensoes;

	/**
	 * @var ArrayCollection|Aluno[]
	 *
	 * @ORM\ManyToMany(targetEntity="Aluno", mappedBy="oferecimentos")
	 */
	protected $alunos;

	/**
	 * @var ArrayCollection|Aluno[]
	 *
	 * @ORM\ManyToMany(targetEntity="Aluno", mappedBy="trancados")
	 */
	protected $alunos_trancados;

	/**
	 * @var string
	 *
	 * @ORM\Column(type="string", length=5, nullable=false)
	 */
	protected $turma;

	/**
	 * @var integer
	 *
	 * @ORM\Column(type="integer", options={"default"=0}, nullable=false)
	 */
	protected $vagas = 0;

	/**
	 * @var boolean
	 *
	 * @ORM\Column(type="boolean", options={"default"=0}, nullable=false)
	 */
	protected $fechado = false;

	/**
	 * Creditos da disciplina no catalogo desta turma (ACATDISC na DAC), que
	 * pode ser diferente do valor atual da disciplina. NULL nas turmas
	 * importadas antes desta coluna existir: aí vale o da disciplina.
	 *
	 * @var integer|null
	 *
	 * @ORM\Column(type="smallint", options={"unsigned"=true}, nullable=true)
	 */
	protected $creditos;

	/**
	 * @var string
	 *
	 * @ORM\Column(type="string", nullable=true)
	 */
	protected $pagina;

	/**
	 * @var integer
	 *
	 * @ORM\Column(type="integer", options={"default"=0}, nullable=false)
	 */
	protected $matriculados = 0;

	const SALA_DESCONHECIDA = '????';

	// ToDo: Remover isto!
	static $ordens_nome = array('Relev&acirc;ncia', 'Sigla e Turma', 'Nome', 'Professor(es)');
	static $ordens_inte = array('`rank`', 'DI.sigla', 'DI.nome', 'P.nome');

	/**
	 * Por_Unique
	 *
	 * Encontra um Oferecimento por disciplina, turma e periodo
	 *
	 * @param Disciplina $Disciplina
	 * @param $turma
	 * @param Periodo $Periodo
	 * @return false|null|Oferecimento
	 */
	public static function Por_Unique(Disciplina $Disciplina, $turma, Periodo $Periodo) {
		return self::FindOneBy(array(
			'disciplina' => $Disciplina,
			'turma' => $turma,
			'periodo' => $Periodo
		));
	}

	/**
	 * Por_Disciplina_Periodo
	 *
	 * Encontra um Oferecimento por disciplina, turma e periodo
	 *
	 * @param Disciplina $Disciplina
	 * @param Periodo $Periodo
	 * @return false|null|Oferecimento
	 */
	public static function Por_Disciplina_Periodo(Disciplina $Disciplina, Periodo $Periodo) {
		return self::FindBy(array(
			'disciplina' => $Disciplina,
			'periodo' => $Periodo
		));
	}

	/**
	 * Consultar
	 *
	 * Efetua uma consulta por Oferecimentos
	 *
	 * @param $param
	 * @param null $ordem
	 * @param null $total
	 * @param int $limit
	 * @param int $start
	 * @return Oferecimento[]
	 * @throws \Doctrine\ORM\NonUniqueResultException
	 */
	public static function Consultar($param, $ordem = null, &$total = null, $limit = -1, $start = -1) {
		$qrs = $jns = array();
		$join_disciplina = false;
		if($ordem == null)
			$ordem = "O.id_oferecimento ASC";
		if(($ordem == "DI.sigla ASC") || ($ordem == "DI.sigla DESC")) {
			$ordem = ($ordem != "DI.sigla DESC") ? "DI.sigla ASC, O.turma ASC" : "DI.sigla DESC, O.turma DESC";
			$join_disciplina = true;
		}
		if(!empty($param['sigla'])) {
			$join_disciplina = true;
			if(strlen($param['sigla']) == 5) {
				$qrs[] = "DI.sigla = :sigla";
			} else {
				$qrs[] = "DI.sigla LIKE :sigla";
				$param['sigla'] = '%' . $param['sigla'] . '%';
			}
		}
		if(!empty($param['disciplina'])) {
			$join_disciplina = true;
			$qrs[] = "DI.id_disciplina = :disciplina";
		}
		if(!empty($param['periodo'])) {
			$qrs[] = "O.periodo = :periodo";
		}
		if(isset($param['fechado'])) {
			$qrs[] = "O.fechado = :fechado";
		}
		if((!empty($param['sigla'])) || (!empty($param['nome'])) || (!empty($param['creditos'])) || (!empty($param['instituto'])) || (!empty($param['nivel'])) || ($ordem == "DI.nome ASC") || ($ordem == "DI.nome DESC"))
			$join_disciplina = true;
		if($join_disciplina === true)
			$jns[] = "JOIN O.disciplina AS DI";
		if(!empty($param['nome'])) {
			$qrs[] = "DI.nome LIKE :nome";
			$param['nome'] = '%'.str_replace(' ', '%', $param['nome']).'%';
		}
		if(!empty($param['creditos']))
			$qrs[] = "DI.creditos = :creditos";
		if(!empty($param['instituto']))
			$qrs[] = "DI.instituto = :instituto";
		if(!empty($param['nivel'])) {
			if(is_array($param['nivel']))
				$qrs[] = "DI.nivel IN (:nivel)";
			else
				$qrs[] = "DI.nivel = :nivel";
		}
		if(isset($param['turma']))
			$qrs[] = "O.turma = :turma";
		if(!empty($param['professor'])) {
			$qrs[] = "P.nome LIKE :professor";
			$param['professor'] = '%'.str_replace(' ', '%', $param['professor']).'%';
		}
		if(!empty($param['professor']) || ($ordem == "P.nome ASC") || ($ordem == "P.nome DESC"))
			$jns[] = "JOIN O.professores AS P";
		if((!empty($param['dia'])) || (!empty($param['horario'])) || (!empty($param['sala'])))
			$jns[] = "JOIN O.dimensoes AS D";
		if(!empty($param['dia']))
			$qrs[] = "D.dia = :dia";
		if(!empty($param['horario']))
			$qrs[] = "D.horario = :horario";
		if(!empty($param['sala'])) {
			$jns[] = "JOIN D.sala AS S";
			$qrs[] = "S.nome LIKE :sala";
		}
		$joins = (count($jns) > 0) ? implode(" ", $jns) : null;
		$where = (count($qrs) > 0) ? " WHERE ".implode(" AND ", $qrs) : "";
		// So vincula os parametros que realmente viraram placeholders no DQL acima - $param pode conter
		// chaves extras (ex: um filtro que "limpou" para vazio e nao gerou condicao), o que faz o Doctrine
		// estourar "Too many parameters" se passarmos $param inteiro.
		preg_match_all('/:(\w+)/', implode(" ", $qrs), $matches);
		$bind = array_intersect_key($param, array_flip($matches[1]));
		if($total !== null) {
			$dqlt = "SELECT COUNT(DISTINCT O.id_oferecimento) FROM ".static::class." AS O ".$joins.$where;
			$queryt = self::_EM()->createQuery($dqlt)->setParameters($bind);
			if((!defined('FORCE_NO_CACHE')) && (defined('CONFIG_RESULT_CACHE')) && (CONFIG_RESULT_CACHE === true) && (RESULT_CACHE_AVAILABLE === true))
				$queryt->enableResultCache(CONFIG_RESULT_CACHE_TTL);
			$total = $queryt->getSingleScalarResult();
		}
		$dql = "SELECT DISTINCT O".(($join_disciplina) ? ", DI" : "")." FROM ".static::class." AS O ".$joins.$where." ORDER BY ".$ordem;
		$query = self::_EM()->createQuery($dql)->setParameters($bind);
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
	 * @return Oferecimento[]
	 * @throws \Doctrine\ORM\NonUniqueResultException
	 */
	public static function Consultar_Simples($q, $ordem = null, &$total = null, $limit = -1, $start = -1) {
		// ToDo: Pegar nome da tabela das annotations
		$limit = intval($limit);
		$start = intval($start);
		$por_sigla = ((preg_match('/^[a-z ]{2}\d{3}$/i', $q) > 0) || (mb_strlen($q) < CONFIG_FT_MIN_LENGTH));
		$com_rank = (($por_sigla === false) && (CONFIG_FTS_ENABLED !== false));

		// Uma turma pode ter varios professores: a tabela deles nunca entra num JOIN
		// direto, senao a mesma turma sai repetida e a contagem e as paginas furam
		$professores = " FROM `gde_r_oferecimentos_professores` AS OP INNER JOIN `gde_professores` AS P ON (P.`id_professor` = OP.`id_professor`) ";
		$sentido = (($ordem !== null) && (substr($ordem, -5) == ' DESC')) ? 'DESC' : 'ASC';
		if($ordem == "DI.sigla ASC" || $ordem == "DI.sigla DESC")
			$ordem = "DI.`sigla` ".$sentido.", O.`turma` ".$sentido;
		elseif($ordem == "DI.nome ASC" || $ordem == "DI.nome DESC")
			$ordem = "DI.`nome` ".$sentido;
		elseif($ordem == "P.nome ASC" || $ordem == "P.nome DESC")
			$ordem = "(SELECT MIN(P.`nome`)".$professores."WHERE OP.`id_oferecimento` = O.`id_oferecimento`) ".$sentido;
		else {
			if($com_rank)
				$rank = ($ordem == null || $ordem == '`rank` DESC') ? "F.`rank` DESC, " : "F.`rank` ASC, ";
			else
				$rank = "";
			$ordem = (($ordem == '`rank` DESC') || (($com_rank) && ($ordem == null)))
				? $rank."O.`id_periodo` DESC, DI.`sigla` ASC, O.`turma` ASC"
				: $rank."O.`id_periodo` ASC, DI.`sigla` DESC, O.`turma` DESC";
		}
		$ordem .= ", O.`id_oferecimento` DESC"; // Desempate, para a paginacao ser estavel

		$from = " FROM `gde_oferecimentos` AS O INNER JOIN `gde_disciplinas` AS DI ON (DI.`id_disciplina` = O.`id_disciplina`)";
		if($por_sigla) {
			$from .= " WHERE DI.`sigla` LIKE :q";
			$q = $q.'%';
		} elseif($com_rank === false) {
			$from .= " WHERE DI.`sigla` LIKE :q OR DI.`nome` LIKE :q OR EXISTS (SELECT 1".$professores."WHERE OP.`id_oferecimento` = O.`id_oferecimento` AND P.`nome` LIKE :q)";
			$q = '%'.str_replace(' ', '%', $q).'%';
		} else {
			$q = Util::String_FTS($q);
			$from .= " INNER JOIN (SELECT X.`id_oferecimento`, MAX(X.`rank`) AS `rank` FROM (".
				"(SELECT OP.`id_oferecimento`, MATCH(P.`nome`) AGAINST(:q) AS `rank`".$professores."WHERE MATCH(P.`nome`) AGAINST(:q IN BOOLEAN MODE)) ".
				"UNION ALL ".
				"(SELECT O2.`id_oferecimento`, MATCH(D2.`sigla`, D2.`nome`) AGAINST(:q) AS `rank` FROM `gde_oferecimentos` AS O2 INNER JOIN `gde_disciplinas` AS D2 ON (D2.`id_disciplina` = O2.`id_disciplina`) WHERE MATCH(D2.`sigla`, D2.`nome`) AGAINST(:q IN BOOLEAN MODE))".
				") AS X GROUP BY X.`id_oferecimento`) AS F ON (F.`id_oferecimento` = O.`id_oferecimento`)";
		}
		if($total !== null)
			$sqlt = "SELECT COUNT(*) AS `total`".$from;
		$sql = "SELECT O.*".$from." ORDER BY ".$ordem;
		if($limit > 0) {
			if($start > 0)
				$sql .= " LIMIT ".$start.",".$limit;
			else
				$sql .= " LIMIT ".$limit;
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
		$rsm->addRootEntityFromClassMetadata(static::class, 'O');
		$query = self::_EM()->createNativeQuery($sql, $rsm);
		$query->setParameter('q', $q);
		if((!defined('FORCE_NO_CACHE')) && (defined('CONFIG_RESULT_CACHE')) && (CONFIG_RESULT_CACHE === true) && (RESULT_CACHE_AVAILABLE === true))
			$query->enableResultCache(CONFIG_RESULT_CACHE_TTL);
		return $query->getResult();
	}

	/**
	 * Fechar_Ausentes
	 *
	 * Fecha as turmas abertas do periodo que nao vieram da DAC (canceladas ou
	 * renomeadas). Se faltarem muitas, o provavel e que a DAC veio incompleta, e
	 * nenhuma e fechada. Se a turma voltar, a sincronizacao a reabre.
	 *
	 * @param int $id_periodo
	 * @param integer[] $ids_vistos As que vieram
	 * @return int|false Quantas foram fechadas, ou false se faltaram demais
	 */
	public static function Fechar_Ausentes($id_periodo, array $ids_vistos) {
		$abertas = array_column(self::_EM()->createQuery('SELECT O.id_oferecimento AS id FROM '.static::class.' O WHERE O.periodo = ?1 AND O.fechado = FALSE')
			->setParameter(1, $id_periodo)
			->getScalarResult(), 'id');
		$ausentes = array_values(array_diff($abertas, $ids_vistos));
		if(count($ausentes) == 0)
			return 0;
		if((count($ids_vistos) == 0) || (count($ausentes) > max(5, count($abertas) * 0.1)))
			return false;
		return self::_EM()->createQuery('UPDATE '.static::class.' O SET O.fechado = TRUE WHERE O.id_oferecimento IN (?1)')
			->setParameter(1, $ausentes)
			->execute();
	}

	/**
	 * Por_Disciplinas
	 *
	 * Turmas de varias disciplinas num periodo, ja com docentes, horarios, salas
	 * e reservas. Uma consulta por colecao, para nao multiplicar as linhas.
	 *
	 * @param integer[] $ids_disciplinas
	 * @param integer $id_periodo
	 * @return array Lista de Oferecimento, em ordem de turma, por id da disciplina
	 */
	public static function Por_Disciplinas(array $ids_disciplinas, $id_periodo) {
		$Lista = array();
		if(count($ids_disciplinas) == 0)
			return $Lista;
		$Oferecimentos = array();
		// O usuario do docente (e a configuracao dele) vem junto porque o Doctrine buscaria um a um
		foreach(array(
			'O, D, P, U, C' => 'JOIN O.disciplina D LEFT JOIN O.professores P LEFT JOIN P.usuario U LEFT JOIN U.config C',
			'O, H, S' => 'LEFT JOIN O.dimensoes H LEFT JOIN H.sala S',
			'O, R, C' => 'LEFT JOIN O.reservas R LEFT JOIN R.curso C'
		) as $campos => $joins)
			$Oferecimentos = self::_EM()->createQuery('SELECT '.$campos.' FROM '.static::class.' O '.$joins.' WHERE O.disciplina IN (?1) AND O.periodo = ?2 ORDER BY O.turma ASC, O.id_oferecimento ASC')
				->setParameter(1, array_values($ids_disciplinas))
				->setParameter(2, $id_periodo)
				->getResult();
		foreach($Oferecimentos as $Oferecimento)
			$Lista[$Oferecimento->getDisciplina()->getId()][] = $Oferecimento;
		return $Lista;
	}

	/**
	 * getSigla
	 *
	 * Retorna a sigla da Disciplina deste Oferecimento
	 *
	 * @param bool $html
	 * @return null
	 */
	public function getSigla($html = false) {
		if($this->getDisciplina(false) === null)
			return null;
		return $this->getDisciplina()->getSigla($html);
	}

	/**
	 * getCreditos_Turma
	 *
	 * @return int|null O valor gravado na turma, sem cair no da disciplina
	 */
	public function getCreditos_Turma() {
		$creditos = parent::getCreditos(false);
		return ($creditos !== null) ? intval($creditos) : null;
	}

	/**
	 * getCreditos
	 *
	 * Os creditos que esta turma vale: os do catalogo dela, ou os da
	 * disciplina se a turma e anterior a coluna.
	 *
	 * @param bool $html
	 * @param bool $vazio Devolve Disciplina::CREDITOS_VAZIO em vez de null
	 * @return int|string|null
	 */
	public function getCreditos($html = false, $vazio = false) {
		$creditos = parent::getCreditos(false);
		if($creditos !== null)
			return ($html) ? htmlspecialchars(strval($creditos)) : $creditos;
		if($this->getDisciplina(false) === null)
			return (($html || $vazio) ? Disciplina::CREDITOS_VAZIO : null);
		return $this->getDisciplina()->getCreditos($html, $vazio);
	}

	/**
	 * getProfessores
	 *
	 * Retorna a lista de Professores deste Oferecimento
	 *
	 * @param bool $formatado
	 * @param string $cola
	 * @return ArrayCollection|Professor[]|string
	 */
	public function getProfessores($formatado = false, $cola = ', ') {
		if($formatado === false)
			return parent::getProfessores();

		$Professores = parent::getProfessores();
		if(count($Professores) == 0)
			return "Desconhecido";

		$professores = array();
		foreach($Professores as $Professor)
			$professores[] = '<a href="'.CONFIG_URL.'perfil/?professor='.$Professor->getID().'">'.$Professor->getNome(true).'</a>';
		return implode($cola, $professores);
	}

	/**
	 * getReservas
	 *
	 * Retorna a lista de Reservas deste Oferecimento, opcionalmente formatadas (HTML)
	 *
	 * @param bool $formatado
	 * @return OferecimentoReserva[]|string
	 */
	public function getReservas($formatado = false) {
		$Reservas = parent::getReservas();
		if($formatado === false)
			return $Reservas;
		else {
			if($Reservas->count() == 0)
				return 'N&atilde;o Dispon&iacute;vel';
			if($Reservas->first()->getCurso(false) === null)
				return 'Sem Reservas';
			else {
				$lista = array();
				foreach($Reservas as $Reserva)
					$lista[] = $Reserva->getCurso(true)->getNome(true)." (".$Reserva->getCurso(true)->getNumero(true).")".(($Reserva->getCatalogo(false) != null) ? " / ".$Reserva->getCatalogo(true) : null);
				return implode("<br />", $lista);
			}
		}
	}

	/**
	 * Monta_Horario
	 *
	 * Organiza as Dimensoes deste Oferecimento
	 *
	 * @return array
	 */
	public function Monta_Horario() {
		$Lista = array();
		foreach($this->getDimensoes() as $Dimensao)
			$Lista[$Dimensao->getDia()][$Dimensao->getHorario()] = $Dimensao->getSala(true)->getNome(true);
		return $Lista;
	}

	/**
	 * Lista_Horario
	 *
	 * Retorna uma lista das Dimensoes deste Oferecimento
	 *
	 * @param bool $cru
	 * @return array
	 */
	public function Lista_Horarios($cru = false) {
		$Lista = array();
		foreach($this->getDimensoes() as $Dimensao)
			$Lista[] = ($cru) ? $Dimensao->getDia().sprintf("%02d", $Dimensao->getHorario()) : array($Dimensao->getDia(), $Dimensao->getHorario(), $Dimensao->getSala(true)->getNome(true));
		return $Lista;
	}

	/**
	 * Formata_Horario
	 *
	 * Retorna um horario formatado para este Oferecimento
	 *
	 * @param $Horario
	 * @param $dia
	 * @param $horario
	 * @return string
	 */
	public static function Formata_Horario($Horario, $dia, $horario) {
		if((!array_key_exists($dia, $Horario)) || (!array_key_exists($horario, $Horario[$dia])))
			return '-';
		if(($Horario[$dia][$horario] == self::SALA_DESCONHECIDA) || ($Horario[$dia][$horario] == null))
			return ($Horario[$dia][$horario] != null) ? $Horario[$dia][$horario] : self::SALA_DESCONHECIDA;
		return "<a href=\"".CONFIG_URL."sala/".$Horario[$dia][$horario]."/\">".$Horario[$dia][$horario]."</a>";
	}

	/**
	 * Viola_Reserva
	 *
	 * Determina se $Usuario cursar este Oferecimento violaria alguma reserva
	 *
	 * @param Usuario $Usuario
	 * @return bool
	 */
	public function Viola_Reserva(Usuario $Usuario) {
		if(count($this->getReservas()) == 0)
			return false;
		foreach($this->getReservas() as $Reserva) {
			if(
				($Reserva->getCurso(false) === null) ||
				(
					($Reserva->getCurso(true)->getID() == $Usuario->getCurso(true)->getID()) &&
					(($Reserva->getCatalogo(false) == null) || ($Reserva->getCatalogo(false) == $Usuario->getCatalogo(false)))
				)
			) {
				return false;
			}
		}
		return true;
	}

	/**
	 * Desistencias
	 *
	 * Retorna o numero de Alunos que trancaram este Oferecimento
	 *
	 * @return integer
	 * @throws \Doctrine\ORM\NonUniqueResultException
	 */
	public function Desistencias() {
		$dqlt = "SELECT COUNT(A) FROM ".static::class." AS O JOIN O.alunos_trancados AS A WHERE O.id_oferecimento = :id_oferecimento";
		$queryt = self::_EM()->createQuery($dqlt)->setParameters(array('id_oferecimento' => $this->getID()));
		if((!defined('FORCE_NO_CACHE')) && (defined('CONFIG_RESULT_CACHE')) && (CONFIG_RESULT_CACHE === true) && (RESULT_CACHE_AVAILABLE === true))
			$queryt->enableResultCache(CONFIG_RESULT_CACHE_TTL);
		return $queryt->getSingleScalarResult();
	}

	/**
	 * @param bool $agrupar
	 * @return array
	 */
	public function Eventos($agrupar = false) {
		$Lista = array();
		$fh = $lh = null;
		$Horarios = $this->Monta_Horario();
		ksort($Horarios);
		foreach($Horarios as $dia => $Resto) {
			ksort($Resto);
			$horarios = array_keys($Resto);
			sort($horarios);
			$ch = count($horarios);
			$fh = $lh = $horarios[0];
			$sala = $salan = strtoupper((string)$Resto[$horarios[0]]);
			$j = 1;
			for($i = 1; $i < $ch; $i++) {
				if(($horarios[$i] == $fh + $j) && (($agrupar === true) || (strtoupper((string)$Resto[$horarios[$i]]) == $sala))) {
					if(strtoupper((string)$Resto[$horarios[$i]]) != $sala) {
						$sala = strtoupper((string)$Resto[$horarios[$i]]);
						$salan .= '/'.$sala;
					}
					$lh = $horarios[$i];
					$j++;
				} else {
					$Lista[] = array('id' => $this->getID(), 'title' => $this->getSigla().' '.$this->getTurma().' '.$salan, 'start' => '2003-12-0'.($dia-1).'T'.sprintf("%02d", $fh).':00:00-03:00', 'end' => '2003-12-0'.($dia-1).'T'.sprintf("%02d", ($lh+1)).':00:00-03:00');
					$fh = $lh = $horarios[$i];
					$j = 1;
					$sala = $salan = strtoupper((string)$Resto[$horarios[$i]]);
				}
			}
			$Lista[] = array('id' => $this->getID(), 'title' => $this->getSigla().' '.$this->getTurma().' '.$salan, 'start' => '2003-12-0'.($dia-1).'T'.sprintf("%02d", $fh).':00:00-03:00', 'end' => '2003-12-0'.($dia-1).'T'.sprintf("%02d", ($lh+1)).':00:00-03:00');
		}
		return $Lista;
	}

	public function Professores($html = false, $cola = ', ') {
		$professores = array();
		foreach($this->getProfessores(false) as $Professor)
			$professores[] = $Professor->getNome($html);
		return implode($cola, $professores);
	}

	/**
	 * Dados dos professores deste oferecimento, com as medias das avaliacoes
	 *
	 * Os dois ultimos parametros funcionam como cache entre chamadas, para nao
	 * recalcular a media do mesmo professor varias vezes
	 *
	 * @param AvaliacaoPergunta[] $Perguntas
	 * @param array $media_professor Medias gerais, por id de professor
	 * @param array $media_prof_disci Medias por id de professor e de disciplina
	 * @return array
	 */
	public function Dados_Professores(array $Perguntas, array &$media_professor = array(), array &$media_prof_disci = array()) {
		$id_disciplina = $this->getDisciplina()->getId_Disciplina();
		$professores = array();
		foreach($this->getProfessores(false) as $Professor) {
			if(!isset($media_professor[$Professor->getID()])) {
				$Media = $Perguntas[0]->getMedia($Professor->getID(), null);
				$mediap = ($Media['v'] >= CONFIG_AVALIACAO_MINIMO) ? round($Media['w'] * 10) : -1;
				$media_professor[$Professor->getID()] = $mediap;
			} else
				$mediap = $media_professor[$Professor->getID()];
			if(!isset($media_prof_disci[$Professor->getID()][$id_disciplina])) {
				$Media = $Perguntas[1]->getMedia($Professor->getID(), $id_disciplina);
				$media1 = ($Media['v'] >= CONFIG_AVALIACAO_MINIMO) ? round($Media['w'] * 10) : -1;
				$media_prof_disci[$Professor->getID()][$id_disciplina][1] = $media1;
				$Media = $Perguntas[2]->getMedia($Professor->getID(), $id_disciplina);
				$media2 = ($Media['v'] >= CONFIG_AVALIACAO_MINIMO) ? round($Media['w'] * 10) : -1;
				$media_prof_disci[$Professor->getID()][$id_disciplina][2] = $media2;
				$Media = $Perguntas[3]->getMedia($Professor->getID(), $id_disciplina);
				$media3 = ($Media['v'] >= CONFIG_AVALIACAO_MINIMO) ? round($Media['w'] * 10) : -1;
				$media_prof_disci[$Professor->getID()][$id_disciplina][3] = $media3;
			} else {
				$media1 = $media_prof_disci[$Professor->getID()][$id_disciplina][1];
				$media2 = $media_prof_disci[$Professor->getID()][$id_disciplina][2];
				$media3 = $media_prof_disci[$Professor->getID()][$id_disciplina][3];
			}
			$professores[] = array(
				'nome' => $Professor->getNome(true),
				'mediap' => $mediap,
				'media1' => $media1,
				'media2' => $media2,
				'media3' => $media3
			);
		}
		return $professores;
	}

	/**
	 * Dados deste oferecimento no formato esperado pelo planejador
	 *
	 * @param array $professores Vide Dados_Professores()
	 * @param string $cor Cor do bloco no calendario
	 * @param bool $adicionado Se ja faz parte do planejamento
	 * @param Usuario|null $Usuario Se informado, inclui a checagem de reserva
	 * @param bool $vagas_html Se as vagas devem passar por htmlspecialchars
	 * @return array
	 */
	public function Dados_Planejador(array $professores, $cor, $adicionado = false, ?Usuario $Usuario = null, $vagas_html = false) {
		$vagas = ($vagas_html) ? $this->getVagas(true) : $this->getVagas();
		$dados = array(
			'id' => $this->getID(),
			'siglan' => $this->getSigla(true),
			'turma' => $this->getTurma(true),
			'professor' => $this->Professores(true),
			'vagas' => $vagas,
			'fechado' => $this->getFechado(),
			'link' => $this->getSigla(false).' '.$this->getTurma(true).' ('.$vagas.')',
			'horarios' => $this->Lista_Horarios(true),
			'professores' => $professores,
			'possivel' => !$this->getFechado(),
			'adicionado' => $adicionado
		);
		if($Usuario !== null)
			$dados['viola_reserva'] = $this->Viola_Reserva($Usuario);
		$dados['eventSources'] = array(
			'events' => $this->Eventos(true),
			'editable' => false,
			'textColor' => '#000000',
			'color' => $cor
		);
		$dados['Amigos'] = array();
		$dados['total'] = -1;
		return $dados;
	}

	public function Atualiza_Numero_Matriculados() {
		$this->setMatriculados($this->alunos->count());
	}

}
