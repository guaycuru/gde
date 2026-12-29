<?php

namespace GDE;

define('HTML', false);
require_once('../common/common.inc.php');

if($_Usuario->getAdmin() === false)
	die("Voc&ecirc; n&atilde;o tem permiss&atilde;o para acessar esta p&aacute;gina!");

$dir = __DIR__.'/../errors/';
foreach(array_diff(scandir($dir), array('..', '.', '.htaccess')) as $erro) {
	if(!is_file($dir.$erro))
		continue;
	echo '<h2>'.htmlspecialchars($erro, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8').' - '.date("d/m/Y H:i:s.", filemtime($dir.$erro)).'</h2>';
	// O log traz $_GET e $_POST de qualquer visitante: nunca imprimir sem escapar.
	// ENT_SUBSTITUTE porque um byte invalido faria o htmlspecialchars devolver vazio
	echo '<pre>'.htmlspecialchars((string)file_get_contents($dir.$erro), ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8').'</pre>';
	echo '<hr>';
}
