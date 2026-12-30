<?php

namespace GDE\Tests\Unit;

use GDE\Aluno;
use GDE\Arvore;
use GDE\Campus;
use GDE\Curriculo;
use GDE\Curso;
use GDE\Dimensao;
use GDE\Disciplina;
use GDE\Instituto;
use GDE\Oferecimento;
use GDE\OferecimentoReserva;
use GDE\Sala;
use GDE\Usuario;
use PHPUnit\Framework\TestCase;

class ArvoreCampusFake extends Arvore {
	public function __construct(array $disciplinas, array $curriculos = array()) {
		$R = new \ReflectionClass(Arvore::class);
		$R->getProperty('Disciplinas')->setValue($this, $disciplinas);
		$R->getProperty('Curriculos')->setValue($this, $curriculos);
	}
}

class CampusTest extends TestCase {

	private function curso($numero, $nivel = 'G', $nome = '') {
		$C = new Curso();
		$C->setNumero($numero);
		$C->setNivel($nivel);
		if($nome !== '')
			$C->setNome($nome);
		return $C;
	}

	private function instituto($sigla, $nome = '', $tecnologia = false, $id_unidade = null) {
		$I = new Instituto();
		$I->setSigla($sigla);
		if($nome !== '')
			$I->setNome($nome);
		$I->setTecnologia($tecnologia);
		if($id_unidade !== null)
			$I->setId_Unidade($id_unidade);
		return $I;
	}

	private function disciplina($sigla, ?Instituto $Inst = null) {
		$D = new Disciplina();
		$D->setSigla($sigla);
		$D->setNivel('G');
		if($Inst !== null)
			$D->setInstituto($Inst);
		return $D;
	}

	private function oferecimento(Disciplina $D, array $salas = array(), array $cursos_reserva = array()) {
		$O = new Oferecimento();
		$O->setDisciplina($D);
		$O->setTurma('A');

		$dims = array();
		$hora = 8;
		foreach($salas as $Sala) {
			$Dim = new Dimensao();
			$Dim->setDia(2);
			$Dim->setHorario($hora++);
			$Dim->setSala($Sala);
			$dims[] = $Dim;
		}
		$O->setDimensoes($dims);

		$reservas = array();
		foreach($cursos_reserva as $Curso) {
			$R = new OferecimentoReserva();
			$R->setCurso($Curso);
			$reservas[] = $R;
		}
		$O->setReservas($reservas);
		return $O;
	}

	// -- Cursos --------------------------------------------------------------

	public function testCursosDeCampinas() {
		$this->assertSame(Campus::CAMPINAS, Campus::Do_Curso($this->curso(34, 'G', 'Engenharia de Computacao')));
		$this->assertSame(Campus::CAMPINAS, Campus::Do_Curso($this->curso(42, 'G', 'Ciencia da Computacao')));
		$this->assertSame(Campus::CAMPINAS, Campus::Do_Curso($this->curso(15, 'G', 'Medicina')));
		$this->assertSame(Campus::CAMPINAS, Campus::Do_Curso($this->curso(51, 'G', 'Cursao')));
		$this->assertSame(Campus::CAMPINAS, Campus::Do_Curso($this->curso(108, 'G', 'Engenharia Fisica')));
		$this->assertSame(Campus::CAMPINAS, Campus::Do_Curso($this->curso(200, 'G', 'ProFIS')));
		$this->assertSame(Campus::CAMPINAS, Campus::Do_Curso($this->curso(201, 'G', 'Licenciatura em Teatro')));
	}

	public function testCursosDeLimeiraFTFcaETecnologia() {
		// FT graduacao
		foreach(array(88, 89, 94, 111) as $num)
			$this->assertSame(Campus::LIMEIRA, Campus::Do_Curso($this->curso($num, 'G')), 'Curso FT '.$num);

		// FCA graduacao (incluindo 113 IA/Dados e 114 RI)
		foreach(array(100, 101, 102, 103, 104, 105, 106, 107, 109, 110, 113, 114) as $num)
			$this->assertSame(Campus::LIMEIRA, Campus::Do_Curso($this->curso($num, 'G')), 'Curso FCA '.$num);

		// Todos os cursos superiores de tecnologia (nivel T) sao de Limeira
		foreach(array(31, 36, 37, 60, 74, 83, 87) as $num)
			$this->assertSame(Campus::LIMEIRA, Campus::Do_Curso($this->curso($num, 'T')), 'Curso T '.$num);
	}

