<?php

namespace GDE\Tests\Integration;

use GDE\Aluno;
use GDE\AvaliacaoPergunta;
use GDE\AvaliacaoRanking;
use GDE\Base;
use GDE\Campus;
use GDE\Curriculo;
use GDE\CurriculoEletiva;
use GDE\CurriculoEletivaConjunto;
use GDE\Curso;
use GDE\Dimensao;
use GDE\Disciplina;
use GDE\Equivalencia;
use GDE\EquivalenciaEquivalente;
use GDE\Instituto;
use GDE\Oferecimento;
use GDE\OferecimentoReserva;
use GDE\Periodo;
use GDE\Planejado;
use GDE\PlanejadoExtra;
use GDE\PreConjunto;
use GDE\PreLista;
use GDE\Professor;
use GDE\Sala;
use GDE\SugestorEletivas;
use GDE\Usuario;
use GDE\UsuarioEliminada;

/**
 * Testes de integracao do SugestorEletivas cobrindo:
 *  - isolamento estrito entre os 3 campi da Unicamp (Campinas, Limeira, Piracicaba);
 *  - encaixe de horario (aulas planejadas, quinzenais e compromissos extras);
 *  - classificacao de eletivas do curriculo (fechadas, semi-livres e livres);
 *  - pre-requisitos, AA200, disciplinas obrigatorias e reservas de vaga;
 *  - filtros de turno, instituto, creditos, busca e janela dia/hora.
 */
class SugestorEletivasTest extends IntegrationTestCase {

	/** @var Periodo */
	private $Anterior;
	/** @var Periodo */
	private $Atual;
	/** @var array<string, Instituto> */
	private $Institutos = array();
	/** @var array<string, Curso> */
	private $Cursos = array();
	/** @var array<string, Sala> */
	private $Salas = array();
	/** @var array<string, Dimensao> */
	private $Dimensoes = array();

	private function instituto($sigla, $nome, $tecnologia = false, $id_unidade = null) {
		$I = new Instituto();
		$I->setSigla($sigla);
		$I->setNome($nome);
		$I->setTecnologia($tecnologia);
		if($id_unidade !== null)
			$I->setId_Unidade($id_unidade);
		$I->Save(false);
		return $this->Institutos[$sigla] = $I;
	}

	private function curso($numero, $nivel, $nome) {
		$C = new Curso();
		$C->setNumero($numero);
		$C->setNivel($nivel);
		$C->setNome($nome);
		$C->Save(false);
		return $this->Cursos[$numero.'_'.$nivel] = $C;
	}

	private function sala($nome, $id_unidade = null) {
		if(isset($this->Salas[$nome]))
			return $this->Salas[$nome];
		$S = new Sala();
		$S->setNome($nome);
		if($id_unidade !== null)
			$S->setId_Unidade($id_unidade);
		$S->Save(false);
		return $this->Salas[$nome] = $S;
	}

	private function dimensao($sala_nome, $dia, $horario, $id_unidade = null) {
		$chave = $sala_nome.'_'.$dia.'_'.$horario;
		if(isset($this->Dimensoes[$chave]))
			return $this->Dimensoes[$chave];
		$Dim = new Dimensao();
		$Dim->setSala($this->sala($sala_nome, $id_unidade));
		$Dim->setDia($dia);
		$Dim->setHorario($horario);
		$Dim->Save(false);
		return $this->Dimensoes[$chave] = $Dim;
	}

	private function disciplina($sigla, $nome, $creditos, ?Instituto $Inst = null, $quinzenal = false) {
		$D = new Disciplina();
		$D->setSigla($sigla);
		$D->setNivel('G');
		$D->setNome($nome);
		$D->setCreditos($creditos);
		$D->setQuinzenal($quinzenal);
		if($Inst !== null)
			$D->setInstituto($Inst);
		$D->Save(false);
		return $D;
	}

	private function oferecimento(Disciplina $D, $turma, array $dims, array $cursos_reserva = array(), $fechado = false, $vagas = 40, ?Periodo $Periodo = null, array $professores = array()) {
		$O = new Oferecimento();
		$O->setDisciplina($D);
		$O->setPeriodo($Periodo !== null ? $Periodo : $this->Atual);
		$O->setTurma($turma);
		$O->setVagas($vagas);
		$O->setFechado($fechado);
		foreach($dims as $Dim)
			$O->addDimensoes($Dim);
		foreach($professores as $Prof)
			$O->addProfessores($Prof);
		foreach($cursos_reserva as $Curso) {
			$R = new OferecimentoReserva();
			$R->setOferecimento($O);
			$R->setCurso($Curso);
			$O->addReservas($R);
		}
		$O->Save(false);
		return $O;
	}

	private function professor($nome, $matricula) {
		$P = new Professor();
		$P->setNome($nome);
		$P->setMatricula($matricula);
		$P->Save(false);
		return $P;
	}

	private function alunoComPlanejado($login, $ra, Curso $Curso, $catalogo = 2022, ?Periodo $Periodo = null) {
		if(!Base::_EM()->contains($Curso))
			$Curso = Curso::Load($Curso->getId());
		$A = new Aluno();
		$A->setRA($ra);
		$A->setNome('Aluno '.$login);
		$A->setCurso($Curso);
		$A->setCatalogo($catalogo);
		$A->Save(false);

		$U = new Usuario();
		$U->setLogin($login);
		$U->setNome('Usuario '.$login);
		$U->setCurso($Curso);
		$U->setAluno($A);
		$U->setCatalogo($catalogo);
		$U->setIngresso($catalogo);
		$U->Save(false);
		Base::_EM_Flush();

		$Per = ($Periodo !== null) ? $Periodo : $this->Atual;
		if(!Base::_EM()->contains($Per))
			$Per = Periodo::Load($Per->getId());
		$P = Planejado::Criar_Opcao($U, $Per->getPeriodo(), 0);
		$P->setSimulado(false);
		$P->Save(true);

		return array($U, $P);
	}

