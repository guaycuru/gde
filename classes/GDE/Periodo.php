<?php

namespace GDE;

use Doctrine\Common\Collections\ArrayCollection;
use Doctrine\ORM\Mapping as ORM;

/**
 * Periodo
 *
 * @ORM\Table(name="gde_periodos", indexes={@ORM\Index(name="tipo", columns={"tipo"})})
 * @ORM\Entity
 */
class Periodo extends Base {
	/**
	 * @var integer
	 *
	 * @ORM\Column(type="smallint", options={"unsigned"=true}, nullable=false)
	 * @ORM\Id
	 */
	protected $id_periodo;

	/**
	 * @var string
	 *
	 * @ORM\Column(type="string", nullable=false)
	 */
	protected $nome;

	const TIPO_NORMAL = 'n';
	const TIPO_ATUAL = 'a';
	/**
	 * @var string
	 *
	 * @ORM\Column(type="string", length=1, options={"default"="n"}, nullable=false)
	 */
	protected $tipo = self::TIPO_NORMAL;

	/**
	 * @var \DateTime
	 *
	 * @ORM\Column(type="date", nullable=true)
	 */
	protected $data_inicio_aulas;

	/**
	 * @var \DateTime
	 *
	 * @ORM\Column(type="date", nullable=true)
	 */
	protected $data_fim_aulas;

	/**
	 * @var \DateTime
	 *
	 * @ORM\Column(type="date", nullable=true)
	 */
	protected $data_caderno_horarios;

	/**
	 * @var \DateTime
	 *
	 * @ORM\Column(type="date", nullable=true)
	 */
	protected $data_desistencia_inicio;

	/**
	 * @var \DateTime
	 *
	 * @ORM\Column(type="date", nullable=true)
	 */
	protected $data_desistencia_fim;

	/**
	 * @var \DateTime
	 *
	 * @ORM\Column(type="date", nullable=true)
	 */
	protected $data_semana_estudos_inicio;

	/**
	 * @var \DateTime
	 *
	 * @ORM\Column(type="date", nullable=true)
	 */
	protected $data_semana_estudos_fim;

	/**
	* @var \DateTime
	*
	* @ORM\Column(type="date", nullable=true)
	*/
	protected $data_exames_inicio;

	/**
	* @var \DateTime
	*
	* @ORM\Column(type="date", nullable=true)
	*/
	protected $data_exames_fim;

	/**
	 * @var \DateTime
	 *
	 * @ORM\Column(type="date", nullable=true)
	 */
	protected $data_matricula_inicio;

	/**
	 * @var \DateTime
	 *
	 * @ORM\Column(type="date", nullable=true)
	 */
	protected $data_matricula_fim;

	/**
	 * @var \DateTime
	 *
	 * @ORM\Column(type="date", nullable=true)
	 */
	protected $data_alteracao_inicio;

	/**
	 * @var \DateTime
	 *
	 * @ORM\Column(type="date", nullable=true)
	 */
	protected $data_alteracao_fim;

	const PERIODO_DESCONHECIDO = 'Desconhecido';
	const PERIODO_DESCONHECIDO_DAC = '??????';
	const PERIODO_FERIAS_VERAO = 0;

	/**
	 * @param null $periodo
	 * @return Periodo
	 * @throws \Doctrine\ORM\ORMException
	 */
	public static function Load($periodo = null) {
		if($periodo == '?') {
			$Periodo = new self;
			$Periodo->markReadOnly();
			$Periodo->id_periodo = null;
			$Periodo->nome = self::PERIODO_DESCONHECIDO;
			$Periodo->tipo = '';
		} else
			$Periodo = parent::Load($periodo);
		return $Periodo;
	}

	/**
	 * Listar
	 *
	 * Retorna a lista de periodos
	 *
	 * @return array
	 */
	public static function Listar() {
		return self::_EM()->createQuery('SELECT P FROM '.static::class.' P ORDER BY P.id_periodo DESC')->getResult();
	}

	/**
	 * getAtual
	 *
	 * Retorna o periodo atual
	 *
	 * @return self
	 * @throws \Doctrine\ORM\NonUniqueResultException
	 */
	public static function getAtual() {
		return self::_EM()->createQuery('SELECT P FROM '.static::class.' P WHERE P.tipo = ?1')
			->setParameter(1, self::TIPO_ATUAL)
			->setMaxResults(1)
			->getOneOrNullResult();
	}