	public function testCursoDePiracicaba() {
		$this->assertSame(Campus::PIRACICABA, Campus::Do_Curso($this->curso(14, 'G', 'Odontologia')));
	}

	public function testCursosEspeciaisOuPosRetornamNull() {
		$this->assertNull(Campus::Do_Curso(null));
		$this->assertNull(Campus::Do_Curso($this->curso(0, 'G', 'Egressado')));
		$this->assertNull(Campus::Do_Curso($this->curso(99, 'G', 'Outra IES')));
		$this->assertNull(Campus::Do_Curso($this->curso(14, 'M', 'Mestrado')));
		$this->assertNull(Campus::Do_Curso($this->curso(94, 'D', 'Doutorado')));
	}

	// -- Usuario -------------------------------------------------------------

	public function testCampusDoUsuarioViaCursoOuAluno() {
		$U1 = new Usuario();
		$U1->setCurso($this->curso(94, 'G'));
		$this->assertSame(Campus::LIMEIRA, Campus::Do_Usuario($U1));

		$Aluno = new Aluno();
		$Aluno->setCurso($this->curso(14, 'G'));
		$U2 = new Usuario();
		$U2->setAluno($Aluno);
		$this->assertSame(Campus::PIRACICABA, Campus::Do_Usuario($U2));
	}

	public function testCampusDoUsuarioComCursoNovoUsaCurriculoComoFallback() {
		$U = new Usuario();
		$U->setCurso($this->curso(199, 'G', 'Curso Novo Sem Campus No Nome'));

		$Arvore = new ArvoreCampusFake(array(
			1 => array(
				$this->disciplina('SI100', $this->instituto('FT')),
				$this->disciplina('NC103', $this->instituto('FCA')),
			),
		));

		$this->assertSame(Campus::LIMEIRA, Campus::Do_Usuario($U, $Arvore));
	}

	public function testCampusDoUsuarioUsaCurriculoCompletoMesmoAposEliminarObrigatorias() {
		$U = new Usuario();
		$U->setCurso($this->curso(199, 'G', 'Curso Novo Sem Campus No Nome'));

		// Curriculo completo tem 2 de Limeira e 1 de Campinas; pendentes tem apenas a de Campinas
		$c1 = new Curriculo();
		$c1->setSigla('SI100');
		$c1->setDisciplina($this->disciplina('SI100', $this->instituto('FT')));
		$c2 = new Curriculo();
		$c2->setSigla('NC103');
		$c2->setDisciplina($this->disciplina('NC103', $this->instituto('FCA')));
		$c3 = new Curriculo();
		$c3->setSigla('MC102');
		$c3->setDisciplina($this->disciplina('MC102', $this->instituto('IC')));

		$Arvore = new ArvoreCampusFake(
			array(1 => array($c3->getDisciplina(false))),
			array($c1, $c2, $c3)
		);

		$this->assertSame(Campus::LIMEIRA, Campus::Do_Usuario($U, $Arvore));
	}

	public function testCampusDoUsuarioRetornaNullEmEmpateOuCursoNaoMapeadoSemCurriculo() {
		$U = new Usuario();
		$U->setCurso($this->curso(199, 'G', 'Curso Novo Sem Campus No Nome'));

		// Sem curriculo -> retorna null (nao assume Campinas)
		$this->assertNull(Campus::Do_Usuario($U));

		// Empate 1 Limeira x 1 Campinas -> retorna null
		$cLim = new Curriculo();
		$cLim->setSigla('SI100');
		$cLim->setDisciplina($this->disciplina('SI100', $this->instituto('FT')));
		$cCps = new Curriculo();
		$cCps->setSigla('MC102');
		$cCps->setDisciplina($this->disciplina('MC102', $this->instituto('IC')));
		$ArvoreEmpate = new ArvoreCampusFake(array(), array($cLim, $cCps));

		$this->assertNull(Campus::Do_Usuario($U, $ArvoreEmpate));
	}

