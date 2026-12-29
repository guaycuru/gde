<?php

namespace GDE\Tests\Integration;

use GDE\Base;
use GDE\Dado;
use GDE\Disciplina;
use GDE\Oferecimento;
use GDE\Periodo;

class DadoPlanejadorTest extends IntegrationTestCase {

	private function seedDados($atual, $proximo) {
		$c = Base::_EM()->getConnection();
		$c->executeStatement('DELETE FROM gde_dados');
		// Todas as colunas NOT NULL sem default precisam de valor (o MySQL do
		// CI roda em modo estrito e recusa o INSERT sem elas)
		$linha = array('id' => Dado::ID);
		$meta = Base::_EM()->getClassMetadata(Dado::class);
		foreach($meta->fieldMappings as $campo => $mapa) {
			if(!empty($mapa['id']) || !empty($mapa['nullable']))
				continue;
			$linha[$meta->getColumnName($campo)] = in_array($mapa['type'], array('date', 'datetime')) ? '2095-01-01' : 0;
		}
		$linha['planejador_periodo_atual'] = $atual;
		$linha['planejador_periodo_proximo'] = $proximo;
		$c->insert('gde_dados', $linha);
	}

	private function seedOferecimentos(...$periodos) {
		$D = new Disciplina();
		$D->setSigla('MC102');
		$D->setNivel('G');
		$D->setNome('Algoritmos');
		$D->setCreditos(6);
		$D->Save(false);
		foreach($periodos as $id) {
			$P = Periodo::Novo(substr($id, 0, 4), substr($id, 4, 1));
			$P->Save(false);
			$O = new Oferecimento();
			$O->setDisciplina($D);
			$O->setPeriodo($P);
			$O->setTurma('A');
			$O->Save(false);
		}
		Base::_EM_Flush();
	}

	private static function lidos() {
		return Base::_EM()->getConnection()->fetchAssociative('SELECT planejador_periodo_atual a, planejador_periodo_proximo p FROM gde_dados WHERE id = ?', array(Dado::ID));
	}

	public function testAvancaQuandoOCadernoDoProximoSai() {
		$this->seedDados(20951, 20952);
		$this->seedOferecimentos('20951', '20952', '20960', '20961');

		$this->assertSame(array('20952', '20961'), Dado::Atualizar_Planejador());
		$this->assertEquals(array('a' => 20952, 'p' => 20961), self::lidos());
	}

	public function testNaoMudaSemPeriodoNovo() {
		$this->seedDados(20951, 20952);
		$this->seedOferecimentos('20951', '20952', '20960');

		$this->assertNull(Dado::Atualizar_Planejador());
		$this->assertEquals(array('a' => 20951, 'p' => 20952), self::lidos());
	}

	public function testNuncaVoltaParaTras() {
		// Alguem adiantou a mao para um periodo que ainda nao tem oferecimentos
		$this->seedDados(20952, 20961);
		$this->seedOferecimentos('20951', '20952');

		$this->assertNull(Dado::Atualizar_Planejador());
		$this->assertEquals(array('a' => 20952, 'p' => 20961), self::lidos());
	}
}