	/**
	 * Escolher_Atual
	 *
	 * O periodo atual e o semestre regular mais recente cujas aulas ja
	 * comecaram. Ele continua atual nas ferias seguintes, ate o proximo
	 * comecar. Ferias de verao nunca viram atual: o planejador e a arvore
	 * partem do periodo atual e esperam um semestre regular.
	 *
	 * @param Periodo[] $Periodos
	 * @param \DateTimeInterface $Hoje
	 * @return Periodo|null
	 */
	public static function Escolher_Atual(array $Periodos, \DateTimeInterface $Hoje) {
		$hoje = $Hoje->format('Y-m-d');
		$Escolhido = null;
		foreach($Periodos as $Periodo) {
			if($Periodo->getSemestre() == self::PERIODO_FERIAS_VERAO)
				continue;
			$inicio = $Periodo->getData_Inicio_Aulas('Y-m-d');
			if($inicio === null || $inicio > $hoje)
				continue;
			if($Escolhido === null || $Periodo->getID(false) > $Escolhido->getID(false))
				$Escolhido = $Periodo;
		}
		return $Escolhido;
	}

	/**
	 * Definir_Atual
	 *
	 * Marca como atual o periodo de Escolher_Atual e desmarca os demais. Nao
	 * mexe em nada se nenhum periodo tem data de inicio das aulas.
	 *
	 * @param \DateTimeInterface $Hoje
	 * @return Periodo|null O periodo atual
	 */
	public static function Definir_Atual(\DateTimeInterface $Hoje) {
		$Atual = self::Escolher_Atual(self::Listar(), $Hoje);
		if($Atual === null)
			return null;
		// So atualiza se houver o que desmarcar: o UPDATE trava as linhas ate o commit
		$param = array(1 => self::TIPO_NORMAL, 2 => $Atual->getID(false));
		$outros = self::_EM()->createQuery('SELECT COUNT(P.id_periodo) FROM '.static::class.' P WHERE P.id_periodo != ?2 AND P.tipo != ?1')
			->setParameters($param)
			->getSingleScalarResult();
		if($outros > 0)
			self::_EM()->createQuery('UPDATE '.static::class.' P SET P.tipo = ?1 WHERE P.id_periodo != ?2 AND P.tipo != ?1')
				->setParameters($param)
				->execute();
		if($Atual->getTipo(false) !== self::TIPO_ATUAL) {
			$Atual->setTipo(self::TIPO_ATUAL);
			$Atual->Save(true);
		}
		return $Atual;
	}

	/**
	 * Periodos_Do_Planejador
	 *
	 * O planejador abre no semestre regular mais recente que ja tem
	 * oferecimentos (o caderno de horarios saiu) e conta como "atual" o
	 * semestre regular anterior a ele. Era isso que se ajustava a mao em
	 * gde_dados a cada semestre.
	 *
	 * @param array $ids_com_oferecimentos id_periodo dos periodos com oferecimentos no GDE
	 * @return array|null [atual, proximo] como strings, ou null se nao ha semestre regular
	 */
	public static function Periodos_Do_Planejador(array $ids_com_oferecimentos) {
		$proximo = null;
		foreach($ids_com_oferecimentos as $id) {
			$id = strval($id);
			if(substr($id, -1) == self::PERIODO_FERIAS_VERAO)
				continue;
			if($proximo === null || intval($id) > intval($proximo))
				$proximo = $id;
		}
		if($proximo === null)
			return null;
		return array(self::Novo(substr($proximo, 0, 4), substr($proximo, 4, 1))->Soma_Semestres(-1), $proximo);
	}

