<?php

namespace GDE;

use Doctrine\Common\Collections\ArrayCollection;
use Doctrine\Common\Collections\Criteria;
use Doctrine\ORM\Mapping as ORM;
use Doctrine\ORM\PersistentCollection;
use Doctrine\ORM\Query\ResultSetMappingBuilder;

/**
 * Usuario
 *
 * @ORM\Table(
 *   name="gde_usuarios",
 *   indexes={
 *     @ORM\Index(name="ativo", columns={"ativo"}),
 *     @ORM\Index(name="compartilha_arvore", columns={"compartilha_arvore"}),
 *     @ORM\Index(name="ultimo_acesso", columns={"ultimo_acesso"})
 *   }
 * )
 * @ORM\Entity
 */
class Usuario extends Base {
	/**
	 * @var integer
	 *
	 * @ORM\Column(type="integer", options={"unsigned"=true}, nullable=false)
	 * @ORM\Id
	 * @ORM\GeneratedValue
	 */
	protected $id_usuario;

	/**
	 * @var ArrayCollection|UsuarioAmigo[]
	 *
	 * @ORM\OneToMany(targetEntity="UsuarioAmigo", mappedBy="usuario", cascade={"remove"})
	 */
	protected $amigos;

	/**
	 * @var ArrayCollection|Aluno[]
	 *
	 * @ORM\ManyToMany(targetEntity="Aluno")
	 * @ORM\JoinTable(name="gde_r_usuarios_favoritos",
	 *      joinColumns={@ORM\JoinColumn(name="id_usuario", referencedColumnName="id_usuario")},
	 *      inverseJoinColumns={@ORM\JoinColumn(name="ra", referencedColumnName="ra")}
	 * )
	 */
	protected $favoritos;

	/**
	 * @var UsuarioConfig
	 *
	 * @ORM\OneToOne(targetEntity="UsuarioConfig", mappedBy="usuario", cascade={"persist", "remove"})
	 */
	protected $config;

	/**
	 * @var Aluno
	 *
	 * @ORM\OneToOne(targetEntity="Aluno", inversedBy="usuario")
	 * @ORM\JoinColumn(name="ra", referencedColumnName="ra")
	 */
	protected $aluno;

	/**
	 * @var Professor
	 *
	 * @ORM\OneToOne(targetEntity="Professor", inversedBy="usuario")
	 * @ORM\JoinColumn(name="id_professor", referencedColumnName="id_professor")
	 */
	protected $professor;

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
	 * @var ArrayCollection|UsuarioEliminada[]
	 *
	 * @ORM\OneToMany(targetEntity="UsuarioEliminada", mappedBy="usuario", cascade={"remove"})
	 */
	protected $eliminadas;

	/**
	 * @var ArrayCollection|UsuarioEmprego[]
	 *
	 * @ORM\OneToMany(targetEntity="UsuarioEmprego", mappedBy="usuario", cascade={"persist", "remove"})
	 */
	protected $empregos;

	/**
	 * @var ArrayCollection|Planejado[]
	 *
	 * @ORM\OneToMany(targetEntity="Planejado", mappedBy="usuario", cascade={"remove"})
	 */
	protected $planejados;

	/**
	 * @var ArrayCollection|AvaliacaoResposta[]
	 *
	 * @ORM\OneToMany(targetEntity="AvaliacaoResposta", mappedBy="usuario")
	 */
	protected $avaliacao_respostas;

	/**
	 * @var ArrayCollection|EnqueteOpcao[]
	 *
	 * @ORM\ManyToMany(targetEntity="EnqueteOpcao", inversedBy="usuarios")
	 * @ORM\JoinTable(name="gde_r_usuarios_enquetes_opcoes",
	 *      joinColumns={@ORM\JoinColumn(name="id_usuario", referencedColumnName="id_usuario")},
	 *      inverseJoinColumns={@ORM\JoinColumn(name="id_opcao", referencedColumnName="id_opcao")}
	 * )
	 */
	protected $enquetes_opcoes;

	/**
	 * @var ArrayCollection|Evento[]
	 *
	 * @ORM\OneToMany(targetEntity="Evento", mappedBy="usuario", cascade={"remove"})
	 */
	protected $eventos;

	/**
	 * @var ArrayCollection|UsuarioToken[]
	 *
	 * @ORM\OneToMany(targetEntity="UsuarioToken", mappedBy="usuario", cascade={"remove"})
	 */
	protected $tokens;

	/**
	 * @var string
	 *
	 * @ORM\Column(type="string", unique=true, nullable=false)
	 */
	protected $login;

	/**
	 * @var string
	 *
	 * @ORM\Column(type="string", nullable=true)
	 */
	protected $senha;

	/**
	 * @var string
	 *
	 * @ORM\Column(type="string", nullable=true)
	 */
	protected $nome;

	/**
	 * @var string
	 *
	 * @ORM\Column(type="string", nullable=true)
	 */
	protected $sobrenome;

	/**
	 * @var string
	 *
	 * @ORM\Column(type="string", unique=true, nullable=true)
	 */
	protected $email;

	/**
	 * @var string
	 *
	 * @ORM\Column(type="string", length=1, nullable=true)
	 */
	protected $nivel;

	/**
	 * @var integer
	 *
	 * @ORM\Column(type="smallint", nullable=true)
	 */
	protected $catalogo;

	/**
	 * @var integer
	 *
	 * @ORM\Column(type="smallint", nullable=true)
	 */
	protected $ingresso;

	/**
	 * @var string
	 *
	 * @ORM\Column(type="string", length=1, nullable=true)
	 */
	protected $sexo;

	/**
	 * @var string
	 *
	 * @ORM\Column(type="string", length=16, nullable=true)
	 */
	protected $foto;

	/**
	 * @var \DateTime
	 *
	 * @ORM\Column(type="date", nullable=true)
	 */
	protected $data_nascimento;

	/**
	 * @var string
	 *
	 * @ORM\Column(type="string", nullable=true)
	 */
	protected $apelido;

	/**
	 * @var string
	 *
	 * @ORM\Column(type="string", nullable=true)
	 */
	protected $status;

	/**
	 * @var string
	 *
	 * @ORM\Column(type="string", nullable=true)
	 */
	protected $orkut;

	/**
	 * @var string
	 *
	 * @ORM\Column(type="string", nullable=true)
	 */
	protected $gtalk;

	/**
	 * @var string
	 *
	 * @ORM\Column(type="string", nullable=true)
	 */
	protected $msn;

	/**
	 * @var string
	 *
	 * @ORM\Column(type="string", nullable=true)
	 */
	protected $blog;

	/**
	 * @var string
	 *
	 * @ORM\Column(type="string", nullable=true)
	 */
	protected $facebook;

	/**
	 * @var string
	 *
	 * @ORM\Column(type="string", nullable=true)
	 */
	protected $twitter;

	/**
	 * @var string
	 *
	 * @ORM\Column(type="string", nullable=true)
	 */
	protected $cidade;

	/**
	 * @var string
	 *
	 * @ORM\Column(type="string", length=2, nullable=true)
	 */
	protected $estado;

	/**
	 * @var string
	 *
	 * @ORM\Column(type="string", length=1, nullable=true)
	 */
	protected $estado_civil;

	/**
	 * @var string
	 *
	 * @ORM\Column(type="text", nullable=true)
	 */
	protected $mais;

	/**
	 * @var string
	 *
	 * @ORM\Column(type="string", length=1, options={"default"=1}, nullable=false)
	 */
	protected $compartilha_arvore = 't';

	/**
	 * @var boolean
	 *
	 * @ORM\Column(type="boolean", options={"default"=0}, nullable=true)
	 */
	protected $procurando_emprego;

	/**
	 * @var string
	 *
	 * @ORM\Column(type="text", nullable=true)
	 */
	protected $exp_profissionais;

	/**
	 * @var string
	 *
	 * @ORM\Column(type="text", nullable=true)
	 */
	protected $hab_pessoais;

	/**
	 * @var string
	 *
	 * @ORM\Column(type="text", nullable=true)
	 */
	protected $esp_tecnicas;

	/**
	 * @var string
	 *
	 * @ORM\Column(type="text", nullable=true)
	 */
	protected $info_profissional;

	/**
	 * @var string
	 *
	 * @ORM\Column(type="string", length=1, options={"default"=1}, nullable=false)
	 */
	protected $compartilha_horario = 't';

	/**
	 * @var \DateTime
	 *
	 * @ORM\Column(type="date", nullable=true)
	 */
	protected $mudanca_horario;

	/**
	 * @var \DateTime
	 *
	 * @ORM\Column(type="datetime", nullable=true)
	 */
	protected $ultimo_acesso;

	/**
	 * @var \DateTime
	 *
	 * @ORM\Column(type="datetime", nullable=true)
	 */
	protected $data_cadastro;

	/**
	 * @var boolean
	 *
	 * @ORM\Column(type="boolean", options={"default"=0}, nullable=false)
	 */
	protected $email_validado = false;

	// ToDo: Contants
	/**
	 * @var string
	 *
	 * @ORM\Column(type="string", length=1, options={"default"="d"}, nullable=false)
	 */
	protected $chat_status = 'd';

