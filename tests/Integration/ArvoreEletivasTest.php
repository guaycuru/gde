<?php

namespace GDE\Tests\Integration;

use GDE\Arvore;
use GDE\Base;
use GDE\Curriculo;
use GDE\CurriculoEletiva;
use GDE\Curso;
use GDE\Modalidade;
use GDE\Usuario;

/**
 * Curriculos pequenos, montados a mao, para os casos de eletivas que a amostra
 * nao cobre. Usa as disciplinas da amostra e um catalogo que ela nao tem.
 */
class ArvoreEletivasTest extends AmostraTestCase {

	const CATALOGO_TESTE = 3000;

	private function sql($sql, array $param = array()) {
		return Base::_EM()->getConnection()->executeStatement($sql, $param);
	}

	private function disciplina($sigla, $creditos) {
		$c = Base::_EM()->getConnection();
		$id = $c->fetchOne("SELECT id_disciplina FROM gde_disciplinas WHERE sigla = ? AND nivel = 'G'", array($sigla));
		if($id === false) {
			$D = new \GDE\Disciplina();
			$D->setSigla($sigla);
			$D->setNivel('G');
			$D->setNome('Disciplina '.$sigla);
			$D->Save(true);
			$id = $D->getID();
		}
		$this->sql('UPDATE gde_disciplinas SET creditos = ?, creditos_catalogos = NULL WHERE id_disciplina = ?', array($creditos, $id));
		return $id;
	}

	/**
	 * @param array $obrigatorias [semestre => [sigla => creditos]]
	 * @param array $blocos Lista de [creditos, [siglas]]
	 * @param array $eliminadas [sigla => [creditos, parcial]]
	 */
	private function arvore(array $obrigatorias, array $blocos, array $eliminadas) {
		$this->sql('DELETE FROM gde_usuarios_eliminadas WHERE id_usuario = ?', array(self::ID_USUARIO));
		$this->sql('DELETE FROM gde_r_alunos_oferecimentos WHERE ra = ?', array(self::RA));
		$this->sql('UPDATE gde_usuarios SET catalogo = ? WHERE id_usuario = ?', array(self::CATALOGO_TESTE, self::ID_USUARIO));
		foreach($obrigatorias as $semestre => $lista)
			foreach($lista as $sigla => $creditos) {
				$eletiva = (strpos($sigla, '.') !== false);
				$this->sql('INSERT INTO gde_curriculos (id_curso, id_modalidade, catalogo, sigla, semestre, creditos, id_disciplina) VALUES (?, ?, ?, ?, ?, ?, ?)',
					array(self::ID_CURSO, self::ID_MODALIDADE, self::CATALOGO_TESTE, $sigla, $semestre, $creditos, ($eletiva) ? null : $this->disciplina($sigla, $creditos)));
			}
		foreach($blocos as list($creditos, $siglas)) {
			$this->sql('INSERT INTO gde_curriculos_eletivas (id_curso, id_modalidade, catalogo, creditos) VALUES (?, ?, ?, ?)',
				array(self::ID_CURSO, self::ID_MODALIDADE, self::CATALOGO_TESTE, $creditos));
			$id = Base::_EM()->getConnection()->lastInsertId();
			foreach($siglas as $sigla)
				$this->sql('INSERT INTO gde_curriculos_eletivas_conjuntos (id_eletivas, sigla) VALUES (?, ?)', array($id, $sigla));
		}
		foreach($eliminadas as $sigla => list($creditos, $parcial))
			$this->sql('INSERT INTO gde_usuarios_eliminadas (id_usuario, id_disciplina, id_periodo, parcial, proficiencia) VALUES (?, ?, 20231, ?, 0)',
				array(self::ID_USUARIO, $this->disciplina($sigla, $creditos), ($parcial) ? 1 : 0));
		Base::_EM()->clear();
		return new Arvore(Usuario::Load(self::ID_USUARIO), false);
	}

	public function testDisciplinaReprovadaNaoCumpreEletiva() {
		$A = $this->arvore(
			array(1 => array('MC102' => 6), 2 => array('ELET.' => 4)),
			array(array(4, array())),
			array('MC102' => array(6, false), 'QG100' => array(4, true))
		);
		$this->assertEquals(10, $A->getCreditos_Totais());
		$this->assertEquals(6, $A->getCreditos_Feitos());
		$this->assertSame('0,6000', $A->getCP(4));
	}