	private function seedBase() {
		$this->Anterior = Periodo::Novo(2096, 1);
		$this->Anterior->Save(false);
		$this->Atual = Periodo::Novo(2096, 2);
		$this->Atual->Save(false);

		// Institutos dos 3 campi + multi-campus
		$this->instituto('IC', 'Instituto de Computacao', false, 3);
		$this->instituto('IFCH', 'Instituto de Filosofia e Ciencias Humanas', false, 6);
		$this->instituto('CEL', 'Centro de Ensino de Linguas', false, 24);
		$this->instituto('FT', 'Faculdade de Tecnologia', true, 33);
		$this->instituto('FCA', 'Faculdade de Ciencias Aplicadas - Limeira', false, null);
		$this->instituto('FOP', 'Faculdade de Odontologia de Piracicaba', false, 35);
		$this->instituto('REIT', 'Reitoria', false, null);

		// Cursos dos 3 campi
		$this->curso(34, 'G', 'Engenharia de Computacao');       // Campinas
		$this->curso(94, 'G', 'Sistemas de Informacao');         // Limeira (FT)
		$this->curso(102, 'G', 'Engenharia de Producao');        // Limeira (FCA)
		$this->curso(14, 'G', 'Odontologia');                    // Piracicaba (FOP)

		// --- Disciplinas e oferecimentos de CAMPINAS ---
		$MC102 = $this->disciplina('MC102', 'Algoritmos', 6, $this->Institutos['IC']);
		$this->oferecimento($MC102, 'A', array(
			$this->dimensao('CB01', 2, 10, 20),
			$this->dimensao('CB01', 2, 11, 20),
		));

		$HZ141 = $this->disciplina('HZ141', 'Politica I', 4, $this->Institutos['IFCH']);
		// Turma A conflita com Seg 10-12; Turma B encaixa em Qua 14-16
		$this->oferecimento($HZ141, 'A', array(
			$this->dimensao('IH01', 2, 10, 6),
			$this->dimensao('IH01', 2, 11, 6),
		));
		$this->oferecimento($HZ141, 'B', array(
			$this->dimensao('IH01', 4, 14, 6),
			$this->dimensao('IH01', 4, 15, 6),
		));

		// Eletiva de Campinas com pre-requisito nao cumprido (precisa de MC999)
		$MC886 = $this->disciplina('MC886', 'Aprendizado de Maquina', 4, $this->Institutos['IC']);
		$Pre = new PreConjunto();
		$Pre->setDisciplina($MC886);
		$Pre->setCatalogo('2022');
		$PL = new PreLista();
		$PL->setSigla('MC999');
		$PL->setParcial(false);
		$Pre->addLista($PL);
		$Pre->Save(false);
		$this->oferecimento($MC886, 'A', array($this->dimensao('IC01', 5, 14, 3)));

		// Eletiva de Campinas com AA200
		$MC919 = $this->disciplina('MC919', 'Topicos em Computacao', 4, $this->Institutos['IC']);
		$PreAA = new PreConjunto();
		$PreAA->setDisciplina($MC919);
		$PreAA->setCatalogo('2022');
		$PLAA = new PreLista();
		$PLAA->setSigla('AA200');
		$PLAA->setParcial(false);
		$PreAA->addLista($PLAA);
		$PreAA->Save(false);
		$this->oferecimento($MC919, 'A', array($this->dimensao('IC02', 3, 19, 3)));

		// Eletiva da CEL com turma em Campinas (A) e turma reservada para Limeira (L)
		$LA001 = $this->disciplina('LA001', 'Ingles Instrumental', 2, $this->Institutos['CEL']);
		$this->oferecimento($LA001, 'A', array($this->dimensao('CL01', 6, 10, 24)), array($this->Cursos['34_G']));
		$this->oferecimento($LA001, 'L', array($this->dimensao('LP01', 6, 10, 33)), array($this->Cursos['94_G'], $this->Cursos['102_G']));

		// --- Disciplinas e oferecimentos de LIMEIRA (FT e FCA) ---
		$SI100 = $this->disciplina('SI100', 'Algoritmos FT', 4, $this->Institutos['FT']);
		$this->oferecimento($SI100, 'A', array(
			$this->dimensao('LP02', 2, 10, 33),
			$this->dimensao('LP02', 2, 11, 33),
		));

		$SI405 = $this->disciplina('SI405', 'Topicos em Sistemas Limeira', 4, $this->Institutos['FT']);
		$this->oferecimento($SI405, 'A', array(
			$this->dimensao('LP03', 4, 14, 33),
			$this->dimensao('LP03', 4, 15, 33),
		));

		$NC103 = $this->disciplina('NC103', 'Natureza e Tecnologia FCA', 4, $this->Institutos['FCA']);
		$this->oferecimento($NC103, 'A', array(
			$this->dimensao('UL01', 3, 19),
			$this->dimensao('UL01', 3, 20),
		));

		// --- Disciplinas e oferecimentos de PIRACICABA (FOP) ---
		$DC101 = $this->disciplina('DC101', 'Clinica Odontologica', 6, $this->Institutos['FOP']);
		$this->oferecimento($DC101, 'A', array(
			$this->dimensao('FO01', 2, 8, 35),
			$this->dimensao('FO01', 2, 9, 35),
		));

		$DO010 = $this->disciplina('DO010', 'Optativa FOP', 2, $this->Institutos['FOP']);
		$this->oferecimento($DO010, 'A', array(
			$this->dimensao('FO02', 4, 14, 35),
			$this->dimensao('FO02', 4, 15, 35),
		));

		// Curriculo de Campinas (curso 34): MC102 obrigatoria + eletiva fechada MC919 + eletiva livre
		$Cur34 = new Curriculo();
		$Cur34->setCurso($this->Cursos['34_G']);
		$Cur34->setCatalogo(2022);
		$Cur34->setSigla('MC102');
		$Cur34->setDisciplina($MC102);
		$Cur34->setSemestre(1);
		$Cur34->Save(false);

		$ElFechada = new CurriculoEletiva();
		$ElFechada->setCurso($this->Cursos['34_G']);
		$ElFechada->setCatalogo(2022);
		$ElFechada->setCreditos(4);
		$Conj = new CurriculoEletivaConjunto();
		$Conj->setEletiva($ElFechada);
		$Conj->setSigla('MC919');
		$Conj->setDisciplina($MC919);
		$ElFechada->addConjuntos($Conj);
		$ElFechada->Save(false);

		$ElLivre = new CurriculoEletiva();
		$ElLivre->setCurso($this->Cursos['34_G']);
		$ElLivre->setCatalogo(2022);
		$ElLivre->setCreditos(8);
		$ElLivre->Save(false);

		// Curriculo de Limeira (curso 94): SI100 obrigatoria + eletiva semi-livre SI--- + livre
		$Cur94 = new Curriculo();
		$Cur94->setCurso($this->Cursos['94_G']);
		$Cur94->setCatalogo(2022);
		$Cur94->setSigla('SI100');
		$Cur94->setDisciplina($SI100);
		$Cur94->setSemestre(1);
		$Cur94->Save(false);

		$ElSemiLimeira = new CurriculoEletiva();
		$ElSemiLimeira->setCurso($this->Cursos['94_G']);
		$ElSemiLimeira->setCatalogo(2022);
		$ElSemiLimeira->setCreditos(4);
		$ConjSemi = new CurriculoEletivaConjunto();
		$ConjSemi->setEletiva($ElSemiLimeira);
		$ConjSemi->setSigla('SI---');
		$ElSemiLimeira->addConjuntos($ConjSemi);
		$ElSemiLimeira->Save(false);

		$ElLivreLimeira = new CurriculoEletiva();
		$ElLivreLimeira->setCurso($this->Cursos['94_G']);
		$ElLivreLimeira->setCatalogo(2022);
		$ElLivreLimeira->setCreditos(8);
		$ElLivreLimeira->Save(false);

		// Curriculo de Piracicaba (curso 14): DC101 obrigatoria + eletiva livre
		$Cur14 = new Curriculo();
		$Cur14->setCurso($this->Cursos['14_G']);
		$Cur14->setCatalogo(2022);
		$Cur14->setSigla('DC101');
		$Cur14->setDisciplina($DC101);
		$Cur14->setSemestre(1);
		$Cur14->Save(false);

		$ElLivreFop = new CurriculoEletiva();
		$ElLivreFop->setCurso($this->Cursos['14_G']);
		$ElLivreFop->setCatalogo(2022);
		$ElLivreFop->setCreditos(4);
		$ElLivreFop->Save(false);

		Base::_EM_Flush();
	}