	/**
	 * @var boolean
	 *
	 * @ORM\Column(type="boolean", options={"default"=0}, nullable=false)
	 */
	protected $ativo = false;

	/**
	 * @var boolean
	 *
	 * @ORM\Column(type="boolean", options={"default"=0}, nullable=false)
	 */
	protected $admin = false;

	/**
	 * @var boolean
	 *
	 * @ORM\Column(type="boolean", options={"default"=0}, nullable=false)
	 */
	protected $beta = false;

	// Erros de login
	const ERRO_LOGIN_NAO_ENCONTRADO = 1; // Usuario nao encontrado
	const ERRO_LOGIN_SENHA_INCORRETA = 2; // Usuario ou senha incorretos
	const ERRO_LOGIN_USUARIO_INATIVO = 3; // Usuario inativo
	const ERRO_LOGIN_TOKEN_INVALIDO = 4; // Token invalido
	const ERRO_LOGIN_BLOQUEADO = 5; // Muitas tentativas com a senha errada

	// Limites de senhas erradas: por conta e IP, e por conta de qualquer lugar.
	// Nao ha limite so por IP porque a Unicamp inteira pode sair pelo mesmo
	const LOGIN_MAX_FALHAS_IP = 10;
	const LOGIN_MAX_FALHAS = 50;
	const LOGIN_JANELA = 900;

	// Vale para senhas novas; as antigas continuam funcionando
	const SENHA_TAM_MIN = 8;

	// Hash de uma senha qualquer, para o login inexistente demorar o mesmo que o existente
	const HASH_INEXISTENTE = '$2y$12$EuVIbZK/QVCR7UT87J1TRef9BKLUzbrcvLAdUj/tYrCFCY9CpEK0W';

	const FOTO_TAM_MAX = 5242880;

	// Fotos
	const PASTA_FOTOS = '/../../web/fts/';
	const URL_FOTOS = 'web/fts/';

	// Tamanho maximo do apelido, igual ao tamanho da coluna no banco
	const APELIDO_TAM_MAX = 255;

	// Estados Civis
	const ESTADO_CIVIL_VAZIO = 0;
	const ESTADO_CIVIL_NAO_OPINAR = 1;
	const ESTADO_CIVIL_SOLTEIRO = 2;
	const ESTADO_CIVIL_ENROLADO = 3;
	const ESTADO_CIVIL_NAMORANDO = 4;
	const ESTADO_CIVIL_NOIVO = 5;
	const ESTADO_CIVIL_CASADO = 6;
	const ESTADO_CIVIL_CASAMENTO_ABERTO = 7;
	const ESTADO_CIVIL_LIBERAL = 8;
	private static $_estados_civis = array(
		self::ESTADO_CIVIL_VAZIO => '',
		self::ESTADO_CIVIL_NAO_OPINAR => 'Prefiro N&atilde;o Opinar',
		self::ESTADO_CIVIL_SOLTEIRO => 'Solteiro(a)',
		self::ESTADO_CIVIL_ENROLADO => 'Enrolado(a)',
		self::ESTADO_CIVIL_NAMORANDO => 'Namorando',
		self::ESTADO_CIVIL_NOIVO => 'Noivo(a)',
		self::ESTADO_CIVIL_CASADO => 'Casado(a)',
		self::ESTADO_CIVIL_CASAMENTO_ABERTO => 'Casamento Aberto',
		self::ESTADO_CIVIL_LIBERAL => 'Relacionamento Liberal'
	);

	// Entidade de nao compartilhamento
	const NAO_PODE_VER_MEU = 'meu';
	const NAO_PODE_VER_ALHEIO = 'alheio';

	public static function Listar_Estados_Civis() {
		return self::$_estados_civis;
	}

	/**
	 * Por_Unique
	 *
	 * Encontra um Usuario pelo valor unico provido (login, ra ou email)
	 *
	 * @param string $valor O valor a ser buscado
	 * @param string $campo (Opcional) Determina qual o campo a ser usado na busca
	 * @param bool|null $ativo (Opcional) Se nao for null, filtra pelo valor do campo $ativo
	 * @return Usuario|null O Usuario encontrado, ou null se nada for encontrado
	 */
	public static function Por_Unique($valor, $campo = null, $ativo = null) {
		if($valor == null) // Nao faz sentido procurar por um valor unico vazio
			return null;
		if($campo === null) { // Campo a ser determinado
			if(strpos($valor, '@') !== false) // Email
				$campo = 'email';
			elseif(preg_match('/^\d+$/i', $valor) > 0) // RA
				$campo = 'aluno'; // Busca por RA deve buscar um aluno
			else // Login
				$campo = 'login';
		} elseif($campo == 'ra')
			// Busca por RA deve buscar um aluno
			$campo = 'aluno';
		elseif($campo == 'matricula')
			// Busca por matricula (professor) precisa ser feita via DQL
			return self::Por_Matricula($valor, $ativo);
		$params = array($campo => $valor);
		if($ativo !== null)
			$params['ativo'] = $ativo;
		$Usuario = self::FindOneBy($params);
		if($Usuario === null)
			return null;
		return $Usuario;
	}

	/**
	 * Login_Valido
	 *
	 * O login aparece em links pelo site todo, entao so aceita caracteres
	 * inofensivos em HTML e em URL. O tamanho e checado no cadastro.
	 *
	 * @param mixed $login O login, ja em minusculas
	 * @return bool
	 */
	public static function Login_Valido($login) {
		return ((is_string($login)) && (preg_match('/^[a-z0-9_.-]+$/D', $login) === 1));
	}

	/**
	 * Por_Login
	 *
	 * @param $login
	 * @param bool $ativo (Opcional) Se nao for null, filtra pelo valor do campo $ativo
	 * @param bool $vazio Se nenhum resultado for encontrado, retorna um objeto vazio
	 * @return null|Usuario
	 */
	public static function Por_Login($login, $ativo = true, $vazio = false) {
		$Usuario = self::Por_Unique($login, 'login', $ativo);
		if($Usuario === null && $vazio === true)
			return new self;
		return $Usuario;
	}

	/**
	 * Por_RA
	 *
	 * @param $ra
	 * @param bool $ativo
	 * @param bool $vazio Se nenhum resultado for encontrado, retorna um objeto vazio
	 * @return null|Usuario
	 */
	public static function Por_RA($ra, $ativo = true, $vazio = false) {
		$Usuario = self::Por_Unique($ra, 'ra', $ativo);
		if($Usuario === null && $vazio === true)
			return new self;
		return $Usuario;
	}

	/**
	 * Por_Matricula
	 *
	 * @param $matricula
	 * @param bool $ativo
	 * @param bool $vazio Se nenhum resultado for encontrado, retorna um objeto vazio
	 * @return null|Usuario
	 */
	public static function Por_Matricula($matricula, $ativo = true, $vazio = false) {
		$dql = 'SELECT U FROM '.static::class.' U INNER JOIN U.professor P WHERE P.matricula = ?1';
		if($ativo !== null)
			$dql .= ' AND U.ativo = ?2';
		$query = self::_EM()->createQuery($dql)
			->setParameter(1, $matricula)
			->setMaxResults(1);
		if($ativo !== null)
			$query->setParameter(2, $ativo);
		$Usuario = $query->getOneOrNullResult();
		if(($Usuario === null) && ($vazio === true))
			return new self;
		return $Usuario;
	}

	/**
	 * @return bool
	 */
	public function Online() {
		if($this->getUltimo_Acesso(false) === null)
			return false;
		return ((time() - $this->getUltimo_Acesso('U')) < CONFIG_ONLINE_TIMEOUT);
	}

	/**
	 * @param $esta_online
	 * @param $status
	 * @param $admin
	 * @param bool $puro
	 * @return string
	 */
	public static function Trata_Chat_Status($esta_online, $status, $admin, $puro = false) {
		$retorno = "off";
		if($esta_online) {
			if($puro === false && ($status == 'i' || $status == 'z'))
				$retorno = "off";
			elseif($status == 'd' && $admin)
				$retorno = "x";
			else
				$retorno = $status;
		}
		return $retorno;
	}

	// Metodo que passa no cheap check do ProxyGenerator
	public function getId_usuario() {
		return $this->id_usuario;
	}

	/**
	 * @param bool $html
	 * @return string
	 */
	public function getNome_Completo($html = false) {
		return trim($this->getNome($html).' '.$this->getSobrenome($html));
	}

	/**
	 * @param bool $html
	 * @param bool $artigo
	 * @return string
	 */
	public function getSexo($html = false, $artigo = false) {
		if($html === false)
			return $this->sexo;
		elseif($this->sexo == 'f')
			return ($artigo) ? 'a' : 'Feminino';
		elseif($this->sexo == 'm')
			return ($artigo) ? 'o' : 'Masculino';
		elseif($this->sexo == 'o')
			return ($artigo) ? '*' : 'Outro';
		else
			return ($artigo) ? '*' : 'Desconhecido';
	}

