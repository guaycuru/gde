<?php

namespace GDE;

define('JSON', true);

// No cadastro de docente ainda nao existe login: quem autoriza e o token da DAC,
// conferido logo depois do common, que carrega as classes
if(isset($_POST['token']))
	define('NO_LOGIN_CHECK', true);

require_once('../common/common.inc.php');

if((isset($_POST['token'])) && ((!is_string($_POST['token'])) || (DAC::Validar_Token($_POST['token'])[0] !== true)))
	Base::Error_JSON('Token inválido.');

const LIMITE_RESULTADOS = 20;
const TAMANHO_MINIMO = 3;

$q = ((isset($_POST['q'])) && (is_string($_POST['q']))) ? trim($_POST['q']) : '';
$total = 0;
$ret = array();

if(mb_strlen($q) >= TAMANHO_MINIMO)
	foreach(Professor::Autocompletar($q, LIMITE_RESULTADOS, $total) as $Professor)
		$ret[] = array(
			'id' => $Professor['id'],
			'nome' => $Professor['nome'],
			'label' => $Professor['nome'].' ('.($Professor['instituto'] ?? 'Desconhecido').')'
		);

// Os nomes vao sem escape: quem monta HTML com eles e o Autocompletar, que escapa
echo Base::To_JSON(array(
	'ok' => true,
	'total' => $total,
	'resultados' => $ret
));