	private function sugerirFrio(Planejado $P, Usuario $U, array $filtros = array()) {
		$id_p = $P->getId();
		$id_u = $U->getId();
		Base::_EM()->clear();
		return SugestorEletivas::Sugerir(Planejado::Load($id_p), Usuario::Load($id_u), $filtros);
	}

	private function siglas(array $ret) {
		return array_map(function($s) { return $s['sigla']; }, $ret['sugestoes']);
	}

	public function testAlunoDeCampinasRecebeApenasEletivasDeCampinasQueEncaixam() {
		$this->seedBase();
		list($U, $P) = $this->alunoComPlanejado('aluno_cps', 200001, $this->Cursos['34_G']);

		// Planeja MC102 (Seg 10-12) para gerar conflito com HZ141 turma A
		$MC102 = Disciplina::Por_Sigla('MC102', 'G', false);
		$OfMC102 = Oferecimento::Por_Unique($MC102, 'A', $this->Atual);
		$P->addOferecimentos($OfMC102);
		$P->Save(true);

		$Ret = $this->sugerirFrio($P, $U);

		$this->assertTrue($Ret['ok']);
		$this->assertSame(Campus::CAMPINAS, $Ret['campus']);

		$siglas = $this->siglas($Ret);
		// MC919 (fechada, primeiro) + HZ141 (livre, so turma B) + LA001 (livre, so turma A de Campinas)
		$this->assertSame(array('MC919', 'HZ141', 'LA001'), $siglas);

		// Nunca sugere Limeira (SI100, SI405, NC103) nem Piracicaba (DC101, DO010) nem sem pre-req (MC886)
		$this->assertNotContains('SI405', $siglas);
		$this->assertNotContains('NC103', $siglas);
		$this->assertNotContains('DO010', $siglas);
		$this->assertNotContains('MC886', $siglas);
		$this->assertNotContains('MC102', $siglas);

		// HZ141 so retorna a turma B (A conflitou com Seg 10-12)
		$hz = $Ret['sugestoes'][1];
		$this->assertSame('HZ141', $hz['sigla']);
		$this->assertCount(1, $hz['turmas']);
		$this->assertSame('B', $hz['turmas'][0]['turma']);

		// LA001 so retorna a turma A (turma L e de Limeira)
		$la = $Ret['sugestoes'][2];
		$this->assertSame('LA001', $la['sigla']);
		$this->assertCount(1, $la['turmas']);
		$this->assertSame('A', $la['turmas'][0]['turma']);

		// MC919 vem como fechada e marcada com AA200
		$this->assertSame('fechada', $Ret['sugestoes'][0]['categoria']);
		$this->assertTrue($Ret['sugestoes'][0]['aa200']);

		// Dropdown de institutos so traz institutos de Campinas
		$instSiglas = array_map(function($i) { return $i['sigla']; }, $Ret['institutos']);
		$this->assertContains('IC', $instSiglas);
		$this->assertContains('IFCH', $instSiglas);
		$this->assertNotContains('FT', $instSiglas);
		$this->assertNotContains('FCA', $instSiglas);
		$this->assertNotContains('FOP', $instSiglas);
	}