	/**
	 * @param bool $html
	 * @return string
	 */
	public function getEstado_Civil($html = true) {
		return ($html && ($this->estado_civil !== null) && isset(self::$_estados_civis[$this->estado_civil]))
			? self::$_estados_civis[$this->estado_civil]
			: $this->estado_civil;
	}

	/**
	 * @param bool|false $icone
	 * @param bool|false $puro
	 * @return string
	 */
	public function getChat_Status($icone = false, $puro = false) {
		// Disponivel(D), Ocupado(O), Ausente(A), Invisivel(I), Inativo, Admin(X), Desconectado(Z)

		$esta_online = $this->Online();
		$status = self::Trata_Chat_Status($esta_online, $this->chat_status, $this->getAdmin(), $puro);

		if(!$icone)
			return $status;
		else
			return '<img src="'.CONFIG_URL.'web/images/status_'.$status.'.png" class="status_icone status_icone_'.$this->getID().'" alt="'.$status.'" />';
	}

	/**
	 * @param bool $html
	 * @param bool $th
	 * @param bool $url
	 * @return string
	 */
	public function getFoto($html = false, $th = false, $url = false) {
		if($this->foto == null)
			return self::getFoto_Padrao($th, $url);
		if($url) {
			return CONFIG_URL . self::URL_FOTOS . (($th) ? $this->foto.'_th.jpg' : $this->foto.'.jpg');
		} else {
			if($th)
				return __DIR__ . self::PASTA_FOTOS . (($html) ? $this->foto.'_th.jpg' : $this->foto);
			else
				return __DIR__ . self::PASTA_FOTOS . (($html) ? $this->foto.'.jpg' : $this->foto);
		}
	}

	/**
	 * @param bool $th
	 * @param bool $url
	 * @return string
	 */
	public static function getFoto_Padrao($th = false, $url = false) {
		if($url) {
			return CONFIG_URL . self::URL_FOTOS . (($th) ? 'nobody_th.gif' : 'nobody.gif');
		} else {
			if($th)
				return CONFIG_URL.'web/images/nobody_th.gif';
			else
				return CONFIG_URL.'web/images/nobody.gif';
		}
	}

	/**
	 * Traz as eliminadas com as disciplinas e os periodos numa consulta so. Quem
	 * usa pergunta por varias disciplinas, e sem isto seria uma consulta para cada.
	 *
	 * @return void
	 */
	private function Carregar_Eliminadas() {
		$Eliminadas = parent::getEliminadas();
		if((!($Eliminadas instanceof PersistentCollection)) || ($Eliminadas->isInitialized()) || ($Eliminadas->isDirty()))
			return;
		self::_EM()->createQuery('SELECT U, E, D, P FROM GDE\\Usuario U LEFT JOIN U.eliminadas E LEFT JOIN E.disciplina D LEFT JOIN E.periodo P WHERE U.id_usuario = ?1')
			->setParameter(1, $this->getID())
			->getResult();
	}

	/**
	 * getEliminadas
	 *
	 * Retorna a lista de UsuarioEliminada deste Usuario filtradas por nivel
	 * e opcionalmente para periodos anteriores a $Antes_De
	 *
	 * @param null $niveis Somente disciplinas destes niveis
	 * @param Periodo|null $Ate Filtra eliminadas ate este Periodo
	 * @return mixed
	 */
	public function getEliminadas($niveis = null, ?Periodo $Ate = null) {
		$this->Carregar_Eliminadas();
		if($niveis == null)
			$niveis = array();
		if((count($niveis) == 0) && ($Ate === null))
			return parent::getEliminadas();
		if(!is_array($niveis))
			$niveis = array($niveis);
		return parent::getEliminadas()->filter(
			function($UE) use ($niveis, $Ate) {
				return (
					((count($niveis) == 0) || (in_array($UE->getDisciplina(true)->getNivel(false), $niveis))) &&
					(($Ate === null) || ($UE->getPeriodo(false) === null) || ($UE->getPeriodo()->getId() == $Ate->getId()) || ($UE->getPeriodo()->Anterior_A($Ate)))
				);
			}
		);
	}

	/**
	 * setSenha
	 *
	 * Define a senha do Usuario, possivelmente codificando-a
	 *
	 * @param string $senha A nova senha
	 * @param bool $codificar (Opcional) Se for true, a senha sera codificada
	 * @return string A nova senha
	 */
	public function setSenha(#[\SensitiveParameter] $senha, $codificar = true) {
		if($codificar)
			$senha = self::Codificar_Senha($senha);
		return parent::setSenha($senha);
	}

	/**
	 * Codificar_Senha
	 *
	 * @param string $senha A senha a ser codificada
	 * @return string A senha codificada
	 */
	public static function Codificar_Senha(#[\SensitiveParameter] $senha) {
		if($senha == null)
			return null;
		return password_hash($senha, PASSWORD_DEFAULT);
	}

	/**
	 * Verificar_Senha_Antiga
	 *
	 * Verifica um hash de senha antiga
	 *
	 * @param string $senha A senha para ser comparada com o hash
	 * @param string $hash O hash para ser comparado
	 * @return boolean Se a senha esta correta
	 */
	public static function Verificar_Senha_Antiga(#[\SensitiveParameter] $senha, #[\SensitiveParameter] $hash) {
		return (sha1($senha.CONFIG_SALT_SENHA_ANTIGA) == $hash);
	}

	/**
	 * Verificar_Senha
	 *
	 * Verifica se a senha esta correta para o login fornecido
	 *
	 * @param string $senha A senha a ser verificada
	 * @param boolean $codificada (Opcional) Se a senha ja esta codificada
	 * @return boolean True caso a senha esteja correta, false caso contrario
	 *
	 */
	public function Verificar_Senha(#[\SensitiveParameter] $senha, $codificada = true) {
		$hash = $this->getSenha(false);
		if(($hash === null) || ($hash === ''))
			// Usuario sem senha local definida (ex.: conta que so entra pela DAC)
			return false;
		if(($codificada === true) && ($hash !== $senha))
			return false; // Senha ja codificada, mas incorreta
		elseif($codificada === false) {
			// Verifica se a senha ja esta no novo formato
			$info = password_get_info($hash);
			if($info['algo'] == 0) { // Senha antiga
				if(self::Verificar_Senha_Antiga($senha, $hash) === false)
					return false; // Senha antiga incorreta
			} elseif(password_verify($senha, $hash) === false) // Senha nova
				return false; // Senha nova incorreta
		}
		return true; // Tudo certo
	}

	/**
	 * Chaves_Tentativas
	 *
	 * @param string|int $conta O id, ou o login digitado se ele nao existir
	 * @return array Chave => maximo de falhas
	 */
	private static function Chaves_Tentativas($conta) {
		// O ingress sobrescreve o X-Real-IP; sem ele o REMOTE_ADDR e o do cliente
		$ip = $_SERVER['HTTP_X_REAL_IP'] ?? $_SERVER['REMOTE_ADDR'] ?? '';
		return array(
			'ip_'.$conta.'_'.$ip => self::LOGIN_MAX_FALHAS_IP,
			'conta_'.$conta => self::LOGIN_MAX_FALHAS
		);
	}

	/**
	 * Senha_Bloqueada
	 *
	 * @return bool Se esta conta passou do limite de senhas erradas. O login pela DAC continua valendo
	 */
	public function Senha_Bloqueada() {
		return self::Conta_Bloqueada($this->getID());
	}

	private static function Conta_Bloqueada($conta) {
		foreach(self::Chaves_Tentativas($conta) as $chave => $maximo)
			if(Tentativas::Bloqueado($chave, $maximo))
				return true;
		return false;
	}

	private static function Contar_Falha($conta) {
		foreach(self::Chaves_Tentativas($conta) as $chave => $maximo)
			Tentativas::Falhou($chave, self::LOGIN_JANELA);
	}

	/**
	 * Conferir_Senha
	 *
	 * Verifica a senha digitada, contando as falhas para o bloqueio
	 *
	 * @param string $senha
	 * @return bool
	 */
	public function Conferir_Senha(#[\SensitiveParameter] $senha) {
		if((is_string($senha)) && ($this->Verificar_Senha($senha, false) === true)) {
			foreach(self::Chaves_Tentativas($this->getID()) as $chave => $maximo)
				Tentativas::Limpar($chave);
			return true;
		}
		self::Contar_Falha($this->getID());
		return false;
	}

	/**
	 * Erro_Senha_Nova
	 *
	 * @param mixed $senha
	 * @param mixed $conferencia
	 * @return string|false A mensagem de erro, ou false se a senha pode ser usada
	 */
	public static function Erro_Senha_Nova(#[\SensitiveParameter] $senha, #[\SensitiveParameter] $conferencia) {
		if((!is_string($senha)) || ($senha !== $conferencia))
			return 'As senhas n&atilde;o conferem!';
		if(mb_strlen($senha) < self::SENHA_TAM_MIN)
			return 'A senha precisa ter no m&iacute;nimo '.self::SENHA_TAM_MIN.' caracteres.';
		return false;
	}

