<?php

// Dev Mode
define('CONFIG_DEV_MODE', true);

// DB
define('CONFIG_DB_DRIVER', 'pdo_mysql');
define('CONFIG_DB_SOCKET', ''); // Usado se for definido
define('CONFIG_DB_HOST', '127.0.0.1'); // Usado se nao for definido um socket
define('CONFIG_DB_PORT', ''); // Padrao
define('CONFIG_DB_USER', 'Web');
define('CONFIG_DB_PASS', '');
define('CONFIG_DB_NAME', 'gde');
define('CONFIG_FTS_ENABLED', false);
define('CONFIG_DB_LOGGER', false);

// Banco institucional da DAC (somente leitura), usado pelos crons dac_*.php e
// por GDE\IntegralizacaoDAC. Sem acesso a ele, deixe assim: a conexao so e
// aberta quando algo consulta a DAC.
define('CONFIG_DAC_DB_DRIVER', 'pdo_mysql');
define('CONFIG_DAC_DB_HOST', '127.0.0.1');
define('CONFIG_DAC_DB_PORT', '');
define('CONFIG_DAC_DB_USER', '');
define('CONFIG_DAC_DB_PASS', '');
define('CONFIG_DAC_DB_NAME', '');

// Redis (cache) com a extensao php_redis
define('CONFIG_REDIS_ENABLED', false);
define('CONFIG_REDIS_HOST', '127.0.0.1');
define('CONFIG_REDIS_PORT', '6379');

// Cache de resultados de query, ative somente se o REDIS estiver disponivel
define('CONFIG_RESULT_CACHE', false);
define('CONFIG_RESULT_CACHE_TTL', 3600);

// URL base do sistema, tem que ter trailing slash
define('CONFIG_URL', 'http://localhost/Web/gde/');
define('CONFIG_URL_LOGIN', 'login/');
define('CONFIG_URL_LOGIN_DAC', 'https://www.daconline.unicamp.br/pckAcadGDE/AppAcadGDE.jsp');

// Tempo em segundos entre atualizacoes do ultimo acesso do usuario
define('CONFIG_ACESSSO_ATUALIZAR', 300);

define('CONFIG_SALT', '');
define('CONFIG_SALT_SENHA_ANTIGA', '');

// Segredo compartilhado com a DAC, usado por GDE\DAC_Token para gerar e
// validar os tokens de login vindos do SIGA. Deixe vazio se voce nao tem
// integracao com a DAC: o login por token fica desativado (falha fechada).
define('CONFIG_DAC_TOKEN_SALT', '');

// Monitoramento do cron/dac_oferecimentos.php via healthchecks.io. Deixe a
// URL vazia (ou SKIP como true) para desligar - e o que voce quer em
// desenvolvimento, senao um ping local mascara uma falha real em producao.
// A URL precisa terminar com barra: o codigo concatena 'start' e '0' nela.
define('CONFIG_DAC_SKIP_MONITOR', true);
define('CONFIG_DAC_MONITOR_URL', '');
// Check separado para cron/dac_calendario.php (importacao do calendario da
// DAC). Mesmas regras: vazia desliga, precisa terminar com barra.
define('CONFIG_DAC_CALENDARIO_MONITOR_URL', '');
// Check separado para cron/dac_catalogo.php (importacao semanal dos
// catalogos). Mesmas regras: vazia desliga, precisa terminar com barra.
define('CONFIG_DAC_CATALOGO_MONITOR_URL', '');

// Endereco usado como From/Reply-To nos emails enviados pelo sistema (ver GDE\Util::Enviar_Email)
define('CONFIG_MAIL_FROM', 'gde@guaycuru.net');

// Nome do cookie de login
define('CONFIG_COOKIE_NOME', 'gde_token');

// Tempo em dias para o cookie expirar quando "Lembrar" for selecionado
define('CONFIG_COOKIE_DIAS', 30);

define('CONFIG_COOKIE_KEY', '');

define('CONFIG_OLD_LOGIN', true);

// Periodo de timeout do ultimo acesso pra contagem de usuarios online
define('CONFIG_TIME_ONLINE', 600); // 600

// Periodo de atualizacao do numero de usuarios online
define('CONFIG_UPDATE_ONLINE', 60); // 60 -> 300

// Periodo de atualizacao do ultimo acesso do usuario
define('CONFIG_ONLINE_UPDATE', 30); // 10 -> 120

// Periodo de timeout do ultimo acesso (para ser considerado offline, geralmente 3x o anterior)
define('CONFIG_ONLINE_TIMEOUT', 90); // 30 -> 180

// Periodo de espera por mensagens novas
define('CONFIG_TIMEOUT_CHAT', 60);

// Tempo de intervalo entre checagens quando tem amigos online
define('CONFIG_CHAT_SLEEPT', 2); // 2 -> 3

// Tempo de intervalo entre checagens quando NAO tem amigos online
define('CONFIG_CHAT_SLEEPN', 15); // 15 -> 20

// Periodo de espera antes que uma mensagem seja considerada offline (a.k.a. no limbo)
define('CONFIG_TIMEOUT_MSG', 30);

// Chat ativo?
define('CONFIG_CHAT_ATIVO', false);

// Multiplicador do M
define('CONFIG_AVALIACAO_M_MUL', 0.001);

define('CONFIG_AVALIACAO_MINIMO', 3);

define('CONFIG_NIVEL_LOG', 3);

define('CONFIG_FT_MIN_LENGTH', 3);

define('CONFIG_GOOGLE_CREDENTIALS', __DIR__.'/credentials.json');

// Tag da imagem atualmente deployada (definida via env var no K8s, veja config-k8s.inc.php)
define('CONFIG_APP_VERSION', null);
