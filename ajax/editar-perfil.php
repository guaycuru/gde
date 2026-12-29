<?php

namespace GDE;

define('JSON', true);

set_time_limit(0);

require_once('../common/common.inc.php');

if(isset($_POST['salvar'])) {
	$erro = false;
	// O banco usa utf8 de 3 bytes: um emoji em qualquer campo derrubava o salvamento inteiro
	foreach($_POST as $campo => $valor)
		if((is_string($valor)) && (!in_array($campo, array('senha', 'conf_senha', 'senha_atual'), true)))
			$_POST[$campo] = Util::Remover_4_Bytes_Chars($valor);
	// Acima do limite do servidor a foto chega com size = 0 e error preenchido
	$erro_foto = $_FILES['foto']['error'] ?? UPLOAD_ERR_NO_FILE;
	if(($erro_foto !== UPLOAD_ERR_OK) && ($erro_foto !== UPLOAD_ERR_NO_FILE))
		Base::Error_JSON('A Foto deve ser JPG, GIF ou PNG de no m&aacute;ximo '.Usuario::Foto_Tam_Max(true).' MB!');
	if((empty($_POST['email'])) || (Util::Validar_Email($_POST['email']) === false))
		Base::Error_JSON("Favor informar um email v&aacute;lido.");
	$muda_email = ($_Usuario->getEmail(false) != $_POST['email']);
	$muda_senha = (!empty($_POST['senha']));
	if(($muda_senha) && (($erro_senha = Usuario::Erro_Senha_Nova($_POST['senha'], $_POST['conf_senha'] ?? null)) !== false))
		Base::Error_JSON($erro_senha);
	// Uma sessao esquecida aberta nao pode bastar para tomar a conta
	if((($muda_senha) || ($muda_email)) && (empty($_SESSION['admin_su']))) {
		if($_Usuario->getSenha(false) == null) { // So entra pela DAC
			if($muda_senha)
				Base::Error_JSON('Sua conta ainda n&atilde;o tem senha. Para criar uma, saia e use a op&ccedil;&atilde;o "Esqueci minha senha / N&atilde;o tenho senha" na tela de login.');
		} elseif($_Usuario->Senha_Bloqueada())
			Base::Error_JSON('Muitas tentativas com a senha errada. Aguarde 15 minutos.');
		elseif($_Usuario->Conferir_Senha($_POST['senha_atual'] ?? null) === false)
			Base::Error_JSON('Para trocar a senha ou o email, digite a sua senha atual corretamente.');
	}
	if($muda_email)
		$_Usuario->setEmail_Validado(false);
	$_Usuario->setEmail($_POST['email']);
	if($muda_senha)
		$_Usuario->setSenha($_POST['senha']);
	$_Usuario->setNome($_POST['nome']);
	$_Usuario->setSobrenome($_POST['sobrenome']);
	$Curso = Curso::Por_Numero($_POST['curso']);
	if($Curso === null)
		Base::Error_JSON('Curso n&atilde;o encontrado!');
	$_Usuario->setCurso($Curso);
	$_Usuario->setCatalogo(intval($_POST['catalogo']));
	if(!empty($_POST['modalidade']))
		$Modalidade = Modalidade::Por_Unique($Curso->getID(), $_POST['modalidade'], $_POST['catalogo']);
	else
		$Modalidade = null;
	$_Usuario->setModalidade($Modalidade);
	$_Usuario->setIngresso(intval($_POST['ingresso']));
	$_Usuario->setSexo($_POST['sexo'][0]);
	$data_nascimento = ($_POST['data_nascimento'] != "") ? implode('-', array_reverse(explode('/', $_POST['data_nascimento']))) : null;
	$_Usuario->setData_Nascimento($data_nascimento);
	$_Usuario->setApelido(Util::Truncar(trim($_POST['apelido']), Usuario::APELIDO_TAM_MAX));
	$_Usuario->setCidade($_POST['cidade']);
	$_Usuario->setEstado($_POST['estado']);
	$_Usuario->setEstado_Civil($_POST['estado_civil'][0]);
	$_Usuario->setBlog((($_POST['blog'] != "") && ($_POST['blog'] != "http://")) ? $_POST['blog'] : null);
	$_Usuario->setFacebook((($_POST['facebook'] != "") && ($_POST['facebook'] != "http://")) ? $_POST['facebook'] : null);
	$_Usuario->setTwitter(str_replace('@', '', $_POST['twitter']));
	$_Usuario->setMais($_POST['mais']);
	if(isset($_POST['compartilha_arvore']))
		$_Usuario->setCompartilha_Arvore($_POST['compartilha_arvore']);
	if(isset($_POST['compartilha_horario']))
		$_Usuario->setCompartilha_Horario($_POST['compartilha_horario']);
	if($_POST['procurando_emprego'] == '-')
		$_Usuario->setProcurando_Emprego(null);
	else
		$_Usuario->setProcurando_Emprego($_POST['procurando_emprego'] === 't');
	$_Usuario->setExp_Profissionais($_POST['exp_profissionais']);
	$_Usuario->setHab_Pessoais($_POST['hab_pessoais']);
	$_Usuario->setEsp_Tecnicas($_POST['esp_tecnicas']);
	$_Usuario->setInfo_Profissional($_POST['info_profissional']);

	/*$empregos_atual = $_Usuario->getEmpregos();
	for($i = 0; $i < $_POST['num_empregos']; $i++){
		$id_emprego = null;
		if(isset($empregos_atual[$i]))
			$id_emprego = $empregos_atual[$i]->getID();
		if(!empty($id_emprego)) {
			$emprego = UsuarioEmprego::Load($id_emprego);
			if(isset($_POST['emprego_remover_'.$i]))
				$emprego->setExcluir(false);
		} elseif(!isset($_POST['emprego_remover_'.$i])) {
			$emprego = new UsuarioEmprego();
			if((isset($_POST['emprego_'.$i]))&&($_POST['emprego_'.$i] != "Nome")){
				$emprego->setNome($_POST['emprego_'.$i]);
			}
			if(isset($_POST['emprego_inicio_'.$i]) && ($_POST['emprego_inicio_'.$i] != "Data Inicio")){
				$emprego->setInicio(implode('-', array_reverse(explode('/', $_POST['emprego_inicio_'.$i]))));
			}
			if(isset($_POST['emprego_fim_'.$i]) && ($_POST['emprego_fim_'.$i] != "Data Fim")){
				$emprego->setFim(implode('-', array_reverse(explode('/', $_POST['emprego_fim_'.$i]))));
			}
			if(isset($_POST['emprego_tipo_'.$i]))
				$emprego->setTipo($_POST['emprego_tipo_'.$i]);
			$emprego->setUsuario($_Usuario);
			if(isset($_POST['emprego_atual_'.$i]))
				$emprego->setAtual('t');
			else
				$emprego->setAtual('f');
			if(isset($_POST['emprego_cargo_'.$i])){
				$emprego->setCargo($_POST['emprego_cargo_'.$i]);
			}
			if(isset($_POST['emprego_site_'.$i])){
				$emprego->setSite($_POST['emprego_site_'.$i]);
			}
			if(($emprego->getNome(false) != null) && ($emprego->getInicio(false) !== null))
				$_Usuario->addEmpregos($emprego);
		}
	}*/

	if($erro === false) {
		// So depois de validar tudo: a foto antiga e apagada do disco aqui
		if($erro_foto === UPLOAD_ERR_OK) {
			if($_Usuario->Enviar_Foto($_FILES['foto']) === false)
				Base::Error_JSON('A Foto deve ser JPG, GIF ou PNG de no m&aacute;ximo '.Usuario::Foto_Tam_Max(true).' MB!');
		} elseif((isset($_POST['excluir_foto'])) && ($_POST['excluir_foto'] == 't'))
			$_Usuario->setFoto(null);
		if($_Usuario->Save(true) === false)
			Base::Error_JSON('Um erro desconhecido ocorreu, por favor tente novamente.');
		if($muda_senha)
			UsuarioToken::Excluir_Outros($_Usuario, $_COOKIE[CONFIG_COOKIE_NOME] ?? null);
		Base::OK_JSON($_Usuario->getID());
	} elseif($erro === false && (count(empregos_erros) != 0)) {
		$erros = '';
		foreach($_Usuario->getErros() as $erro)
			$erros .= $erro."<br />";
		Base::Error_JSON('Os seguintes erros foram encontrados, favor corrig&iacute;-los:'.$erros);
	}
}