	public function testAlunoDeLimeiraRecebeApenasEletivasDeLimeiraFTFcaELocalCel() {
		$this->seedBase();
		list($U, $P) = $this->alunoComPlanejado('aluno_lim', 200002, $this->Cursos['94_G']);

		$Ret = $this->sugerirFrio($P, $U);

		$this->assertTrue($Ret['ok']);
		$this->assertSame(Campus::LIMEIRA, $Ret['campus']);

		$siglas = $this->siglas($Ret);
		// SI405 vem primeiro (semi-livre SI---), depois LA001 (turma L de Limeira) e NC103 (FCA Limeira)
		$this->assertSame(array('SI405', 'LA001', 'NC103'), $siglas);
		$this->assertSame('semi_livre', $Ret['sugestoes'][0]['categoria']);
		$this->assertSame('SI---', $Ret['sugestoes'][0]['regra']);

		// LA001 so traz a turma L (Limeira), nunca a turma A (Campinas)
		$this->assertCount(1, $Ret['sugestoes'][1]['turmas']);
		$this->assertSame('L', $Ret['sugestoes'][1]['turmas'][0]['turma']);

		// Nunca sugere Campinas (HZ141, MC919, MC102) nem Piracicaba (DO010, DC101) nem obrigatoria (SI100)
		$this->assertNotContains('HZ141', $siglas);
		$this->assertNotContains('MC919', $siglas);
		$this->assertNotContains('DO010', $siglas);
		$this->assertNotContains('SI100', $siglas);

		// Dropdown de institutos traz FT, FCA e tambem CEL (que oferece turma L em Limeira)
		$instSiglas = array_map(function($i) { return $i['sigla']; }, $Ret['institutos']);
		$this->assertContains('FT', $instSiglas);
		$this->assertContains('FCA', $instSiglas);
		$this->assertContains('CEL', $instSiglas);
		$this->assertNotContains('IC', $instSiglas);
		$this->assertNotContains('IFCH', $instSiglas);
		$this->assertNotContains('FOP', $instSiglas);

		// Filtrar por CEL em Limeira retorna apenas a turma L (nunca a turma A de Campinas)
		$RetCel = $this->sugerirFrio($P, $U, array('instituto' => $this->Institutos['CEL']->getId()));
		$this->assertSame(array('LA001'), $this->siglas($RetCel));
		$this->assertCount(1, $RetCel['sugestoes'][0]['turmas']);
		$this->assertSame('L', $RetCel['sugestoes'][0]['turmas'][0]['turma']);
	}

	public function testAlunoDePiracicabaRecebeApenasEletivasDePiracicaba() {
		$this->seedBase();
		list($U, $P) = $this->alunoComPlanejado('aluno_pir', 200003, $this->Cursos['14_G']);

		$Ret = $this->sugerirFrio($P, $U);

		$this->assertTrue($Ret['ok']);
		$this->assertSame(Campus::PIRACICABA, $Ret['campus']);
		// Apenas DO010 (DC101 e obrigatoria; todas de Campinas/Limeira filtradas)
		$this->assertSame(array('DO010'), $this->siglas($Ret));
	}

	public function testCompromissoExtraBloqueiaEletivasNoMesmoHorario() {
		$this->seedBase();
		list($U, $P) = $this->alunoComPlanejado('aluno_ext', 200004, $this->Cursos['94_G']);

		// Estagio Quarta (extra dia 3 -> dimensao dia 4) 14h-16h bloqueia SI405
		$Extra = new PlanejadoExtra();
		$Extra->setPlanejado($P);
		$Extra->setNome('Estagio');
		$Extra->setDia(3);
		$Extra->setInicio('14:00:00');
		$Extra->setFim('16:00:00');
		$P->addExtras($Extra);
		$P->Save(true);

		$Ret = $this->sugerirFrio($P, $U);
		$this->assertNotContains('SI405', $this->siglas($Ret));
		$this->assertContains('NC103', $this->siglas($Ret));
	}

	public function testFiltroOcultarAA200RemoveDisciplinasComAutorizacao() {
		$this->seedBase();
		list($U, $P) = $this->alunoComPlanejado('aluno_aa', 200005, $this->Cursos['34_G']);

		$RetSemAA = $this->sugerirFrio($P, $U, array('ocultar_aa200' => true));
		$this->assertNotContains('MC919', $this->siglas($RetSemAA));
		$this->assertContains('HZ141', $this->siglas($RetSemAA));
	}

	public function testFiltroDeTurnoRestringeAoTurnoEscolhido() {
		$this->seedBase();
		list($U, $P) = $this->alunoComPlanejado('aluno_trn', 200006, $this->Cursos['34_G']);

		// Turno noite em Campinas -> apenas MC919 (Ter 19h)
		$RetNoite = $this->sugerirFrio($P, $U, array('turno' => SugestorEletivas::TURNO_NOITE));
		$this->assertSame(array('MC919'), $this->siglas($RetNoite));
	}

	public function testForcarInstitutoDeOutroCampusRetornaVazio() {
		$this->seedBase();
		list($U, $P) = $this->alunoComPlanejado('aluno_inst', 200007, $this->Cursos['34_G']);

		// Forcar instituto de Limeira (FT) para aluno de Campinas -> retorno vazio
		$id_ft = $this->Institutos['FT']->getId();
		$RetOutroCampus = $this->sugerirFrio($P, $U, array('instituto' => $id_ft));
		$this->assertSame(array(), $RetOutroCampus['sugestoes']);
	}

