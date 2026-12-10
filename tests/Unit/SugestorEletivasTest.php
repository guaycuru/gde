<?php

namespace GDE\Tests\Unit;

use GDE\Arvore;
use GDE\CurriculoEletiva;
use GDE\CurriculoEletivaConjunto;
use GDE\Dimensao;
use GDE\Disciplina;
use GDE\Oferecimento;
use GDE\Planejado;
use GDE\PlanejadoExtra;
use GDE\Sala;
use GDE\SugestorEletivas;
use PHPUnit\Framework\TestCase;

class SugestorEletivasTest extends TestCase {

	private function disciplina($sigla, $quinzenal = false) {
		$D = new Disciplina();
		$D->setSigla($sigla);
		$D->setNivel('G');
		$D->setQuinzenal($quinzenal);
		return $D;
	}

	private function dimensao($dia, $horario, $sala_nome = 'CB01') {
		$S = new Sala();
		$S->setNome($sala_nome);
		$Dim = new Dimensao();
		$Dim->setDia($dia);
		$Dim->setHorario($horario);
		$Dim->setSala($S);
		return $Dim;
	}

	private function oferecimento(Disciplina $D, array $slots, $fechado = false) {
		$O = new Oferecimento();
		$O->setDisciplina($D);
		$O->setTurma('A');
		$O->setFechado($fechado);
		$dims = array();
		foreach($slots as $s)
			$dims[] = $this->dimensao($s[0], $s[1], isset($s[2]) ? $s[2] : 'CB01');
		$O->setDimensoes($dims);
		return $O;
	}

	private function extra($dia_extra, $inicio, $fim) {
		$E = new PlanejadoExtra();
		$E->setNome('Estagio');
		$E->setDia($dia_extra);
		$E->setInicio($inicio);
		$E->setFim($fim);
		return $E;
	}

	private function blocoEletiva(array $siglas, $creditos = 4) {
		$E = new CurriculoEletiva();
		$E->setCreditos($creditos);
		$conjs = array();
		foreach($siglas as $s) {
			$C = new CurriculoEletivaConjunto();
			$C->setSigla($s);
			$conjs[] = $C;
		}
		$E->setConjuntos($conjs);
		return $E;
	}

	// -- Horarios de PlanejadoExtra ------------------------------------------

	public function testHorariosExtraConverteDiaParaConvencaoDeDimensao() {
		// PlanejadoExtra dia 5 = Sexta -> Dimensao dia 6 = Sexta, 12h as 15h = slots 12, 13, 14
		$slots = SugestorEletivas::Horarios_Extra($this->extra(5, '12:00:00', '15:00:00'));
		$this->assertSame(array(array(6, 12), array(6, 13), array(6, 14)), $slots);
	}

	public function testHorariosExtraComMinutosParciaisBloqueiaHorasAtingidas() {
		// Segunda (extra dia 1 -> dimensao dia 2) 12:30 as 13:30 atinge 12 e 13
		$slots = SugestorEletivas::Horarios_Extra($this->extra(1, '12:30:00', '13:30:00'));
		$this->assertSame(array(array(2, 12), array(2, 13)), $slots);
	}

	public function testHorariosExtraPreservaSegundosNoLimiteExclusivoDeHora() {
		// Terminando exatamente as 13:00:00 deixa o slot das 13h livre
		$exato = SugestorEletivas::Horarios_Extra($this->extra(1, '12:00:00', '13:00:00'));
		$this->assertSame(array(array(2, 12)), $exato);

		// Terminando as 13:00:01 invade o slot das 13h em 1 segundo e precisa bloquea-lo
		$umSegundo = SugestorEletivas::Horarios_Extra($this->extra(1, '12:00:00', '13:00:01'));
		$this->assertSame(array(array(2, 12), array(2, 13)), $umSegundo);
	}

	// -- Conflitos na Grade --------------------------------------------------

