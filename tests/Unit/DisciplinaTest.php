<?php

namespace GDE\Tests\Unit;

use GDE\Disciplina;
use PHPUnit\Framework\TestCase;

class DisciplinaTest extends TestCase {

	public function testURLDisciplinaSemCuringaApontaParaPagina() {
		$this->assertSame(CONFIG_URL.'disciplina/5/', Disciplina::URL_Disciplina(5, 'MC102'));
	}

	public function testURLDisciplinaComCuringaApontaParaBusca() {
		$this->assertSame(
			CONFIG_URL.'busca/?t=tab_disciplinas&sigla=MC1--&buscar#tab_disciplinas',
			Disciplina::URL_Disciplina(5, 'MC1--')
		);
	}

	public function testOrganizaOrdenaPorSiglaNatural() {
		$A = new Disciplina();
		$A->setSigla('MC102');
		$B = new Disciplina();
		$B->setSigla('MA111');
		$this->assertGreaterThan(0, Disciplina::Organiza($A, $B));
		$this->assertLessThan(0, Disciplina::Organiza($B, $A));
		$this->assertSame(0, Disciplina::Organiza($A, $A));
		// Ordenacao natural: MC2 vem antes de MC10
		$C = new Disciplina();
		$C->setSigla('MC2');
		$D = new Disciplina();
		$D->setSigla('MC10');
		$this->assertLessThan(0, Disciplina::Organiza($C, $D));
	}

	public function testOrganizaComTiposInvalidosRetornaZero() {
		$this->assertSame(0, Disciplina::Organiza('MC102', 'MA111'));
		$this->assertSame(0, Disciplina::Organiza(null, null));
	}

	public function testFormataConjuntosVazioRetornaTraco() {
		$this->assertSame('-', Disciplina::Formata_Conjuntos(array()));
	}

	public function testFormataConjuntosComDisciplinaDesconhecida() {
		$this->assertSame(
			'MC999 (?)',
			Disciplina::Formata_Conjuntos(array(array('MC999' => null)))
		);
	}

	public function testFormataConjuntosSeparaAlternativasComOu() {
		$this->assertSame(
			'MC998 (?) ou<br />MC999 (?)',
			Disciplina::Formata_Conjuntos(array(array('MC998' => null), array('MC999' => null)))
		);
	}

	private function disciplina($id, $sigla, $nome, $creditos) {
		$D = new Disciplina();
		$D->setId_Disciplina($id);
		$D->setSigla($sigla);
		$D->setNome($nome);
		$D->setCreditos($creditos);
		return $D;
	}

	public function testFormataConjuntosComDisciplinaConhecida() {
		$D = $this->disciplina(10, 'MC102', 'Programacao', 4);
		$this->assertSame(
			'<a href="'.CONFIG_URL.'disciplina/10/" title="Programacao">MC102</a> (4)',
			Disciplina::Formata_Conjuntos(array(array('MC102' => $D)))
		);
	}

	public function testFormataConjuntosSemCreditosMostraInterrogacao() {
		$D = $this->disciplina(10, 'MC102', 'Programacao', 0);
		$this->assertSame(
			'<a href="'.CONFIG_URL.'disciplina/10/" title="Programacao">MC102</a> (?)',
			Disciplina::Formata_Conjuntos(array(array('MC102' => $D)))
		);
	}

	public function testFormataConjuntosJuntaDisciplinasDoConjuntoComE() {
		$A = $this->disciplina(10, 'F 128', 'Fisica Teorica', 4);
		$B = $this->disciplina(11, 'F 129', 'Fisica Experimental', 2);
		$this->assertSame(
			'<a href="'.CONFIG_URL.'disciplina/10/" title="Fisica Teorica">F 128</a> (4)'.
			' e <a href="'.CONFIG_URL.'disciplina/11/" title="Fisica Experimental">F 129</a> (2)',
			Disciplina::Formata_Conjuntos(array(array('F 128' => $A, 'F 129' => $B)))
		);
	}