	// -- Institutos e Prefixos -----------------------------------------------

	public function testCampusDeInstitutos() {
		$this->assertSame(Campus::CAMPINAS, Campus::Do_Instituto($this->instituto('IC')));
		$this->assertSame(Campus::CAMPINAS, Campus::Do_Instituto($this->instituto('IFCH')));
		$this->assertSame(Campus::CAMPINAS, Campus::Do_Instituto($this->instituto('CEL')));
		$this->assertSame(Campus::LIMEIRA, Campus::Do_Instituto($this->instituto('FCA')));
		$this->assertSame(Campus::LIMEIRA, Campus::Do_Instituto($this->instituto('FT', '', true)));
		$this->assertSame(Campus::LIMEIRA, Campus::Do_Instituto($this->instituto('CESET', '', true, 33)));
		$this->assertSame(Campus::PIRACICABA, Campus::Do_Instituto($this->instituto('FOP', '', false, 35)));
		// REIT e multi-campus -> null
		$this->assertNull(Campus::Do_Instituto($this->instituto('REIT', 'Reitoria')));
	}

	public function testCampusDePrefixosDeDisciplina() {
		$this->assertSame(Campus::CAMPINAS, Campus::Do_Prefixo_Disciplina('MC102'));
		$this->assertSame(Campus::CAMPINAS, Campus::Do_Prefixo_Disciplina('F 429'));
		$this->assertSame(Campus::CAMPINAS, Campus::Do_Prefixo_Disciplina('HZ141'));
		$this->assertSame(Campus::LIMEIRA, Campus::Do_Prefixo_Disciplina('SI100'));
		$this->assertSame(Campus::LIMEIRA, Campus::Do_Prefixo_Disciplina('ST266'));
		$this->assertSame(Campus::LIMEIRA, Campus::Do_Prefixo_Disciplina('EB101'));
		$this->assertSame(Campus::LIMEIRA, Campus::Do_Prefixo_Disciplina('NC103'));
		$this->assertSame(Campus::LIMEIRA, Campus::Do_Prefixo_Disciplina('GL200'));
		$this->assertSame(Campus::LIMEIRA, Campus::Do_Prefixo_Disciplina('LE100'));
		$this->assertSame(Campus::PIRACICABA, Campus::Do_Prefixo_Disciplina('DC101'));
		$this->assertSame(Campus::PIRACICABA, Campus::Do_Prefixo_Disciplina('DB201'));
		$this->assertSame(Campus::PIRACICABA, Campus::Do_Prefixo_Disciplina('DO010'));
		// Genericos/multi-campus ficam indeterminados
		$this->assertNull(Campus::Do_Prefixo_Disciplina('AA200'));
		$this->assertNull(Campus::Do_Prefixo_Disciplina('AM042'));
	}

	// -- Salas e Oferecimentos (precedencia e isolamento entre campi) --------

	public function testSalaUsaMetadadosENaoConfundeSiglaSIouLEComLimeira() {
		$SalaIC = new Sala();
		$SalaIC->setNome('SI03');
		// Sem id_unidade/id_predio/descricao, nao deve assumir Limeira pela sigla SI
		$this->assertNull(Campus::Da_Sala($SalaIC));

		$SalaCB = new Sala();
		$SalaCB->setNome('CB01');
		$SalaCB->setId_Predio(20);
		$this->assertSame(Campus::CAMPINAS, Campus::Da_Sala($SalaCB));

		$SalaLimeira = new Sala();
		$SalaLimeira->setNome('LP01');
		$SalaLimeira->setId_Unidade(33);
		$this->assertSame(Campus::LIMEIRA, Campus::Da_Sala($SalaLimeira));

		$SalaFop = new Sala();
		$SalaFop->setNome('FO01');
		$SalaFop->setId_Unidade(35);
		$this->assertSame(Campus::PIRACICABA, Campus::Da_Sala($SalaFop));
	}

