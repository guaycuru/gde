<?php

namespace GDE;

use Doctrine\Common\Collections\ArrayCollection;
use Doctrine\ORM\Mapping as ORM;

/**
 * Acontecimento
 *
 * @ORM\Table(name="gde_acontecimentos", indexes={@ORM\Index(name="tipo", columns={"tipo"})})
 * @ORM\Entity
 */
class Acontecimento extends Base {
	/**
	 * @var integer
	 *
	 * @ORM\Column(type="integer", options={"unsigned"=true}, nullable=false)
	 * @ORM\Id
	 * @ORM\GeneratedValue
	 */
	protected $id_acontecimento;

	/**
	 * @var string
	 *
	 * @ORM\Column(type="string", length=2, nullable=false)
	 */
	protected $tipo;

	/**
	 * @var \DateTime
	 *
	 * @ORM\Column(type="datetime", nullable=false)
	 */
	protected $data;

	/**
	 * @var string
	 *
	 * @ORM\Column(type="text", nullable=true)
	 */
	protected $texto;

	/**
	 * @var integer
	 *
	 * @ORM\Column(type="integer", options={"unsigned"=true, "default"=0}, nullable=false)
	 */
	protected $numero_respostas = '0';

	/**
	 * @var Usuario
	 *
	 * @ORM\ManyToOne(targetEntity="Usuario")
	 * @ORM\JoinColumn(name="id_origem", referencedColumnName="id_usuario")
	 */
	protected $origem;

	/**
	 * @var Usuario
	 *
	 * @ORM\ManyToOne(targetEntity="Usuario")
	 * @ORM\JoinColumn(name="id_destino", referencedColumnName="id_usuario")
	 */
	protected $destino;

	/**
	 * @var Acontecimento
	 *
	 * @ORM\ManyToOne(targetEntity="Acontecimento")
	 * @ORM\JoinColumn(name="id_original", referencedColumnName="id_acontecimento")
	 */
	protected $original;

	/**
	 * @var ArrayCollection|Acontecimento[]
	 *
	 * @ORM\OneToMany(targetEntity="Acontecimento", mappedBy="original", cascade={"remove"})
	 */
	protected $respostas;

	const TIPO_GDE = 'ga';
	const TIPO_USUARIO_AMIZADE = 'ua';
	const TIPO_USUARIO_MENSAGEM = 'um';
	const TIPO_USUARIO_STATUS = 'us';

	/**
	 * @param bool $html
	 * @param bool $processa
	 * @param bool $meu
	 * @param Usuario|null $Usuario
	 * @return string
	 */
	public function getTexto($html = false, $processa = false, $meu = false, ?Usuario $Usuario = null) {
		global $_Usuario;
		if(!$html)
			return $this->texto;
		// Amizade
		if($this->getTipo(false) == self::TIPO_USUARIO_AMIZADE)
			return (!$meu)
					? " agora &eacute; amig".$this->getOrigem()->getSexo(true, true)." de ".$_Usuario->Apelido_Ou_Nome($this->getDestino(), false, true)."."
					: " agora &eacute; ".(($this->getOrigem()->getSexo() == 'f')?'sua amiga':'seu amigo').".";
		// Mensagem, Status de Usuario
		elseif(($this->getTipo(false) == self::TIPO_USUARIO_MENSAGEM) || ($this->getTipo(false) == self::TIPO_USUARIO_STATUS)) {
			if($this->getTipo(false) == self::TIPO_USUARIO_STATUS)
				$texto_pre = "<span class=\"atualizacao_tipo\"> (status)</span>";
			elseif(($this->getOriginal() === null) && ($this->getDestino() !== null) && ($this->getDestino()->getID() != $Usuario->getID())) // Tinha um ($meu) && ali, mas acho q nao faz sentido
				$texto_pre = " -> ".$_Usuario->Apelido_Ou_Nome($this->getDestino(), false, true);
			else
				$texto_pre = "";
			$texto_pre .= ": ";
			$texto = htmlspecialchars((string)$this->texto);
			if($processa)
				$texto = self::Processar($texto);
			$texto = nl2br(Util::Fix_String_Aux($texto));
			return $texto_pre.$texto;
		}
		// Atualizacao do GDE
		elseif($this->getTipo(false) == self::TIPO_GDE) {
			return ": ".$this->texto;
		}
		else
			return "";
	}