	/**
	 * Id_De_DAC
	 *
	 * Converte ano + periodo da DAC (1, 2, 5 = ferias de verao, 6 = ferias de
	 * inverno) no id_periodo do GDE.
	 *
	 * @param int $ano
	 * @param int $periodo_dac
	 * @return string|null null para periodos que o GDE nao importa (inverno)
	 */
	public static function Id_De_DAC($ano, $periodo_dac) {
		$periodo_dac = intval($periodo_dac);
		if(!in_array($periodo_dac, \DAC\Oferecimento::PERIODOS_SUPORTADOS, true))
			return null;
		$semestre = ($periodo_dac === \DAC\Oferecimento::PERIODO_FERIAS_VERAO) ? self::PERIODO_FERIAS_VERAO : $periodo_dac;
		return intval($ano).$semestre;
	}

	/**
	 * Ids_Com_Oferecimentos_DAC
	 *
	 * Periodos que ja tem oferecimentos na DAC, ou seja, cujo caderno de
	 * horarios ja saiu.
	 *
	 * @param int $ano_minimo
	 * @return string[] id_periodo no formato do GDE
	 */
	public static function Ids_Com_Oferecimentos_DAC($ano_minimo) {
		$linhas = \DAC\Base::_EM()->createQuery('SELECT DISTINCT o.ano, o.periodo FROM DAC\Oferecimento o WHERE o.ano >= ?1')
			->setParameter(1, intval($ano_minimo))
			->getArrayResult();
		$ids = array();
		foreach($linhas as $linha) {
			$id = self::Id_De_DAC($linha['ano'], $linha['periodo']);
			if($id !== null)
				$ids[] = $id;
		}
		return $ids;
	}

	/**
	 * Sincronizaveis
	 *
	 * Quais periodos o cron gde-dac deve sincronizar: os que ja tem
	 * oferecimentos na DAC (o caderno de horarios saiu) e ainda nao terminaram.
	 * Um periodo termina no fim das aulas ou dos exames, o que vier depois, mais
	 * uma margem para pegar notas e matriculas atrasadas. Sem datas no GDE, o
	 * periodo entra (melhor sincronizar a mais do que deixar de mostrar).
	 *
	 * @param string[] $ids_dac Periodos com oferecimentos na DAC (ja convertidos por Id_De_DAC)
	 * @param Periodo[] $Periodos_GDE Indexados por id_periodo
	 * @param \DateTimeInterface $Hoje
	 * @param int $margem_dias
	 * @return string[] Em ordem crescente
	 */
	public static function Sincronizaveis(array $ids_dac, array $Periodos_GDE, \DateTimeInterface $Hoje, $margem_dias = 30) {
		$limite = \DateTimeImmutable::createFromInterface($Hoje)->sub(new \DateInterval('P'.intval($margem_dias).'D'))->format('Y-m-d');
		$ids = array();
		foreach(array_unique($ids_dac) as $id) {
			$Periodo = $Periodos_GDE[$id] ?? null;
			if($Periodo !== null) {
				$fim = max($Periodo->getData_Fim_Aulas('Y-m-d') ?? '', $Periodo->getData_Exames_Fim('Y-m-d') ?? '');
				if($fim !== '' && $fim < $limite)
					continue;
			}
			$ids[] = strval($id);
		}
		sort($ids);
		return $ids;
	}

	/**
	 * Aplicar_Datas
	 *
	 * Preenche as datas vindas do calendario da DAC. Datas ausentes no
	 * calendario nao apagam as do banco.
	 *
	 * @param array $datas [campo sem "data_" => 'Y-m-d'], como CalendarioDAC::Datas_Por_Periodo
	 * @return array [campo => [antes, depois]] so com o que mudou
	 */
	public function Aplicar_Datas(array $datas) {
		$mudancas = array();
		foreach($datas as $campo => $valor) {
			$getter = 'getData_'.ucfirst($campo);
			$setter = 'setData_'.ucfirst($campo);
			$antes = $this->$getter('Y-m-d');
			if($antes === $valor)
				continue;
			$this->$setter($valor);
			$mudancas[$campo] = array($antes, $valor);
		}
		return $mudancas;
	}

	/**
	 * @param $ano
	 * @param $semestre
	 * @return Periodo
	 */
	public static function Novo($ano, $semestre) {
		$Novo = new self();
		$Novo->setId_Periodo($ano.$semestre);
		$nome = ($semestre != self::PERIODO_FERIAS_VERAO) ? $ano.' - '.$semestre.'.&ordm; Semestre' : $ano.' - F&eacute;rias de Ver&atilde;o';
		$Novo->setNome($nome);
		return $Novo;
	}

