<?php

namespace GDE;

define('NO_LOGIN_CHECK', true);
define('JSON', true);
require_once('../common/common.inc.php');

if(isset($_POST['alterar'])) {
	$_SESSION['trocar_senha'] = true;
	exit();
}

if(isset($_POST['enviar'])) {
	list($resultado, $identificador, $tipo) = DAC::Validar_Token($_POST['token']);
	$campo = null;
	if($tipo == 'A')
		$campo = 'ra';
	elseif($tipo == 'D')
		$campo = 'matricula';
	else
		Base::Error_JSON("Tipo inv&aacute;lido!");
	if($resultado === false)
		Base::Error_JSON("TOKEN inv&aacute;lido!");
	elseif(($erro_senha = Usuario::Erro_Senha_Nova($_POST['senha'] ?? null, $_POST['conf_senha'] ?? null)) !== false)
		Base::Error_JSON($erro_senha);
	elseif(isset($_POST['trocar_senha'])) {
		$Usuario = Usuario::Por_Unique($identificador, $campo);
		if($Usuario === null)
			Base::Error_JSON("Usu&aacute;rio n&atilde;o encontrado!");
		$Usuario->setSenha($_POST['senha']);
		unset($_SESSION['trocar_senha']);
		if($Usuario->Save(true) !== false) {
			UsuarioToken::Excluir_Outros($Usuario);
			Base::OK_JSON($_POST['token']);
		} else
			Base::Error_JSON("Um erro ocorreu. Por favor, tente novamente mais tarde.");
	} else {
		if(Usuario::Por_Unique($identificador, $campo, true) !== null)
			Base::OK_JSON($_POST['token']);
		else {
			$Ja_tem = Usuario::Por_Unique($identificador, $campo);
			if($Ja_tem === null)
				$Usuario = new Usuario();
			else
				$Usuario = $Ja_tem;
			if($Usuario->getLogin(false) == null) {
				if((empty($_POST['login'])) || (strlen($_POST['login']) < 3) || (strlen($_POST['login']) > 32))
					Base::Error_JSON("Por favor digite um login com no mínimo 3 e no máximo 32 caracteres.");
				if(strpos($_POST['login'], '@') !== false)
					Base::Error_JSON("O login não pode conter um arroba.");
				if(preg_match('/^\d+$/i', $_POST['login']) > 0)
					Base::Error_JSON("O login não pode conter somente números.");
				$login = mb_strtolower($_POST['login']);
				if(Usuario::Login_Valido($login) === false)
					Base::Error_JSON("O login só pode conter letras sem acento, números, ponto, hífen e '_'.");
				if(Usuario::Por_Login($login, null, false) !== null)
					Base::Error_JSON("Já existe um usuário cadastrado com o login informado.");
				$Usuario->setLogin($login);
			}
			if((empty($_POST['email'])) || (Util::Validar_Email($_POST['email']) === false))
				Base::Error_JSON("Favor informar um email v&aacute;lido.");
			$Dono_Email = Usuario::Por_Unique($_POST['email'], 'email');
			// Quem esta reativando a conta pode manter o proprio email
			if(($Dono_Email !== null) && ($Dono_Email->getID() != $Usuario->getID()))
				Base::Error_JSON("J&aacute; existe um usu&aacute;rio cadastrado com o email informado.");
			$Usuario->setSenha($_POST['senha']);
			$Usuario->setEmail($_POST['email']);
			if(empty($_POST['nome']))
				Base::Error_JSON("Por favor digite seu nome.");
			$Usuario->setNome(Util::Remover_4_Bytes_Chars($_POST['nome']));
			$Usuario->setSobrenome(Util::Remover_4_Bytes_Chars($_POST['sobrenome']));
			if(!empty($_POST['ingresso']))
				$Usuario->setIngresso(intval($_POST['ingresso']));
			if(($tipo == 'A') && (!empty($_POST['curso']))) {
				$Curso = Curso::Por_Numero($_POST['curso']);
				if($Curso === null)
					Base::Error_JSON('Curso de gradua&ccedil;&atilde;o n&atilde;o encontrado!');
				$Usuario->setCurso($Curso);
				if(!empty($_POST['catalogo']))
					$Usuario->setCatalogo(intval($_POST['catalogo']));
				if(!empty($_POST['modalidade']))
					$Modalidade = Modalidade::Por_Unique($Curso->getID(), $_POST['modalidade'], $_POST['catalogo']);
				else
					$Modalidade = null;
				$Usuario->setModalidade($Modalidade);
			}
			if($Usuario->getData_Cadastro(false) === null)
				$Usuario->setData_Cadastro();
			$Usuario->setAtivo(true);
			if($tipo == 'A') {
				$Aluno = Aluno::Por_RA($identificador);
				if($Aluno === null) {
					$Aluno = new Aluno();
					$Aluno->setRA($identificador);
					$Aluno->setNome($Usuario->getNome_Completo(false));
					$Aluno->setNivel((!empty($_POST['nivel'])) ? $_POST['nivel'][0] : null);
					$Aluno->setCurso($Usuario->getCurso(false));
					if($Usuario->getModalidade(false) !== null)
						$Aluno->setModalidade($Usuario->getModalidade(true)->getSigla(false));
					if(!empty($_POST['curso_pos'])) {
						$Aluno->setNivel_Pos((!empty($_POST['nivel_pos'])) ? $_POST['nivel_pos'][0] : null);
						$Curso_Pos = Curso::Por_Numero($_POST['curso_pos'], $Aluno->getNivel_Pos(false));
						if($Curso_Pos === null)
							Base::Error_JSON('Curso de p&oacute;s-gradua&ccedil;&atilde;o n&atilde;o encontrado!');
						$Aluno->setCurso_Pos($Curso_Pos);
						$Aluno->setModalidade_Pos(($_POST['modalidade_pos'] == "") ? null : strtoupper(substr($_POST['modalidade_pos'], 0, 2)));
					}
					$Aluno->Save(false);
				}
				$Usuario->setAluno($Aluno);
			} elseif($tipo == 'D') {
				$Professor = Professor::Por_Matricula($identificador);
				if($Professor === null) {
					$nome_professor = Util::Remover_4_Bytes_Chars(trim($_POST['professor'] ?? ''));
					if(!empty($_POST['id_professor']))
						$Professor = Professor::Load(intval($_POST['id_professor']));
					else
						$Professor = Professor::Nome_Unico($nome_professor);
					if(($Professor === false) || ($Professor->getID() == null)) {
						if($nome_professor === '')
							Base::Error_JSON("Por favor digite seu nome completo.");
						$Professor = new Professor();
						$Professor->setNome($nome_professor);
					} elseif($Professor->getMatricula(false) !== null)
						// O registro e de outra pessoa: a matricula dele e diferente da do token
						Base::Error_JSON("Este professor j&aacute; est&aacute; associado a outra matr&iacute;cula.");
					$Professor->setMatricula($identificador);
					$Professor->Save(false);
				}
				// O professor escolhido (ou encontrado pelo nome) pode ja estar ligado
				// a outra conta; gde_usuarios.id_professor e unico, e sem esta checagem
				// o cadastro morria no INSERT
				$Dono = $Professor->getUsuario(false);
				if(($Dono !== null) && ($Dono->getID() != $Usuario->getID()))
					Base::Error_JSON("Este professor j&aacute; est&aacute; associado a outra conta do GDE.");
				$Usuario->setProfessor($Professor);
			}
			if($Usuario->Save(true) !== false) {
				// So depois de salvar: o link de validacao leva o id, que ainda nao existia
				$Usuario->Enviar_Email_Validar();
				Base::OK_JSON($_POST['token']);
			} else
				Base::Error_JSON("Um erro ocorreu. Por favor, tente novamente mais tarde.");
			//echo "$.guaycuru.confirmacao(\"Seu cadastro foi efetuado com sucesso!<br />Agora voc&ecirc; pode usar o GDE!\", \"../visoes/VisaoLogin.php?token=".$_POST['token']."\");";
		}
	}
}
