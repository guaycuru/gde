<?php

namespace DAC;

use Doctrine\ORM\Mapping as ORM;

/**
 * VwDisciplinas
 *
 * @ORM\Table(name="vw_disciplinas")
 * @ORM\Entity(readOnly=true)
 */
class Disciplina extends Base {
	/**
	 * @var string
	 *
	 * @ORM\Id
	 * @ORM\Column(name="CDISC", type="string", length=7, nullable=false)
	 */
	protected $sigla;

	/**
	 * @var string|null
	 *
	 * @ORM\Id
	 * @ORM\Column(name="TNIVDIS", type="string", length=1, nullable=true)
	 */
	protected $nivel;

	/**
	 * @var int
	 *
	 * @ORM\Id
	 * @ORM\Column(name="DANOCAT", type="smallint", nullable=false)
	 */
	protected $catalogo;

	/**
	 * @var string
	 *
	 * @ORM\Column(name="NOME_DISCI", type="string", length=120, nullable=false)
	 */
	protected $nome;

	/**
	 * @var string|null
	 *
	 * @ORM\Column(name="TIPO_APROV", type="string", length=1, nullable=true, options={"fixed"=true})
	 */
	protected $tipo_aprovacao;

	/**
	 * @var int|null
	 *
	 * @ORM\Column(name="TIPO_OFER_DISCI", type="smallint", nullable=true)
	 */
	protected $tipo_oferecimento;

	/**
	 * @var string|null
	 *
	 * @ORM\Column(name="TIPO_PER", type="string", length=1, nullable=true, options={"fixed"=true})
	 */
	protected $tipo_periodo;

	/**
	 * @var int|null 0: nao (semanal), 1: sim (quinzenal)
	 *
	 * @ORM\Column(name="TIPO_DISCI", type="smallint", nullable=true)
	 */
	protected $quinzenal;

	/**
	 * @var string|null S: sim, N: nao
	 *
	 * @ORM\Column(name="FLAG_EXAME", type="string", length=1, nullable=true, options={"fixed"=true})
	 */
	protected $exame;

	/**
	 * @var int|null
	 *
	 * @ORM\Column(name="NUM_CRED_DISCI", type="smallint", nullable=true)
	 */
	protected $creditos;

	/**
	 * @var int|null
	 *
	 * @ORM\Column(name="CH", type="bigint", nullable=true)
	 */
	protected $carga_horaria;

	/**
	 * @var string
	 *
	 * @ORM\Column(name="COD_DEPTO_DISC", type="string", length=4, nullable=false)
	 */
	protected $departamento = '';

	/**
	 * @var string|null
	 *
	 * @ORM\Column(name="DESC_EMEN", type="text", length=0, nullable=true)
	 */
	protected $ementa;

	/**
	 * @var string|null
	 *
	 * @ORM\Column(name="DESC_BIBL", type="text", length=0, nullable=true)
	 */
	protected $bibliografia;

	/**
	 * @var DisciplinaPreRequisitos[]
	 *
	 * @ORM\OneToMany(targetEntity="DisciplinaPreRequisitos", mappedBy="disciplina")
	 */
	protected $pre_requisitos;

	/**
	 * @var \GDE\Disciplina
	 */
	private $_dado_gde = null;

	/**
	 * @var array|null [sigla|nivel => catalogo mais recente], carregado uma vez por processo
	 */
	private static $_catalogos_recentes = null;

	/**
	 * Catalogo_Mais_Recente
	 *
	 * A view tem uma linha por catalogo, e o GDE guarda uma versao so da
	 * disciplina. Sem escolher qual, cada turma (ligada ao catalogo dela por
	 * ACATDISC) sobrescrevia ementa, bibliografia e creditos com a sua versao
	 * e a ultima processada vencia - a cada noite uma diferente.
	 *
	 * @param string $sigla
	 * @param string $nivel
	 * @return int|null null se a disciplina nao aparece na view
	 */
	public static function Catalogo_Mais_Recente($sigla, $nivel) {
		if(self::$_catalogos_recentes === null) {
			// ~22s para as ~30 mil disciplinas (medido em 2026-12), uma vez por processo
			$linhas = self::_EM()->getConnection()->fetchAllNumeric('SELECT CDISC, TNIVDIS, MAX(DANOCAT) FROM vw_disciplinas GROUP BY CDISC, TNIVDIS');
			self::Definir_Catalogos_Recentes($linhas);
		}
		return self::$_catalogos_recentes[$sigla.'|'.$nivel] ?? null;
	}

	/**
	 * @param array $linhas Lista de [sigla, nivel, catalogo]; null volta a carregar da view
	 */
	public static function Definir_Catalogos_Recentes(?array $linhas) {
		if($linhas === null) {
			self::$_catalogos_recentes = null;
			return;
		}
		self::$_catalogos_recentes = array();
		foreach($linhas as list($sigla, $nivel, $catalogo))
			self::$_catalogos_recentes[$sigla.'|'.$nivel] = intval($catalogo);
	}

	/**
	 * E_Catalogo_Mais_Recente
	 *
	 * @return bool Se esta linha e a versao que o GDE deve guardar
	 */
	public function E_Catalogo_Mais_Recente() {
		$recente = self::Catalogo_Mais_Recente($this->sigla, $this->nivel);
		return ($recente === null) || (intval($this->catalogo) >= $recente);
	}