	// Metodo que passa no cheap check do ProxyGenerator
	public function getId_periodo() {
		return $this->id_periodo;
	}

	/**
	 * getPeriodo
	 *
	 * O campo periodo foi renomeado para id_periodo para seguir o padrao
	 *
	 * @param bool $html
	 * @return mixed
	 */
	public function getPeriodo($html = false) {
		return $this->getID_Periodo($html);
	}

	/**
	 * getNome
	 *
	 * Retorna o nome deste periodo
	 *
	 * @param bool $dac
	 * @return string
	 */
	public function getNome($dac = false) {
		if($dac)
			return $this->getNome_DAC();
		else
			return $this->nome;
	}

	/**
	 * getNome_DAC
	 *
	 * @return string
	 */
	public function getNome_DAC() {
		if($this->getID() == null)
			return self::PERIODO_DESCONHECIDO_DAC;
		return ((substr($this->id_periodo, -1) != 0)
			? substr($this->id_periodo, -1).'S'
			: 'VE').substr($this->id_periodo, 0, 4);
	}

	/**
	 * getAno
	 *
	 * @return integer
	 */
	public function getAno() {
		return intval(substr($this->getId(), 0, 4));
	}

	/**
	 * getAno
	 *
	 * @return integer
	 */
	public function getSemestre() {
		return intval(substr($this->getId(), 4, 1));
	}

	/**
	 * Tem_Inicio_E_Fim
	 *
	 * Retorna se é possível criar o Calendar para o periodo
	 *
	 * @return boolean
	 */
	public function Tem_Inicio_E_Fim() {
		return (($this->getData_Inicio_Aulas() !== null) && ($this->getData_Fim_Aulas() !== null));
	}

	/**
	 * Tem_Calendario
	 *
	 * Retorna se existe alguma data cadastrado para o periodo
	 *
	 * @return bool
	 */
	public function Tem_Calendario() {
		return (
			($this->getData_Desistencia_Inicio() !== null) || ($this->getData_Desistencia_Fim() !== null) ||
			($this->getData_Caderno_Horarios() !== null) || ($this->getData_Semana_Estudos_Inicio() !== null) ||
			($this->getData_Semana_Estudos_Fim() !== null) || ($this->getData_Exames_Inicio() !== null) ||
			($this->getData_Exames_Fim() !== null) || ($this->getData_Matricula_Inicio() !== null) ||
			($this->getData_Matricula_Fim() !== null) || ($this->getData_Alteracao_Inicio() !== null) ||
			($this->getData_Alteracao_Fim() !== null)
		);
	}

	/**
	 * getDatasImportantesHTML
	 *
	 * Cria uma lista
	 *
	 * @return string
	 */
	public function Datas_Importantes_HTML() {
		$ret = '';
		if(!$this->Tem_Calendario()) {
			$ret .= '<input type="checkbox" id="checkbox-datas-importantes" disabled /><label for="checkbox-datas-importantes">Adicionar datas do calendário da UNICAMP</label>';
			$ret .= '<h2>Calendário da UNICAMP não disponível para inserção</h2>';
		} else {
			$ret .= '<input type="checkbox" id="checkbox-datas-importantes" /><label for="checkbox-datas-importantes">Adicionar datas do calendário da UNICAMP</label>';
			$ret .= '<ul id="calendario-unicamp">';
			if(($this->getData_Desistencia_Inicio() !== null) || ($this->getData_Desistencia_Fim() !== null))
				$ret .= '<li>'.$this->getData_Desistencia_Inicio('d/m/Y').' até '.$this->getData_Desistencia_Fim('d/m/Y').' - Último dia para desistência de matrícula em disciplinas</li>';
			if($this->getData_Caderno_Horarios() !== null)
				$ret .= '<li>'.$this->getData_Caderno_Horarios('d/m/Y').' - Divulgação do caderno de horários do próximo semestre</li>';
			if(($this->getData_Semana_Estudos_Inicio() !== null) || ($this->getData_Semana_Estudos_Fim() !== null))
				$ret .= '<li>'.$this->getData_Semana_Estudos_Inicio('d/m/Y').' até '.$this->getData_Semana_Estudos_Fim('d/m/Y').' - Semana de estudos</li>';
			if(($this->getData_Exames_Inicio() !== null) || ($this->getData_Exames_Fim() !== null))
				$ret .= '<li>'.$this->getData_Exames_Inicio('d/m/Y').' até '.$this->getData_Exames_Fim('d/m/Y').' - Exames Finais</li>';
			if(($this->getData_Matricula_Inicio() !== null) || ($this->getData_Matricula_Fim() !== null))
				$ret .= '<li>'.$this->getData_Matricula_Inicio('d/m/Y').' até '.$this->getData_Matricula_Fim('d/m/Y').' - Matrícula em disciplinas do próximo semestre</li>';
			if(($this->getData_Alteracao_Inicio() !== null) || ($this->getData_Alteracao_Fim() !== null))
				$ret .= '<li>'.$this->getData_Alteracao_Inicio('d/m/Y').' até '.$this->getData_Alteracao_Fim('d/m/Y').' - Alteração de matrícula em disciplinas do próximo semestre</li>';
			$ret .= '</ul>';
		}
		return $ret;
	}

