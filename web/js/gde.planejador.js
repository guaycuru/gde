var c = 0;
var nc = 21;
var ce = 0;
var nce = 0;
var id_planejado;
var periodo = '';
var periodo_nome = '';
var periodo_atual = '';
var diasEmNumeros = {dayNamesShort: ['1', '2', '3', '4', '5', '6', '7']};
var numerosEmDias = ['', 'Domingo', 'Segunda-feira', 'Ter\xE7a-feira', 'Quarta-feira', 'Quinta-feira', 'Sexta-feira', 'S\xE1bado'];
var calendario;
var planejador_arvore_tipos = new Object();
var Horarios = new Object();
var Extras = [];
var sugestor_aberto = false;
var sugestor_offset = 0;
var sugestor_institutos_carregados = false;
var sugestor_janela = null;
var sugestor_preview_source = null;
var sugestor_busca_timer = null;
var sugestor_req_seq = 0;
var InicializarPlanejador = function(id) {
	var esconder_aguarde = $.guaycuru.aguarde();
	c = 0;
	ce = 0;
	id_planejado = id;
	Horarios = new Object();
	$("#planejador_creditos").html('0');
	$("#planejador_matriculas").html('');
	for(i = 0; i <= 7; i++) {
		for(j = 0; j <= 23; j++) {
			var h = i+String('00'+j).slice(-2);
			Horarios[h] = {
				ocupado: false,
				Oferecimentos: [],
				Possiveis: []
			}
		}
	}
	$("#planejador_disciplinas").after('<div id="hmenu_all" style="display:none;" class="RMenu">' +
	'<a href="#" id="hidden_hmenu_all" style="display:none;"></a>' +
		'<ul>' +
			'<li id="hmenu_titulo"></li>' +
			'<li id="planejador_extra"><a href="#" id="planejador_extra_link">Adicionar est&aacute;gio / atividade extra-curricular</a></li>' +
			'<li id="buscar_oferecimentos"><a href="#">Pesquisar Oferecimentos</a></li>' +
			'<li id="sugerir_eletivas_horario"><a href="#">Sugerir Eletivas neste hor&aacute;rio</a></li>' +
		'</ul>' +
	'<div>');
	$("#hidden_hmenu_all").showMenu({
		opacity: 0.9,
		width: 290,
		left: true,
		leftEvent: 'mouseup',
		query: "#hmenu_all"
	});
	$.post(CONFIG_URL + 'ajax/planejador.php', {id: id, a: 'c', c: c, pp: periodo, pa: periodo_atual}, function(data) {
		if(data == false) {
			document.location = CONFIG_URL + 'planejador/'+id;
			return;
		} else if(data == 'forbidden') {
			document.location = CONFIG_URL + 'planejador/';
			return;
		}
		c = data.c;
		PlanejadorProcessarPlanejado(data.Planejado);
		PlanejadorProcessarOferecimentos(data.Oferecimentos, false);
		PlanejadorProcessarArvore(data.Arvore);
		PlanejadorProcessarExtras(data.Extras);
		esconder_aguarde();
	});
};
var PlanejadorProcessarPlanejado = function(Planejado) {
	periodo = Planejado.periodo;
	periodo_nome = Planejado.periodo_nome;
	periodo_atual = Planejado.periodo_atual;
	$("#planejador_periodo").html(Planejado.periodo_nome);
	$("#planejador_periodo_atual").html(Planejado.periodo_atual_nome);
	if(Planejado.data_matricula_inicio && Planejado.data_matricula_fim)
		$("#planejador_periodo_datas_matricula").html(Planejado.data_matricula_inicio + ' - ' + Planejado.data_matricula_fim);
	if(Planejado.data_alteracao_inicio && Planejado.data_alteracao_fim)
		$("#planejador_periodo_datas_alteracao").html(Planejado.data_alteracao_inicio + ' - ' + Planejado.data_alteracao_fim);
	$("#compartilhado_"+Planejado.compartilhado).attr('checked', true);
	$("#simulado_"+Planejado.simulado).attr('checked', true);
	$("#form_planejador_configurar > input.configurar_eliminada").remove();
	$.each(Planejado.Config, function(i, C) {
		$("#form_planejador_configurar").prepend('<input type="checkbox" name="eliminadas[]" class="configurar_eliminada" value="'+C.id+'" id="eliminada_'+C.id+'"'+((C.eliminada)?' checked="checked"':'')+' /><label for="eliminada_'+C.id+'">'+C.sigla+'</label> <input type="checkbox" name="parciais[]" class="configurar_parcial" value="'+C.id+'" id="parcial_'+C.id+'"'+((C.eliminada && C.parcial)?' checked="checked"':'')+' /><label for="parcial_'+C.id+'">Parcialmente (m&eacute;dia entre 3,00 e 5,00)</label><br />');
		$("#parcial_"+C.id).click(function() {
			if(($(this).is(':checked')) && ($("#eliminada_"+C.id).is(':checked') == false)) {
				$("#eliminada_"+C.id).attr('checked', true);
			}
		});
		$("#eliminada_"+C.id).click(function() {
			if(($(this).is(':checked') == false) && ($("#parcial_"+C.id).is(':checked'))) {
				$("#parcial_"+C.id).attr('checked', false);
			}
		});
	});
};
var PlanejadorAdicionarDisciplina = function(Disciplina) {
	if($("#psd_d"+Disciplina.semestre).length == 0) { // Ainda nao tem este semestre
		$("#planejador_disciplinas").append('	<div class="planejador_semestre">'+
'		<div class="planejador_semestre_numero">'+Disciplina.semestre+'</div>'+
'		<div id="psd_d'+Disciplina.semestre+'" class="planejador_semestre_disciplinas"></div>');
	} else if($("#psd_d"+Disciplina.semestre).parent(':hidden').length > 0) { // Semestre ta escondido (N)
		$("#psd_d"+Disciplina.semestre).parent().show();
	}
	if($("#disciplina_"+Disciplina.id).length == 0) { // Ainda nao tem esta disciplina
		var ce = (Disciplina.tem) ? '' : ' psd_vazia';
		var quinzenal = (Disciplina.quinzenal) ? ' (quinzenal)' : '';
		var AA200 = (Disciplina.obs == 'AA200') ? '<br /><strong>Depende de Autoriza&ccedil;&atilde;o (AA200)</strong>' : '';
		$("#psd_d"+Disciplina.semestre).append('<div id="disciplina_'+Disciplina.id+'" class="planejador_semestre_disciplina psd_cor_'+Disciplina.c+ce+'">'+Disciplina.sigla+' ('+Disciplina.creditos+')</div>');
		$("#planejador_disciplinas").after('<div id="menu_'+Disciplina.id+'" style="display:none;" class="RMenu">' +
'	<ul>' +
'		<li>'+Disciplina.nome+quinzenal+AA200+'</li>' +
'		<li><a href="' + CONFIG_URL + 'disciplina/'+Disciplina.id+'" target="_blank">Informa&ccedil;&otilde;es da Disciplina</a></li>' +
'	</ul>' +
'</div>');
		$("#disciplina_"+Disciplina.id).showMenu({
			opacity: 0.9,
			width: 275,
			left: true,
			query: "#menu_"+Disciplina.id
		});
	}
};
var PlanejadorPodeQuinzenais = function(OA, OB) {
	return ((OA.Disciplina.quinzenal === true) && (OB.Disciplina.quinzenal === true));
};
var PlanejadorLiBinds = {
	mouseenter: function() {
		if($(this).data('emcima')) // Previne que aconteca multiplas vezes
			return;
		$(this).data('emcima', true);
		var Oferecimento = $(this).data('Oferecimento');
		if(Oferecimento.fechado)
			return;
		if(Oferecimento.adicionado) {
			calendario.fullCalendar('removeEventSource', Oferecimento.eventSources);
			Oferecimento.eventSources.textColor = '#FFFFFF';
			Oferecimento.eventSources.backgroundColor = '#000000';
		}
		calendario.fullCalendar('addEventSource', Oferecimento.eventSources);
	},
	mouseleave: function() {
		$(this).data('emcima', false);
		var Oferecimento = $(this).data('Oferecimento');
		if(Oferecimento.adicionado) {
			calendario.fullCalendar('removeEventSource', Oferecimento.eventSources);
			Oferecimento.eventSources.textColor = '#000000';
			Oferecimento.eventSources.backgroundColor = Oferecimento.Disciplina.cor;
			calendario.fullCalendar('addEventSource', Oferecimento.eventSources);
			return;
		}
		if(!Oferecimento.fechado) { // Nao adicionei este evento, removo ele
			calendario.fullCalendar('removeEventSource', Oferecimento.eventSources);
		}
	},
	click: function(e) {
		var Oferecimento = $(this).data('Oferecimento');
		e.stopPropagation();
		if(!Oferecimento.possivel) // Nao pode ser adicionado
			return;
		if(Oferecimento.adicionado) // Ja foi adicionado
			PlanejadorRemoverOferecimento(Oferecimento, false, true, false);
		else // Ainda nao foi adicionado
			PlanejadorAdicionarOferecimento(Oferecimento, false, true);
		$(document).click(); // Fecho o menu
	}
};
// Se alguma turma ja adicionada ocupa um horario desta
var PlanejadorTemConflito = function(O) {
	var conflito = false;
	$.each(O.horarios, function(i, h) {
		$.each(Horarios[h].Oferecimentos, function(j, P) {
			if((P.id != O.id) && (!PlanejadorPodeQuinzenais(O, P)))
				conflito = true;
		});
	});
	return conflito;
};
// Libera a turma, se nada mais a impede
var PlanejadorLiberar = function(O) {
	O.possivel = ((!O.fechado) && (O.Disciplina.pode !== false) && (!PlanejadorTemConflito(O)));
	O.eventSources.textColor = (O.possivel) ? '#000000' : '#FFFFFF';
	O.eventSources.backgroundColor = (O.possivel) ? O.Disciplina.cor : '#000000';
};
var PlanejadorProcessarConflitos = function(O, P) {
	// Este ja foi adicionado ou marcado ou eh da mesma disciplina ou eh quinzenal
	if((P.adicionado) || (!P.possivel) || (P.id == O.id) || (PlanejadorPodeQuinzenais(O, P)))
		return true;
	P.possivel = false;
	P.eventSources.textColor = '#FFFFFF'; // E mudo a cor para preto
	P.eventSources.backgroundColor = '#000000'; // E mudo a cor do texto para branco
};
var PlanejadorProcessarOferecimentos = function(Oferecimentos, atualizar_conflitos) {
	var a = 0;
	var Adicionar = [];
	$.each(Oferecimentos, function(indice, Dados) {
		PlanejadorAdicionarDisciplina(Dados.Disciplina);
		var tmp = '';
		if(!Dados.Disciplina.pode) {
			if(Dados.Disciplina.obs == 'ja_cursou')
				tmp = '<li>Voc&ecirc; j&aacute; cursou esta Disciplina.</li>';
			else
				tmp = '<li>Voc&ecirc; n&atilde;o poder&aacute; cursar esta Disciplina<br />em '+periodo_nome+', pois n&atilde;o cursou um ou mais de seus pr&eacute;-requisitos.</li>';
		} else if(Dados.Disciplina.tem == false)
			tmp = '<li>Esta Disciplina n&atilde;o ser&aacute; oferecida<br />em '+periodo_nome+'.</li>';
		$("#menu_"+Dados.Disciplina.id+" ul").append(tmp);
		if(Dados.Disciplina.tem) {
			$.each(Dados.Oferecimentos, function(i, O) {
				if(O.fechado)
					O.li = '<a href="#" class="oferecimento_'+O.id+' pso_fechado">'+O.link+' FECHADO!</a>';
				else {
					var classe = (O.viola_reserva) ? ' pso_viola' : '';
					if (O.viola_reserva)
						O.link += ' -  VIOLA RESERVA!';
					O.li = '<a href="#" class="oferecimento_' + O.id + classe + '">' + O.link + '</a>';
					if (!Array.isArray(O.professores) || O.professores.length === 0)
						O.li += '<div>Docente(s) Desconhecido(s)</div>';
					for (p in O.professores) {
						var nome = O.professores[p]['nome'];
						var mediap = O.professores[p]['mediap'];
						var media1 = O.professores[p]['media1'];
						var media2 = O.professores[p]['media2'];
						var media3 = O.professores[p]['media3'];
						O.li += '<div>' + nome + '</div>' +
							'<div class="planejador_estrelas">' +
							'<div class="planejador_estrelas1">Geral<br />' +
							((mediap > 0) ? '<div class="estrelas" style="width: ' + mediap + 'px;">' : '<div class=\"estrelas_nd\">') + '&nbsp;</div>' +
							'</div>' +
							'<div class="planejador_estrelas2">Coer&ecirc;ncia<br />' +
							((media1 > 0) ? '<div class="estrelas" style="width: ' + media1 + 'px;">' : '<div class=\"estrelas_nd\">') + '&nbsp;</div>' +
							'</div>' +
							'<div class="planejador_estrelas3">Aprendizado<br />' +
							((media2 > 0) ? '<div class="estrelas" style="width: ' + media2 + 'px;">' : '<div class=\"estrelas_nd\">') + '&nbsp;</div>' +
							'</div>' +
							'<div class="planejador_estrelas4">Facilidade<br />' +
							((media3 > 0) ? '<div class="estrelas" style="width: ' + media3 + 'px;">' : '<div class=\"estrelas_nd\">') + '&nbsp;</div>' +
							'</div>' +
							'</div>' +
							'<div class="planejador_estrelas_fim"></div>';
					}
				}
				O.Disciplina = Dados.Disciplina;
				$("#menu_"+Dados.Disciplina.id+" ul").append('<li id="li_oferecimento_'+O.id+'" class="planejador_oferecimento">' + O.li + '</li>');
				$("#li_oferecimento_"+O.id).bind(PlanejadorLiBinds);
				$("#li_oferecimento_"+O.id).data('Oferecimento', O);
				$("a.oferecimento_"+O.id).click(function(e) {
					e.stopPropagation();
					$(this).parent().click();
					return false;
				});
				$.each(O.horarios, function(i, h) { // Adiciona este as listas de possiveis
					if(atualizar_conflitos) {
						$.each(Horarios[h].Oferecimentos, function(j, P) {
							PlanejadorProcessarConflitos(P, O);
						});
					}
					Horarios[h].Possiveis.splice(Horarios[h].Possiveis.length, 0, O);
				});
				if(O.adicionado) // Adiciona este Oferecimento caso ele ja tenha sido adicionado no planejador anteriormente
					Adicionar[a++] = O;
			});
		}
	});
	$.each(Adicionar, function(i, O) {
		PlanejadorAdicionarOferecimento(O, true, false);
	});
};
var PlanejadorAdicionarOferecimento = function(Oferecimento, sources, salvar) {
	if(salvar) {
		var tmp = $("#planejador_matriculas").CarregandoL();
		$.post(CONFIG_URL + 'ajax/planejador.php', {a: 'a', id: id_planejado, o: Oferecimento.id}, function(res) {
			tmp.remove();
			if(res.ok == false) {
				//PlanejadorRemoverOferecimento(Oferecimento, true, false);
				window.location.reload();
				return;
			} else {
				if(res.Removido !== false)
					PlanejadorRemoverOferecimento($("#li_oferecimento_"+res.Removido.id).data('Oferecimento'), true, false, true);
				PlanejadorProcessarArvore(res.Arvore);
				SugestorAtualizarSeAberto();
			}
		});
	}
	if(sources) // Tambem tenho que adicionar os eventos
		calendario.fullCalendar('addEventSource', Oferecimento.eventSources);
	var Disciplina = Oferecimento.Disciplina;
	Oferecimento.adicionado = true;
	$.each(Oferecimento.horarios, function(i, h) { // Para cada horario deste oferecimento
		Horarios[h].ocupado = true;
		Horarios[h].Oferecimentos.splice(Horarios[h].Oferecimentos.length, 0, Oferecimento); // Adiciono este oferecimento ao horario
		$.each(Horarios[h].Possiveis, function(j, P) { // Marco todos os possiveis como impossibilitados
			PlanejadorProcessarConflitos(Oferecimento, P);
		});
	});
	$("a.oferecimento_"+Oferecimento.id).html("Remover "+Oferecimento.link);
	$("#disciplina_"+Oferecimento.Disciplina.id).addClass('psd_adicionada');
	$("#planejador_creditos").html(parseInt($("#planejador_creditos").html()) + parseInt(Disciplina.creditos));
	$("#planejador_matriculas").append('<div id="matricula_'+Oferecimento.id+'" class="matricula_conjunto mtr_cor_'+Oferecimento.Disciplina.c+'"><div class="matricula_sigla">'+Disciplina.sigla+' '+Oferecimento.turma+' ('+Disciplina.creditos+')</div></div>');
	PlanejadorBindMostrarInfo($("#matricula_"+Oferecimento.id), Oferecimento);
	$("#matricula_"+Oferecimento.id).bind('mouseenter mouseleave click', function(e) {
		if(e.type == 'click') {
			PlanejadorRemoverOferecimento(Oferecimento, true, true, false);
			$("#li_oferecimento_"+Oferecimento.id).triggerHandler('mouseleave');
		} else
			$("#li_oferecimento_"+Oferecimento.id).triggerHandler(e);
	});
};
var PlanejadorRemoverOferecimento = function(Oferecimento, sources, salvar, automatico) {
	if(salvar) {
		var tmp = $("#planejador_matriculas").CarregandoL();
		$.post(CONFIG_URL + 'ajax/planejador.php', {id: id_planejado, a: 'r', o: Oferecimento.id}, function(res) {
			tmp.remove();
			if(res.ok == false) {
				//PlanejadorAdicionarOferecimento(Oferecimento, true, false);
				window.location.reload();
				return;
			} else {
				PlanejadorProcessarArvore(res.Arvore);
				SugestorAtualizarSeAberto();
			}
		});
	}
	if(sources) // Tambem tenho que remover os eventos
		calendario.fullCalendar('removeEventSource', Oferecimento.eventSources);
	$.each(Oferecimento.horarios, function(i, h) { // Para cada horario deste oferecimento
		Horarios[h].Oferecimentos = $.grep(Horarios[h].Oferecimentos, function(O) { // Remove este oferecimento deste horario
			return (O.id != Oferecimento.id);
		});
		Horarios[h].ocupado = (Horarios[h].Oferecimentos.length > 0);
	});
	$.each(Oferecimento.horarios, function(i, h) { // So depois de sair de todos os horarios eh que da pra saber quem ficou livre
		$.each(Horarios[h].Possiveis, function(j, P) {
			if((!P.possivel) && (!P.adicionado))
				PlanejadorLiberar(P);
		});
	});
	$("#matricula_"+Oferecimento.id).remove();
	$("a.oferecimento_"+Oferecimento.id).html(Oferecimento.link);
	$("#planejador_creditos").html(parseInt($("#planejador_creditos").html()) - parseInt(Oferecimento.Disciplina.creditos));
	if(automatico === false)
		$("#disciplina_"+Oferecimento.Disciplina.id).removeClass('psd_adicionada');
	Oferecimento.adicionado = false;
	PlanejadorLiberar(Oferecimento);
};
var PlanejadorProcessarArvore = function(Arvore) {
	$("#planejador_cp").html(Arvore.cp);
	$("#planejador_cpf").html(Arvore.cpf);
	$("#planejador_integralizacao").html(Arvore.integralizacao);
	$.each(Arvore.tipos, function(s, t) {
		planejador_arvore_tipos[s] = t;
	});
	if((Arvore.cp == '1,0000') && ($("#span_cp1").length == 0))
		$("#planejador_disciplinas").prepend('<span id="span_cp1"><strong>N&atilde;o falta nenhuma Disciplina para voc&ecirc; cursar...</strong><br />Infelizmente o GDE (ainda) n&atilde;o tem suporte<br />a planejamento do <i>futuro fora da Unicamp</i>...<br />Boa sorte! :)<br /><br /><span>');
};
var PlanejadorProcessarExtras = function(Lista) {
	$.each(Lista, function(i, E) {
		var x = -1;
		$.each(Extras, function(j, X) {
			if(X.nome == E.title) {
				x = j;
				return true;
			}
		});
		if(x == -1)
			x = PlanejadorCriarNovoExtra(E.title);
		PlanejadorAdicionarExtra(E, x);
	});
};
var PlanejadorAdicionarExtraPopUp = function(dia, hr1, hr2) {
	$("#extra_dia_da_semana").val(dia);
	$("#extra_horario1").val(hr1+':00');
	$("#extra_horario2").val(hr2+':00');
	$("#link_novo_extra").click();
	return false;
};
var PlanejadorAdicionarExtraPopUpFechar = function(botao) {
	if(botao == 'salvar') {
		if(($("#extra_lista_nomes").val() == '-1') && ($("#extra_novo_nome").val().length < 2)) {
			$.guaycuru.confirmacao('O nome informado &eacute; inv&aacute;lido!');
			return false;
		} else if($("#extra_horario1").val().search(/^[0-2]?\d\:[0-5]\d$/) == -1) {
			$.guaycuru.confirmacao('Formato de hora inicial inv&aacute;lido!');
			return false;
		} else if($("#extra_horario2").val().search(/^[0-2]?\d\:[0-5]\d$/) == -1) {
			$.guaycuru.confirmacao('Formato de hora final inv&aacute;lido!');
			return false;
		} else {
			if($("#extra_lista_nomes").val() == '-1')
				var e = PlanejadorCriarNovoExtra($("#extra_novo_nome").val());
			else
				var e = $("#extra_lista_nomes").val();
			$.post(CONFIG_URL + 'ajax/planejador.php', {id: id_planejado, a: 'ae', c: Extras[e].cor, nome: Extras[e].nome, dia: $("#extra_dia_da_semana").val(), inicio: $("#extra_horario1").val()+':00', fim: $("#extra_horario2").val()+':00'}, function(res) {
				if(res && res.ok) {
					PlanejadorAdicionarExtra(res.c ? res.c : '');
					SugestorAtualizarSeAberto();
				} else {
					if (res.error)
						var msg = res.error;
					else
						var msg = 'Ocorreu um erro inesperado. Por favor, tente novamente mais tarde.';
					$.guaycuru.confirmacao(msg);
				}
			});
		}
	}
	$("#extra_novo_nome").val('');
	$("#extra_dia_da_semana").val('');
	$("#extra_horario1").val('');
	$("#extra_horario2").val('');
	$.fancybox.close();
};
var PlanejadorCriarNovoExtra = function(nome) {
	var e = Extras.length;
	if(ce >= nce)
		ce = -1;
	Extras[e] = {
		id: e,
		nome: nome,
		cor: ce++
	};
	$("#extra_lista_nomes").append('<option value="'+e+'">'+nome+'</option>');
	$("#extra_lista_nomes").val(e);
	$("#extra_novo_nome").hide();
	return e;
};
var PlanejadorAdicionarExtra = function(event, e) {
	calendario.fullCalendar('renderEvent', event);
};
var PlanejadorRemoverExtra = function(event) {
	calendario.fullCalendar('removeEvents', event.id);
};
var PlanejadorAdicionarEletiva = function(id, after, onError) {
	if(id == undefined)
		return;
	var esconde = $.guaycuru.aguarde();
	$("#sigla_eletiva").val("");
	$.post(CONFIG_URL + 'ajax/planejador.php', {id: id_planejado, a: 'c', c: c, d: id}, function(data) {
		if(data == false) {
			window.location.reload();
			return;
		}
		PlanejadorProcessarOferecimentos(data.Oferecimentos, true);
		if(nc > 0)
			c = (c + 1) % nc;
		if(after)
			after();
		esconde();
	}).fail(function() {
		esconde();
		if(onError)
			onError();
	});
};
var SugestorEscapeHtml = function(str) {
	if(str === null || str === undefined)
		return '';
	return String(str)
		.replace(/&/g, '&amp;')
		.replace(/</g, '&lt;')
		.replace(/>/g, '&gt;')
		.replace(/"/g, '&quot;')
		.replace(/'/g, '&#39;');
};
var SugestorLimparPreview = function() {
	if(sugestor_preview_source !== null) {
		calendario.fullCalendar('removeEventSource', sugestor_preview_source);
		sugestor_preview_source = null;
	}
};
var SugestorAtualizarSeAberto = function() {
	if(sugestor_aberto)
		PlanejadorBuscarSugestoes(false);
};
var SugestorRenderizarJanela = function() {
	var $el = $("#sugestor_filtro_horario");
	if(!sugestor_janela) {
		$el.hide().empty();
		return;
	}
	var diaNome = numerosEmDias[sugestor_janela.dia] || ('Dia ' + sugestor_janela.dia);
	var faixa = sugestor_janela.hora_inicio + ':00 &agrave;s ' + (sugestor_janela.hora_fim + 1) + ':00';
	$el.html(
		'<span>Filtrando pelo hor&aacute;rio selecionado: <strong>' + SugestorEscapeHtml(diaNome) + ' (' + faixa + ')</strong></span> ' +
		'<a href="#" id="sugestor_limpar_janela">Limpar filtro de hor&aacute;rio</a>'
	).show();
	$("#sugestor_limpar_janela").click(function(e) {
		e.preventDefault();
		sugestor_janela = null;
		SugestorRenderizarJanela();
		PlanejadorBuscarSugestoes(false);
	});
};
var SugestorRenderizarResumo = function(data) {
	var $resumo = $("#sugestor_resumo_curriculo");
	if(!data.tem_eletivas_curriculo || !data.eletivas_faltantes || data.eletivas_faltantes.length === 0) {
		var complemento = ($("#sugestor_tipo").val() === 'todas')
			? ' Exibindo disciplinas extra-curriculares do campus <strong>' + SugestorEscapeHtml(data.campus_nome) + '</strong>.'
			: '';
		$resumo.html(
			'Nenhum cr&eacute;dito de eletiva pendente no curr&iacute;culo (ou cat&aacute;logo sem blocos de eletivas).' + complemento
		);
		return;
	}
	var partes = [];
	$.each(data.eletivas_faltantes, function(i, bl) {
		if(bl.tipo === 'livre') {
			partes.push('<strong>' + parseInt(bl.creditos, 10) + ' cr. livres</strong>');
		} else if(bl.tipo === 'semi_livre') {
			var padroes = bl.siglas.slice(0, 4).join(', ');
			if(bl.siglas.length > 4)
				padroes += '...';
			partes.push('<strong>' + parseInt(bl.creditos, 10) + ' cr. semi-livres</strong> (' + SugestorEscapeHtml(padroes) + ')');
		} else {
			var exemplo = bl.siglas.slice(0, 4).join(', ');
			if(bl.siglas.length > 4)
				exemplo += ' +' + (bl.siglas.length - 4);
			partes.push('<strong>' + parseInt(bl.creditos, 10) + ' cr. fechadas</strong> (' + SugestorEscapeHtml(exemplo) + ')');
		}
	});
	$resumo.html('Eletivas faltantes no curr&iacute;culo: ' + partes.join(' &bull; '));
};
var SugestorPopularInstitutos = function(institutos) {
	if(sugestor_institutos_carregados)
		return;
	var $sel = $("#sugestor_instituto");
	var atual = $sel.val();
	$sel.empty().append('<option value="0">Todos do campus</option>');
	$.each(institutos || [], function(i, inst) {
		var rotulo = inst.sigla + (inst.nome ? ' - ' + inst.nome : '');
		$sel.append('<option value="' + parseInt(inst.id, 10) + '">' + SugestorEscapeHtml(rotulo) + '</option>');
	});
	if(atual)
		$sel.val(atual);
	sugestor_institutos_carregados = true;
};
var SugestorAdicionarTurma = function(disc, turma, $btn) {
	SugestorLimparPreview();
	$btn.prop('disabled', true).text('Adicionando...');
	var concluir = function() {
		var $li = $("#li_oferecimento_" + turma.id);
		if($li.length === 0) {
			SugestorAtualizarSeAberto();
			return;
		}
		var O = $li.data('Oferecimento');
		if(!O) {
			SugestorAtualizarSeAberto();
			return;
		}
		if(O.adicionado) {
			SugestorAtualizarSeAberto();
			return;
		}
		if(!O.possivel) {
			$.guaycuru.confirmacao('Esta turma conflita com um hor&aacute;rio j&aacute; ocupado na sua grade.');
			$btn.prop('disabled', false).text('+ Adicionar');
			SugestorAtualizarSeAberto();
			return;
		}
		PlanejadorAdicionarOferecimento(O, true, true);
	};
	if($("#li_oferecimento_" + turma.id).length > 0) {
		concluir();
	} else {
		PlanejadorAdicionarEletiva(disc.id, concluir, function() {
			$btn.prop('disabled', false).text('+ Adicionar');
			$.guaycuru.confirmacao('Erro ao carregar a disciplina. Por favor, tente novamente.');
		});
	}
};
var SugestorRenderizarCard = function(disc) {
	var $card = $('<div class="sugestor_card"></div>');
	var $cab = $('<div class="sugestor_card_cabecalho"></div>');
	var tituloHtml = '<a href="' + SugestorEscapeHtml(disc.url) + '" target="_blank" rel="noopener noreferrer" class="sugestor_sigla">' +
		SugestorEscapeHtml(disc.sigla) + '</a> ' +
		'<span class="sugestor_nome">' + SugestorEscapeHtml(disc.nome) + '</span> ' +
		'<span class="sugestor_creditos">(' + parseInt(disc.creditos, 10) + ' cr.)</span>';
	$cab.append('<div class="sugestor_card_titulo">' + tituloHtml + '</div>');

	var $badges = $('<div class="sugestor_badges"></div>');
	var catTexto = disc.categoria_label + (disc.regra && disc.categoria === 'semi_livre' ? ' (' + disc.regra + ')' : '');
	$badges.append('<span class="sugestor_badge sugestor_badge_' + SugestorEscapeHtml(disc.categoria) + '">' + SugestorEscapeHtml(catTexto) + '</span>');
	if(disc.instituto_sigla)
		$badges.append('<span class="sugestor_badge sugestor_badge_inst" title="' + SugestorEscapeHtml(disc.instituto_nome || '') + '">' + SugestorEscapeHtml(disc.instituto_sigla) + '</span>');
	if(disc.quinzenal)
		$badges.append('<span class="sugestor_badge sugestor_badge_info">Quinzenal</span>');
	if(disc.aa200)
		$badges.append('<span class="sugestor_badge sugestor_badge_aviso" title="Depende de autoriza&ccedil;&atilde;o (AA200)">AA200</span>');
	$cab.append($badges);
	$card.append($cab);

	var $turmas = $('<div class="sugestor_turmas"></div>');
	$.each(disc.turmas || [], function(j, turma) {
		var $linha = $('<div class="sugestor_turma"></div>');
		if(turma.viola_reserva)
			$linha.addClass('sugestor_turma_viola');

		var profsTxt = 'Docente(s) desconhecido(s)';
		var melhorMediap = -1;
		if(turma.professores && turma.professores.length > 0) {
			var nomes = [];
			$.each(turma.professores, function(k, p) {
				nomes.push(p.nome);
				if(p.mediap > melhorMediap)
					melhorMediap = p.mediap;
			});
			profsTxt = nomes.join(', ');
		}

		var infoHtml = '<div class="sugestor_turma_info">' +
			'<span class="sugestor_turma_cod">Turma ' + SugestorEscapeHtml(turma.turma) + '</span>' +
			'<span class="sugestor_turma_hor">' + SugestorEscapeHtml(turma.horarios_texto) + '</span>' +
			'<span class="sugestor_turma_vagas">' + parseInt(turma.vagas, 10) + ' vaga(s)</span>' +
			(turma.viola_reserva ? '<span class="sugestor_badge sugestor_badge_erro">Viola reserva</span>' : '') +
			'<div class="sugestor_turma_prof">' + SugestorEscapeHtml(profsTxt) +
			(melhorMediap > 0 ? ' <span class="sugestor_estrelas_inline" title="Avalia&ccedil;&atilde;o geral"><span class="estrelas" style="width: ' + parseInt(melhorMediap, 10) + 'px;">&nbsp;</span></span>' : '') +
			'</div>' +
			'</div>';
		$linha.append(infoHtml);

		var $btn = $('<button type="button" class="sugestor_btn_add">+ Adicionar</button>');
		$btn.click(function(e) {
			e.stopPropagation();
			SugestorAdicionarTurma(disc, turma, $btn);
		});
		$linha.append($btn);

		if(turma.events && turma.events.length > 0) {
			$linha.bind({
				mouseenter: function() {
					SugestorLimparPreview();
					sugestor_preview_source = {
						events: turma.events,
						editable: false,
						color: '#2E6E9E',
						textColor: '#FFFFFF'
					};
					calendario.fullCalendar('addEventSource', sugestor_preview_source);
				},
				mouseleave: function() {
					SugestorLimparPreview();
				}
			});
		}

		$turmas.append($linha);
	});
	$card.append($turmas);
	return $card;
};
var PlanejadorAbrirSugestor = function(janela) {
	sugestor_aberto = true;
	if(janela !== undefined) {
		sugestor_janela = janela;
		SugestorRenderizarJanela();
	}
	$("#planejador_sugestor").slideDown('fast');
	PlanejadorBuscarSugestoes(false);
};
var PlanejadorBuscarSugestoes = function(anexar) {
	SugestorLimparPreview();
	if(!anexar) {
		sugestor_offset = 0;
		$("#sugestor_resultados").html('<div class="sugestor_vazio"><img src="' + CONFIG_URL + 'web/images/loading.gif" alt="..." /> Buscando eletivas compat&iacute;veis com sua grade e seu campus...</div>');
		$("#sugestor_rodape").hide().find(".sugestor_erro_paginacao").remove();
	} else {
		$("#sugestor_rodape .sugestor_erro_paginacao").remove();
		$("#sugestor_carregar_mais").prop('disabled', true).text('Carregando...');
	}

	var seq = ++sugestor_req_seq;
	var params = {
		a: 'se',
		id: id_planejado,
		tipo: $("#sugestor_tipo").val(),
		instituto: $("#sugestor_instituto").val(),
		creditos: $("#sugestor_creditos").val(),
		turno: $("#sugestor_turno").val(),
		busca: $("#sugestor_busca").val(),
		ordem: $("#sugestor_ordem").val(),
		ocultar_viola_reserva: $("#sugestor_ocultar_reserva").is(':checked') ? 't' : 'f',
		ocultar_aa200: $("#sugestor_ocultar_aa200").is(':checked') ? 't' : 'f',
		incluir_sem_horario: $("#sugestor_sem_horario").is(':checked') ? 't' : 'f',
		offset: sugestor_offset
	};
	if(sugestor_janela) {
		params.dia = sugestor_janela.dia;
		params.hora_inicio = sugestor_janela.hora_inicio;
		params.hora_fim = sugestor_janela.hora_fim;
	}

	$.post(CONFIG_URL + 'ajax/planejador.php', params, function(data) {
		if(seq !== sugestor_req_seq)
			return;
		$("#sugestor_carregar_mais").prop('disabled', false).text('Carregar mais eletivas');

		if(!data || data.ok === false) {
			var msg = (data && data.erro) ? SugestorEscapeHtml(data.erro) : 'N&atilde;o foi poss&iacute;vel carregar sugest&otilde;es de eletivas.';
			$("#sugestor_resultados").html('<div class="sugestor_vazio">' + msg + '</div>');
			$("#sugestor_contador").text('');
			$("#sugestor_rodape").hide();
			return;
		}

		if(data.periodo_nome)
			$("#sugestor_periodo_badge").text(data.periodo_nome).show();
		$("#sugestor_campus_badge").text('Campus: ' + data.campus_nome);
		SugestorPopularInstitutos(data.institutos);
		SugestorRenderizarResumo(data);

		if(data.total_disciplinas === 0) {
			if(data.periodo_sem_oferecimentos) {
				$("#sugestor_contador").text('Nenhum oferecimento sincronizado para ' + (data.periodo_nome || 'este per\u00edodo') + '.');
				$("#sugestor_resultados").html(
					'<div class="sugestor_vazio">O caderno de hor&aacute;rios de <strong>' + SugestorEscapeHtml(data.periodo_nome || '') + '</strong> ainda n&atilde;o possui oferecimentos abertos sincronizados no GDE.</div>'
				);
			} else if((!data.tem_eletivas_curriculo) && ($("#sugestor_tipo").val() !== 'todas')) {
				$("#sugestor_contador").text('Sem blocos de eletivas pendentes no seu curr\u00edculo.');
				$("#sugestor_resultados").html(
					'<div class="sugestor_vazio">Voc&ecirc; j&aacute; cumpriu todos os cr&eacute;ditos de eletivas do seu cat&aacute;logo (ou seu curso n&atilde;o possui blocos de eletivas pendentes). ' +
					'Se quiser explorar disciplinas extra-curriculares de <strong>' + SugestorEscapeHtml(data.campus_nome) + '</strong>, altere o filtro <strong>Tipo</strong> para &ldquo;Todas do meu campus (incl. extra-curriculares)&rdquo;.</div>'
				);
			} else {
				$("#sugestor_contador").text('Nenhuma eletiva encontrada com os filtros atuais.');
				$("#sugestor_resultados").html(
					'<div class="sugestor_vazio">Nenhuma eletiva do campus <strong>' + SugestorEscapeHtml(data.campus_nome) + '</strong> encaixou na sua grade com os filtros atuais. ' +
					'Tente ajustar o turno, instituto, tipo de eletiva ou desmarcar &ldquo;Ocultar viola&ccedil;&atilde;o de reserva&rdquo;.</div>'
				);
			}
			$("#sugestor_rodape").hide();
			return;
		}

		$("#sugestor_contador").html(
			'Encontradas <strong>' + data.total_disciplinas + '</strong> disciplina(s) (' + data.total_turmas + ' turma(s)) em <strong>' +
			SugestorEscapeHtml(data.campus_nome) + '</strong> que encaixam na sua grade.'
		);

		var $res = $("#sugestor_resultados");
		if(!anexar)
			$res.empty();

		$.each(data.sugestoes || [], function(i, disc) {
			$res.append(SugestorRenderizarCard(disc));
		});

		sugestor_offset = data.offset + (data.sugestoes ? data.sugestoes.length : 0);
		if(data.tem_mais)
			$("#sugestor_rodape").show();
		else
			$("#sugestor_rodape").hide();
	}).fail(function() {
		if(seq !== sugestor_req_seq)
			return;
		$("#sugestor_carregar_mais").prop('disabled', false).text('Carregar mais eletivas');
		if(anexar) {
			$("#sugestor_rodape .sugestor_erro_paginacao").remove();
			$("#sugestor_rodape").prepend('<div class="sugestor_erro_paginacao sugestor_vazio" style="margin-bottom: 6px;">Erro ao carregar mais sugest&otilde;es. Tente novamente.</div>').show();
		} else {
			sugestor_offset = 0;
			$("#sugestor_rodape").hide();
			$("#sugestor_resultados").html('<div class="sugestor_vazio">Erro ao buscar sugest&otilde;es. Por favor, tente novamente.</div>');
		}
	});
};
var PlanejadorBindMostrarInfo = function(elemento, Oferecimento) {
	var DivTip = $("#planejador_divtip");
	elemento.bind({
		mouseenter: function() {
			var ori = elemento.offset();
			var off = {top: ori.top + elemento.outerHeight(), left: ori.left};
			
			if(Oferecimento.total == '-1') {
				Oferecimento.total = '?';
				var qts_amigos = '?';
				$.post(CONFIG_URL + 'ajax/planejador.php', {a: 'cd', id: id_planejado, oid: Oferecimento.id}, function(data) {
					Oferecimento.total = data.total;
					Oferecimento.Amigos = data.Amigos;
					$("#divtip_amigos").html(Oferecimento.Amigos.length);
					$("#divtip_total").html(Oferecimento.total);
					$("#divtip_lista_amigos").html(Oferecimento.Amigos.join(', '));
				});
			} else
				var qts_amigos = Oferecimento.Amigos.length;

			$("#divtip_disciplina").html(Oferecimento.Disciplina.nome);
			$("#divtip_professor").html(Oferecimento.professor);
			$("#divtip_tipo").html(planejador_arvore_tipos[Oferecimento.Disciplina.id]);
			$("#divtip_viola").html((Oferecimento.viola_reserva) ? '<strong>Sim</strong>' : 'N&atilde;o');
			$("#divtip_AA200").html((Oferecimento.Disciplina.obs == 'AA200') ? '<strong>Sim</strong>' : 'N&atilde;o');
			$("#divtip_amigos").html(qts_amigos);
			$("#divtip_total").html(Oferecimento.total);
			$("#divtip_lista_amigos").html(Oferecimento.Amigos.join(', '));
			$("#divtip_vagas").html(Oferecimento.vagas);
			
			if(DivTip.is(':visible'))
				clearTimeout(DivTip.data('id_timeout'));
			else
				DivTip.show('fast'); // Mostra
			
			DivTip.offset(off); // Seta a posicao
		},
		mouseleave: function() {
			var id_timeout = setTimeout(function(){
				DivTip.hide('fast');
			}, 300);
			DivTip.data('id_timeout', id_timeout);
		}
	});
};
$(document).ready(function() {
	calendario = $('#planejador_calendario').fullCalendar({
		header: {
			left: '',
			center: '',
			right: ''
		},
		columnFormat: {
			week: "ddd"
		},
		defaultView: 'agendaWeek',
		selectable: true,
		selectHelper: false,
		editable: true,
		allDaySlot: false,
		allDayDefault: false,
		ignoreTimezone: true,
		year: 2003,
		month: 11,
		slotMinutes: 60,
		height: 403,
		//aspectRatio: 0.8,
		firstDay: 1,
		firstHour: 7,
		minTime: 7,
		axisFormat: 'H:mm',
		timeFormat: 'H:mm{ - H:mm}',
		weekends: false,
		weekendDays: [0],
		dayNames: ['Domingo', 'Segunda', 'Ter\xE7a', 'Quarta', 'Quinta', 'Sexta', 'S\xE1bado'],
		dayNamesShort: ['Dom', 'Seg', 'Ter', 'Quar', 'Qui', 'Sex', 'S\xE1b'],
		eventTextColor: '#000000',
		eventClick: function(event, jsEvent) {
			if(!event.editable) { // Somente para oferecimentos...
				var Oferecimento = $("#li_oferecimento_"+event.id).data('Oferecimento');
				PlanejadorRemoverOferecimento(Oferecimento, true, true, false);
			} else {
				$.post(CONFIG_URL + 'ajax/planejador.php', {id: id_planejado, a: 're', ide: event.id.replace('extra_', '')}, function(res) {
					if(res && res.ok) {
						PlanejadorRemoverExtra(event);
						SugestorAtualizarSeAberto();
					} else {
						if (res.error)
							var msg = res.error;
						else
							var msg = 'Ocorreu um erro inesperado. Por favor, tente novamente mais tarde.';
						$.guaycuru.confirmacao(msg);
					}
				});
			}
		},
		eventResize: function(event, dayDelta, minuteDelta, revertFunc) {
			if(($.fullCalendar.formatDate(event.start, 'd') != $.fullCalendar.formatDate(event.end, 'd')) && ($.fullCalendar.formatDate(event.end, 'H') != 0))
				revertFunc();
			else {
				$.post(CONFIG_URL + 'ajax/planejador.php', {id: id_planejado, a: 'ee', ide: event.id.replace('extra_', ''), t: 'r', dd: dayDelta, md: minuteDelta}, function(res) {
					if(!res || !res.ok) {
						if (res.error)
							var msg = res.error;
						else
							var msg = 'Ocorreu um erro inesperado. Por favor, tente novamente mais tarde.';
						$.guaycuru.confirmacao(msg);
						revertFunc();
					} else {
						SugestorAtualizarSeAberto();
					}
				});
			}
		},
		eventDrop: function(event, dayDelta, minuteDelta, allDay, revertFunc) {
			if(($.fullCalendar.formatDate(event.start, 'd') != $.fullCalendar.formatDate(event.end, 'd')) && ($.fullCalendar.formatDate(event.end, 'H') != 0))
				revertFunc();
			else {
				$.post(CONFIG_URL + 'ajax/planejador.php', {id: id_planejado, a: 'ee', ide: event.id.replace('extra_', ''), t: 'd', dd: dayDelta, md: minuteDelta}, function(res) {
					if(!res || !res.ok) {
						if (res.error)
							var msg = res.error;
						else
							var msg = 'Ocorreu um erro inesperado. Por favor, tente novamente mais tarde.';
						$.guaycuru.confirmacao(msg);
						revertFunc();
					} else {
						SugestorAtualizarSeAberto();
					}
				});
			}
		},
		select: function(startDate, endDate, allDay, jsEvent) {
			var d = $.fullCalendar.formatDate(startDate, 'ddd', diasEmNumeros);
			var hr1 = parseInt($.fullCalendar.formatDate(startDate, 'H', diasEmNumeros));
			var hr2 = parseInt($.fullCalendar.formatDate(endDate, 'H', diasEmNumeros)) - 1;
			var foi = new Object;
			
			// Limpa o menu
			$("#hmenu_all li").not("#hmenu_titulo, #planejador_extra, #buscar_oferecimentos, #sugerir_eletivas_horario").each(function() {
				$(this).remove();
			});
			
			if(hr1 == hr2) {
				$("#hmenu_titulo").html('Oferecimentos para '+numerosEmDias[d]+' &agrave;s '+hr1+':00');
				
				$('#buscar_oferecimentos').show();
			} else {
				$("#hmenu_titulo").html('Oferecimentos para '+numerosEmDias[d]+' das '+hr1+':00 &agrave;s '+(hr2+1)+':00');
				
				//Nao existe busca implementada para um periodo de horarios, logo escondemos a pesquisa
				$('#buscar_oferecimentos').hide();
			}
			
			var qts = 0;
			for(i = hr1; i <= hr2; i++) {
				var h = d + ((i < 10) ? '0' : '') + i;
				$.each(Horarios[h].Possiveis, function(j, P) {
					if(foi[P.id])
						return true;
					foi[P.id] = true;
					qts++;
					$("#planejador_extra").before('<li id="li_hoferecimento_'+P.id+'" class="planejador_oferecimento">' + P.li + '</li>');
					$("#li_hoferecimento_"+P.id).bind('mouseenter mouseleave click', function(e) {
						$("#li_oferecimento_"+P.id).triggerHandler(e);
					});
				});
			}
			if(qts == 0)
				$("#planejador_extra").before('<li style="font-style: italic;">Nenhum oferecimento dispon&iacute;vel para o hor&aacute;rio selecionado.</li>');
			
			$("#planejador_extra").unbind('click');
			$("#planejador_extra").click(function(e) {
				$(document).click();
				PlanejadorAdicionarExtraPopUp(d-1, hr1, hr2+1);
				e.stopPropagation();
				return false;
			});
			
			//Abre a pagina de busca de oferecimentos no horario selecionado
			$("#buscar_oferecimentos").unbind('click');
			$('#buscar_oferecimentos').click(function() {
				window.open(CONFIG_URL + 'busca/?t=tab_oferecimentos&periodo='+periodo+'&dia='+d+'&horario='+hr1+'&resultados_pagina=20&buscar=+#tab_oferecimentos');
			});

			// Abre o sugestor de eletivas ja filtrado para o horario selecionado
			$("#sugerir_eletivas_horario").unbind('click');
			$("#sugerir_eletivas_horario").click(function(e) {
				e.preventDefault();
				$(document).click();
				var hr2Sug = (endDate && startDate && endDate.getTime() > startDate.getTime())
					? new Date(endDate.getTime() - 1).getHours()
					: hr1;
				PlanejadorAbrirSugestor({dia: parseInt(d, 10), hora_inicio: hr1, hora_fim: hr2Sug});
				$('html, body').animate({scrollTop: $("#planejador_sugestor").offset().top - 20}, 250);
				e.stopPropagation();
				return false;
			});
			
			$("#hidden_hmenu_all").triggerHandler(jsEvent); // Abre o menu
		},
		eventAfterRender: function(event, element, view) {
			if(parseInt($.fullCalendar.formatDate(event.start, 'H')) == parseInt($.fullCalendar.formatDate(event.end, 'H')) - 1) {
				element.find('div.fc-event-time').hide();
				element.find('div.fc-event-content').html(event.title).css('font-size', '0.9em');
			}
		}
	});
	$("#toggle_integralizacao").click(function() {
		if($("#planejador_integralizacao").is(':hidden')) {
			$(this).html("Ocultar Integraliza&ccedil;&atilde;o Planejada");
			$("#planejador_integralizacao").show();
		} else {
			$(this).html("Mostrar Integraliza&ccedil;&atilde;o Planejada");
			$("#planejador_integralizacao").hide();
		}
		return false;
	});
	$("#toggle_configurar").click(function() {
		$("#planejador_configurar").toggle();
		return false;
	});
	$("#form_planejador_configurar").submit(function() {
		var aguarde = $.guaycuru.aguarde();
		var c = 0;
		var p = 0;
		var config = [];
		var parciais = [];
		$(this).find("input.configurar_eliminada:checked").each(function(i, e) {
			config[c++] = $(e).val();
		});
		$(this).find("input.configurar_parcial:checked").each(function(i, e) {
			parciais[p++] = $(e).val();
		});
		$.post(CONFIG_URL + 'ajax/planejador.php', {a: 'f', id: id_planejado, 'conf[]': config, 'parciais[]': parciais}, function(data) {
			window.location.reload();
		});
		return false;
	});
	$("#compartilhado_t, #compartilhado_f").click(function() {
		var v = $(this).val();
		var tmp = $(this).CarregandoL();
		$.post(CONFIG_URL + 'ajax/planejador.php', {id: id_planejado, a: 'm', v: v}, function(res) {
			if(res == false)
				$("#compartilhado_"+((v == 'f')?'t':'f')).attr('checked', 'checked');
			tmp.remove();
		});
	});
	$("#simulado_t, #simulado_f").click(function() {
		var v = $(this).val();
		$(this).CarregandoL();
		$.post(CONFIG_URL + 'ajax/planejador.php', {id: id_planejado, a: 's', v: v}, function(res) {
			if(res == false)
				$("#simulado_"+((v == 'f')?'t':'f')).attr('checked', 'checked');
			window.location.reload();
		});
	});
	$("#link_novo_extra").fancybox({
		'autoDimensions' : true,
		'hideOnContentClick': false
	});
	$("#novo_extra_salvar").click(function() {
		PlanejadorAdicionarExtraPopUpFechar('salvar');
	});
	$("#novo_extra_cancelar").click(function() {
		PlanejadorAdicionarExtraPopUpFechar('cancelar');
	});
	$("#visualizar_impressao").click(function() {
		window.open(CONFIG_URL + 'planejador/?idi='+id_planejado, '_blank', 'width=700, height=550, scrollbars=yes');
		return false;
	});
	$("#extra_lista_nomes").change(function() {
		if($(this).val() == '-1')
			$("#extra_novo_nome").show();
		else
			$("#extra_novo_nome").hide();
	});
	$("#sigla_eletiva").Valor_Padrao('Digite a sigla ou o nome da disciplina.', 'padrao').Autocompletar({
		json: CONFIG_URL + 'ajax/disciplinas.php',
		data: {tp: 3},
		idField: 'sigla',
		valField: 'nome',
		delay: 500,
		minLength: 3,
		highlight: true,
		instantaneo: true,
		instantaneo_delay: 100,
		obrigatorio: false,
		maxHeight: '350px',
		change: function(event, ui) {
			if(!ui.item)
				$("#sigla_eletiva").Padrao();
		},
		select: function(event, ui) {
			var id = ui.item.raw.id;
			if($("#disciplina_"+id).length == 0)
				PlanejadorAdicionarEletiva(id, function() { $("#sigla_eletiva").Padrao(); });
			else {
				$("#sigla_eletiva").Padrao();
				return false;
			}
		},
		create: function(event, ui) { $("ul.ui-autocomplete").not("div.gde_jquery_ui > ul").wrap('<div class="gde_jquery_ui" />'); }
	});
	$("#planejador_opcoes").buttonset();
	$("#planejador_opcoes input").click(function() {
		var aguarde = $.guaycuru.aguarde();
		var id = $(this).val();
		if(id == 'n') {
			$.post(CONFIG_URL + 'ajax/planejador.php', {a: 'n', pp: periodo, pa: periodo_atual}, function(res) {
				if(res.ok === false)
					window.location.reload();
				else
					document.location = CONFIG_URL + 'planejador/'+res.id;
			});
		} else
			document.location = CONFIG_URL + 'planejador/'+id;
	});
	$(".planejador_excluir").click(function() {
		$.guaycuru.simnao('Tem certeza que deseja excluir esta op&ccedil;&atilde;o?', function() {
			$.post(CONFIG_URL + 'ajax/planejador.php', {a: 'x', id: id_planejado}, function(res) {
				if(res.ok === false)
					window.location.reload();
				else
					document.location = CONFIG_URL + 'planejador/'+res.id;
			});
		});
		return false;
	});
	$("#planejador_divtip").bind({
		mouseenter: function() {
			var DivTip = $(this);
			clearTimeout(DivTip.data('id_timeout'));
		},
		mouseleave: function() {
			var DivTip = $(this);
			var id_timeout = setTimeout(function(){
				DivTip.hide('fast');
			}, 300);
			$(this).data('id_timeout', id_timeout);
		}
	});
	$("#btn_sugerir_eletivas").click(function() {
		if(sugestor_aberto && !sugestor_janela) {
			sugestor_aberto = false;
			SugestorLimparPreview();
			$("#planejador_sugestor").slideUp('fast');
		} else {
			PlanejadorAbrirSugestor(null);
		}
	});
	$("#sugestor_fechar").click(function(e) {
		e.preventDefault();
		sugestor_aberto = false;
		SugestorLimparPreview();
		$("#planejador_sugestor").slideUp('fast');
	});
	$("#sugestor_tipo, #sugestor_instituto, #sugestor_turno, #sugestor_creditos, #sugestor_ordem, #sugestor_ocultar_reserva, #sugestor_ocultar_aa200, #sugestor_sem_horario").change(function() {
		if(sugestor_aberto)
			PlanejadorBuscarSugestoes(false);
	});
	$("#sugestor_busca").keyup(function() {
		if(!sugestor_aberto)
			return;
		if(sugestor_busca_timer)
			clearTimeout(sugestor_busca_timer);
		sugestor_busca_timer = setTimeout(function() {
			PlanejadorBuscarSugestoes(false);
		}, 350);
	});
	$("#sugestor_carregar_mais").click(function() {
		if(sugestor_aberto)
			PlanejadorBuscarSugestoes(true);
	});
	$.guaycuru.tooltip("TT_eletivas", "Eletiva:", "Digite a sigla ou o nome da disciplina eletiva que deseja adicionar, ou clique em Sugerir Eletivas para encontrar op&ccedil;&otilde;es do seu campus que encaixam na grade.", {});
	$.guaycuru.tooltip("TT_planejador_dicas", "Dicas:", "<ul><li>Clique e arraste o mouse em algum hor&aacute;rio / faixa de hor&aacute;rios para uma lista de poss&iacute;veis oferecimentos, sugerir eletivas naquele hor&aacute;rio, ou adicionar um est&aacute;gio / atividade extra-curricular.</li><li>A integraliza&ccedil;&atilde;o e o CP / CPF correspondem ao per&iacute;odo planejado, com os dados atuais do planejador.</li><li>Para excluir um oferecimento / est&aacute;gio, clique no mesmo.", {});
});