	/**
	 * Ping
	 *
	 * Chamada em todas as requisicoes, no common, para verificar se esta tudo OK e atualizar ultimo acesso
	 *
	 * @param boolean $verificar (Opcional) Se for false, nao ira verificar o Usuario
	 * @param $atualizar_acesso (Opcional) Se for true, ira atualizar o ultimo acesso
	 * @return Usuario O Usuario atualmente logado
	 * @throws \Doctrine\ORM\Query\QueryException
	 */
	public static function Ping($verificar = true, $atualizar_acesso = true) {
		$Usuario = new self();

		if($verificar === false)
			return $Usuario;

		// Verificar COOKIE
		if(!empty($_COOKIE[CONFIG_COOKIE_NOME])) {
			$Usuario = UsuarioToken::Verificar(trim($_COOKIE[CONFIG_COOKIE_NOME]));
			if((!is_object($Usuario)) || ($Usuario->getID() == null)) // Usuario inexistente
				$Usuario = self::Logout();
			elseif($Usuario->getAtivo() === false) // Usuario inativo
				$Usuario = self::Logout();
		}

		// Se o Usuario continua logado, atualiza o ultimo acesso dele
		if(($Usuario->getID() != null) && ($atualizar_acesso))
			$Usuario->Acesso();

		return $Usuario;
	}

	/**
	 * Verificar_Login
	 *
	 * Tenta efetuar o login, chamado pelo formulario de login
	 * Aproveita e verifica se a hash da senha precisa ser atualizada
	 *
	 * @param string $login Login, RA ou email
	 * @param string $senha A senha fornecida pelo usuario
	 * @param bool $lembrar (Opcional) Se for true, ira definir a duracao do cookie
	 * @param bool|string $erro (Opcional) Se for passado, sera preenchido com o codigo de erro
	 * @return Usuario
	 * @throws \Doctrine\ORM\Query\QueryException
	 */
	public static function Verificar_Login($login, #[\SensitiveParameter] $senha, $lembrar = false, &$erro = false) {
		$Usuario = self::Por_Unique($login, null);
		if($Usuario === null) {
			// Demora e bloqueia igual a um login que existe, para nao revelar quem tem conta
			$conta = 'login_'.mb_strtolower($login);
			$bloqueada = self::Conta_Bloqueada($conta);
			if($bloqueada === false) {
				password_verify($senha, self::HASH_INEXISTENTE);
				self::Contar_Falha($conta);
			}
			$Usuario = self::Logout();
			if($erro !== false)
				$erro = ($bloqueada) ? self::ERRO_LOGIN_BLOQUEADO : self::ERRO_LOGIN_NAO_ENCONTRADO;
		} elseif($Usuario->Senha_Bloqueada()) {
			$Usuario = self::Logout();
			if($erro !== false)
				$erro = self::ERRO_LOGIN_BLOQUEADO;
		} elseif($Usuario->Conferir_Senha($senha) === false) { // Senha incorreta
			$Usuario = self::Logout();
			if($erro !== false)
				$erro = self::ERRO_LOGIN_SENHA_INCORRETA;
		} elseif($Usuario->getAtivo() === false) { // Usuario inativo
			$Usuario = self::Logout();
			if($erro !== false)
				$erro = self::ERRO_LOGIN_USUARIO_INATIVO;
		} else { // Login e senha corretos
			// Verifica se eh necessario atualizar a hash da senha do usuario
			if(password_needs_rehash($Usuario->getSenha(false), PASSWORD_DEFAULT) === true) {
				$nova_senha = Usuario::Codificar_Senha($senha);
				$Usuario->senha = $nova_senha; // Evita iniciar uma transacao desnecessaria
				self::_EM()->createQuery('UPDATE GDE\\Usuario U SET U.senha = ?0 WHERE U.id_usuario = ?1')
					->setParameters(array($nova_senha, $Usuario->getID()))
					->getSingleScalarResult();
			}
		}

		// Salva o cookie do login
		$Usuario->Salvar_Cookie($lembrar);

		// Retorna o Usuario
		return $Usuario;
	}

	/**
	 * Efetuar_Login_DAC
	 *
	 * Efetua login proveniente do portal da DAC
	 *
	 * @param string $token O token fornecido pelo portal da DAC
	 * @param bool $erro
	 * @return false|Usuario O Usuario logado (podendo ser vazio ou nao) ou false se o token for invalido
	 */
	public static function Efetuar_Login_DAC($token, &$erro = false) {
		if($token == null) {
			if($erro !== false)
				$erro = self::ERRO_LOGIN_TOKEN_INVALIDO;
			return false;
		}
		list($resultado, $matricula, $tipo) = DAC::Validar_Token($token);
		if($resultado === false) {
			$Usuario = self::Logout();
			if($erro !== false)
				$erro = self::ERRO_LOGIN_TOKEN_INVALIDO;
		} else {
			switch($tipo) {
				case 'A': // Aluno
					$Usuario = self::Por_Unique($matricula, 'ra', null);
					break;
				case 'D': // Docente
					$Usuario = self::Por_Unique($matricula, 'matricula', null);
					break;
				default: // Outros (Funcionarios, etc)
					if($erro !== false)
						$erro = self::ERRO_LOGIN_TOKEN_INVALIDO;
					return false;
			}
			if($Usuario === null) {
				if($erro !== false)
					$erro = self::ERRO_LOGIN_NAO_ENCONTRADO;
				return false;
			}

			// Quem desativou a conta volta entrando pela DAC, que ja prova a identidade.
			// Sem isto o Ping() deslogava na pagina seguinte, sem mensagem nenhuma
			if($Usuario->getAtivo(false) === false) {
				$Usuario->setAtivo(true);
				$Usuario->Save(true);
			}

			// Salva o cookie do login
			$Usuario->Salvar_Cookie(false);

			// Salva o token
			DAC::Novo_Token($token, true);
		}
		return $Usuario;
	}

	/**
	 * Gerar_Cookie
	 *
	 * Gera os dados do cookie
	 *
	 * @return string Os dados do cookie
	 */
	public function Gerar_Cookie() {
		$Token = UsuarioToken::Novo($this, true);
		if($Token === false)
			return false;
		return $Token->Em_String();
	}

	/**
	 * Salvar_Cookie
	 *
	 * Salva o cookie
	 *
	 * @param boolean $lembrar (Opcional) Se for true, o cookie nao expirara no final da sessao
	 * @return void
	 */
	public function Salvar_Cookie($lembrar = false) {
		$duracao = ($lembrar) ? time() + (86400 * CONFIG_COOKIE_DIAS) : 0;
		// ToDo: Ao migrar para o PHP 7.3 usar o novo parametro do setcookie pra SameSite
		//setcookie(CONFIG_COOKIE_NOME, $this->Gerar_Cookie(), $duracao, self::Cookie_Path(), '', false, true);
		Util::Enviar_Cookie(CONFIG_COOKIE_NOME, $this->Gerar_Cookie(), $duracao, true);
	}

	/**
	 * Logout
	 *
	 * Desloga o Usuario e limpa o cookie
	 *
	 * @return Usuario Um objeto Usuario vazio
	 */
	public static function Logout() {
		if(!empty($_COOKIE[CONFIG_COOKIE_NOME]))
			UsuarioToken::Excluir(trim($_COOKIE[CONFIG_COOKIE_NOME]));
		Util::Remover_Cookie(CONFIG_COOKIE_NOME);
		if(session_status() === PHP_SESSION_ACTIVE) {
			session_unset();
			session_destroy();
		}
		return new self();
	}

	/**
	 * Acesso
	 *
	 * Atualiza o ultimo acesso do Usuario, diretamente no banco para evitar uma transacao desncessaria
	 *
	 * @return boolean Se deu certo
	 * @throws \Doctrine\ORM\Query\QueryException
	 */
	private function Acesso() {
		if(time() - $this->getUltimo_Acesso('U') < CONFIG_ACESSSO_ATUALIZAR)
			return true;

		$this->ultimo_acesso = new \DateTime();
		$query = self::_EM()->createQuery('UPDATE GDE\\Usuario U SET U.ultimo_acesso = ?0 WHERE U.id_usuario = ?1');
		$query->setParameters(array($this->ultimo_acesso, $this->getID()));
		return ($query->getSingleScalarResult() > 0);
	}

	/**
	 * @param Usuario $Usuario
	 * @return bool|Usuario
	 */
	public function Relacionamento(Usuario $Usuario) { // Este eh meio que um "Amigos em comum"... nao?
		if($this->Amigo($Usuario) !== false)
			return $Usuario;
		else {
			$Em_Comum = $this->Amigos_Em_Comum($Usuario, false);
			return ($Em_Comum->isEmpty()) ? false : $Em_Comum->first()->getAmigo();
		}
	}

