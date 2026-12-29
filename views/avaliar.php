<?php

namespace GDE;

define('TITULO', 'Avaliar Professores');
require_once('../common/common.inc.php');

?>
<script type="text/javascript" src="<?= CONFIG_URL; ?>web/js/gde.avaliacao.js?<?= REVISION; ?>"></script>
<script type="text/javascript">
	// <![CDATA[
	$(document).ready(function() {
		$("#menuAccordion").accordion({
			autoHeight: false,
			navigation: true,
			collapsible: true
		});
		$("span.ui-icon").css({'display': 'none'});
		$("div.nota_slider").each(function() {
			Criar_Slider($(this));
		});
		$("div.nota_slider_fixo").each(function() {
			Criar_Slider_Fixo($(this));
		});
		$("a.link_votar").live('click', function() {
			var ids = $(this).attr('id').split('_');
			if(ids[3])
				Enviar_Avaliacao($(this), ids[1], ids[2], ids[3]);
			else
				Enviar_Avaliacao($(this), ids[1], ids[2]);
			return false;
		});
	});
	// ]]>
</script>
<h2>Avaliar Professores</h2>
<?php
if($_Usuario->getAluno(false) === null)
	echo "<strong>Erro:</strong> Apenas Alunos podem avaliar Professores!<br />";
