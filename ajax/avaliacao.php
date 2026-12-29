<?php

namespace GDE;

define('JSON', true);

require_once('../common/common.inc.php');

if(isset($_POST['idp'])) {
	$Pergunta = AvaliacaoPergunta::Load($_POST['idp']);
	$Professor = (!empty($_POST['professor'])) ? Professor::Load($_POST['professor']) : null;
	$Disciplina = (!empty($_POST['disciplina'])) ? Disciplina::Load($_POST['disciplina']) : null;
	$nota = (isset($_POST['nota'])) ? intval($_POST['nota']) : 0;
	if(($Pergunta->getID() == null) || ($Pergunta->Aceita($Professor, $Disciplina) === false) || ($nota > 5) || ($nota < 1))
		Base::Error_JSON('Avaliação inválida.');
	// Um voto por vez para cada usuario: dois envios juntos passariam os dois pelo Pode_Votar
	Base::StartTrans();
	Base::_EM()->getConnection()->fetchOne('SELECT id_usuario FROM gde_usuarios WHERE id_usuario = ? FOR UPDATE', array($_Usuario->getID()));
	if($Pergunta->Pode_Votar($_Usuario, $Professor, $Disciplina) !== true) {
		Base::CompleteTrans(false);
		Base::Error_JSON('Você não pode votar nesta pergunta.');
	}
	$Resposta = new AvaliacaoResposta();
	$Resposta->setPergunta($Pergunta);
	$Resposta->setUsuario($_Usuario);
	if($Professor !== null)
		$Resposta->setProfessor($Professor);
	if($Disciplina !== null)
		$Resposta->setDisciplina($Disciplina);
	$Resposta->setResposta($nota);
	$Resposta->setData();
	$salvou = ($Resposta->Save(true) !== false);
	if((Base::CompleteTrans($salvou) !== false) && ($salvou))
		Base::OK_JSON();
	else
		Base::Error_JSON('Não foi possível salvar a avaliação.');
}