	/**
	 * @return string
	 */
	public function getLink() {
		if($this->getOrigem() !== null)
			return CONFIG_URL."perfil/?usuario=".rawurlencode((string)$this->getOrigem()->getLogin(false));
		else
			return "";
	}

	/**
	 * @param bool $completo
	 * @return string
	 */
	public function getNome($completo = false) {
		global $_Usuario;
		if($this->getOrigem() !== null)
			return ($completo) ? $this->getOrigem()->getNome_Completo(true) : $_Usuario->Apelido_Ou_Nome($this->getOrigem(), false, true);
		elseif($this->getTipo(false) == self::TIPO_GDE)
			return "Atualiza&ccedil;&atilde;o do GDE";
		else
			return "";
	}

	/**
	 * @param bool $th
	 * @return string
	 */
	public function getFoto($th = true) {
		if($this->getOrigem() !== null)
			return $this->getOrigem()->getFoto(true, $th, true);
		elseif($this->tipo == self::TIPO_GDE)
			return ($th) ? CONFIG_URL . "web/images/gde_th.gif" : "web/images/gde.gif";
		else
			return '';
	}

	/**
	 * @param Usuario $Usuario
	 * @return bool
	 */
	public function Pode_Responder(Usuario $Usuario) {
		if($this->getTipo(false) == self::TIPO_USUARIO_AMIZADE)
			return false;
		if($Usuario->getAdmin())
			return true;
		// Atualizacoes do GDE
		if($this->getTipo(false) == self::TIPO_GDE)
			return true;
		// Status de Usuario
		if($this->getTipo(false) == self::TIPO_USUARIO_STATUS)
			return true;
		// Mensagens pra mim ou minhas
		if(($this->getTipo(false) == self::TIPO_USUARIO_MENSAGEM) && (($this->getOrigem()->getID() == $Usuario->getID()) || ($this->getDestino()->getID() == $Usuario->getID())))
			return true;
		return false;
	}

	/**
	 * @param Usuario $Quem
	 * @return bool
	 */
	public function Pode_Apagar(Usuario $Quem) {
		if($Quem->getAdmin())
			return true;
		elseif(($this->getOrigem() !== null) &&($Quem->getID() == $this->getOrigem()->getID()))
			return true;
		elseif(($this->getDestino() !== null) && ($Quem->getID() == $this->getDestino()->getID()))
			return true;
		return false;
	}

	/**
	 * @param Usuario|null $Usuario
	 * @return Acontecimento[]
	 */
	public function Listar_Respostas(?Usuario $Usuario = null) { // Soh usada para Usuarios (Ajax)
		return self::Respostas_De(array($this), $Usuario)[$this->getID()];
	}

	/**
	 * Respostas_De
	 *
	 * Traz de uma vez as respostas de varios acontecimentos, ja com os autores
	 *
	 * @param Acontecimento[] $Acontecimentos
	 * @param Usuario|null $Usuario Se informado, so as respostas que ele pode ver
	 * @return array Lista de Acontecimento, em ordem de envio, por id do original
	 */
	public static function Respostas_De(array $Acontecimentos, ?Usuario $Usuario = null) {
		$Respostas = $Originais = array();
		foreach($Acontecimentos as $Original) {
			$Respostas[$Original->getID()] = array();
			$Originais[$Original->getID()] = $Original;
		}
		if(count($Originais) == 0)
			return $Respostas;
		$Lista = self::_EM()->createQuery('SELECT A, O, OC, D, DC FROM '.static::class.' A LEFT JOIN A.origem O LEFT JOIN O.config OC LEFT JOIN A.destino D LEFT JOIN D.config DC WHERE A.original IN (?1) AND (O.id_usuario IS NULL OR O.ativo = TRUE) ORDER BY A.id_acontecimento ASC')
			->setParameter(1, array_keys($Originais))
			->getResult();
		foreach($Lista as $Resposta) {
			$id = $Resposta->getOriginal()->getID();
			if(($Usuario === null) || ($Originais[$id]->Mostra_Resposta($Resposta, $Usuario)))
				$Respostas[$id][] = $Resposta;
		}
		return $Respostas;
	}