else {
	$Perguntas = AvaliacaoPergunta::Listar('t');
	$Perguntas_Professor = AvaliacaoPergunta::Listar('p');
	// Historico, votos e medias de uma vez: a pagina tem varias perguntas por professor e disciplina
	$_Usuario->getAluno()->Carregar_Oferecimentos();
	$_Usuario->getAvaliacao_Respostas()->toArray();
	$ids_professores = $ids_disciplinas = array();
	foreach($_Usuario->getAluno()->getOferecimentos() as $Oferecimento) {
		$ids_disciplinas[$Oferecimento->getDisciplina()->getID()] = $Oferecimento->getDisciplina()->getID();
		foreach($Oferecimento->getProfessores(false) as $Professor)
			$ids_professores[$Professor->getID()] = $Professor->getID();
	}
	AvaliacaoPergunta::Carregar_Medias(array_merge($Perguntas, $Perguntas_Professor), $ids_professores, $ids_disciplinas);
	?>
	Aqui est&atilde;o listados todos os professores com os quais voc&ecirc; j&aacute; cursou alguma Disciplina (desde 2007).<br /><br />
	<div id="accordionWrapper" class="gde_jquery_ui">
		<div id="menuAccordion" class="ui-accordion ui-widget ui-helper-reset">
			<?php
			$professores = $profdisc = array();
			$p = 0;
			$Periodos = Periodo::Listar();
			foreach($Periodos as $Periodo) {
				$Oferecimentos = $_Usuario->getAluno()->getOferecimentos($Periodo->getID());
				if(count($Oferecimentos) == 0)
					continue;
				?>
				<h3 style="padding: 5px"><?= $Periodo->getNome(false); ?></h3>
				<div><table class="ui-corner-bottom" style="width: 100%; border: 1px solid #A6C9E2" >
						<?php
						foreach($Oferecimentos as $Oferecimento) {
							foreach($Oferecimento->getProfessores(false) as $Professor) {
							if((isset($profdisc[$Professor->getID()][$Oferecimento->getSigla(false)])))
								continue;
							?>

							<tr>
								<td style="width: 50%; padding: 0px 5px 0px 5px; text-align:center; border: 1px solid #A6C9E2">
									<a href="<?= CONFIG_URL; ?>/perfil/?professor=<?= $Professor->getID(); ?>" style="font-weight: bold; "><?= $Professor->getNome(true); ?></a><br />(<?= $Oferecimento->getDisciplina(true)->getSigla(true); ?> - <?= $Oferecimento->getDisciplina(true)->getNome(true); ?>)
								</td>
								<td rowspan="2" style="width: 50%; padding: 0px 5px 0px 5px; border: 1px solid #A6C9E2">
									<div class="gde_jquery_ui">
										<h2>Como Professor(a) em <?= $Oferecimento->getDisciplina(true)->getSigla(true); ?></h2>
										<input type="hidden" class="avaliacao_oferecimento" id="selectoferecimento_<?= $Professor->getID(); ?>_<?= $p; ?>" value="<?= $Oferecimento->getDisciplina(true)->getId_Disciplina(); ?>" />
										<div class="div_avaliacoes" id="div_avaliacoes_<?= $Professor->getID(); ?>_<?= $p++; ?>">
											<?php
											foreach($Perguntas as $Pergunta) {
												$Disciplina = $Oferecimento->getDisciplina(true);
												$id_disciplina = $Disciplina->getId_Disciplina();
												$Media = $Pergunta->getMedia($Professor->getID(), $id_disciplina);
												echo "<strong>".$Pergunta->getPergunta(true)."</strong><br />";
												if($Media['v'] < CONFIG_AVALIACAO_MINIMO)
													echo "Ainda n&atilde;o foi atingido o n&uacute;mero m&iacute;nimo de votos.<br /><br />";
												else {
													echo "Pontua&ccedil;&atilde;o: <span id=\"span_fixo_".$Pergunta->getID()."_".$Professor->getID()."_".$id_disciplina."\" style=\"font-weight: bold;\">".number_format($Media['w'], 2, ',', '.')."</span> (".$Media['v']." votos)";
													if($_Usuario->getAdmin() === true)
														echo " - Ranking: <strong>".$Pergunta->Ranking($Professor, $Disciplina)."/".$Pergunta->Max_Ranking($Disciplina)."</strong><div id=\"fixo_".$Pergunta->getID()."_".$Professor->getID()."_".$id_disciplina."\" class=\"nota_slider_fixo\"></div>";
													echo "<br />";
												}
												$pode = $Pergunta->Pode_Votar($_Usuario, $Professor, $Disciplina, true);

												if($pode === true)
													echo "<div id=\"votar_nota_".$Pergunta->getID()."_".$Professor->getID()."_".$id_disciplina."\" class=\"seu_voto\">Seu voto: <span id=\"span_nota_".$Pergunta->getID()."_".$Professor->getID()."_".$id_disciplina."\"></span><div id=\"nota_".$Pergunta->getID()."_".$Professor->getID()."_".$id_disciplina."\" class=\"nota_slider\"></div><a href=\"#\" id=\"votar_".$Pergunta->getID()."_".$Professor->getID()."_".$id_disciplina."\" class=\"link_votar\">Votar</a></div>";
												elseif($pode == AvaliacaoPergunta::ERRO_JA_VOTOU)
													echo "Voc&ecirc; j&aacute; votou nesta pergunta! Seu voto: ".$Pergunta->Meu_Voto($_Usuario, $Professor, $Disciplina)."<br />";
												elseif($pode == AvaliacaoPergunta::ERRO_NAO_CURSOU)
													echo "Voc&ecirc; n&atilde;o pode votar pois ainda n&atilde;o cursou ".$Disciplina->getSigla(true)." com ".$Professor->getNome(true).".";
												elseif($pode == AvaliacaoPergunta::ERRO_NAO_ALUNO)
													echo "Voc&ecirc; n&atilde;o pode votar pois apenas alunos podem avaliar Professores.";
												echo "<br /><br />";
											}
											?>
										</div>
									</div>
								</td>
							</tr>
							<tr>
								<td style="padding: 0px 5px 0px 5px; border: 1px solid #A6C9E2">
									<div class="gde_jquery_ui">
										<h2>Como Professor(a)</h2>
										<?php
										foreach($Perguntas_Professor as $Pergunta) {
											$Media = $Pergunta->getMedia($Professor->getID());
											echo "<strong>Pergunta: ".$Pergunta->getPergunta()."</strong><br />";
											if($Media['v'] < CONFIG_AVALIACAO_MINIMO)
												echo "Ainda n&atilde;o foi atingido o n&uacute;mero m&iacute;nimo de votos.<br /><br />";
											else
												echo "Pontua&ccedil;&atilde;o: <span id=\"span_fixo_".$Pergunta->getID()."_".$Professor->getID()."_".$p."\" style=\"font-weight: bold;\">".number_format($Media['w'], 2, ',', '.')."</span> (".$Media['v']." votos)<br />";
											$pode = $Pergunta->Pode_Votar($_Usuario, $Professor, null, true);
											if($pode === true)
												echo (isset($professores[$Professor->getID()])) ? "Esta pergunta j&aacute; foi exibida acima." : "<div id=\"votar_nota_".$Pergunta->getID()."_".$Professor->getID()."\" class=\"seu_voto\">Seu voto: <span id=\"span_nota_".$Pergunta->getID()."_".$Professor->getID()."\"></span><div id=\"nota_".$Pergunta->getID()."_".$Professor->getID()."\" class=\"nota_slider\"></div><a href=\"#\" id=\"votar_".$Pergunta->getID()."_".$Professor->getID()."\" class=\"link_votar\">Votar</a></div>";
											elseif($pode == AvaliacaoPergunta::ERRO_JA_VOTOU)
												echo "Voc&ecirc; j&aacute; votou nesta pergunta! Seu voto: ".$Pergunta->Meu_Voto($_Usuario, $Professor)."<br />";
											elseif($pode == AvaliacaoPergunta::ERRO_NAO_CURSOU)
												echo "Voc&ecirc; n&atilde;o pode votar pois ainda n&atilde;o cursou nenhuma Disciplina com ".$Professor->getNome(true).".";
											echo "<br /><br />";
										}
										?>
									</div>
								</td>
							</tr>
							<?php
							$professores[$Professor->getID()] = true;
							$profdisc[$Professor->getID()][$Oferecimento->getDisciplina(true)->getSigla(false)] = true;
						} }
						?>
					</table></div>
				<?php
			}
			?>

		</div>
	</div>
	<?php
}
echo $FIM;
?>
