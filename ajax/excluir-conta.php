<?php

namespace GDE;

define('JSON', true);

require_once('../common/common.inc.php');

if($_POST['tipo'] == 'excluir') {
	if($_Usuario->Delete(true) === false)
		Base::Error_JSON('Não foi possível excluir a sua conta. Por favor, tente novamente.');
	Usuario::Logout();
	Base::OK_JSON();
} else if($_POST['tipo'] == 'desativar') {
	$_Usuario->setAtivo(false);
	if($_Usuario->Save(true) === false)
		Base::Error_JSON('Não foi possível desativar a sua conta. Por favor, tente novamente.');
	Usuario::Logout();
	Base::OK_JSON();
}
Base::Error_JSON('Ação inválida.');
