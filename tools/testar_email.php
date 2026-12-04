<?php
/**
 * Teste de envio de e-mail (linha de comando).
 *
 * Uso:
 *   php tools/testar_email.php seu-email@dominio.com
 *
 * Mostra a configuração SMTP (sem senha) e a conversa com o servidor,
 * omitindo as credenciais. Não deve ser acessado pelo navegador.
 */

if (PHP_SAPI !== 'cli') {
    http_response_code(403);
    exit("Execute este arquivo pela linha de comando.\n");
}

require_once __DIR__ . '/../includes/mailer.php';

$to = $argv[1] ?? '';
if (!filter_var($to, FILTER_VALIDATE_EMAIL)) {
    fwrite(STDERR, "Uso: php tools/testar_email.php destino@dominio.com\n");
    exit(1);
}

$maskEmail = static function (string $email): string {
    $parts = explode('@', $email, 2);
    if (count($parts) !== 2) {
        return $email;
    }
    $user = $parts[0];
    $visible = substr($user, 0, 2);
    return $visible . str_repeat('*', max(1, strlen($user) - 2)) . '@' . $parts[1];
};

echo "=== Configuração ===\n";
echo 'Transporte : ' . MAIL_TRANSPORT . "\n";
echo 'Servidor   : ' . MAIL_HOST . ':' . MAIL_PORT . ' (' . MAIL_SECURE . ")\n";
echo 'Usuário    : ' . ($maskEmail(MAIL_USER) ?: '(vazio)') . "\n";
echo 'Remetente  : ' . MAIL_FROM . ' (' . MAIL_FROM_NAME . ")\n";
echo 'Ativo      : ' . (MAIL_ENABLED ? 'sim' : 'NÃO (MAIL_ENABLED = false)') . "\n";
echo 'Destino    : ' . $to . "\n\n";

if (!MAIL_ENABLED) {
    fwrite(STDERR, "As notificações estão desligadas (MAIL_ENABLED = false).\n");
    exit(1);
}

if (MAIL_USER === '' || MAIL_PASS === '') {
    fwrite(STDERR, "MAIL_USER ou MAIL_PASS não configurados em includes/config_local.php.\n");
    exit(1);
}

if (strcasecmp(MAIL_FROM, MAIL_USER) !== 0) {
    echo "Aviso: MAIL_FROM é diferente de MAIL_USER. Na Hostinger, o remetente\n";
    echo "       normalmente precisa ser o próprio endereço autenticado.\n\n";
}

$autoload = __DIR__ . '/../includes/phpmailer/autoload.php';
if (!is_file($autoload)) {
    fwrite(STDERR, "PHPMailer não encontrado em includes/phpmailer/.\n");
    exit(1);
}
require_once $autoload;

$mail = new \PHPMailer\PHPMailer\PHPMailer(true);

$inAuth = false;
$mail->SMTPDebug = 2;
$mail->Debugoutput = static function ($str, $level) use (&$inAuth): void {
    $line = rtrim((string) $str, "\r\n");

    if (preg_match('/AUTH\s+\S+/i', $line)) {
        echo preg_replace('/(AUTH\s+\S+).*/i', '$1 [credenciais omitidas]', $line) . "\n";
        $inAuth = true;
        return;
    }

    if ($inAuth) {
        if (stripos($line, 'SERVER -> CLIENT') !== false) {
            $inAuth = false;
        } else {
            echo "[credencial omitida]\n";
            return;
        }
    }

    echo $line . "\n";
};

try {
    $mail->CharSet = 'UTF-8';
    $mail->isSMTP();
    $mail->Host = MAIL_HOST;
    $mail->SMTPAuth = MAIL_USER !== '';
    $mail->Username = MAIL_USER;
    $mail->Password = MAIL_PASS;
    $mail->SMTPSecure = MAIL_SECURE;
    $mail->Port = (int) MAIL_PORT;
    $mail->Timeout = (int) MAIL_TIMEOUT;
    $mail->SMTPAutoTLS = true;

    $mail->setFrom(MAIL_FROM, MAIL_FROM_NAME);
    $mail->Sender = MAIL_FROM;
    $mail->addAddress($to);

    $mail->isHTML(true);
    $mail->Subject = 'Teste de envio - ' . APP_NAME;
    $mail->Body = '<p>Este é um e-mail de teste do <strong>' . htmlspecialchars(APP_NAME, ENT_QUOTES, 'UTF-8') . '</strong>.</p>'
        . '<p>Se você recebeu esta mensagem, o envio SMTP está funcionando.</p>';
    $mail->AltBody = 'Este é um e-mail de teste do ' . APP_NAME . '. Se você recebeu esta mensagem, o envio SMTP está funcionando.';

    $mail->send();
    echo "\nRESULTADO: e-mail aceito pelo servidor SMTP. Confira a caixa de entrada e o spam de $to.\n";
    exit(0);
} catch (\Throwable $e) {
    echo "\nRESULTADO: falha no envio.\n";
    echo 'Erro: ' . $e->getMessage() . "\n";
    if (!empty($mail->ErrorInfo)) {
        echo 'Detalhe: ' . $mail->ErrorInfo . "\n";
    }
    exit(1);
}
