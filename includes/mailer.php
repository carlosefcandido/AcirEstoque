<?php
/**
 * Envio de e-mails e notificações de requisições.
 */

require_once __DIR__ . '/config.php';

/** Registra falhas de envio em logs/mail.log (sem expor credenciais). */
function acir_mail_log(string $message): void
{
    $dir = dirname(__DIR__) . '/logs';
    if (!is_dir($dir)) {
        @mkdir($dir, 0775, true);
    }
    @file_put_contents(
        $dir . '/mail.log',
        '[' . date('Y-m-d H:i:s') . '] ' . $message . PHP_EOL,
        FILE_APPEND
    );
}

/** URL base do sistema, usada nos links dos e-mails. */
function acir_url_base(): string
{
    if (APP_URL !== '') {
        return rtrim(APP_URL, '/');
    }

    $https = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off')
        || (($_SERVER['HTTP_X_FORWARDED_PROTO'] ?? '') === 'https');
    $host = $_SERVER['HTTP_HOST'] ?? 'localhost';
    $script = str_replace('\\', '/', $_SERVER['SCRIPT_NAME'] ?? '/index.php');
    $dir = rtrim(dirname($script), '/');
    if ($dir === '.' || $dir === '/') {
        $dir = '';
    }
    return ($https ? 'https' : 'http') . '://' . $host . $dir;
}

/**
 * Normaliza destinatários para [email => nome].
 * Aceita ['email@x' => 'Nome', 'outro@x'] ou lista de e-mails.
 */
function acir_mail_normalize_recipients(array $recipients): array
{
    $normalized = [];
    foreach ($recipients as $key => $value) {
        if (is_int($key)) {
            $email = trim((string) $value);
            $name = '';
        } else {
            $email = trim((string) $key);
            $name = trim((string) $value);
        }

        if ($email !== '' && filter_var($email, FILTER_VALIDATE_EMAIL)) {
            $normalized[strtolower($email)] = ['email' => $email, 'name' => $name];
        }
    }
    return array_values($normalized);
}

/**
 * Envia um e-mail em HTML.
 *
 * Cada destinatário é processado separadamente: um endereço inválido não
 * impede o envio para os demais.
 *
 * @param array $recipients Lista de e-mails ou mapa email => nome.
 * @return bool true quando ao menos um envio foi aceito.
 */
function acir_enviar_email(array $recipients, string $subject, string $html): bool
{
    if (!MAIL_ENABLED) {
        return false;
    }

    $recipients = acir_mail_normalize_recipients($recipients);
    if (empty($recipients)) {
        acir_mail_log('Nenhum destinatário válido para o assunto: ' . $subject);
        return false;
    }

    $sent = false;
    foreach ($recipients as $recipient) {
        if (acir_enviar_email_para($recipient, $subject, $html)) {
            $sent = true;
        }
    }

    return $sent;
}

/**
 * Envia o e-mail para um único destinatário.
 *
 * @param array{email:string,name:string} $recipient
 */
function acir_enviar_email_para(array $recipient, string $subject, string $html): bool
{
    $autoload = __DIR__ . '/phpmailer/autoload.php';
    if (MAIL_TRANSPORT === 'smtp' && is_file($autoload)) {
        require_once $autoload;

        if (class_exists('PHPMailer\\PHPMailer\\PHPMailer')) {
            $mail = null;
            try {
                $mail = new \PHPMailer\PHPMailer\PHPMailer(true);
                $mail->CharSet = 'UTF-8';
                $mail->isSMTP();
                $mail->Host = MAIL_HOST;
                $mail->SMTPAuth = MAIL_USER !== '';
                $mail->Username = MAIL_USER;
                $mail->Password = MAIL_PASS;
                $mail->SMTPSecure = MAIL_SECURE;
                $mail->Port = (int) MAIL_PORT;
                $mail->Timeout = (int) MAIL_TIMEOUT;
                $mail->SMTPDebug = 0;
                $mail->SMTPAutoTLS = true;

                $mail->setFrom(MAIL_FROM, MAIL_FROM_NAME);
                $mail->Sender = MAIL_FROM;
                $mail->addAddress($recipient['email'], $recipient['name']);

                $mail->isHTML(true);
                $mail->Subject = $subject;
                $mail->Body = $html;
                $mail->AltBody = trim(strip_tags(str_replace(
                    ['<br>', '<br/>', '<br />', '</p>', '</tr>'],
                    ["\n", "\n", "\n", "\n", "\n"],
                    $html
                )));

                $mail->send();
                return true;
            } catch (\Throwable $e) {
                $detail = $e->getMessage();
                if ($mail instanceof \PHPMailer\PHPMailer\PHPMailer
                    && !empty($mail->ErrorInfo)
                    && strpos($detail, $mail->ErrorInfo) === false) {
                    $detail .= ' | ' . $mail->ErrorInfo;
                }
                acir_mail_log(
                    'Falha no envio SMTP para ' . $recipient['email'] . ': ' . $detail
                );
                return false;
            }
        }

        acir_mail_log('PHPMailer não encontrado; usando a função mail().');
    }

    // Fallback: função mail() nativa.
    $headers = [
        'MIME-Version: 1.0',
        'Content-Type: text/html; charset=UTF-8',
        'From: ' . MAIL_FROM_NAME . ' <' . MAIL_FROM . '>',
    ];
    $encodedSubject = '=?UTF-8?B?' . base64_encode($subject) . '?=';

    try {
        if (@mail($recipient['email'], $encodedSubject, $html, implode("\r\n", $headers))) {
            return true;
        }
        acir_mail_log('mail() retornou false para ' . $recipient['email']);
    } catch (\Throwable $e) {
        acir_mail_log('Falha em mail() para ' . $recipient['email'] . ': ' . $e->getMessage());
    }

    return false;
}

