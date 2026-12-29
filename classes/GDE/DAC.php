<?php

namespace GDE;

use Doctrine\DBAL\Exception\UniqueConstraintViolationException;
use Doctrine\ORM\Mapping as ORM;

/**
 * DAC
 *
 * @ORM\Table(
 *  name="gde_dac_tokens",
 *   indexes={
 *     @ORM\Index(name="criacao", columns={"criacao"})
 *   }
 * )
 * @ORM\Entity
 * @deprecated
 */
class DAC extends Base {
	/**
	 * @var integer
	 *
	 * @ORM\Column(type="integer", nullable=false)
	 * @ORM\Id
	 * @ORM\GeneratedValue
	 */
	protected $id;

	/**
	 * @var string
	 *
	 * @ORM\Column(type="string", unique=true, nullable=false)
	 */
	protected $token;

	/**
	 * @var \DateTime
	 *
	 * @ORM\Column(type="datetime", nullable=false)
	 */
	protected $criacao;
	
	// Validade do token da DAC
	const VALIDADE_TOKEN = 1800;

	// Por quantos dias um token usado continua guardado. A folga e de proposito, nao reduzir
	const RETENCAO_USADOS = 460;

	/**
	 * Validar_Token_DAC
	 *
	 * Valida o token fornecido pela DAC
	 *
	 * @param string $token O token fornecido pela DAC
	 * @return array
	 */
	public static function Validar_Token($token) {
		$dados = DAC_Token::Validar($token);
		if(($dados[0] === true) && (self::Existe_Token($token) === true))
			return array(false, 0, 0);
		return $dados;
	}

	/**
	 * @param $token
	 * @param bool $flush
	 * @return mixed
	 */
	public static function Novo_Token($token, $flush = true) {
		$Novo = new self;
		$Novo->setToken(DAC_Token::Hash($token));
		$Novo->setCriacao();
		try {
			return $Novo->Save($flush);
		} catch(UniqueConstraintViolationException $Exception) {
			// Uma requisicao concorrente com o mesmo token venceu a corrida entre o
			// Existe_Token() do Validar_Token() e este INSERT (ex.: duplo clique no
			// retorno da DAC). O token ja esta gravado, que eh justamente o objetivo,
			// entao nao ha erro a reportar.
			return true;
		}
	}

	/**
	 * @param $token
	 * @return bool
	 */
	public static function Existe_Token($token) {
		// Pelo comeco porque os registros antigos tem o token inteiro
		return (self::_EM()->createQuery('SELECT COUNT(D.id) FROM '.static::class.' D WHERE D.token LIKE ?1')
			->setParameter(1, addcslashes(DAC_Token::Hash($token), '%_\\').'%')
			->getSingleScalarResult() > 0);
	}

	/**
	 * @return void
	 */
	public static function Remover_Tokens_Antigos() {
		$Data = new \DateTime();
		$Data->modify('-'.self::RETENCAO_USADOS.' days');
		$dql = "DELETE ".static::class." AS D WHERE D.criacao < ?1";
		self::_EM()->createQuery($dql)->setParameters(array(1 => $Data))->execute();
	}
}
