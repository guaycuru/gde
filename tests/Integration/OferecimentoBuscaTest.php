<?php

namespace GDE\Tests\Integration;

use GDE\Aluno;
use GDE\Base;
use GDE\Disciplina;
use GDE\Oferecimento;
use GDE\Periodo;
use GDE\Professor;

/**
 * Busca de Oferecimentos e as contagens de alunos.
 *
 * A chave natural de um oferecimento e disciplina + turma + periodo.
 */
class OferecimentoBuscaTest extends IntegrationTestCase {

	/** @var Disciplina */
	private $MC102;
	/** @var Disciplina */
	private $MA111;
	/** @var Periodo */
	private $Primeiro;
	/** @var Periodo */
	private $Segundo;

	private function disciplina($sigla) {
		$D = new Disciplina();
		$D->setSigla($sigla);
		$D->setNivel('G');
		$D->setNome('Disciplina '.$sigla);
		$D->setCreditos(4);
		$D->Save(false);
		return $D;
	}

	private function oferecimento(Disciplina $D, Periodo $P, $turma) {
		$O = new Oferecimento();
		$O->setDisciplina($D);
		$O->setPeriodo($P);
		$O->setTurma($turma);
		$O->Save(false);
		return $O;
	}

	private function seed() {
		$this->Primeiro = Periodo::Novo(2095, 1);
		$this->Primeiro->Save(false);
		$this->Segundo = Periodo::Novo(2095, 2);
		$this->Segundo->Save(false);

		$this->MC102 = $this->disciplina('MC102');
		$this->MA111 = $this->disciplina('MA111');

		$this->oferecimento($this->MC102, $this->Primeiro, 'A');
		$this->oferecimento($this->MC102, $this->Primeiro, 'B');
		$this->oferecimento($this->MC102, $this->Segundo, 'A');
		$this->oferecimento($this->MA111, $this->Primeiro, 'A');

		Base::_EM_Flush();
	}

	// -- Por_Unique ----------------------------------------------------------

	public function testPorUniqueEncontraPelaChaveNatural() {
		$this->seed();

		$O = Oferecimento::Por_Unique($this->MC102, 'A', $this->Primeiro);
		$this->assertNotNull($O);
		$this->assertSame('MC102', $O->getDisciplina()->getSigla(false));
		$this->assertSame('A', $O->getTurma(false));
		$this->assertSame($this->Primeiro->getID(), $O->getPeriodo()->getID());
	}

	/** A mesma turma em outro periodo e outro oferecimento */
	public function testPorUniqueDistinguePeloPeriodo() {
		$this->seed();

		$Um = Oferecimento::Por_Unique($this->MC102, 'A', $this->Primeiro);
		$Dois = Oferecimento::Por_Unique($this->MC102, 'A', $this->Segundo);

		$this->assertNotSame($Um->getID(), $Dois->getID());
	}

	public function testPorUniqueDeTurmaInexistenteDevolveNull() {
		$this->seed();

		$this->assertNull(Oferecimento::Por_Unique($this->MC102, 'Z', $this->Primeiro));
		$this->assertNull(Oferecimento::Por_Unique($this->MA111, 'B', $this->Primeiro));
	}

	// -- Por_Disciplina_Periodo ---------------------------------------------

	public function testPorDisciplinaPeriodoTrazTodasAsTurmas() {
		$this->seed();

		$Turmas = Oferecimento::Por_Disciplina_Periodo($this->MC102, $this->Primeiro);
		$this->assertCount(2, $Turmas);

		$siglas = array();
		foreach($Turmas as $O)
			$siglas[] = $O->getTurma(false);
		sort($siglas);
		$this->assertSame(array('A', 'B'), $siglas);
	}

	public function testPorDisciplinaPeriodoSemOferecimentoDevolveVazio() {
		$this->seed();

		$this->assertCount(0, Oferecimento::Por_Disciplina_Periodo($this->MA111, $this->Segundo));
	}

	// -- contagens -----------------------------------------------------------

	private function aluno($ra) {
		$A = new Aluno();
		$A->setRA($ra);
		$A->setNome('Aluno '.$ra);
		$A->setNivel('G');
		return $A;
	}

	public function testDesistenciasContaOsAlunosQueTrancaram() {
		$this->seed();
		$O = Oferecimento::Por_Unique($this->MC102, 'A', $this->Primeiro);

		$this->assertSame(0, (int)$O->Desistencias());

		foreach(array(1001, 1002) as $ra) {
			$A = $this->aluno($ra);
			$A->addTrancados($O);
			$A->Save(false);
		}
		Base::_EM_Flush();

		$this->assertSame(2, (int)$O->Desistencias());
	}

	/** Quem cursou nao conta como desistencia */
	public function testDesistenciasIgnoraQuemCursou() {
		$this->seed();
		$O = Oferecimento::Por_Unique($this->MC102, 'A', $this->Primeiro);

		$A = $this->aluno(2001);
		$A->addOferecimentos($O);
		$A->Save(false);
		Base::_EM_Flush();

		$this->assertSame(0, (int)$O->Desistencias());
	}

