<?php

namespace GDE;

define('NO_LOGIN_CHECK', true);
define('JSON', true);
require_once('../common/common.inc.php');

if((!isset($_POST['logout'])) && (!isset($_POST['login'])) && (!isset($_POST['token'])))
	Base::Error_JSON('Faltando acao.');

$erro = $return = null;
if((!empty($_POST['token'])) && (is_string($_POST['token']))) {
	$_Usuario = Usuario::Efetuar_Login_DAC($_POST['token'], $erro);
} elseif(isset($_POST['logout'])) {
	Usuario::Logout();
	die(Base::To_JSON(array('ok' => true)));
} elseif((empty($_POST['login'])) || (empty($_POST['senha'])) || (!is_string($_POST['login'])) || (!is_string($_POST['senha'])))
	Base::Error_JSON('Faltando login ou senha.');
else {
	if(!empty($_SESSION['last_pg']))
		$return = $_SESSION['last_pg'];
	$_Usuario = Usuario::Verificar_Login($_POST['login'], $_POST['senha'], ((!empty($_POST['lembrar'])) && ($_POST['lembrar'] == 't')), $erro);
}

if((is_object($_Usuario)) && ($_Usuario->getID() != null)) { // Login OK
	Base::OK_JSON(null, 200, array('destino' => $return));
} else { // Login falhou
	$extra = array('destino' => '');
	switch($erro) {
		case Usuario::ERRO_LOGIN_NAO_ENCONTRADO:
			if(!empty($_POST['token'])) {
				$erro = 'Login não encontrado. Por favor, efetue seu cadastro.';
				$extra['destino'] = CONFIG_URL . 'cadastro/?token=' . urlencode($_POST['token']);
			} else {
				// A mesma mensagem da senha errada, para nao revelar quem tem conta
				$erro = 'Login ou senha incorretos.';
			}
			break;
		case Usuario::ERRO_LOGIN_SENHA_INCORRETA:
			$erro = 'Login ou senha incorretos.';
			break;
		case Usuario::ERRO_LOGIN_USUARIO_INATIVO:
			$erro = 'Sua conta está desativada. Para voltar a usar, entre pelo site da DAC.';
			break;
		case Usuario::ERRO_LOGIN_BLOQUEADO:
			$erro = 'Muitas tentativas com a senha errada. Aguarde 15 minutos ou entre pelo site da DAC.';
			break;
		case Usuario::ERRO_LOGIN_TOKEN_INVALIDO:
			$erro = 'Token inválido.';
			$extra['destino'] = CONFIG_URL . 'login/';
			break;
		default:
			$erro = 'Erro desconhecido.';
			$extra['destino'] = CONFIG_URL . 'login/';
			break;
	}
	Base::Error_JSON($erro, 200, $extra);
}
