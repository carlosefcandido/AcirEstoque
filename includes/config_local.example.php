<?php
// config_local.example.php — modelo de credenciais locais.
// Copie para config_local.php e preencha os valores reais.

// --- URL pública (usada nos links dos e-mails) ---
// define('APP_URL', 'https://seudominio.com.br/acirestoque');

// --- SMTP (usado para as notificações de requisição) ---
define('MAIL_USER', 'seu-email@seudominio.com.br');
define('MAIL_PASS', 'sua-senha-smtp');
define('MAIL_FROM', 'seu-email@seudominio.com.br');

// Opcional: para usar a função mail() em vez de SMTP
// define('MAIL_TRANSPORT', 'mail');

// Opcional: destinatários extras (além de administradores, estoquistas e solicitante)
// define('MAIL_NOTIFY_EXTRA', 'logistica@empresa.com.br');

// Opcional: desligar notificações em ambiente de teste
// define('MAIL_ENABLED', false);