	public function testNaoSugereEletivaDeOutroSemestreNemHorarioOuProfessorAntigo() {
		$this->seedBase();

		// Semestres distintos simulando 2025.1 (20971) e 2026.1 (20981)
		$P20971 = Periodo::Novo(2097, 1);
		$P20971->Save(false);
		$P20972 = Periodo::Novo(2097, 2);
		$P20972->Save(false);
		$P20981 = Periodo::Novo(2098, 1);
		$P20981->Save(false);

		$ProfAntigo = $this->professor('Prof Antigo 2025', 990001);
		$ProfNovo = $this->professor('Prof Novo 2026', 990002);

		// AB100 existiu APENAS em 20971 (Ter 19h-21h) e NAO existe no catalogo de 20981
		$AB100 = $this->disciplina('AB100', 'Eletiva So Em 2025', 4, $this->Institutos['IC']);
		$this->oferecimento(
			$AB100,
			'A',
			array($this->dimensao('IC01', 3, 19, 3), $this->dimensao('IC01', 3, 20, 3)),
			array(),
			false,
			40,
			$P20971,
			array($ProfAntigo)
		);

		// AB101 mudou de horario e professor entre 20971 (Ter 19h-21h) e 20981 (Qui 14h-16h)
		$AB101 = $this->disciplina('AB101', 'Eletiva Atualizada 2026', 4, $this->Institutos['IC']);
		$this->oferecimento(
			$AB101,
			'A',
			array($this->dimensao('IC01', 3, 19, 3), $this->dimensao('IC01', 3, 20, 3)),
			array(),
			false,
			40,
			$P20971,
			array($ProfAntigo)
		);
		$this->oferecimento(
			$AB101,
			'A',
			array($this->dimensao('IC02', 5, 14, 3), $this->dimensao('IC02', 5, 15, 3)),
			array(),
			false,
			40,
			$P20981,
			array($ProfNovo)
		);

		// AB103 existe em 20981 mas foi fechada (vagas = 0 / fechado = true)
		$AB103 = $this->disciplina('AB103', 'Eletiva Fechada 2026', 4, $this->Institutos['IC']);
		$this->oferecimento(
			$AB103,
			'A',
			array($this->dimensao('IC03', 4, 10, 3), $this->dimensao('IC03', 4, 11, 3)),
			array(),
			true,
			0,
			$P20981,
			array($ProfNovo)
		);

		Base::_EM_Flush();

		// Aluno planejando 20981 (com Terca 19h-21h ocupada por compromisso extra)
		list($U, $P) = $this->alunoComPlanejado('aluno_sem_20981', 200010, $this->Cursos['34_G'], 2022, $P20981);
		$Extra = new PlanejadoExtra();
		$Extra->setPlanejado($P);
		$Extra->setNome('Curso Externo');
		$Extra->setDia(2); // Terca -> Dimensao dia 3
		$Extra->setInicio('19:00:00');
		$Extra->setFim('21:00:00');
		$P->addExtras($Extra);
		$P->Save(true);

		$Ret = $this->sugerirFrio($P, $U);

		$this->assertTrue($Ret['ok']);
		$this->assertSame(20981, $Ret['periodo']);
		$this->assertFalse($Ret['periodo_sem_oferecimentos']);

		$siglas = $this->siglas($Ret);
		// Nao sugere AB100 (so 20971), nem AB103 (fechada), nem nada de 20962 (HZ141, MC919)
		$this->assertSame(array('AB101'), $siglas);

		// AB101 vem EXCLUSIVAMENTE com horario e docente de 20981
		$turma = $Ret['sugestoes'][0]['turmas'][0];
		$this->assertStringContainsString('Qui 14h-16h', $turma['horarios_texto']);
		$this->assertStringNotContainsString('Ter 19h-21h', $turma['horarios_texto']);
		$nomesProfs = array_map(function($p) { return $p['nome']; }, $turma['professores']);
		$this->assertSame(array('Prof Novo 2026'), $nomesProfs);
	}

	public function testInfereCampusDinamicamentePeloCurriculoParaPrefixoNovoSemInstituto() {
		$this->seedBase();

		// Disciplina nova sincronizada pela DAC sem id_instituto, prefixo inedito "AB",
		// sem reservas de curso e sala sem id_unidade, vinculada em gde_curriculos apenas a Limeira (curso 94)
		$AB102 = $this->disciplina('AB102', 'Disciplina Nova Limeira', 4, null);
		$this->oferecimento(
			$AB102,
			'A',
			array($this->dimensao('XX01', 5, 16), $this->dimensao('XX01', 5, 17)),
			array()
		);
		$CurLim = new Curriculo();
		$CurLim->setCurso($this->Cursos['94_G']);
		$CurLim->setCatalogo(2025);
		$CurLim->setSigla('AB102');
		$CurLim->setDisciplina($AB102);
		$CurLim->setSemestre(4);
		$CurLim->Save(false);

		// Disciplina ambigua (referenciada por Campinas 34 e Limeira 94) sem instituto/sala/reserva -> fail-closed
		$AB104 = $this->disciplina('AB104', 'Disciplina Ambigua Multicampus', 4, null);
		$this->oferecimento(
			$AB104,
			'A',
			array($this->dimensao('XX02', 5, 10), $this->dimensao('XX02', 5, 11)),
			array()
		);
		foreach(array('34_G', '94_G') as $ck) {
			$CurAmb = new Curriculo();
			$CurAmb->setCurso($this->Cursos[$ck]);
			$CurAmb->setCatalogo(2025);
			$CurAmb->setSigla('AB104');
			$CurAmb->setDisciplina($AB104);
			$CurAmb->setSemestre(4);
			$CurAmb->Save(false);
		}

		// Curriculo livre tambem para curso 102 (FCA Limeira)
		$ElLivreFca = new CurriculoEletiva();
		$ElLivreFca->setCurso($this->Cursos['102_G']);
		$ElLivreFca->setCatalogo(2022);
		$ElLivreFca->setCreditos(8);
		$ElLivreFca->Save(false);

		Base::_EM_Flush();

		// Aluno de Limeira (FCA 102) recebe AB102, mas NAO AB104 (ambigua)
		list($ULim, $PLim) = $this->alunoComPlanejado('aluno_din_lim', 200011, $this->Cursos['102_G']);
		$RetLim = $this->sugerirFrio($PLim, $ULim);
		$siglasLim = $this->siglas($RetLim);
		$this->assertContains('AB102', $siglasLim);
		$this->assertNotContains('AB104', $siglasLim);

		// Aluno de Campinas (34) NAO recebe AB102 (de Limeira) nem AB104 (ambigua)
		list($UCps, $PCps) = $this->alunoComPlanejado('aluno_din_cps', 200012, $this->Cursos['34_G']);
		$RetCps = $this->sugerirFrio($PCps, $UCps);
		$siglasCps = $this->siglas($RetCps);
		$this->assertNotContains('AB102', $siglasCps);
		$this->assertNotContains('AB104', $siglasCps);

		// Aluno de Piracicaba (14) NAO recebe AB102 nem AB104
		list($UPir, $PPir) = $this->alunoComPlanejado('aluno_din_pir', 200013, $this->Cursos['14_G']);
		$RetPir = $this->sugerirFrio($PPir, $UPir);
		$siglasPir = $this->siglas($RetPir);
		$this->assertNotContains('AB102', $siglasPir);
		$this->assertNotContains('AB104', $siglasPir);
	}