	/**
	 * @param bool|false $live
	 * @return int
	 * @throws \Doctrine\ORM\Query\QueryException
	 */
	public static function Conta_Online($live = false) {
		$arquivo = __DIR__.'/../../cache/online.txt';
		if(($live === false) && (file_exists($arquivo) === true))
			return intval(file_get_contents($arquivo));

		$Data = new \DateTime();
		$Data->modify('-'.CONFIG_TIME_ONLINE.' seconds');
		$online = self::_EM()->createQuery('SELECT COUNT(U) FROM '.static::class.' U WHERE U.ultimo_acesso >= ?1')
			->setParameter(1, $Data)
			->getSingleScalarResult();

		// Salva no arquivo
		file_put_contents($arquivo, $online);

		// Eh recorde?
		$Dados = Dado::Load(1);
		if($Dados->getMax_Online(false) < $online) {
			$Dados->setMax_Online($online);
			$Dados->setMax_Online_TS();
			$Dados->Save(true);
		}

		return $online;
	}

	/**
	 * Amigos_Em_Comum
	 *
	 * @param Usuario $Usuario
	 * @param int $total
	 * @return ArrayCollection|UsuarioAmigo[]
	 */
	public function Amigos_Em_Comum(Usuario $Usuario, $ordem_nome = false, &$total = 0) {
		$Lista = array();
		$ids_amigos = array();
		foreach($Usuario->Amigos(false) as $Amigo)
			$ids_amigos[$Amigo->getAmigo()->getID()] = true;
		foreach($this->Amigos(false) as $Amigo) // Pego do meu, pq tem os MEUS apelidos!
			if(isset($ids_amigos[$Amigo->getAmigo()->getID()]))
				$Lista[] = $Amigo;
		$total = count($Lista);
		$Amigos = new ArrayCollection($Lista);
		if($ordem_nome === true)
			return UsuarioAmigo::Ordenar_Por_Nome($Amigos);
		return $Amigos;
	}

	/**
	 * @param int $minimo
	 * @param int|null $limite
	 * @param int|null $start
	 * @return Usuario[]|ArrayCollection
	 */
	public function Amigos_Recomendacoes($minimo = 2, $limite = null, $start = null) {
		// ToDo: Pegar nome da tabela das annotations
		//$res = self::$db->SelectLimit("SELECT U1.amigo FROM ".self::$tabela_r_amigos." AS U1 JOIN ".self::$tabela_r_amigos." AS U2 ON (U2.amigo = U1.".self::$chave.") WHERE U2.".self::$chave." = '".$this->getID()."' AND U1.amigo != '".$this->getID()."' AND U1.ativo = 't' AND U2.ativo = 't' AND U1.amigo NOT IN (SELECT amigo FROM ".self::$tabela_r_amigos." WHERE ".self::$chave." = '".$this->getID()."') AND U1.amigo NOT IN (SELECT id_usuario FROM ".self::$tabela_r_amigos." WHERE amigo = '".$this->getID()."') GROUP BY U1.amigo HAVING COUNT(U1.amigo) >= ".$minimo." ORDER BY COUNT(U1.amigo) DESC, RAND()", $limite, $start);
		$sql = 'SELECT U1.`id_amigo` FROM `gde_usuarios_amigos` AS U1 '.
			'JOIN `gde_usuarios_amigos` AS U2 ON (U2.`id_amigo` = U1.`id_usuario`) '.
			'JOIN `gde_usuarios` AS U ON (U.`id_usuario` = U1.`id_amigo`) '.
			'WHERE U2.`id_usuario` = :id_usuario AND U1.`id_amigo` != :id_usuario AND U.`ativo` = TRUE AND '.
			'U1.`ativo` = TRUE AND U2.`ativo` = TRUE AND U1.`id_amigo` NOT IN '.
				'(SELECT `id_amigo` FROM `gde_usuarios_amigos` WHERE `id_usuario` = :id_usuario) '.
			'AND U1.`id_amigo` NOT IN '.
				'(SELECT `id_usuario` FROM `gde_usuarios_amigos` WHERE `id_amigo` = :id_usuario) '.
			'GROUP BY U1.`id_amigo` HAVING COUNT(U1.`id_amigo`) >= :minimo '.
			'ORDER BY COUNT(U1.`id_amigo`) DESC, RAND()';

		if(($limite !== null) && ($start !== null))
			$sql .= ' LIMIT '.intval($start).','.intval($limite);
		elseif($limite !== null)
			$sql .= ' LIMIT '.intval($limite);


		$ids = self::_EM()->getConnection()->fetchFirstColumn($sql, array('id_usuario' => $this->getID(), 'minimo' => $minimo));
		if(count($ids) == 0)
			return array();
		// A configuracao vem junto porque o Doctrine buscaria uma a uma
		$Por_ID = $Lista = array();
		foreach(self::_EM()->createQuery('SELECT U, C FROM '.static::class.' U LEFT JOIN U.config C WHERE U.id_usuario IN (?1)')
			->setParameter(1, $ids)
			->getResult() as $Usuario)
			$Por_ID[$Usuario->getID()] = $Usuario;
		foreach($ids as $id)
			$Lista[] = $Por_ID[$id];
		return $Lista;
	}

	/**
	 * getQuase_Amigos
	 *
	 * Retorna a lista de amigos que ainda nao aceitaram o pedido de amizade
	 *
	 * @return ArrayCollection|UsuarioAmigo[]
	 */
	public function getQuase_Amigos() {
		$criteria = Criteria::create()->where(Criteria::expr()->eq("ativo", false));
		$criteria->andWhere(Criteria::expr()->eq("usuario", $this));
		return $this->getAmigos()->matching($criteria);
	}

	/**
	 * @param Usuario $Usuario
	 * @return UsuarioAmigo|false
	 */
	public function Quase_Amigo(Usuario $Usuario) { // Se eu to esperando autorizacao dele...
		$criteria = Criteria::create()->where(Criteria::expr()->eq("amigo", $Usuario));
		$criteria->setMaxResults(1);
		$Quase = $this->getQuase_Amigos()->matching($criteria);
		return ($Quase->count() > 0) ? $Quase->first() : false;
	}

	/**
	 * Amigos_Pendentes
	 *
	 * @return ArrayCollection|UsuarioAmigo[] Autorizacoes de amizades pendentes
	 */
	public function getAmigos_Pendentes() {
		/*$criteria = Criteria::create()->where(Criteria::expr()->eq("ativo", false));
		$criteria->andWhere(Criteria::expr()->eq("amigo", $this));
		return $this->getAmigos()->matching($criteria);*/
		$dql = 'SELECT A, U, C FROM GDE\\UsuarioAmigo A JOIN A.usuario U LEFT JOIN U.config C WHERE A.amigo = ?1 AND A.ativo = FALSE AND U.ativo = TRUE';
		return self::_EM()->createQuery($dql)
			->setParameter(1, $this->getID())
			->getResult();
	}

	/**
	 * @param $campo
	 * @return mixed
	 */
	public function getCompartilha($campo) {
		$campo = 'compartilha_'.$campo;
		if(property_exists(static::class, $campo) === false)
			return false;
		return $this->{'get'.$campo}(false);
	}

	/**
	 * @param Usuario $Usuario
	 * @return UsuarioAmigo|false
	 */
	public function Amigo_Pendente(Usuario $Usuario) { // Se ele ta esperando minha autorizacao...
		/*$criteria = Criteria::create()->where(Criteria::expr()->eq("usuario", $Usuario));
		$criteria->setMaxResults(1);
		$Quase = $this->getAmigos_Pendentes()->matching($criteria);
		return ($Quase->count() > 0) ? $Quase->first() : false;*/
		$dql = 'SELECT A FROM GDE\\UsuarioAmigo A WHERE A.amigo = ?1 AND A.usuario = ?2 AND A.ativo = FALSE';
		$Pendente = self::_EM()->createQuery($dql)
			->setParameter(1, $this->getID())
			->setParameter(2, $Usuario->getID())
			->setMaxResults(1)
			->getOneOrNullResult();
		return ($Pendente !== null) ? $Pendente : false;
	}

	/**
	 * @param Usuario $Usuario
	 * @return UsuarioAmigo|false
	 */
	public function Amigo(Usuario $Usuario) { // Se eh um amigo atualmente
		if($this->getID() == $Usuario->getID()) {
			// Eu sou meu amigo!
			$UA = new UsuarioAmigo();
			$UA->setUsuario($this);
			$UA->setAmigo($this);
			$UA->setApelido('Eu');
			return $UA;
		}
		$criteria = Criteria::create()->where(Criteria::expr()->eq("ativo", true));
		$criteria->andWhere(Criteria::expr()->eq("amigo", $Usuario));
		$criteria->setMaxResults(1);
		$Amigo = $this->getAmigos()->matching($criteria);
		return ($Amigo->count() > 0) ? $Amigo->first() : false;
	}

	/**
	 * Carregar_Amigos
	 *
	 * Traz as amizades com os usuarios e as configuracoes deles numa consulta so.
	 * Depois disto, Amigo() e Amigos() trabalham em memoria: chamar antes de lacos
	 * que perguntam se varias pessoas sao amigas.
	 *
	 * @return void
	 */
	public function Carregar_Amigos() {
		$Amigos = $this->getAmigos();
		if((!($Amigos instanceof PersistentCollection)) || ($Amigos->isInitialized()) || ($Amigos->isDirty()))
			return;
		self::_EM()->createQuery('SELECT U, UA, A, C FROM GDE\\Usuario U LEFT JOIN U.amigos UA LEFT JOIN UA.amigo A LEFT JOIN A.config C WHERE U.id_usuario = ?1')
			->setParameter(1, $this->getID())
			->getResult();
	}