	/**
	 * @param Acontecimento $Resposta Resposta a este acontecimento
	 * @param Usuario $Usuario
	 * @return bool
	 */
	private function Mostra_Resposta(Acontecimento $Resposta, Usuario $Usuario) {
		// Quem participa da conversa ve tudo; os outros, so as proprias e as abertas
		foreach(array($this->getOrigem(), $this->getDestino(), $Resposta->getOrigem(), $Resposta->getDestino()) as $Participante)
			if(($Participante !== null) && ($Participante->getID() == $Usuario->getID()))
				return true;
		return (($Resposta->getDestino() === null) && ($this->getTipo(false) != self::TIPO_GDE));
	}

	// ToDo: Melhorar isso!
	/**
	 * @param $url
	 * @return mixed|string
	 */
	public static function TrataURL($url) {
		if(is_array($url))
			$url = $url[0];
		if(preg_match('/(?:https?:\/\/)?(?:www.|)youtube.com\/watch?(?:.*?)v=([a-z0-9_\-]+)(?:.*?)(&hd=1|).*/i', $url))
			return preg_replace('/(?:https?:\/\/)?(?:www.|)youtube.com\/watch?(?:.*?)v=([a-z0-9_\-]+)(?:.*?)(&hd=1|).*/i', '<br /><a href="#" id="youtube_${1}" class="video_youtube"><img src="'.CONFIG_URL.'web/images/play_video.png" style="background: url(http://i.ytimg.com/vi/${1}/default.jpg) transparent" alt="YouTube" border="0" height="90" width="120" /></a>', $url);
		if(preg_match('/(?:https?:\/\/)?(?:www.|)youtu.be\/([a-z0-9_\-]+)(?:.*?)(\?hd=1|).*/i', $url))
			return preg_replace('/(?:https?:\/\/)?(?:www.|)youtu.be\/([a-z0-9_\-]+)(?:.*?)(\?hd=1|).*/i', '<br /><a href="#" id="youtube_${1}" class="video_youtube"><img src="'.CONFIG_URL.'web/images/play_video.png" style="background: url(http://i.ytimg.com/vi/${1}/default.jpg) transparent" alt="YouTube" border="0" height="90" width="120" /></a>', $url);
		if(preg_match('/(http\:\/\/i.ytimg.com\/vi\/.*\/default.jpg)/i', $url))
			return $url;

		if((stripos($url, 'http://') === 0) || (stripos($url, 'https://') === 0)) {
			return '<a href="'.$url.'" target="_blank">'.$url.'</a>';
		} else {
			if (preg_match('/([a-z][a-z0-9-_.]*@([0-9a-z_-]+\.)+(aero|asia|biz|cat|com|coop|edu|gov|info|int|jobs|mil|mobi|museum|name|net|org|pro|tel|travel|ac|ad|ae|af|ag|ai|al|am|an|ao|aq|ar|as|at|au|aw|ax|az|ba|bb|bd|be|bf|bg|bh|bi|bj|bm|bn|bo|br|bs|bt|bv|bw|by|bz|ca|cc|cd|cf|cg|ch|ci|ck|cl|cm|cn|co|cr|cu|cv|cx|cy|cz|cz|de|dj|dk|dm|do|dz|ec|ee|eg|er|es|et|eu|fi|fj|fk|fm|fo|fr|ga|gb|gd|ge|gf|gg|gh|gi|gl|gm|gn|gp|gq|gr|gs|gt|gu|gw|gy|hk|hm|hn|hr|ht|hu|id|ie|il|im|in|io|iq|ir|is|it|je|jm|jo|jp|ke|kg|kh|ki|km|kn|kp|kr|kw|ky|kz|la|lb|lc|li|lk|lr|ls|lt|lu|lv|ly|ma|mc|md|me|mg|mh|mk|ml|mn|mn|mo|mp|mr|ms|mt|mu|mv|mw|mx|my|mz|na|nc|ne|nf|ng|ni|nl|no|np|nr|nu|nz|nom|pa|pe|pf|pg|ph|pk|pl|pm|pn|pr|ps|pt|pw|py|qa|re|ra|rs|ru|rw|sa|sb|sc|sd|se|sg|sh|si|sj|sj|sk|sl|sm|sn|so|sr|st|su|sv|sy|sz|tc|td|tf|tg|th|tj|tk|tl|tm|tn|to|tp|tr|tt|tv|tw|tz|ua|ug|uk|us|uy|uz|va|vc|ve|vg|vi|vn|vu|wf|ws|ye|yt|yu|za|zm|zw|arpa))/i', $url))
				return preg_replace('/([a-z][a-z0-9-_.]*@([0-9a-z_-]+\.)+(aero|asia|biz|cat|com|coop|edu|gov|info|int|jobs|mil|mobi|museum|name|net|org|pro|tel|travel|ac|ad|ae|af|ag|ai|al|am|an|ao|aq|ar|as|at|au|aw|ax|az|ba|bb|bd|be|bf|bg|bh|bi|bj|bm|bn|bo|br|bs|bt|bv|bw|by|bz|ca|cc|cd|cf|cg|ch|ci|ck|cl|cm|cn|co|cr|cu|cv|cx|cy|cz|cz|de|dj|dk|dm|do|dz|ec|ee|eg|er|es|et|eu|fi|fj|fk|fm|fo|fr|ga|gb|gd|ge|gf|gg|gh|gi|gl|gm|gn|gp|gq|gr|gs|gt|gu|gw|gy|hk|hm|hn|hr|ht|hu|id|ie|il|im|in|io|iq|ir|is|it|je|jm|jo|jp|ke|kg|kh|ki|km|kn|kp|kr|kw|ky|kz|la|lb|lc|li|lk|lr|ls|lt|lu|lv|ly|ma|mc|md|me|mg|mh|mk|ml|mn|mn|mo|mp|mr|ms|mt|mu|mv|mw|mx|my|mz|na|nc|ne|nf|ng|ni|nl|no|np|nr|nu|nz|nom|pa|pe|pf|pg|ph|pk|pl|pm|pn|pr|ps|pt|pw|py|qa|re|ra|rs|ru|rw|sa|sb|sc|sd|se|sg|sh|si|sj|sj|sk|sl|sm|sn|so|sr|st|su|sv|sy|sz|tc|td|tf|tg|th|tj|tk|tl|tm|tn|to|tp|tr|tt|tv|tw|tz|ua|ug|uk|us|uy|uz|va|vc|ve|vg|vi|vn|vu|wf|ws|ye|yt|yu|za|zm|zw|arpa))/i', '<a href="mailto:$1">$1</a>', $url);
			else
				return '<a href="http://'.$url.'" target="_blank">'.$url.'</a>';
		}
	}