	public function testCreditosDoCatalogoSemPontosUsaOPadrao() {
		$this->assertSame(6, Disciplina::Creditos_Do_Catalogo(null, 2020, 6));
		$this->assertSame(6, Disciplina::Creditos_Do_Catalogo(array(), 2020, 6));
	}

	public function testCreditosDoCatalogoPegaOMaiorCatalogoAteOPedido() {
		// CP707: 4 creditos ate 2022, 2 a partir de 2023
		$pontos = array('2015' => 4, '2023' => 2);
		$this->assertSame(4, Disciplina::Creditos_Do_Catalogo($pontos, 2015, 9));
		$this->assertSame(4, Disciplina::Creditos_Do_Catalogo($pontos, 2022, 9));
		$this->assertSame(2, Disciplina::Creditos_Do_Catalogo($pontos, 2023, 9));
		$this->assertSame(2, Disciplina::Creditos_Do_Catalogo($pontos, '2030', 9));
	}

	public function testCreditosDoCatalogoAnteriorADisciplinaUsaOPrimeiro() {
		// Aluno de 2010 numa disciplina criada em 2015
		$this->assertSame(4, Disciplina::Creditos_Do_Catalogo(array(2023 => 2, 2015 => 4), 2010, 9));
	}

	public function testPontosDeMudanca() {
		$this->assertSame(
			array(2015 => 4, 2023 => 2),
			Disciplina::Pontos_De_Mudanca(array(2016 => 4, 2015 => 4, 2023 => 2, 2024 => 2, 2028 => 2))
		);
		// Volta ao valor antigo: vira um ponto novo
		$this->assertSame(array(2015 => 4, 2018 => 2, 2020 => 4), Disciplina::Pontos_De_Mudanca(array(2015 => 4, 2018 => 2, 2020 => 4)));
	}

	public function testPontosDeMudancaSemVariacaoENull() {
		$this->assertNull(Disciplina::Pontos_De_Mudanca(array(2015 => 4, 2016 => 4)));
		$this->assertNull(Disciplina::Pontos_De_Mudanca(array(2015 => 4, 2016 => null, 2017 => 4)));
		$this->assertNull(Disciplina::Pontos_De_Mudanca(array()));
	}

	public function testGetCreditosPorCatalogo() {
		$D = new Disciplina();
		$D->setCreditos(2);
		$D->setCreditos_Catalogos(array('2015' => 4, '2023' => 2));
		$this->assertSame(2, $D->getCreditos());
		$this->assertSame(4, $D->getCreditos(false, false, 2020));
		$this->assertSame(2, $D->getCreditos(false, false, '2024'));
		// Catalogo vazio (usuario sem catalogo): vale o da disciplina
		$this->assertSame(2, $D->getCreditos(false, false, ''));
	}

	public function testGetCreditosPorCatalogoSemPontos() {
		$D = new Disciplina();
		$D->setCreditos(6);
		$this->assertSame(6, $D->getCreditos(false, false, 2020));
		$Vazia = new Disciplina();
		$this->assertSame(Disciplina::CREDITOS_VAZIO, $Vazia->getCreditos(false, true, 2020));
	}

	public function testListaNiveisAbrangeOsNiveisDoCurso() {
		$this->assertSame(Disciplina::$NIVEIS_GRAD, Disciplina::Lista_Niveis(Disciplina::NIVEL_GRAD));
		// 'P' sozinho deixava de fora as disciplinas do mestrado profissional
		$this->assertSame(Disciplina::$NIVEIS_POS, Disciplina::Lista_Niveis(Disciplina::NIVEL_POS));
		$this->assertSame(array('T'), Disciplina::Lista_Niveis('T'));
		$this->assertSame(array('G', 'P'), Disciplina::Lista_Niveis(array('G', 'P')));
	}
}
