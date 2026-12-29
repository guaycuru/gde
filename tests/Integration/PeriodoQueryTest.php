<?php

namespace GDE\Tests\Integration;

use GDE\Base;
use GDE\Periodo;

class PeriodoQueryTest extends IntegrationTestCase {

	private function seed(...$ids) {
		foreach($ids as $id) {
			$P = Periodo::Novo(substr($id, 0, 4), substr($id, 4, 1));
			$P->Save(false);
		}
		Base::_EM_Flush();
	}

	public function testAnteriorEProximo() {
		$this->seed('20951', '20952', '20961');
		$P = Periodo::Load('20952');
		$this->assertSame('20951', $P->Anterior()->getId());
		$this->assertSame('20961', $P->Proximo()->getId());
	}

	public function testAnteriorSemResultadoRetornaNull() {
		$this->seed('20951');
		$this->assertNull(Periodo::Load('20951')->Anterior());
	}

	public function testGetAtual() {
		$this->seed('20951', '20952');
		$this->assertNull(Periodo::getAtual());

		$P = Periodo::Load('20952');
		$P->setTipo(Periodo::TIPO_ATUAL);
		$P->Save();
		$this->assertSame('20952', Periodo::getAtual()->getId());
	}

	public function testListarOrdenaDoMaisRecente() {
		$this->seed('20951', '20961', '20952');
		$ids = array_map(function($P) {
			return $P->getId();
		}, Periodo::Listar());
		$this->assertSame(array('20961', '20952', '20951'), $ids);
	}

	/**
	 * Tipo direto do banco: o UPDATE em DQL nao passa pelo identity map, entao
	 * as entidades carregadas continuam com o valor antigo em memoria.
	 */
	private static function tipos() {
		$linhas = Base::_EM()->getConnection()->fetchAllKeyValue('SELECT id_periodo, tipo FROM gde_periodos WHERE id_periodo >= 20950 ORDER BY id_periodo');
		return array_map('strval', $linhas);
	}

	private function seedComDatas(array $periodos) {
		foreach($periodos as $id => list($inicio, $tipo)) {
			$P = Periodo::Novo(substr($id, 0, 4), substr($id, 4, 1));
			if($inicio !== null)
				$P->setData_Inicio_Aulas($inicio);
			$P->setTipo($tipo);
			$P->Save(false);
		}
		Base::_EM_Flush();
	}

	public function testDefinirAtualDesmarcaOsOutros() {
		// Estado que prod tinha: dois periodos atuais ao mesmo tempo
		$this->seedComDatas(array(
			'20950' => array('2095-01-07', Periodo::TIPO_NORMAL),
			'20951' => array('2095-02-23', Periodo::TIPO_ATUAL),
			'20952' => array('2095-08-10', Periodo::TIPO_ATUAL),
			'20961' => array('2096-02-22', Periodo::TIPO_NORMAL),
		));

		$Atual = Periodo::Definir_Atual(new \DateTime('2095-09-01'));

		$this->assertSame('20952', $Atual->getId());
		$this->assertSame(array('20950' => 'n', '20951' => 'n', '20952' => 'a', '20961' => 'n'), self::tipos());
		$this->assertSame('20952', Periodo::getAtual()->getId());
	}

	public function testDefinirAtualTrocaQuandoAsAulasComecam() {
		$this->seedComDatas(array(
			'20952' => array('2095-08-10', Periodo::TIPO_ATUAL),
			'20960' => array('2096-01-06', Periodo::TIPO_NORMAL),
			'20961' => array('2096-02-22', Periodo::TIPO_NORMAL),
		));

		// Ferias de verao nao viram atual
		Periodo::Definir_Atual(new \DateTime('2096-01-15'));
		$this->assertSame(array('20952' => 'a', '20960' => 'n', '20961' => 'n'), self::tipos());

		Periodo::Definir_Atual(new \DateTime('2096-02-22'));
		$this->assertSame(array('20952' => 'n', '20960' => 'n', '20961' => 'a'), self::tipos());
	}

	public function testDefinirAtualSemDatasNaoMexeEmNada() {
		$this->seedComDatas(array(
			'20951' => array(null, Periodo::TIPO_ATUAL),
			'20952' => array(null, Periodo::TIPO_NORMAL),
		));

		$this->assertNull(Periodo::Definir_Atual(new \DateTime('2095-09-01')));
		$this->assertSame(array('20951' => 'a', '20952' => 'n'), self::tipos());
	}

	public function testAdicionarSemestresCarregaOPeriodoCerto() {
		$this->seed('20952', '20961');
		$Novo = Periodo::Load('20952')->Adicionar_Semestres(1);
		$this->assertSame('20961', $Novo->getId());
	}
}