	/**
	 * @var array [sigla|nivel => \GDE\Disciplina|null], ver GDE_Por_Sigla
	 */
	private static $_gde_por_sigla = array();

	/**
	 * @var array [sigla|nivel => \GDE\Disciplina] criadas neste processo e talvez ainda nao gravadas
	 */
	private static $_novas = array();

	/**
	 * GDE_Por_Sigla
	 *
	 * A Disciplina do GDE para uma sigla e nivel, para quem so precisa dela
	 * para ligar outro dado (curriculo sugerido, eletivas). Procura direto no
	 * GDE (~2ms) e so cai na DAC se a disciplina ainda nao existir la: a
	 * consulta na vw_disciplinas custa ~75ms (medido em 2026-12), e o
	 * dac_cursos fazia uma por sugestao e por eletiva, milhares por catalogo.
	 *
	 * Diferente de FindOneBy(...)->Dado_GDE(), nao atualiza os dados de uma
	 * disciplina que ja existe: isso e trabalho do dac_disciplinas, que roda
	 * antes.
	 *
	 * Guarda o resultado por processo, inclusive a disciplina nova (ainda nao
	 * salva) criada a partir da DAC, para que todas as referencias apontem para
	 * o mesmo objeto.
	 *
	 * @param string $sigla
	 * @param string $nivel
	 * @return \GDE\Disciplina|null null se nao existir nem no GDE nem na DAC
	 */
	public static function GDE_Por_Sigla($sigla, $nivel) {
		$chave = $sigla.'|'.$nivel;
		if(!array_key_exists($chave, self::$_gde_por_sigla)) {
			$Disciplina = \GDE\Disciplina::Por_Sigla($sigla, $nivel, false);
			if($Disciplina === null) {
				$Disciplina_DAC = self::FindOneBy(array('sigla' => $sigla, 'nivel' => $nivel));
				if($Disciplina_DAC !== null)
					$Disciplina = $Disciplina_DAC->Dado_GDE(true, null);
			}
			self::$_gde_por_sigla[$chave] = $Disciplina;
		}
		return self::$_gde_por_sigla[$chave];
	}

	/**
	 * @param $ano
	 * @return DisciplinaPreRequisitos[]
	 */
	public function Pre_Requisitos_Por_Ano($ano): array {
		$Pre_Requisitos = array();
		foreach($this->pre_requisitos as $pre) {
			$inicio = $pre->getAno_Inicio();
			$fim = $pre->getAno_Fim();
			if(($inicio <= $ano) && ($fim == null || $fim >= $ano))
				$Pre_Requisitos[] = $pre;
		}
		return $Pre_Requisitos;
	}

	/**
	 * @param bool $load
	 * @param \GDE\Base|null $Parent
	 * @param false $dirty
	 * @return \GDE\Disciplina|null
	 * @throws \Doctrine\ORM\NonUniqueResultException
	 */
	public function Dado_GDE($load = true, ?\GDE\Base $Parent = null, &$dirty = false): ?\GDE\Disciplina {
		if ($this->_dado_gde === null) {
			$chave = $this->sigla.'|'.$this->nivel;
			$Disciplina = ($load) ? \GDE\Disciplina::Por_Sigla($this->sigla, $this->nivel, false) : null;
			// Cada catalogo e um objeto diferente aqui, mas no GDE a disciplina e uma so
			if(($Disciplina === null) && ($load) && (isset(self::$_novas[$chave])))
				$Disciplina = self::$_novas[$chave];

			$nova = ($Disciplina === null);
			if($nova) {
				$Disciplina = new \GDE\Disciplina();
				$Disciplina->setSigla($this->sigla);
				$Disciplina->setNivel($this->nivel);
				if($load)
					self::$_novas[$chave] = $Disciplina;
				$dirty = true;
			}

			// Disciplina que ja existe so e atualizada pela versao do catalogo
			// mais recente; as outras so servem para ligar o oferecimento
			if(!$nova && !$this->E_Catalogo_Mais_Recente()) {
				$this->_dado_gde = $Disciplina;
				return $Disciplina;
			}

			if($Disciplina->getNome(false) != $this->nome) {
				$Disciplina->setNome($this->nome);
				$dirty = true;
			}

			if($Disciplina->getCreditos(false) != $this->creditos) {
				$Disciplina->setCreditos($this->creditos);
				$dirty = true;
			}

			$quinzenal = ($this->quinzenal == 1);
			if($Disciplina->getQuinzenal(false) !== $quinzenal) {
				$Disciplina->setQuinzenal($quinzenal);
				$dirty = true;
			}

			// Valor cru: getEmenta() tira o HTML por padrao e nunca batia com a DAC
			if($Disciplina->getEmenta(false, false) != $this->ementa) {
				$Disciplina->setEmenta($this->ementa);
				$dirty = true;
			}

			if($Disciplina->getBibliografia(false) != $this->bibliografia) {
				$Disciplina->setBibliografia($this->bibliografia);
				$dirty = true;
			}

			// ToDo: Catalogo, creditos por catalogo, tipo_aprovacao, tipo_oferecimento, tipo_periodo, exame, carga_horaria

			$this->_dado_gde = $Disciplina;
		}
		return $this->_dado_gde;
	}

}