	public function testMarcaPeriodoSemOferecimentosQuandoCadernoAindaNaoFoiSincronizado() {
		$this->seedBase();

		$P20971 = Periodo::Novo(2097, 1);
		$P20971->Save(false);
		Base::_EM_Flush();

		list($U, $P) = $this->alunoComPlanejado('aluno_sem_caderno', 200014, $this->Cursos['34_G'], 2022, $P20971);
		$Ret = $this->sugerirFrio($P, $U);

		$this->assertTrue($Ret['ok']);
		$this->assertSame(20971, $Ret['periodo']);
		$this->assertTrue($Ret['periodo_sem_oferecimentos']);
		$this->assertSame(array(), $Ret['sugestoes']);
	}

	public function testModoCurriculoNuncaSugereExtraQuandoSemBlocoLivreOuComEletivasConcluidas() {
		$this->seedBase();

		// Catalogo 2023 do curso 34 tem APENAS bloco de eletiva fechada (MC919, 4 cr.), SEM bloco livre
		$MC102 = Disciplina::Por_Sigla('MC102', 'G', false);
		$MC919 = Disciplina::Por_Sigla('MC919', 'G', false);

		$Cur = new Curriculo();
		$Cur->setCurso($this->Cursos['34_G']);
		$Cur->setCatalogo(2023);
		$Cur->setSigla('MC102');
		$Cur->setDisciplina($MC102);
		$Cur->setSemestre(1);
		$Cur->Save(false);

		$ElFechada = new CurriculoEletiva();
		$ElFechada->setCurso($this->Cursos['34_G']);
		$ElFechada->setCatalogo(2023);
		$ElFechada->setCreditos(4);
		$Conj = new CurriculoEletivaConjunto();
		$Conj->setEletiva($ElFechada);
		$Conj->setSigla('MC919');
		$Conj->setDisciplina($MC919);
		$ElFechada->addConjuntos($Conj);
		$ElFechada->Save(false);
		Base::_EM_Flush();

		list($U, $P) = $this->alunoComPlanejado('aluno_sem_livre', 200015, $this->Cursos['34_G'], 2023);

		// 1) Com bloco fechado pendente: sugere APENAS MC919, nunca HZ141/LA001
		$Ret1 = $this->sugerirFrio($P, $U, array('tipo' => SugestorEletivas::TIPO_CURRICULO));
		$this->assertTrue($Ret1['tem_eletivas_curriculo']);
		$this->assertSame(array('MC919'), $this->siglas($Ret1));

		// 2) Apos eliminar MC919 (0 blocos pendentes): tipo 'curriculo' retorna VAZIO (nunca sugere extra)
		$UReload = Usuario::Load($U->getId());
		$UE = new UsuarioEliminada();
		$UE->setUsuario($UReload);
		$UE->setDisciplina(Disciplina::Por_Sigla('MC919', 'G', false));
		$UE->setPeriodo(Periodo::Load($this->Anterior->getId()));
		$UE->setParcial(false);
		$UE->Save(true);

		$Ret2 = $this->sugerirFrio($P, $UReload, array('tipo' => SugestorEletivas::TIPO_CURRICULO));
		$this->assertFalse($Ret2['tem_eletivas_curriculo']);
		$this->assertSame(array(), $Ret2['sugestoes']);

		// 3) Somente ao optar explicitamente por 'todas' aparecem extra-curriculares do campus
		$RetTodas = $this->sugerirFrio($P, $UReload, array('tipo' => SugestorEletivas::TIPO_TODAS));
		$this->assertContains('HZ141', $this->siglas($RetTodas));
		foreach($RetTodas['sugestoes'] as $sug)
			$this->assertSame('extra', $sug['categoria']);
	}

	public function testNaoSugereZeroCreditosNemDisciplinaJaEliminadaPorEquivalencia() {
		$this->seedBase();

		// Disciplina de 0 creditos (nao abate creditos de eletiva livre)
		$HZ000 = $this->disciplina('HZ000', 'Atividade Sem Creditos', 0, $this->Institutos['IFCH']);
		$this->oferecimento($HZ000, 'A', array($this->dimensao('IH01', 6, 16, 6)));

		// Equivalentes ja cursadas pelo aluno: MC100 equivale a obrigatoria MC102; HZ100 equivale a HZ141
		$MC100 = $this->disciplina('MC100', 'Algoritmos Equivalente', 6, $this->Institutos['IC']);
		$HZ100 = $this->disciplina('HZ100', 'Politica Equivalente', 4, $this->Institutos['IFCH']);

		$MC102 = Disciplina::Por_Sigla('MC102', 'G', false);
		$Eq1 = new Equivalencia();
		$Eq1->setDisciplina($MC102);
		$Eq1Item = new EquivalenciaEquivalente();
		$Eq1Item->setEquivalencia($Eq1);
		$Eq1Item->setDisciplina($MC100);
		$Eq1Item->setSigla('MC100');
		$Eq1->addEquivalentes($Eq1Item);
		$Eq1->Save(false);

		$HZ141 = Disciplina::Por_Sigla('HZ141', 'G', false);
		$Eq2 = new Equivalencia();
		$Eq2->setDisciplina($HZ141);
		$Eq2Item = new EquivalenciaEquivalente();
		$Eq2Item->setEquivalencia($Eq2);
		$Eq2Item->setDisciplina($HZ100);
		$Eq2Item->setSigla('HZ100');
		$Eq2->addEquivalentes($Eq2Item);
		$Eq2->Save(false);

		Base::_EM_Flush();

		list($U, $P) = $this->alunoComPlanejado('aluno_equiv_zero', 200016, $this->Cursos['34_G']);
		foreach(array($MC100, $HZ100) as $DiscEq) {
			$UE = new UsuarioEliminada();
			$UE->setUsuario($U);
			$UE->setDisciplina($DiscEq);
			$UE->setPeriodo($this->Anterior);
			$UE->setParcial(false);
			$UE->Save(false);
		}
		Base::_EM_Flush();

		$Ret = $this->sugerirFrio($P, $U);
		$siglas = $this->siglas($Ret);

		// Nao sugere 0 creditos (HZ000), obrigatoria eliminada por equivalencia (MC102) nem eletiva eliminada por equivalencia (HZ141)
		$this->assertNotContains('HZ000', $siglas);
		$this->assertNotContains('MC102', $siglas);
		$this->assertNotContains('HZ141', $siglas);
		// Mas ainda sugere eletivas validas restantes (MC919, LA001)
		$this->assertContains('MC919', $siglas);
		$this->assertContains('LA001', $siglas);
	}