	/**
	 * @param bool $ordem_nome Ordernar por nome completo do amigo
	 * @return ArrayCollection|UsuarioAmigo[] Amizades ja autorizadas, sem quem desativou a conta
	 */
	public function Amigos($ordem_nome = false) { // Lista de amizades ja autorizadas
		$this->Carregar_Amigos();
		$Amigos = $this->getAmigos()->filter(function(UsuarioAmigo $UA) {
			return (($UA->getAtivo(false) === true) && ($UA->getAmigo(true)->getAtivo(false) !== false));
		});
		if($ordem_nome === true)
			return UsuarioAmigo::Ordenar_Por_Nome($Amigos);
		return $Amigos;
	}

	/**
	 * @param Usuario $Usuario
	 * @param bool $ativo
	 * @param bool $flush
	 * @return bool
	 * @throws \Doctrine\ORM\OptimisticLockException
	 */
	public function Adicionar_Amigo(Usuario $Usuario, $ativo = false, $flush = true) {
		if(($this->Quase_Amigo($Usuario) !== false) || ($this->Amigo_Pendente($Usuario) !== false)) // Ja tem uma autorizacao pendente...
			return false;
		$Usuario_Amigo = new UsuarioAmigo();
		$this->addAmigos($Usuario_Amigo);
		$Usuario_Amigo->setAmigo($Usuario);
		$Usuario_Amigo->setAtivo($ativo);
		if($Usuario_Amigo->Save(false) === false)
			return false;
		if($ativo === true) {
			$Usuario_Amigo = new UsuarioAmigo();
			$Usuario->addAmigos($Usuario_Amigo);
			$Usuario_Amigo->setAmigo($this);
			$Usuario_Amigo->setAtivo(true);
			if($Usuario_Amigo->Save(false) === false)
				return false;
		}
		if($flush) {
			// Dois pedidos simultaneos (clique duplo) passam os dois pela checagem
			// acima e o segundo bate na chave unica id_usuario_amigo: e o mesmo
			// caso de "ja tem um pedido", entao responde igual.
			try {
				if(self::_EM()->flush() === false)
					return false;
			} catch(\Doctrine\DBAL\Exception\UniqueConstraintViolationException $e) {
				return false;
			}
		}
		return true;
	}

	/**
	 * Delete
	 *
	 * Apaga a conta do usuario.
	 *
	 * As amizades sao gravadas em gde_usuarios_amigos nas duas direcoes, mas
	 * so a direcao id_usuario esta mapeada (Usuario::$amigos). A direcao
	 * id_amigo nao tem colecao inversa nenhuma, entao o cascade do Doctrine
	 * nao a enxerga e o DELETE da gde_usuarios batia na FK
	 * FK_1C2916CAF50EB608 (id_amigo), deixando a exclusao de conta quebrada
	 * para qualquer usuario que alguem tivesse adicionado.
	 *
	 * Por isso as amizades onde este usuario aparece como amigo sao apagadas
	 * antes, por DQL, para nao ter que hidratar a colecao inteira.
	 *
	 * O mesmo vale para as outras tabelas que apontam para o usuario sem cascade
	 * (ver Soltar_Dependentes). Tudo roda numa transacao: se algo falhar, a conta
	 * fica inteira, em vez de sobrar sem amigos nem notas.
	 *
	 * @param boolean $flush
	 * @return boolean
	 * @throws \Doctrine\ORM\ORMException
	 */
	public function Delete($flush = true) {
		if($this->getId() == null)
			return true;

		self::StartTrans();
		try {
			$this->Soltar_Dependentes();
			$ok = (parent::Delete($flush) !== false);
		} catch(\Throwable $e) {
			self::CompleteTrans(false);
			throw $e;
		}
		return (self::CompleteTrans($ok) === true);
	}

	/**
	 * Soltar_Dependentes
	 *
	 * Resolve tudo que aponta para este usuario e que o cascade nao alcanca. O
	 * que e pessoal (amizades, notas, mensagens e mural, com as respostas) e
	 * apagado. Avaliacoes e colaboracoes ficam, mas sem o autor: as medias dos
	 * professores e os dados ja aprovados nao podem mudar porque alguem saiu.
	 *
	 * @return void
	 */
	private function Soltar_Dependentes() {
		$executar = function($dql, array $parametros) {
			return self::_EM()->createQuery($dql)->setParameters($parametros)->execute();
		};
		$usuario = array('usuario' => $this->getId());

		$executar('DELETE FROM GDE\UsuarioAmigo A WHERE A.amigo = :usuario', $usuario);
		$executar('DELETE FROM GDE\Nota N WHERE N.usuario = :usuario', $usuario);
		$executar('DELETE FROM GDE\Mensagen M WHERE M.origem = :usuario OR M.destino = :usuario', $usuario);

		// Mural: junta as respostas (e as respostas delas), que caem com o original
		$ids = array();
		$novos = array_column(self::_EM()
			->createQuery('SELECT A.id_acontecimento FROM GDE\Acontecimento A WHERE A.origem = :usuario OR A.destino = :usuario')
			->setParameters($usuario)
			->getScalarResult(), 'id_acontecimento');
		while(count($novos) > 0) {
			$ids = array_merge($ids, $novos);
			$respostas = array();
			foreach(array_chunk($novos, 1000) as $lote)
				$respostas = array_merge($respostas, array_column(self::_EM()
					->createQuery('SELECT A.id_acontecimento FROM GDE\Acontecimento A WHERE A.original IN (:ids)')
					->setParameter('ids', $lote)
					->getScalarResult(), 'id_acontecimento'));
			$novos = array_diff($respostas, $ids);
		}
		// Solta os originais primeiro: o banco confere a FK linha a linha, e um
		// DELETE so com original e resposta juntos falharia conforme a ordem
		foreach(array_chunk($ids, 1000) as $lote)
			$executar('UPDATE GDE\Acontecimento A SET A.original = NULL WHERE A.original IN (:ids)', array('ids' => $lote));
		foreach(array_chunk($ids, 1000) as $lote)
			$executar('DELETE FROM GDE\Acontecimento A WHERE A.id_acontecimento IN (:ids)', array('ids' => $lote));

		foreach(array('AvaliacaoResposta', 'ColaboracaoProfessor', 'ColaboracaoOferecimento') as $classe)
			$executar('UPDATE GDE\\'.$classe.' X SET X.usuario = NULL WHERE X.usuario = :usuario', $usuario);
	}

	/**
	 * @param Usuario $Usuario
	 * @param bool $flush
	 * @return bool
	 * @throws \Doctrine\ORM\ORMException
	 * @throws \Doctrine\ORM\OptimisticLockException
	 */
	public function Remover_Amigo(Usuario $Usuario, $flush = true) {
		$Usuario_Amigo = $this->Amigo($Usuario);
		if($Usuario_Amigo === false) {
			$Usuario_Amigo = $this->Quase_Amigo($Usuario);
			if($Usuario_Amigo === false) {
				$Usuario_Amigo = $this->Amigo_Pendente($Usuario);
			}
		}

		$Reverso = $Usuario->Amigo($this);
		if($Reverso === false) {
			$Reverso = $Usuario->Quase_Amigo($this);
			if($Reverso === false)
				$Reverso = $Usuario->Amigo($this);
		}

		if(($Usuario_Amigo === false) && ($Reverso === false))
			// Nada a fazer...
			return false;

		if($Usuario_Amigo !== false)
			$Usuario_Amigo->Delete(false);
		if($Reverso !== false)
			$Reverso->Delete(false);
		if(($flush) && (self::_EM()->flush() === false))
			return false;
		return true;
	}

	/**
	 * @param Usuario $Usuario
	 * @param bool $flush
	 * @return bool
	 * @throws \Doctrine\ORM\ORMException
	 * @throws \Doctrine\ORM\OptimisticLockException
	 */
	public function Autorizar_Amigo(Usuario $Usuario, $flush = true) {
		$Quase_Amigo = $this->Amigo_Pendente($Usuario);
		if($Quase_Amigo === false)
			return false;

		$Quase_Amigo->setAtivo(true);
		if($Quase_Amigo->Save(false) === false)
			return false;

		$Reverso = $this->Quase_Amigo($Usuario);
		if($Reverso === false) {
			$Reverso = new UsuarioAmigo();
			$this->addAmigos($Reverso);
			$Reverso->setAmigo($Usuario);
		}
		$Reverso->setAtivo(true);
		if($Reverso->Save(false) === false)
			return false;

		if(($flush) && (self::_EM()->flush() === false))
			return false;
		return true;
	}

	/**
	 * Apelido_Ou_Nome
	 *
	 * @param Usuario $Usuario
	 * @param bool|true $completo
	 * @param bool|true $html
	 * @return string
	 */
	public function Apelido_Ou_Nome(Usuario $Usuario, $completo = false, $html = true) {
		$Amigo = $this->Amigo($Usuario);
		if($Amigo !== false)
			return $Amigo->Apelido_Ou_Nome($completo, $html);
		else
			return ($completo) ? $Usuario->getNome_Completo($html) : $Usuario->getNome($html);
	}

