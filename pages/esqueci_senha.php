<?php
require_once 'includes/db.php';
require_once 'includes/mailer.php';
acir_require_csrf();

$message = '';
$message_type = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $email = trim($_POST['email'] ?? '');

    if ($email === '' || !filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $message = 'Por favor, informe um e-mail válido.';
        $message_type = 'danger';
    } else {
        $stmt = $pdo->prepare('SELECT id, name, email FROM users WHERE email = ?');
        $stmt->execute([$email]);
        $user = $stmt->fetch(PDO::FETCH_ASSOC);

        if ($user) {
            $token = bin2hex(random_bytes(50));
            $expires = (new DateTime('now +1 hour'))->format('Y-m-d H:i:s');

            $stmt = $pdo->prepare('UPDATE users SET reset_token = ?, reset_token_expires_at = ? WHERE id = ?');
            $stmt->execute([$token, $expires, $user['id']]);

            $link = acir_url_base() . '/index.php?page=redefinir_senha&token=' . urlencode($token);
            $h = static function ($value): string {
                return htmlspecialchars((string) $value, ENT_QUOTES, 'UTF-8');
            };

            $html = '<div style="font-family:Arial,Helvetica,sans-serif;color:#222;max-width:600px;">'
                . '<h2 style="color:#0d6efd;margin-bottom:4px;">Redefinição de senha</h2>'
                . '<p>Recebemos um pedido para redefinir a senha da sua conta no '
                . $h(APP_NAME) . '.</p>'
                . '<p><a href="' . $h($link) . '" style="background:#0d6efd;color:#fff;'
                . 'padding:10px 16px;text-decoration:none;border-radius:4px;">Criar nova senha</a></p>'
                . '<p>O link expira em 1 hora. Se você não solicitou a alteração, ignore este e-mail.</p>'
                . '<p style="color:#888;font-size:12px;">Esta é uma mensagem automática do '
                . $h(APP_NAME) . '.</p>'
                . '</div>';

            acir_enviar_email(
                [$user['email'] => $user['name']],
                'Redefinição de senha - ' . APP_NAME,
                $html
            );
        }

        // Resposta genérica: não revela se o e-mail está cadastrado.
        $message = 'Se o e-mail estiver cadastrado, enviaremos as instruções para redefinir a senha.';
        $message_type = 'success';
    }
}

include_once 'includes/header.php';
?>

<h2>Esqueci a Senha</h2>

<?php if ($message): ?>
    <div class="alert alert-<?= acir_e($message_type) ?>" role="alert">
        <?= acir_e($message) ?>
    </div>
<?php endif; ?>

<form action="index.php?page=esqueci_senha" method="POST">
    <?= acir_csrf_field() ?>
    <div class="field">
        <label for="email">E-mail</label>
        <input type="email" id="email" name="email" required autocomplete="email">
    </div>
    <div class="form-actions">
        <button type="submit" class="btn btn-primary">Redefinir Senha</button>
    </div>
    <div class="links">
        <a href="index.php?page=login">Voltar ao login</a>
    </div>
</form>

<?php include_once 'includes/footer.php'; ?>