	/**
	 * @param $texto
	 * @return string
	 */
	public static function Processar($texto) {
		$tira = array('/\b((http\:\/{2}|ftp:\/{2}|https:\/{2}|((http:\/\/)?[a-z][a-z0-9-_.]*@)|)(([0-9a-z_-]+\.)+(aero|asia|biz|cat|com|coop|edu|gov|info|int|jobs|mil|mobi|museum|name|net|org|pro|tel|travel|ac|ad|ae|af|ag|ai|al|am|an|ao|aq|ar|as|at|au|aw|ax|az|ba|bb|bd|be|bf|bg|bh|bi|bj|bm|bn|bo|br|bs|bt|bv|bw|by|bz|ca|cc|cd|cf|cg|ch|ci|ck|cl|cm|cn|co|cr|cu|cv|cx|cy|cz|cz|de|dj|dk|dm|do|dz|ec|ee|eg|er|es|et|eu|fi|fj|fk|fm|fo|fr|ga|gb|gd|ge|gf|gg|gh|gi|gl|gm|gn|gp|gq|gr|gs|gt|gu|gw|gy|hk|hm|hn|hr|ht|hu|id|ie|il|im|in|io|iq|ir|is|it|je|jm|jo|jp|ke|kg|kh|ki|km|kn|kp|kr|kw|ky|kz|la|lb|lc|li|lk|lr|ls|lt|lu|lv|ly|ma|mc|md|me|mg|mh|mk|ml|mn|mn|mo|mp|mr|ms|mt|mu|mv|mw|mx|my|mz|na|nc|ne|nf|ng|ni|nl|no|np|nr|nu|nz|nom|pa|pe|pf|pg|ph|pk|pl|pm|pn|pr|ps|pt|pw|py|qa|re|ra|rs|ru|rw|sa|sb|sc|sd|se|sg|sh|si|sj|sj|sk|sl|sm|sn|so|sr|st|su|sv|sy|sz|tc|td|tf|tg|th|tj|tk|tl|tm|tn|to|tp|tr|tt|tv|tw|tz|ua|ug|uk|us|uy|uz|va|vc|ve|vg|vi|vn|vu|wf|ws|ye|yt|yu|za|zm|zw|arpa)(:[0-9]{1,5})?(\/(([~0-9a-zA-Z\#\+\%@\.\/_-]+))?(\?[0-9a-zA-Z\+\%@\.\/&\[\];=_-]+)?(#[~0-9a-zA-Z\+\%@\.\/_-]+)?)?))\b/i');
		return preg_replace_callback($tira, array(self::class, 'TrataURL'), $texto);
	}

