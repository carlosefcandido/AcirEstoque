<?php
/**
 * Configurações gerais do sistema.
 *
 * As credenciais ficam em includes/config_local.php (não versionado).
 * Veja includes/config_local.example.php para o modelo.
 */

date_default_timezone_set('America/Sao_Paulo');

// Carrega credenciais locais antes de definir os valores padrão.
if (is_file(__DIR__ . '/config_local.php')) {
    require_once __DIR__ . '/config_local.php';
}

if (!defined('APP_NAME')) {
    define('APP_NAME', 'Acir Estoque');
}

// URL pública do sistema, usada nos links dos e-mails.
// Recomendado definir em config_local.php para evitar Host header injection.
if (!defined('APP_URL')) {
    define('APP_URL', '');
}

// ---------------------------------------------------------------------
// E-mail
// ---------------------------------------------------------------------
// Transporte: 'smtp' (recomendado na hospedagem) ou 'mail' (função mail()).
if (!defined('MAIL_TRANSPORT')) {
    define('MAIL_TRANSPORT', 'smtp');
}

if (!defined('MAIL_HOST')) {
    define('MAIL_HOST', 'smtp.hostinger.com');
}
if (!defined('MAIL_PORT')) {
    define('MAIL_PORT', 465);
}
if (!defined('MAIL_SECURE')) {
    define('MAIL_SECURE', 'ssl'); // ssl (465) ou tls (587)
}
if (!defined('MAIL_TIMEOUT')) {
    define('MAIL_TIMEOUT', 12);
}
if (!defined('MAIL_USER')) {
    define('MAIL_USER', 'remessa@acironline.com.br');
}
if (!defined('MAIL_PASS')) {
    define('MAIL_PASS', '');
}
if (!defined('MAIL_FROM')) {
    define('MAIL_FROM', MAIL_USER);
}
if (!defined('MAIL_FROM_NAME')) {
    define('MAIL_FROM_NAME', 'Acir Estoque');
}

// Permite desligar as notificações (útil em ambiente de teste).
if (!defined('MAIL_ENABLED')) {
    define('MAIL_ENABLED', true);
}

// Destinatários extras (separados por vírgula), além dos administradores,
// estoquistas e do solicitante. Ex.: define('MAIL_NOTIFY_EXTRA', 'logistica@empresa.com.br');
if (!defined('MAIL_NOTIFY_EXTRA')) {
    define('MAIL_NOTIFY_EXTRA', '');
}
