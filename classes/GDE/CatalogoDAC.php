<?php

namespace GDE;

/**
 * CatalogoDAC
 *
 * Decide quais catalogos o cron/dac_catalogo.php importa da DAC.
 */
class CatalogoDAC {

	/**
	 * Fracao minima de curriculos sugeridos e de modalidades que um catalogo
	 * novo precisa ter, em relacao ao catalogo atual, para ser considerado
	 * completo. Protege contra importar um catalogo que a DAC ainda esta
	 * carregando.
	 */
	const LIMIAR_COMPLETO = 0.9;

	/**
	 * Fracao minima do que ja estava no GDE que uma reimportacao precisa trazer
	 */
	const LIMIAR_ENCOLHEU = 0.5;

	/**
	 * Encolheu
	 *
	 * Se a importacao trouxe tao pouco que o provavel e a view da DAC estar vazia
	 * ou em carga. Quem importa apaga antes de inserir: sem conferir isto, o
	 * catalogo ficaria vazio ate a proxima execucao.
	 *
	 * @param int $antes Quantos havia no GDE
	 * @param int $depois Quantos vieram da DAC
	 * @return bool
	 */
	public static function Encolheu($antes, $depois) {
		return ($antes > 0) && (($depois == 0) || (($antes >= 20) && ($depois < $antes * self::LIMIAR_ENCOLHEU)));
	}

	/**
	 * Planejar
	 *
	 * - O catalogo atual (max_catalogo) e sempre reimportado, para pegar
	 *   correcoes que a DAC faz depois do lancamento.
	 * - O catalogo novo e o maior que tem curriculo sugerido na DAC (as
	 *   disciplinas de um catalogo aparecem antes dos curriculos, entao elas
	 *   sozinhas nao indicam catalogo pronto). So entra se estiver completo.
	 *
	 * Nao toca o banco, para poder ser testada isoladamente.
	 *
	 * @param int $max_catalogo gde_dados.max_catalogo
	 * @param array $sugestoes [catalogo => linhas em vw_sugestao_curriculo]
	 * @param array $modalidades [catalogo => linhas em vw_modalidades]
	 * @return array importar (catalogos em ordem crescente), novo (catalogo
	 *  novo a liberar depois do import, ou null) e motivo (texto para o log)
	 */
	public static function Planejar($max_catalogo, array $sugestoes, array $modalidades) {
		$max_catalogo = intval($max_catalogo);
		$plano = array('importar' => array($max_catalogo), 'novo' => null, 'motivo' => 'Nenhum catalogo novo na DAC.');

		$candidatos = array_filter(array_keys($sugestoes), function($catalogo) use ($max_catalogo, $sugestoes) {
			return (intval($catalogo) > $max_catalogo) && (intval($sugestoes[$catalogo]) > 0);
		});
		if(count($candidatos) == 0)
			return $plano;
		$novo = intval(max($candidatos));

		$base_sugestoes = intval($sugestoes[$max_catalogo] ?? 0);
		$base_modalidades = intval($modalidades[$max_catalogo] ?? 0);
		$novo_sugestoes = intval($sugestoes[$novo] ?? 0);
		$novo_modalidades = intval($modalidades[$novo] ?? 0);
		$contagem = $novo.': '.$novo_sugestoes.' curriculos e '.$novo_modalidades.' modalidades; '.
			$max_catalogo.': '.$base_sugestoes.' e '.$base_modalidades;

		// Sem o atual nao ha com o que comparar, e o mais provavel e a DAC estar em carga
		if(($base_sugestoes == 0) || ($base_modalidades == 0)) {
			$plano['motivo'] = 'Catalogo atual sem dados na DAC ('.$contagem.'), esperando.';
			return $plano;
		}

		if(($novo_sugestoes < $base_sugestoes * self::LIMIAR_COMPLETO) || ($novo_modalidades < $base_modalidades * self::LIMIAR_COMPLETO)) {
			$plano['motivo'] = 'Catalogo '.$novo.' parece incompleto na DAC ('.$contagem.'), esperando.';
			return $plano;
		}

		$plano['importar'][] = $novo;
		$plano['novo'] = $novo;
		$plano['motivo'] = 'Catalogo novo '.$novo.' ('.$contagem.').';
		return $plano;
	}
}