	public function testOrdenacaoPorAvaliacaoCarregaMediasEmLoteEOrdenaCorretamente() {
		$this->seedBase();

		$P0 = new AvaliacaoPergunta();
		$P0->setPergunta('Geral');
		$P0->setTipo(AvaliacaoPergunta::TIPO_PROFESSOR);
		$P0->Save(false);
		foreach(array('Coerencia', 'Aprendizado', 'Facilidade') as $nomeP) {
			$Px = new AvaliacaoPergunta();
			$Px->setPergunta($nomeP);
			$Px->setTipo(AvaliacaoPergunta::TIPO_OFERECIMENTO);
			$Px->Save(false);
		}

		$ProfAlto = $this->professor('Prof Nota Alta', 990101);
		$ProfBaixo = $this->professor('Prof Nota Baixa', 990102);

		$HZ141 = Disciplina::Por_Sigla('HZ141', 'G', false);
		$OfHZB = Oferecimento::Por_Unique($HZ141, 'B', $this->Atual);
		$OfHZB->addProfessores($ProfAlto);

		$MC919 = Disciplina::Por_Sigla('MC919', 'G', false);
		$OfMC = Oferecimento::Por_Unique($MC919, 'A', $this->Atual);
		$OfMC->addProfessores($ProfBaixo);

		$RAlto = new AvaliacaoRanking();
		$RAlto->setPergunta($P0);
		$RAlto->setProfessor($ProfAlto);
		$RAlto->setRanking(1);
		$RAlto->setNota('4.8000000000');
		$RAlto->setVotos(50);
		$RAlto->Save(false);

		$RBaixo = new AvaliacaoRanking();
		$RBaixo->setPergunta($P0);
		$RBaixo->setProfessor($ProfBaixo);
		$RBaixo->setRanking(2);
		$RBaixo->setNota('2.5000000000');
		$RBaixo->setVotos(50);
		$RBaixo->Save(false);

		Base::_EM_Flush();

		list($U, $P) = $this->alunoComPlanejado('aluno_aval', 200017, $this->Cursos['34_G']);
		$Ret = $this->sugerirFrio($P, $U, array('ordem' => SugestorEletivas::ORDEM_AVALIACAO));

		$this->assertTrue($Ret['ok']);
		$siglas = $this->siglas($Ret);
		// HZ141 (4.8 -> 48) deve vir antes de MC919 (2.5 -> 25), que vem antes de LA001 (-1)
		$this->assertSame(array('HZ141', 'MC919', 'LA001'), $siglas);
		$this->assertSame(48, $Ret['sugestoes'][0]['melhor_nota']);
		$this->assertSame(25, $Ret['sugestoes'][1]['melhor_nota']);
		$this->assertSame(-1, $Ret['sugestoes'][2]['melhor_nota']);
	}

	public function testPeriodoSemOferecimentosMantemAvisoMesmoComBuscaAtiva() {
		$this->seedBase();

		$P20971 = Periodo::Novo(2097, 1);
		$P20971->Save(false);
		Base::_EM_Flush();

		// Periodo sem oferecimentos + busca ativa -> continua sinalizando periodo_sem_oferecimentos = true
		list($U, $P) = $this->alunoComPlanejado('aluno_sem_busca', 200018, $this->Cursos['34_G'], 2022, $P20971);
		$RetVazio = $this->sugerirFrio($P, $U, array('busca' => 'MC102'));
		$this->assertTrue($RetVazio['periodo_sem_oferecimentos']);
		$this->assertSame(array(), $RetVazio['sugestoes']);

		// Periodo sincronizado + busca sem resultado -> periodo_sem_oferecimentos = false
		list($U2, $P2) = $this->alunoComPlanejado('aluno_com_busca', 200019, $this->Cursos['34_G'], 2022, $this->Atual);
		$RetBuscaVazia = $this->sugerirFrio($P2, $U2, array('busca' => 'ZZZZ99'));
		$this->assertFalse($RetBuscaVazia['periodo_sem_oferecimentos']);
		$this->assertSame(array(), $RetBuscaVazia['sugestoes']);
	}