	public function testOferecimentoEncaixaEConflitaComAulasEExtras() {
		$P = new Planejado();
		$P->setOferecimentos(array(
			$this->oferecimento($this->disciplina('MC102'), array(array(2, 10), array(2, 11))),
		));
		$P->setExtras(array(
			// Terca (extra dia 2 -> dimensao dia 3), 14h-16h
			$this->extra(2, '14:00:00', '16:00:00'),
		));

		$ocupados = SugestorEletivas::Mapa_Horarios_Ocupados($P);

		// Livre: Quarta 14h-16h -> encaixa
		$Livre = $this->oferecimento($this->disciplina('HZ141'), array(array(4, 14), array(4, 15)));
		$this->assertTrue(SugestorEletivas::Oferecimento_Encaixa($Livre, $ocupados));

		// Conflito parcial com aula (Seg 11h) -> nao encaixa
		$ConflitoAula = $this->oferecimento($this->disciplina('HZ142'), array(array(2, 11), array(2, 12)));
		$this->assertFalse(SugestorEletivas::Oferecimento_Encaixa($ConflitoAula, $ocupados));

		// Conflito com compromisso extra (Ter 15h) -> nao encaixa
		$ConflitoExtra = $this->oferecimento($this->disciplina('HZ143'), array(array(3, 15), array(3, 16)));
		$this->assertFalse(SugestorEletivas::Oferecimento_Encaixa($ConflitoExtra, $ocupados));

		// Fechado nunca encaixa
		$Fechado = $this->oferecimento($this->disciplina('HZ144'), array(array(4, 14)), true);
		$this->assertFalse(SugestorEletivas::Oferecimento_Encaixa($Fechado, $ocupados));

		// Sem horario so entra quando explicitamente habilitado
		$SemHorario = $this->oferecimento($this->disciplina('AA200'), array());
		$this->assertFalse(SugestorEletivas::Oferecimento_Encaixa($SemHorario, $ocupados, false));
		$this->assertTrue(SugestorEletivas::Oferecimento_Encaixa($SemHorario, $ocupados, true));
	}

	public function testRegraDeDisciplinasQuinzenais() {
		$P = new Planejado();
		$P->setOferecimentos(array(
			$this->oferecimento($this->disciplina('F 129', true), array(array(4, 14), array(4, 15))),
		));
		$ocupados = SugestorEletivas::Mapa_Horarios_Ocupados($P);

		// Outra quinzenal cabe no mesmo horario
		$OutraQuinzenal = $this->oferecimento($this->disciplina('F 229', true), array(array(4, 14), array(4, 15)));
		$this->assertTrue(SugestorEletivas::Oferecimento_Encaixa($OutraQuinzenal, $ocupados));

		// Disciplina semanal NAO cabe no horario ocupado por quinzenal
		$Semanal = $this->oferecimento($this->disciplina('HZ141', false), array(array(4, 14), array(4, 15)));
		$this->assertFalse(SugestorEletivas::Oferecimento_Encaixa($Semanal, $ocupados));

		// Com 2 quinzenais no mesmo horario, uma terceira quinzenal NAO cabe
		$P->setOferecimentos(array(
			$this->oferecimento($this->disciplina('F 129', true), array(array(4, 14))),
			$this->oferecimento($this->disciplina('F 229', true), array(array(4, 14))),
		));
		$ocupados2 = SugestorEletivas::Mapa_Horarios_Ocupados($P);
		$Terceira = $this->oferecimento($this->disciplina('F 329', true), array(array(4, 14)));
		$this->assertFalse(SugestorEletivas::Oferecimento_Encaixa($Terceira, $ocupados2));

		// Uma unica turma quinzenal com 2 salas no mesmo horario conta apenas 1 vez
		$PMultiSala = new Planejado();
		$PMultiSala->setOferecimentos(array(
			$this->oferecimento($this->disciplina('F 129', true), array(
				array(4, 14, 'CB01'),
				array(4, 14, 'CB02'),
			)),
		));
		$ocupadosMulti = SugestorEletivas::Mapa_Horarios_Ocupados($PMultiSala);
		$this->assertSame(1, $ocupadosMulti[4][14]['quinzenais']);
		$this->assertTrue(SugestorEletivas::Oferecimento_Encaixa($OutraQuinzenal, $ocupadosMulti));
	}

	// -- Filtros de turno e janela dia/hora ----------------------------------

	public function testFiltroDeTurnoExigeTodasAsAulasNoTurno() {
		$Manha = $this->oferecimento($this->disciplina('HZ141'), array(array(2, 8), array(2, 9), array(4, 10)));
		$Misto = $this->oferecimento($this->disciplina('HZ142'), array(array(2, 10), array(4, 14)));
		$Noite = $this->oferecimento($this->disciplina('HZ143'), array(array(3, 19), array(3, 20)));

		$this->assertTrue(SugestorEletivas::Atende_Filtro_Horario($Manha, array('turno' => SugestorEletivas::TURNO_MANHA)));
		$this->assertFalse(SugestorEletivas::Atende_Filtro_Horario($Misto, array('turno' => SugestorEletivas::TURNO_MANHA)));
		$this->assertFalse(SugestorEletivas::Atende_Filtro_Horario($Misto, array('turno' => SugestorEletivas::TURNO_TARDE)));
		$this->assertTrue(SugestorEletivas::Atende_Filtro_Horario($Noite, array('turno' => SugestorEletivas::TURNO_NOITE)));
	}