	/**
	 * Listar
	 *
	 * Os acontecimentos do mural, do mais recente para o mais antigo. Uma resposta
	 * traz a conversa de volta para o topo.
	 *
	 * @param Usuario|null $Usuario
	 * @param string $limit
	 * @param string $start
	 * @param bool|false $maior_que
	 * @param bool|true $mensagens
	 * @param bool|true $minhas
	 * @param bool|false $amizades
	 * @param bool|false $amigos
	 * @param bool|false $gde
	 * @return Acontecimento[]
	 */
	public static function Listar(?Usuario $Usuario = null, $limit = '-1', $start = '-1', $maior_que = false, $mensagens = true, $minhas = true, $amizades = false, $amigos = false, $gde = false) {
		if((!$mensagens) && (!$minhas) && (!$amigos) && (!$gde))
			return array();
		$limit = intval($limit);
		$start = max(0, intval($start));
		$maior_que = intval($maior_que);
		$id_usuario = intval($Usuario->getID());
		$tabela = self::_EM()->getClassMetadata(static::class)->getTableName();
		$tabela_usuarios = self::_EM()->getClassMetadata(Usuario::class)->getTableName();
		$tabela_amigos = self::_EM()->getClassMetadata(UsuarioAmigo::class)->getTableName();
		$autor = " INNER JOIN ".$tabela_usuarios." AS U ON (U.`id_usuario` = O.`id_origem` AND U.`ativo` = TRUE)";
		$amigo = $autor." INNER JOIN ".$tabela_amigos." AS UA ON (UA.`id_amigo` = O.`id_origem` AND UA.`id_usuario` = ".$id_usuario." AND UA.`ativo` = TRUE)";

		// Um SELECT so de ids para cada tipo, que usa o indice dele e ja vem cortado: nenhum
		// acontecimento fora dos $start + $limit primeiros da sua parte pode entrar na pagina
		$corte = ($limit > 0) ? " LIMIT ".($start + $limit) : "";
		$partes = array();
		$originais = function($joins, $onde) use (&$partes, $tabela, $maior_que, $corte) {
			$partes[] = "SELECT O.`id_acontecimento` AS `id`, O.`id_acontecimento` AS `ordem` FROM ".$tabela." AS O".$joins.
				" WHERE O.`id_original` IS NULL AND ".$onde.(($maior_que > 0) ? " AND O.`id_acontecimento` > ".$maior_que : "").
				" ORDER BY O.`id_acontecimento` DESC".$corte;
		};
		$respostas = function($joins, $onde) use (&$partes, $tabela, $maior_que, $corte) {
			$partes[] = "SELECT R.`id_original` AS `id`, MAX(R.`id_acontecimento`) AS `ordem` FROM ".$tabela." AS O".$joins.
				" INNER JOIN ".$tabela." AS R ON (R.`id_original` = O.`id_acontecimento`)".
				" WHERE ".$onde.(($maior_que > 0) ? " AND R.`id_acontecimento` > ".$maior_que : "").
				" GROUP BY R.`id_original` ORDER BY `ordem` DESC".$corte;
		};

		// Mensagens para mim, e as conversas em que me responderam
		if($mensagens) {
			$originais($autor, "O.`tipo` = '".self::TIPO_USUARIO_MENSAGEM."' AND O.`id_destino` = ".$id_usuario);
			$respostas($autor, "O.`tipo` = '".self::TIPO_USUARIO_MENSAGEM."' AND R.`id_destino` = ".$id_usuario);
		}
		// Minhas Atualizacoes
		if($minhas) {
			$originais("", "O.`tipo` = '".self::TIPO_USUARIO_STATUS."' AND O.`id_origem` = ".$id_usuario);
			$respostas("", "O.`tipo` = '".self::TIPO_USUARIO_STATUS."' AND O.`id_origem` = ".$id_usuario." AND R.`id_destino` = ".$id_usuario);
		}
		// Atualizacoes dos meus amigos; sem destino eh o proprio amigo respondendo, para todos
		if($amigos) {
			$originais($amigo, "O.`tipo` = '".self::TIPO_USUARIO_STATUS."'");
			$respostas($amigo, "O.`tipo` = '".self::TIPO_USUARIO_STATUS."' AND R.`id_destino` IS NULL AND R.`id_origem` != ".$id_usuario);
		}
		if($amizades)
			$originais($autor, "O.`tipo` = '".self::TIPO_USUARIO_AMIZADE."' AND O.`id_destino` = ".$id_usuario);
		// Atualizacoes do GDE
		if($gde)
			$originais("", "O.`tipo` = '".self::TIPO_GDE."'");

		$sql = "SELECT A.`id`, MAX(A.`ordem`) AS `ordem` FROM (".
			((count($partes) > 1) ? "(".implode(") UNION ALL (", $partes).")" : $partes[0]).
			") AS A GROUP BY A.`id` ORDER BY `ordem` DESC".(($limit > 0) ? " LIMIT ".$limit." OFFSET ".$start : "");
		$ids = self::_EM()->getConnection()->fetchFirstColumn($sql);
		if(count($ids) == 0)
			return array();

		$Por_ID = $Lista = array();
		foreach(self::_EM()->createQuery('SELECT A, O, OC, D, DC FROM '.static::class.' A LEFT JOIN A.origem O LEFT JOIN O.config OC LEFT JOIN A.destino D LEFT JOIN D.config DC WHERE A.id_acontecimento IN (?1)')
			->setParameter(1, $ids)
			->getResult() as $Acontecimento)
			$Por_ID[$Acontecimento->getID()] = $Acontecimento;
		foreach($ids as $id)
			$Lista[] = $Por_ID[$id];
		return $Lista;
	}