	public function testAtualizaNumeroMatriculadosCopiaAContagemDaColecao() {
		$this->seed();
		$O = Oferecimento::Por_Unique($this->MC102, 'A', $this->Primeiro);

		$this->assertSame(0, $O->getMatriculados(false));

		foreach(array(3001, 3002, 3003) as $ra) {
			$A = $this->aluno($ra);
			$A->addOferecimentos($O);
			$A->Save(false);
		}
		Base::_EM_Flush();

		$O->Atualiza_Numero_Matriculados();
		$this->assertSame(3, $O->getMatriculados(false));
	}

	// -- busca por nome e por professor --------------------------------------

	private function professor($nome, Oferecimento ...$Oferecimentos) {
		$P = new Professor();
		$P->setNome($nome);
		$P->Save(false);
		foreach($Oferecimentos as $O)
			$O->addProfessores($P);
		Base::_EM_Flush();
		return $P;
	}

	private function turmas($Oferecimentos) {
		$turmas = array();
		foreach($Oferecimentos as $O)
			$turmas[] = $O->getDisciplina()->getSigla(false).$O->getTurma(false).$O->getPeriodo()->getID();
		return $turmas;
	}

	public function testBuscaPorNomeAceitaPalavrasSalteadas() {
		$this->seed();
		$this->MC102->setNome('Algoritmos e Programação de Computadores');
		Base::_EM_Flush();

		$total = 0;
		$this->assertCount(1, Disciplina::Consultar(array('nome' => 'algoritmos computadores'), null, $total));
		$this->assertEquals(1, $total);
		$this->assertCount(2, Oferecimento::Consultar(array('nome' => 'algoritmos computadores', 'periodo' => $this->Primeiro->getID()), null, $total));
		$this->assertEquals(2, $total);
	}

	/** Uma turma com dois professores que casam com a busca saia duas vezes e furava a paginacao */
	public function testConsultarSimplesNaoRepeteATurmaDeDoisProfessores() {
		$this->seed();
		$A = Oferecimento::Por_Unique($this->MC102, 'A', $this->Primeiro);
		$B = Oferecimento::Por_Unique($this->MC102, 'B', $this->Primeiro);
		$this->professor('Zeca Pereira', $A);
		$this->professor('Ana Pereira', $A);
		$this->professor('Beto Pereira', $B);

		$total = 0;
		$Lista = Oferecimento::Consultar_Simples('pereira', 'P.nome ASC', $total);
		$this->assertEquals(2, $total);
		$this->assertSame(array('MC102A20951', 'MC102B20951'), $this->turmas($Lista), 'vale o primeiro professor da turma');
		$this->assertSame(array('MC102B20951', 'MC102A20951'), $this->turmas(Oferecimento::Consultar_Simples('pereira', 'P.nome DESC', $total)));
		$this->assertSame(array('MC102B20951'), $this->turmas(Oferecimento::Consultar_Simples('pereira', 'P.nome ASC', $total, 1, 1)));
	}

	// -- turmas em lote e turmas que sairam da DAC ---------------------------

	public function testPorDisciplinasAgrupaPorDisciplina() {
		$this->seed();
		$mc = $this->MC102->getId();
		$ma = $this->MA111->getId();
		Base::_EM()->clear();

		$this->assertSame(array(), Oferecimento::Por_Disciplinas(array(), '20951'));
		$Turmas = Oferecimento::Por_Disciplinas(array($ma, $mc), '20951');
		$this->assertSame(array('MC102A20951', 'MC102B20951'), $this->turmas($Turmas[$mc]));
		$this->assertSame(array('MA111A20951'), $this->turmas($Turmas[$ma]));
	}

	public function testFecharAusentesFechaSoAsQueSumiramDoPeriodo() {
		$this->seed();
		$A = Oferecimento::Por_Unique($this->MC102, 'A', $this->Primeiro)->getID();
		$MA = Oferecimento::Por_Unique($this->MA111, 'A', $this->Primeiro)->getID();

		$this->assertSame(0, Oferecimento::Fechar_Ausentes('20960', array()));
		$this->assertFalse(Oferecimento::Fechar_Ausentes('20951', array()), 'a DAC veio vazia');
		$this->assertSame(1, Oferecimento::Fechar_Ausentes('20951', array($A, $MA)));
		$fechadas = Base::_EM()->getConnection()->fetchAllNumeric('SELECT turma, id_periodo FROM gde_oferecimentos WHERE fechado = TRUE');
		$this->assertEquals(array(array('B', '20951')), $fechadas);
	}

	public function testFecharAusentesNaoFechaSeFaltamMuitas() {
		$this->seed();
		for($i = 0; $i < 10; $i++)
			$this->oferecimento($this->MA111, $this->Segundo, 'X'.$i);
		Base::_EM_Flush();
		$vista = Oferecimento::Por_Unique($this->MC102, 'A', $this->Segundo)->getID();
		$this->assertFalse(Oferecimento::Fechar_Ausentes('20952', array($vista)));
		$this->assertEquals(0, Base::_EM()->getConnection()->fetchOne('SELECT COUNT(*) FROM gde_oferecimentos WHERE fechado = TRUE'));
	}
}