	public function testFiltroDeJanelaDiaHoraSelecionadaNoCalendario() {
		$O = $this->oferecimento($this->disciplina('HZ141'), array(array(3, 14), array(3, 15), array(5, 14), array(5, 15)));

		$this->assertTrue(SugestorEletivas::Atende_Filtro_Horario($O, array('dia' => 3, 'hora_inicio' => 14, 'hora_fim' => 15)));
		$this->assertFalse(SugestorEletivas::Atende_Filtro_Horario($O, array('dia' => 3, 'hora_inicio' => 8, 'hora_fim' => 11)));
		$this->assertFalse(SugestorEletivas::Atende_Filtro_Horario($O, array('dia' => 2, 'hora_inicio' => 14, 'hora_fim' => 15)));
	}

	// -- Classificacao de Eletivas -------------------------------------------

	public function testClassificarEletivaRespeitaPrioridadeFechadaSemiLivreELivre() {
		$blocos = array(
			$this->blocoEletiva(array(), 12),                     // Livre
			$this->blocoEletiva(array('MC---'), 8),               // Semi-livre
			$this->blocoEletiva(array('MC919', 'MC920'), 4),      // Fechada
		);

		$c1 = SugestorEletivas::Classificar_Eletiva($this->disciplina('MC919'), $blocos);
		$this->assertSame('fechada', $c1['categoria']);
		$this->assertSame(1, $c1['prioridade']);

		$c2 = SugestorEletivas::Classificar_Eletiva($this->disciplina('MC886'), $blocos);
		$this->assertSame('semi_livre', $c2['categoria']);
		$this->assertSame(2, $c2['prioridade']);
		$this->assertSame('MC---', $c2['regra']);

		$c3 = SugestorEletivas::Classificar_Eletiva($this->disciplina('HZ141'), $blocos);
		$this->assertSame('livre', $c3['categoria']);
		$this->assertSame(3, $c3['prioridade']);

		// Sem blocos pendentes -> extra-curricular
		$c4 = SugestorEletivas::Classificar_Eletiva($this->disciplina('HZ141'), array());
		$this->assertSame('extra', $c4['categoria']);
		$this->assertSame(4, $c4['prioridade']);
	}

	// -- Formatacao legivel de horarios --------------------------------------

	public function testFormatarHorariosLegiveisAgrupaHorasConsecutivas() {
		$O = $this->oferecimento($this->disciplina('HZ141'), array(
			array(4, 14, 'CB01'),
			array(4, 15, 'CB01'),
			array(2, 14, 'CB01'),
			array(2, 15, 'CB01'),
		));
		$this->assertSame('Seg 14h-16h (CB01), Qua 14h-16h (CB01)', SugestorEletivas::Formatar_Horarios_Legiveis($O));

		$SemSala = $this->oferecimento($this->disciplina('HZ142'), array(array(3, 19, '????')));
		$this->assertSame('Ter 19h-20h', SugestorEletivas::Formatar_Horarios_Legiveis($SemSala));

		$SemHorario = $this->oferecimento($this->disciplina('AA200'), array());
		$this->assertSame('Sem horário definido', SugestorEletivas::Formatar_Horarios_Legiveis($SemHorario));
	}

	// -- Blocos livres no formato gravado pela DAC ('-----') -----------------

	public function testClassificarEResumoTratamBlocoLivreDACComCincoHifensComoLivre() {
		$blocoLivreDAC = $this->blocoEletiva(array('-----'), 12);
		$blocoSemi = $this->blocoEletiva(array('MC---'), 8);
		$blocoFechada = $this->blocoEletiva(array('MC919'), 4);

		$cLivre = SugestorEletivas::Classificar_Eletiva($this->disciplina('AB100'), array($blocoLivreDAC));
		$this->assertSame('livre', $cLivre['categoria']);
		$this->assertSame(3, $cLivre['prioridade']);

		$Arvore = $this->createStub(Arvore::class);
		$Arvore->method('getEletivas_Faltantes')->willReturn(array($blocoLivreDAC, $blocoSemi, $blocoFechada));
		$Arvore->method('getCreditos_Eletivas_Faltantes')->willReturn(array());

		$resumo = SugestorEletivas::Resumo_Eletivas_Faltantes($Arvore);
		$this->assertCount(3, $resumo);
		$this->assertSame(array('tipo' => 'livre', 'creditos' => 12, 'siglas' => array()), $resumo[0]);
		$this->assertSame(array('tipo' => 'semi_livre', 'creditos' => 8, 'siglas' => array('MC---')), $resumo[1]);
		$this->assertSame(array('tipo' => 'fechada', 'creditos' => 4, 'siglas' => array('MC919')), $resumo[2]);
	}
}