	/** O bloco livre vem da DAC como '-----' e consumia as disciplinas do bloco MC--- */
	public function testBlocoLivreFicaParaOFimMesmoComoHifens() {
		$eliminadas = array('MC102' => array(6, false), 'MC823' => array(4, false), 'HZ291' => array(4, false), 'HZ292' => array(4, false));
		foreach(array(array('-----'), array()) as $livre) {
			$A = $this->arvore(array(1 => array('MC102' => 6), 2 => array('ELET.' => 12)), array(array(8, $livre), array(4, array('MC---'))), $eliminadas);
			$this->assertSame('1,0000', $A->getCP(4));
			$this->sql('DELETE EC FROM gde_curriculos_eletivas_conjuntos EC JOIN gde_curriculos_eletivas E ON E.id_eletivas = EC.id_eletivas WHERE E.catalogo = ?', array(self::CATALOGO_TESTE));
			$this->sql('DELETE FROM gde_curriculos_eletivas WHERE catalogo = ?', array(self::CATALOGO_TESTE));
			$this->sql('DELETE FROM gde_curriculos WHERE catalogo = ?', array(self::CATALOGO_TESTE));
		}
	}

	public function testBlocoMaisEspecificoVemPrimeiro() {
		$A = $this->arvore(
			array(1 => array('MC102' => 6), 2 => array('ELET.' => 8)),
			array(array(4, array('M----')), array(4, array('MC---'))),
			array('MC102' => array(6, false), 'MC823' => array(4, false), 'MA327' => array(4, false))
		);
		$this->assertSame('1,0000', $A->getCP(4));
	}

	public function testCursaoNaoTemEletivas() {
		$this->assertSame(array(), CurriculoEletiva::Consultar(array('curso' => 51, 'catalogo' => self::CATALOGO)));
	}

	public function testRemoverAusentesApagaSoDaqueleCurriculo() {
		$this->arvore(array(1 => array('MC102' => 6), 2 => array('MA111' => 6), 3 => array('MA141' => 4)), array(), array());
		$Curso = Curso::Load(self::ID_CURSO);
		$Modalidade = Modalidade::Load(self::ID_MODALIDADE);
		$linhas = function($catalogo) {
			return Base::_EM()->getConnection()->fetchFirstColumn('SELECT sigla FROM gde_curriculos WHERE catalogo = ? ORDER BY semestre, sigla', array($catalogo));
		};
		$amostra = $linhas(self::CATALOGO);
		$vista = Base::_EM()->getConnection()->fetchOne("SELECT id_curriculo FROM gde_curriculos WHERE catalogo = ? AND sigla = 'MA111'", array(self::CATALOGO_TESTE));

		$this->assertSame(0, Curriculo::Remover_Ausentes($Curso, null, self::CATALOGO_TESTE, array($vista)), 'sem modalidade e outro curriculo');
		$this->assertSame(0, Curriculo::Remover_Ausentes(new Curso(), null, self::CATALOGO_TESTE, array()), 'curso novo');
		$this->assertSame(2, Curriculo::Remover_Ausentes($Curso, $Modalidade, self::CATALOGO_TESTE, array($vista)));
		$this->assertSame(array('MA111'), $linhas(self::CATALOGO_TESTE));
		$this->assertSame($amostra, $linhas(self::CATALOGO));
	}

	/** Chamar as cargas em lote antes nao pode mudar nenhuma resposta */
	public function testPreRequisitosEmLoteSaoOsMesmos() {
		$respostas = function($em_lote) {
			Base::_EM()->clear();
			$Usuario = Usuario::Load(self::ID_USUARIO);
			$Disciplinas = array_filter(array_map(function($C) { return $C->getDisciplina(false); },
				Curriculo::Consultar(array('curso' => 34, 'catalogo' => self::CATALOGO))) ?: array());
			if(count($Disciplinas) == 0)
				$Disciplinas = \GDE\Disciplina::FindBy(array('nivel' => 'G'), array('sigla' => 'ASC'), 150);
			if($em_lote)
				\GDE\Disciplina::Carregar_Pre_Requisitos($Disciplinas, $Usuario->getCatalogo(false));
			$pode = array();
			foreach($Disciplinas as $D) {
				$obs = null;
				$pode[$D->getSigla(false)] = array($Usuario->Pode_Cursar($D, $obs), $obs, $D->getPre_Requisitos($Usuario, true));
			}
			return $pode;
		};
		$um_por_um = $respostas(false);
		$this->assertGreaterThan(20, count($um_por_um));
		$this->assertSame($um_por_um, $respostas(true));
	}
}