	/*public static function Consultar($param = array(), $orderby = null, &$total = 0, $limit = '-1', $start = '-1') {
		$Lista = array();
		$qrs = array();
		if($orderby == null)
			$orderby = self::$chave." DESC";
		if(isset($param['id_origem']))
			$qrs[] = "id_origem ".(($param['id_origem'] != null)?" = '".intval($param['id_origem'])."'" : "IS NULL");
		if(isset($param['id_destino']))
			$qrs[] = "id_destino ".(($param['id_destino'] != null)?" = '".intval($param['id_destino'])."'" : "IS NULL");
		if(isset($param['tipo'])) {
			if(is_array($param['tipo']))
				$qrs[] = "tipo IN ('".implode("', '", $param['tipo'])."')";
			else
				$qrs[] = "tipo = '".substr($param['tipo'], 0, 2)."'";
		} if(isset($param['id_ate']))
			$qrs[] = self::$chave." < '".intval($param['id_minimo'])."'";
		$where = (count($qrs) > 0) ? " WHERE ".implode(" AND ", $qrs) : null;
		$total = $db->Execute("SELECT COUNT(*) as total FROM ".self::$tabela.$where)->fields['total'];
		$resultado = $db->SelectLimit("SELECT ".self::$chave." FROM ".self::$tabela.$where." ORDER BY ".$orderby, $limit, $start);
		foreach($resultado as $linha)
			$Lista[] = new self($db, $linha[self::$chave]);
		return $Lista;
	}*/

	/**
	 * @return mixed
	 * @throws \Doctrine\ORM\Query\QueryException
	 */
	public static function Ultimo_ID() {
		return self::_EM()->createQuery("SELECT MAX(A.id_acontecimento) FROM GDE\\Acontecimento A")->getSingleScalarResult();
	}
}