/**
 * Notifica administradores/estoquistas e o solicitante sobre uma nova
 * requisição aberta.
 */
function acir_notificar_nova_requisicao(PDO $pdo, int $requisicaoId): bool
{
    if (!MAIL_ENABLED) {
        return false;
    }

    try {
        $stmt = $pdo->prepare(
            "SELECT r.id, r.data_requisicao, c.nome AS centro_de_custo,
                    u.name AS solicitante, u.email AS solicitante_email
             FROM requisicoes r
             JOIN centros_de_custo c ON c.id = r.centro_de_custo_id
             JOIN users u ON u.id = r.user_id
             WHERE r.id = ?"
        );
        $stmt->execute([$requisicaoId]);
        $requisicao = $stmt->fetch(PDO::FETCH_ASSOC);

        if (!$requisicao) {
            acir_mail_log('Requisição #' . $requisicaoId . ' não encontrada para notificação.');
            return false;
        }

        $stmt = $pdo->prepare(
            "SELECT i.nome, ri.quantidade
             FROM requisicao_itens ri
             JOIN itens i ON i.id = ri.item_id
             WHERE ri.requisicao_id = ?
             ORDER BY i.nome"
        );
        $stmt->execute([$requisicaoId]);
        $itens = $stmt->fetchAll(PDO::FETCH_ASSOC);

        $stmt = $pdo->query(
            "SELECT name, email FROM users
             WHERE role IN ('admin', 'estoquista') AND email <> ''
             ORDER BY name"
        );
        $gestores = $stmt->fetchAll(PDO::FETCH_ASSOC);

        $recipients = [];
        foreach ($gestores as $gestor) {
            $recipients[$gestor['email']] = $gestor['name'];
        }
        // Destinatários extras configurados (ex.: caixa da logística).
        foreach (preg_split('/[,;]+/', MAIL_NOTIFY_EXTRA) as $email_extra) {
            $email_extra = trim($email_extra);
            if ($email_extra !== '') {
                $recipients[$email_extra] = '';
            }
        }
        // Confirmação para o solicitante (se ele também for gestor, não duplica).
        if (!empty($requisicao['solicitante_email'])) {
            $recipients[$requisicao['solicitante_email']] = $requisicao['solicitante'];
        }

        $h = static function ($value): string {
            return htmlspecialchars((string) $value, ENT_QUOTES, 'UTF-8');
        };
        $link = acir_url_base() . '/index.php?page=gerenciar_requisicoes';
        $data = date('d/m/Y', strtotime($requisicao['data_requisicao']));

        $linhasItens = '';
        foreach ($itens as $item) {
            $linhasItens .= '<tr>'
                . '<td style="padding:6px 10px;border-bottom:1px solid #e5e5e5;">' . $h($item['nome']) . '</td>'
                . '<td style="padding:6px 10px;border-bottom:1px solid #e5e5e5;text-align:center;">' . (int) $item['quantidade'] . '</td>'
                . '</tr>';
        }

        $html = '<div style="font-family:Arial,Helvetica,sans-serif;color:#222;max-width:640px;">'
            . '<h2 style="color:#0d6efd;margin-bottom:4px;">Nova requisição de material</h2>'
            . '<p style="margin-top:0;color:#555;">Uma nova requisição foi aberta no Acir Estoque.</p>'
            . '<table style="border-collapse:collapse;width:100%;margin:16px 0;">'
            . '<tr><td style="padding:6px 10px;font-weight:bold;">Requisição</td><td style="padding:6px 10px;">#' . (int) $requisicao['id'] . '</td></tr>'
            . '<tr><td style="padding:6px 10px;font-weight:bold;">Data</td><td style="padding:6px 10px;">' . $h($data) . '</td></tr>'
            . '<tr><td style="padding:6px 10px;font-weight:bold;">Solicitante</td><td style="padding:6px 10px;">' . $h($requisicao['solicitante']) . '</td></tr>'
            . '<tr><td style="padding:6px 10px;font-weight:bold;">Centro de custo</td><td style="padding:6px 10px;">' . $h($requisicao['centro_de_custo']) . '</td></tr>'
            . '</table>'
            . '<table style="border-collapse:collapse;width:100%;border:1px solid #e5e5e5;">'
            . '<thead><tr style="background:#f4f6f8;">'
            . '<th style="padding:8px 10px;text-align:left;">Item</th>'
            . '<th style="padding:8px 10px;text-align:center;">Qtd. solicitada</th>'
            . '</tr></thead><tbody>' . $linhasItens . '</tbody></table>'
            . '<p style="margin-top:20px;">'
            . '<a href="' . $h($link) . '" style="background:#0d6efd;color:#fff;padding:10px 16px;text-decoration:none;border-radius:4px;">Gerenciar requisições</a>'
            . '</p>'
            . '<p style="color:#888;font-size:12px;">Esta é uma mensagem automática do ' . $h(APP_NAME) . '.</p>'
            . '</div>';

        $assunto = 'Nova requisição #' . (int) $requisicao['id'] . ' aberta - ' . APP_NAME;
        return acir_enviar_email($recipients, $assunto, $html);
    } catch (\Throwable $e) {
        acir_mail_log('Erro ao montar notificação da requisição #' . $requisicaoId . ': ' . $e->getMessage());
        return false;
    }
}