	/**
	 * Anterior
	 *
	 * Retorna o periodo anterior ao carregado
	 *
	 * @return self
	 * @throws \Doctrine\ORM\NonUniqueResultException
	 */
	public function Anterior() {
		return self::_EM()->createQuery('SELECT P FROM '.static::class.' P WHERE P.id_periodo < ?1 ORDER BY P.id_periodo DESC')
			->setParameter(1, $this->getID(false))
			->setMaxResults(1)
			->getOneOrNullResult();
	}

	/**
	 * Proximo
	 *
	 * Retorna o proximo periodo depois do carregado
	 *
	 * @return self
	 * @throws \Doctrine\ORM\NonUniqueResultException
	 */
	public function Proximo() {
		return self::_EM()->createQuery('SELECT P FROM '.static::class.' P WHERE P.id_periodo > ?1 ORDER BY P.id_periodo ASC')
			->setParameter(1, $this->getID(false))
			->setMaxResults(1)
			->getOneOrNullResult();
	}

	/**
	 * Anterior_A
	 *
	 * Determina se este Periodo eh anterior a $Periodo
	 *
	 * @param Periodo $Periodo
	 * @return bool
	 */
	public function Anterior_A(Periodo $Periodo) {
		return (
			($this->getAno() < $Periodo->getAno()) ||
			(($this->getAno() == $Periodo->getAno()) && ($this->getSemestre() < $Periodo->getSemestre()))
		);
	}

	/**
	 * Posterior_A
	 *
	 * Determina se este Periodo eh posterior a $Periodo
	 *
	 * @param Periodo $Periodo
	 * @return bool
	 */
	public function Posterior_A(Periodo $Periodo) {
		return (
			($this->getAno() > $Periodo->getAno()) ||
			(($this->getAno() == $Periodo->getAno()) && ($this->getSemestre() > $Periodo->getSemestre()))
		);
	}

	/**
	 * Soma_Semestres
	 *
	 * Calcula o id do Periodo que esta $semestres semestres regulares a frente,
	 * virando o ano quando necessario (ex: 20242 + 1 = 20251)
	 *
	 * @param integer $semestres Quantos semestres a adicionar (pode ser negativo)
	 * @return string O id do novo periodo
	 */
	public function Soma_Semestres($semestres) {
		$semestre = $this->getSemestre();
		// Ferias de verao (S=0) contam como o 1o semestre daquele ano
		if($semestre == self::PERIODO_FERIAS_VERAO)
			$semestre = 1;
		// Posicao absoluta em semestres regulares (2 por ano)
		$pos = ($this->getAno() * 2) + ($semestre - 1) + $semestres;
		return strval(intdiv($pos, 2)).strval(($pos % 2) + 1);
	}

	/**
	 * Adicionar_Semestres
	 *
	 * @param integer $semestres Quantos semestres a adicionar
	 * @return Periodo
	 * @throws \Doctrine\ORM\ORMException
	 */
	public function Adicionar_Semestres($semestres) {
		return self::Load($this->Soma_Semestres($semestres));
	}
}
