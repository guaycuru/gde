<?php

namespace GDE\Tests\Integration;

use GDE\Base;
use GDE\DAC;
use GDE\DAC_Token;

/** Cada token da DAC so vale para um login */
class DACTokenUsadoTest extends IntegrationTestCase {

	private const RECUSADO = array(false, 0, 0);

	private function guardar($token, $criacao) {
		Base::_EM()->getConnection()->insert('gde_dac_tokens', array(
			'token' => $token,
			'criacao' => (new \DateTime($criacao))->format('Y-m-d H:i:s')
		));
	}

	public function testTokenSoValeUmaVez() {
		$token = DAC_Token::Gerar(time(), 123456, 'A', true);
		$this->assertSame(array(true, 123456, 'A'), DAC::Validar_Token($token));

		DAC::Novo_Token($token, true);
		$this->assertSame(self::RECUSADO, DAC::Validar_Token($token));
		$this->assertSame(self::RECUSADO, DAC::Validar_Token($token.'x'));
		$this->assertSame(self::RECUSADO, DAC::Validar_Token(strtoupper(substr($token, 0, 40)).substr($token, 40)));

		$outro = DAC_Token::Gerar(time() - 1, 123456, 'A', true);
		$this->assertSame(array(true, 123456, 'A'), DAC::Validar_Token($outro));
	}

	public function testGuardaSoOHash() {
		$token = DAC_Token::Gerar(time(), 123456, 'A', true);
		DAC::Novo_Token($token, true);
		$this->assertSame(array(substr($token, 0, 40)), Base::_EM()->getConnection()->fetchFirstColumn('SELECT token FROM gde_dac_tokens'));
	}

	// Antes o registro tinha o token inteiro
	public function testReconheceORegistroAntigo() {
		$token = DAC_Token::Gerar(time(), 123456, 'A', true);
		$this->guardar($token, 'now');
		$this->assertSame(self::RECUSADO, DAC::Validar_Token($token));
	}

	public function testCuringaNaoCasaComOutrosTokens() {
		$this->guardar(str_repeat('a', 40), 'now');
		$this->assertFalse(DAC::Existe_Token(str_repeat('%', 40)));
		$this->assertFalse(DAC::Existe_Token(str_repeat('_', 40)));
	}

	public function testLimpezaRespeitaARetencao() {
		$this->guardar('velho', '-'.(DAC::RETENCAO_USADOS + 1).' days');
		$this->guardar('recente', '-'.(DAC::RETENCAO_USADOS - 1).' days');
		DAC::Remover_Tokens_Antigos();
		$this->assertSame(array('recente'), Base::_EM()->getConnection()->fetchFirstColumn('SELECT token FROM gde_dac_tokens'));
	}
}