	public function testEletivaFechadaSemCampusConfirmadoECursoNaoMapeadoNaInferenciaFalhamFechado() {
		$this->seedBase();

		// Curso nao mapeado (199)
		$CursoNovo = $this->curso(199, 'G', 'Curso Novo Desconhecido');

		// Disciplina AB105 referenciada por curso 94 (Limeira) E curso nao mapeado 199 -> inconclusiva
		$AB105 = $this->disciplina('AB105', 'Eletiva Fechada Sem Campus', 4, null);
		$this->oferecimento($AB105, 'A', array($this->dimensao('XX09', 5, 16)));
		foreach(array($this->Cursos['94_G'], $CursoNovo) as $C) {
			$Cur = new Curriculo();
			$Cur->setCurso($C);
			$Cur->setCatalogo(2025);
			$Cur->setSigla('AB105');
			$Cur->setDisciplina($AB105);
			$Cur->setSemestre(5);
			$Cur->Save(false);
		}

		// Lista AB105 como eletiva fechada do curso 94 (Limeira): mesmo fechada, sem campus confirmado nao entra
		$ElFechadaLim = new CurriculoEletiva();
		$ElFechadaLim->setCurso($this->Cursos['94_G']);
		$ElFechadaLim->setCatalogo(2022);
		$ElFechadaLim->setCreditos(4);
		$Conj = new CurriculoEletivaConjunto();
		$Conj->setEletiva($ElFechadaLim);
		$Conj->setSigla('AB105');
		$Conj->setDisciplina($AB105);
		$ElFechadaLim->addConjuntos($Conj);
		$ElFechadaLim->Save(false);
		Base::_EM_Flush();

		list($U, $P) = $this->alunoComPlanejado('aluno_failclosed', 200020, $this->Cursos['94_G']);
		$Ret = $this->sugerirFrio($P, $U);
		$this->assertNotContains('AB105', $this->siglas($Ret));
	}

	public function testPreRequisitoAA200ComOutraDisciplinaNaMesmaAlternativaPreservaFlag() {
		$this->seedBase();

		// Disciplina com alternativa unica [AA200, MC102]
		$MC950 = $this->disciplina('MC950', 'Topicos Com AA200 e MC102', 4, $this->Institutos['IC']);
		$Pre1 = new PreConjunto();
		$Pre1->setDisciplina($MC950);
		$Pre1->setCatalogo('2022');
		$PL1 = new PreLista();
		$PL1->setSigla('AA200');
		$PL1->setParcial(false);
		$PL2 = new PreLista();
		$PL2->setSigla('MC102');
		$PL2->setParcial(false);
		$Pre1->addLista($PL1);
		$Pre1->addLista($PL2);
		$Pre1->Save(false);
		$this->oferecimento($MC950, 'A', array($this->dimensao('IC05', 6, 14, 3)));

		// Disciplina com 2 alternativas: [AA200, MC102] OU [MC102] -> segunda satisfaz SEM AA200
		$MC951 = $this->disciplina('MC951', 'Topicos Com Alternativa Sem AA200', 4, $this->Institutos['IC']);
		$Pre2a = new PreConjunto();
		$Pre2a->setDisciplina($MC951);
		$Pre2a->setCatalogo('2022');
		$PL2a1 = new PreLista();
		$PL2a1->setSigla('AA200');
		$PL2a1->setParcial(false);
		$PL2a2 = new PreLista();
		$PL2a2->setSigla('MC102');
		$PL2a2->setParcial(false);
		$Pre2a->addLista($PL2a1);
		$Pre2a->addLista($PL2a2);
		$Pre2a->Save(false);
		$Pre2b = new PreConjunto();
		$Pre2b->setDisciplina($MC951);
		$Pre2b->setCatalogo('2022');
		$PL2b = new PreLista();
		$PL2b->setSigla('MC102');
		$PL2b->setParcial(false);
		$Pre2b->addLista($PL2b);
		$Pre2b->Save(false);
		$this->oferecimento($MC951, 'A', array($this->dimensao('IC06', 6, 16, 3)));
		Base::_EM_Flush();

		list($U, $P) = $this->alunoComPlanejado('aluno_aa_alt', 200021, $this->Cursos['34_G']);
		$UE = new UsuarioEliminada();
		$UE->setUsuario($U);
		$UE->setDisciplina(Disciplina::Por_Sigla('MC102', 'G', false));
		$UE->setPeriodo($this->Anterior);
		$UE->setParcial(false);
		$UE->Save(true);

		$RetComAA = $this->sugerirFrio($P, $U, array('ocultar_aa200' => false));
		$porSigla = array();
		foreach($RetComAA['sugestoes'] as $s)
			$porSigla[$s['sigla']] = $s;
		$this->assertTrue($porSigla['MC950']['aa200']);
		$this->assertFalse($porSigla['MC951']['aa200']);

		$RetSemAA = $this->sugerirFrio($P, $U, array('ocultar_aa200' => true));
		$siglasSemAA = $this->siglas($RetSemAA);
		$this->assertNotContains('MC950', $siglasSemAA);
		$this->assertContains('MC951', $siglasSemAA);
	}

	public function testPlanejadoSimuladoAlinhaSugestaoComAdicaoEMontarDadosPreservaQuinzenal() {
		$this->seedBase();

		// Disciplina quinzenal para testar Montar_Dados_Disciplina
		$F129 = $this->disciplina('F 129', 'Fisica Experimental I', 2, $this->Institutos['IC'], true);
		$this->oferecimento($F129, 'A', array($this->dimensao('IC07', 4, 16, 3)));
		Base::_EM_Flush();

		list($U, $P) = $this->alunoComPlanejado('aluno_simulado', 200022, $this->Cursos['34_G']);
		$P->setSimulado(true);
		$P->Save(true);

		// Modo simulado sugere MC886 (cujo pre-req MC999 nao foi cumprido)
		$Ret = $this->sugerirFrio($P, $U);
		$this->assertContains('MC886', $this->siglas($Ret));

		// E Planejado::Adicionar_Oferecimento tambem aceita MC886 quando simulado = true
		$PReload = Planejado::Load($P->getId());
		$UReload = Usuario::Load($U->getId());
		$Arvore = $PReload->Montar_Arvore($UReload);
		$OfMC886 = Oferecimento::Por_Unique(Disciplina::Por_Sigla('MC886', 'G', false), 'A', Periodo::Load($this->Atual->getId()));
		$Add = $PReload->Adicionar_Oferecimento($OfMC886, $Arvore, false);
		$this->assertTrue($Add['ok']);

		// Montar_Dados_Disciplina inclui flag quinzenal
		$DadosF = $PReload->Montar_Dados_Disciplina($UReload, Disciplina::Por_Sigla('F 129', 'G', false));
		$idF = Disciplina::Por_Sigla('F 129', 'G', false)->getId();
		$this->assertTrue($DadosF['Oferecimentos'][$idF]['Disciplina']['quinzenal']);
	}
}