	/**
	 * Favorito
	 *
	 * Determina se o $Aluno esta na lista de favoritos deste usuario
	 *
	 * @param Aluno $Aluno
	 * @return bool
	 */
	public function Favorito(Aluno $Aluno) {
		return $this->getFavoritos()->contains($Aluno);
	}

	/**
	 * Cursando
	 *
	 * Retorna true se este Usuario esta cursando a Disciplina / Oferecimento passado
	 *
	 * @param $Disciplina_Oferecimento
	 * @return bool
	 */
	public function Cursando($Disciplina_Oferecimento) {
		if($Disciplina_Oferecimento instanceof Disciplina) {
			return $this->getAluno(true)->Cursou($Disciplina_Oferecimento);
		} elseif($Disciplina_Oferecimento instanceof Oferecimento) {
			return $this->getAluno(true)->getOferecimentos()->contains($Disciplina_Oferecimento);
		} else {
			// Erro!
			return false;
		}
	}

	/**
	 * Tem_Dimensao
	 *
	 * Determina se o aluno deste usuario possui a dimensao do periodo em questao
	 *
	 * @param $Dimensao_dimensoes
	 * @param Periodo $Periodo
	 * @return bool
	 */
	public function Tem_Dimensao($Dimensao_dimensoes, Periodo $Periodo) {
		$dim = $Dimensao_dimensoes instanceof Dimensao;
		if(!$dim && $Dimensao_dimensoes[0] == '????') {
			return false;
		}
		$Atuais = $this->getAluno(true)->getOferecimentos($Periodo->getID());
		foreach($Atuais as $Atual) {
			foreach($Atual->getDimensoes() as $Dimens) {
				if(
					($dim && $Dimens->getID() == $Dimensao_dimensoes->getID()) ||
					(!$dim && (
						($Dimens->getSala(true)->getNome(false) == $Dimensao_dimensoes[0]) &&
						($Dimens->getDia() == $Dimensao_dimensoes[1]) &&
						($Dimens->getHorario() == $Dimensao_dimensoes[2])
					))
				) {
					return true;
				}
			}
		}
		return false;
	}

	/**
	 * Pode_Cursar
	 *
	 * Retorna true se este Usuario pode cursar a Disciplina
	 *
	 * @param Disciplina $Disciplina
	 * @param bool|string $obs
	 * @param Arvore|null $Arvore
	 * @return bool
	 */
	public function Pode_Cursar(Disciplina $Disciplina, &$obs = false, ?Arvore $Arvore = null) {
		// ToDo: Na pos nao pode cursar quando ja cursou a mesma disciplina E turma!
		if(($Disciplina->getNivel(false) != Disciplina::NIVEL_POS) && ($this->Eliminada($Disciplina, false) !== false)) {
			if($obs !== false)
				$obs = 'ja_cursou';
			return false;
		}
		$Pre = $Disciplina->getPre_Requisitos($this);
		if(count($Pre) == 0)
			return true;
		$soh_aa200 = $aa200 = false;
		foreach($Pre as $conjunto) {
			$sobrou = false;
			foreach($conjunto as $pre) {
				$aa200 = false;
				if(substr($pre[0]->getSigla(false), 0, 3) == 'AA4') {
					$precisa = intval(str_replace('AA4', '', $pre[0]->getSigla(false)));
					if(($Arvore === null) || ($precisa > $Arvore->getCPAA400())) {
						$sobrou = true;
						break; // Vai pro proximo conjunto, este esta incompleto!
					}
				} elseif($pre[0]->getSigla(false) == 'AA200')
					$aa200 = true;
				elseif($this->Eliminou($pre[0], $pre[1]) === false) {
					$sobrou = true;
					break; // Vai pro proximo conjunto, este esta incompleto!
				}
			}
			if($sobrou === false) { // Nao sobrou pre requisito
				if($aa200 === false)
					return true;
				else
					$soh_aa200 = true;
			}
		}
		if($soh_aa200) { // Nao sobrou pre requisito, mas tinha AA200
			if($obs !== false)
				$obs = 'AA200';
			return true;
		}
		if($obs !== false)
			$obs = 'falta_pre';
		return false;
	}

	/**
	 * Eliminada
	 *
	 * Determina se a Disciplina foi eliminada (sem contar equivalencia)
	 *
	 * @param Disciplina $Disciplina
	 * @param bool $parcial
	 * @param bool $novo_formato
	 * @param Periodo|null $Ate
	 * @return UsuarioEliminada|false
	 */
	public function Eliminada(Disciplina $Disciplina, $parcial = false, $novo_formato = false, ?Periodo $Ate = null) {
		if($Disciplina->getID() == null)
			return false;

		// Pode haver mais de um registro da mesma disciplina: quem reprovou e marcou
		// como parcial e esta cursando de novo tem o parcial e o do periodo atual
		// (a Arvore e o Planejado acrescentam as atuais as eliminadas). O completo
		// tem precedencia; o parcial so serve se nao houver outro.
		$criteria = Criteria::create()->where(Criteria::expr()->eq("disciplina", $Disciplina));
		$Eliminada = null;
		foreach($this->getEliminadas()->matching($criteria) as $Candidata) {
			if(($Ate !== null) && ($Candidata->getPeriodo(false) !== null) && ($Candidata->getPeriodo()->getId() != $Ate->getId()) && ($Candidata->getPeriodo()->Anterior_A($Ate) === false))
				continue;
			if($Candidata->getParcial(false) === false) {
				$Eliminada = $Candidata;
				break;
			}
			if(($parcial === true) && ($Eliminada === null))
				$Eliminada = $Candidata;
		}
		if($Eliminada === null)
			return false;

		return ($novo_formato)
			? $Eliminada
			: $Eliminada->toOld();
	}

	/**
	 * Eliminou
	 *
	 * Determina se a Disciplina foi eliminada, seja normalmente, por proficiencia ou por equivalencia
	 *
	 * @param Disciplina $Disciplina
	 * @param bool $parcial
	 * @return array|false
	 */
	public function Eliminou(Disciplina $Disciplina, $parcial = false) {
		if($Disciplina->getID() == null)
			return false;
		// array(array(array(Disc, proficiencia), array(Disc, proficiencia)), equivalencia)
		$eliminada = $this->Eliminada($Disciplina, $parcial, false);
		if($eliminada !== false)
			return array(array($eliminada), false);
		$Equivalencias = $Disciplina->Equivalencias(false);
		foreach($Equivalencias as $Equivalente) {
			$ret = array();
			foreach($Equivalente as $Disciplina) {
				$eliminada = $this->Eliminada($Disciplina, $parcial, false);
				if($eliminada !== false)
					$ret[] = $eliminada;
			}
			if(count($ret) == count($Equivalente))
				return array($ret, true);
		}
		return false;
	}

	/**
	 * @return string
	 */
	public function Token_Email() {
		// ToDo: Nao usar mais sha1
		return sha1(CONFIG_SALT.$this->login.CONFIG_SALT.$this->senha.CONFIG_SALT);
	}