	public function testTurmaDaCelReservadaParaLimeiraResolveComoLimeira() {
		$LA = $this->disciplina('LA001', $this->instituto('CEL'));
		$TurmaLimeira = $this->oferecimento($LA, array(), array($this->curso(102, 'G'), $this->curso(94, 'G')));
		$TurmaCampinas = $this->oferecimento($LA, array(), array($this->curso(34, 'G')));

		$this->assertSame(Campus::LIMEIRA, Campus::Do_Oferecimento($TurmaLimeira));
		$this->assertTrue(Campus::Oferecimento_Do_Campus($TurmaLimeira, Campus::LIMEIRA));
		$this->assertFalse(Campus::Oferecimento_Do_Campus($TurmaLimeira, Campus::CAMPINAS));
		$this->assertFalse(Campus::Oferecimento_Do_Campus($TurmaLimeira, Campus::PIRACICABA));

		$this->assertSame(Campus::CAMPINAS, Campus::Do_Oferecimento($TurmaCampinas));
		$this->assertTrue(Campus::Oferecimento_Do_Campus($TurmaCampinas, Campus::CAMPINAS));
		$this->assertFalse(Campus::Oferecimento_Do_Campus($TurmaCampinas, Campus::LIMEIRA));
	}

	public function testTurmaComReservasMultiCampusAceitaApenasOsCampiReservados() {
		$AM = $this->disciplina('AM050', $this->instituto('REIT'));
		$Turma = $this->oferecimento($AM, array(), array($this->curso(34, 'G'), $this->curso(94, 'G')));

		$this->assertNull(Campus::Do_Oferecimento($Turma));
		$this->assertTrue(Campus::Oferecimento_Do_Campus($Turma, Campus::CAMPINAS));
		$this->assertTrue(Campus::Oferecimento_Do_Campus($Turma, Campus::LIMEIRA));
		$this->assertFalse(Campus::Oferecimento_Do_Campus($Turma, Campus::PIRACICABA));
	}

	public function testTurmaIndeterminadaFalhaFechadaPorPadrao() {
		$AA = $this->disciplina('AA999', $this->instituto('REIT'));
		$Turma = $this->oferecimento($AA);

		$this->assertNull(Campus::Do_Oferecimento($Turma));
		$this->assertFalse(Campus::Oferecimento_Do_Campus($Turma, Campus::CAMPINAS, false));
		$this->assertFalse(Campus::Oferecimento_Do_Campus($Turma, Campus::LIMEIRA, false));
		$this->assertFalse(Campus::Oferecimento_Do_Campus($Turma, Campus::PIRACICABA, false));
		// Quando explicitamente permitido (ex.: eletiva fechada do curriculo)
		$this->assertTrue(Campus::Oferecimento_Do_Campus($Turma, Campus::LIMEIRA, true));
	}

	public function testTurmaDeOutroCampusRejeitadaMesmoComPermitirIndeterminado() {
		$HZ = $this->disciplina('HZ141', $this->instituto('IFCH'));
		$TurmaCampinas = $this->oferecimento($HZ);

		$this->assertFalse(Campus::Oferecimento_Do_Campus($TurmaCampinas, Campus::LIMEIRA, true));
		$this->assertFalse(Campus::Oferecimento_Do_Campus($TurmaCampinas, Campus::PIRACICABA, true));
	}

	public function testTurmaComSalasEmCampiConflitantesEhRejeitadaSemFallback() {
		$FT = $this->disciplina('SI405', $this->instituto('FT', '', true, 33));
		$SalaLim = new Sala();
		$SalaLim->setNome('LP01');
		$SalaLim->setId_Unidade(33);
		$SalaPir = new Sala();
		$SalaPir->setNome('FO01');
		$SalaPir->setId_Unidade(35);

		$TurmaConflito = $this->oferecimento($FT, array($SalaLim, $SalaPir), array($this->curso(94, 'G')));

		$this->assertNull(Campus::Do_Oferecimento($TurmaConflito));
		$this->assertFalse(Campus::Oferecimento_Do_Campus($TurmaConflito, Campus::LIMEIRA, false));
		$this->assertFalse(Campus::Oferecimento_Do_Campus($TurmaConflito, Campus::LIMEIRA, true));
		$this->assertFalse(Campus::Oferecimento_Do_Campus($TurmaConflito, Campus::PIRACICABA, false));
		$this->assertFalse(Campus::Oferecimento_Do_Campus($TurmaConflito, Campus::CAMPINAS, false));
	}
}