	/**
	 * @return bool
	 */
	public function Enviar_Email_Validar() {
		if($this->getProfessor(false) !== null)
			$RA_Matricula = '<li>Matr&iacute;cula: '.$this->getProfessor(true)->getMatricula(true).'</li>';
		elseif($this->getAluno(false) !== null)
			$RA_Matricula = '<li>RA: '.$this->getAluno(true)->getRA(true).'</li>';
		$to = $this->getEmail(false);
		$subject = 'GDE - Valide seu email';
		$message = '
		<html>
		<head>
			<title>Valida&ccedil;&atilde;o de email do GDE</title>
			<style type="text/css">
				a:link, a:visited { background-color: #F6FAFA; }
				a:hover, a:active { background-color: #FFFFFF; }
			</style>
		</head>
		<body style="width: 460px; padding-left: 30px; padding-right:30px; border: 1px solid black; background-color: #F6FAFA;">
			<h1 style="
				background-color: #639BAC; 
				text-align: center; 
				color: #FFFFFF;
				border: 1px solid black;
				-moz-border-radius: 5px; -webkit-border-radius: 5px; border-radius: 5px; 
			">Valida&ccedil;&atilde;o de email do GDE</h1>
			<div style="font-family: Arial, sans-serif; font-size: 12px; color: #333; ">
				<h2>'.$this->getNome(true).'</h2>
				<p>Obrigado por utilizar o <strong>GDE</strong>, a rede de ajuda acad&ecirc;mica!</p>
				<p>Por favor, confira os seus dados abaixo e valide seu email:</p>
				<ul>
					<li>Nome: '.$this->getNome(true).'</li>
					<li>Email: '.$this->getEmail(true).'</li>
					'.$RA_Matricula.'
				</ul>
				<a href="'.CONFIG_URL.'validar-email/?id='.$this->getID().'&token='.$this->Token_Email().'">Clique aqui para validar seu e-mail.</a>
				<p>Se o seu cliente de e-mail n&atilde;o suportar links, copie o endere&ccedil;o abaixo e cole-o na barra de navega&ccedil;&atilde;o de seu navegador:</p>
				<div style="font-family: Courier, \'Courier New\', monospace; background-color: #FFFFFF">'.CONFIG_URL.'validar-email/?id='.$this->getID().'&token='.$this->Token_Email().'</div>
				<p>Caso n&atilde;o tenha solicitado esse email, por favor desconsidere-o. Provavelmente foi por engano de algum outro usu&aacute;rio.</p>
				<p>Divirta-se!</p>
				<p style="font-style: italic;">Equipe do <strong>GDE</strong></p>
			</div>
		</body>
		</html>
		';
		return Util::Enviar_Email($to, $subject, $message, null, true);
	}

	/**
	 * @param $arquivo
	 * @return bool
	 */
	public function Enviar_Foto($arquivo) {
		$m_largura = 128;
		$m_altura = 150;
		if((is_uploaded_file($arquivo['tmp_name']) === false) || ($arquivo['size'] > self::Foto_Tam_Max()))
			return false;
		list($largura, $altura, $tipo) = getimagesize($arquivo['tmp_name']);
		if($tipo == IMAGETYPE_JPEG) {
			$original = @imagecreatefromjpeg($arquivo['tmp_name']);
		} elseif($tipo == IMAGETYPE_GIF) {
			$original = @imagecreatefromgif($arquivo['tmp_name']);
		} elseif($tipo == IMAGETYPE_PNG) {
			$original = @imagecreatefrompng($arquivo['tmp_name']);
		} else
			return false;
		if($this->foto != null) {
			@unlink(__DIR__.self::PASTA_FOTOS.$this->foto.'.jpg');
			@unlink(__DIR__.self::PASTA_FOTOS.$this->foto.'_th.jpg');
		}
		do {
			$nome = Util::Random(16);
		} while(file_exists(__DIR__.self::PASTA_FOTOS.$nome.'.jpg'));
		$p_largura = ($largura > $m_largura) ? $m_largura / $largura : 1;
		$p_altura = ($altura > $m_altura) ? $m_altura / $altura : 1;
		$porcentagem = min($p_altura, $p_largura);
		$n_largura = round($porcentagem * $largura);
		$n_altura = round($porcentagem * $altura);
		$nova = imagecreatetruecolor($n_largura, $n_altura);
		imagecopyresampled($nova, $original, 0, 0, 0, 0, $n_largura, $n_altura, $largura, $altura);
		if(imagejpeg($nova, __DIR__.self::PASTA_FOTOS.$nome.'.jpg', 90) === true) {
			$this->setFoto($nome);
			$porcentagem_th = $porcentagem / 2;
			$n_largura = round($porcentagem_th * $largura);
			$n_altura = round($porcentagem_th * $altura);
			$nova = imagecreatetruecolor($n_largura, $n_altura);
			imagecopyresampled($nova, $original, 0, 0, 0, 0, $n_largura, $n_altura, $largura, $altura);
			imagejpeg($nova, __DIR__.self::PASTA_FOTOS.$nome.'_th.jpg', 90);
			return true;
		} else
			return false;
	}

	/**
	 * Foto_Tam_Max
	 *
	 * O limite do servidor pode ser menor que o do GDE. Prometer mais do que ele
	 * aceita fazia a foto ser ignorada com mensagem de sucesso.
	 *
	 * @param bool $em_mb Se for true, retorna em MB, para mostrar na tela
	 * @return int|string Em bytes, ou em MB
	 */
	public static function Foto_Tam_Max($em_mb = false) {
		$servidor = ini_parse_quantity(ini_get('upload_max_filesize'));
		$bytes = ($servidor > 0) ? min(self::FOTO_TAM_MAX, $servidor) : self::FOTO_TAM_MAX;
		return ($em_mb) ? rtrim(rtrim(number_format($bytes / 1048576, 1, ',', ''), '0'), ',') : $bytes;
	}

	/**
	 * Pode_Ver
	 *
	 * Determina se este usuario pode ver $campo do $Usuario
	 *
	 * @param Usuario $Usuario
	 * @param $campo
	 * @return bool|string
	 */
	public function Pode_Ver(Usuario $Usuario, $campo) {
		if(($this->getID() == $Usuario->getID()) || ($this->getAdmin() === true))
			return true;
		$minha = $this->getCompartilha($campo);
		if($Usuario->getID() == null) // Aluno sem usuario
			return ($minha != 't') ? self::NAO_PODE_VER_MEU : true;
		$alheia = $Usuario->getCompartilha($campo);
		if($minha == 'f')
			return self::NAO_PODE_VER_MEU;
		if($alheia == 'f')
			return self::NAO_PODE_VER_ALHEIO;
		if($this->Amigo($Usuario) === false) {
			if($minha == 'a')
				return self::NAO_PODE_VER_MEU;
			if($alheia == 'a')
				return self::NAO_PODE_VER_ALHEIO;
		}
		return true;
	}

	/**
	 * Pode_Mudar_Compartilha_Horairo
	 *
	 * Determina se este usuario pode mudar o compartilhamento de horario
	 *
	 * @param $valor
	 * @return bool
	 */
	public function Pode_Mudar_Compartilha_Horario($valor) {
		if(($valor == $this->compartilha_horario) || ($this->getAdmin()))
			return true;
		$mudanca = $this->getMudanca_Horario('U');
		if(($mudanca == null) || (time() - $mudanca >= 15811200))
			return true;
		elseif(($valor == 't') || ($this->compartilha_horario == 'f' && $valor == 'a'))
			return true;
		else
			return false;
	}

	/**
	 * Formata_Horario
	 *
	 * Retorna o horario deste usuario formatado (HTML)
	 *
	 * @param $Horario
	 * @param $dia
	 * @param $hora
	 * @param $meu
	 * @param Periodo|null $Periodo
	 * @param bool $links
	 * @return string
	 */
	public function Formata_Horario($Horario, $dia, $hora, $meu, ?Periodo $Periodo = null, $links = true) {
		if(!isset($Horario[$dia][$hora]))
			return "-";
		$formatado = array();
		$i = 0;
		foreach($Horario[$dia][$hora] as $dados) {
			list($Oferecimento, $sala) = $dados;
			$strong_oferecimento = ((!$meu) && ($Periodo !== null) && ($this->Cursando($Oferecimento)));
			$strong_sala = ((!$meu) && ($Periodo !== null) && ($this->Tem_Dimensao(array($sala, $dia, $hora), $Periodo)));
			$formatado[$i] = (
				($links)
					? "<a href=\"".CONFIG_URL."oferecimento/".$Oferecimento->getID()."/\" title=\"".$Oferecimento->getDisciplina()->getNome(true)."\">"
					: null
			).
			(($strong_oferecimento)	? "<strong>" : null).
				$Oferecimento->getSigla(true).$Oferecimento->getTurma(true).
			(($strong_oferecimento) ? "</strong>" : null ).
			(($links) ? "</a>" : null);
			if(!empty($dados[1])) {
				$formatado[$i] .= (($links)
						? "/<a href=\"" . CONFIG_URL . "sala/" . $sala . "/\">"
						: "/") .
					(($strong_sala) ? "<strong>" : null) .
					$sala .
					(($strong_sala) ? "</strong>" : null) .
					(($links) ? "</a>" : null);
			}
			$i++;
		}
		return implode("<br />", $formatado);
	}

	/**
	 * Formata_Horario_Sala
	 *
	 * Retorna o horario de uma sala para este usuario formatado (HTML)
	 *
	 * @param $Horario
	 * @param $dia
	 * @param $hora
	 * @return string
	 */
	public function Formata_Horario_Sala($Horario, $dia, $hora) {
		$formatado = array();
		if(isset($Horario[$dia][$hora])) {
			foreach($Horario[$dia][$hora] as $Oferecimento) {
				$strong = $this->Cursando($Oferecimento);
				$formatado[] = "<a href=\"".CONFIG_URL."oferecimento/".$Oferecimento->getID()."/\">".(($strong) ? "<strong>" : "").$Oferecimento->getSigla(true).$Oferecimento->getTurma(true).(($strong) ? "</strong>" : "")."</a>";
			}
			return implode("<br />", $formatado);
		} else
			return "-";
	}

	// Soh pra Planejador... Nao salva!
	public function Substituir_Oferecimentos($Oferecimentos, $periodo) {
		$Aluno = $this->getAluno(false);
		if($Aluno === null)
			return;
		// Troca a lista em memoria, sem tocar em Oferecimento.alunos (carregaria todos
		// os colegas). O Aluno precisa ser read-only, senao o flush apagaria matriculas.
		$Aluno->markReadOnly();
		$Lista = array();
		foreach($Aluno->getOferecimentos() as $Oferecimento)
			if($Oferecimento->getPeriodo()->getId_Periodo() != $periodo)
				$Lista[] = $Oferecimento;
		foreach($Oferecimentos as $Oferecimento)
			$Lista[] = $Oferecimento;
		$Aluno->setOferecimentos($Lista, false);
	}

}
