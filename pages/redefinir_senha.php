<?php
require_once 'includes/db.php';
acir_require_csrf();

$message = '';
$message_type = '';
$reset_done = false;
$token = $_GET['token'] ?? '';

if (empty($token)) {
    header('Location: index.php?page=login');
    exit();
}

$stmt = $pdo->prepare('SELECT id, reset_token_expires_at FROM users WHERE reset_token = ?');
$stmt->execute([$token]);
$user = $stmt->fetch(PDO::FETCH_ASSOC);

$token_valid = false;

if (!$user) {
    $message = 'Token inválido ou expirado.';
    $message_type = 'danger';
} else {
    $expires = new DateTime($user['reset_token_expires_at']);
    $now = new DateTime();
    $token_valid = $now <= $expires;

    if (!$token_valid) {
        $message = 'Token expirado. Por favor, solicite uma nova redefinição de senha.';
        $message_type = 'danger';
    }
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $password = $_POST['password'] ?? '';
    $password_confirm = $_POST['password_confirm'] ?? '';

    if (!$token_valid) {
        // Mantém a mensagem de token inválido/expirado.
    } elseif (empty($password) || empty($password_confirm)) {
        $message = 'Por favor, preencha todos os campos.';
        $message_type = 'danger';
    } elseif ($password !== $password_confirm) {
        $message = 'As senhas não coincidem.';
        $message_type = 'danger';
    } else {
        $hashed_password = password_hash($password, PASSWORD_DEFAULT);
        $stmt = $pdo->prepare('UPDATE users SET password = ?, reset_token = NULL, reset_token_expires_at = NULL WHERE id = ?');
        $stmt->execute([$hashed_password, $user['id']]);

        $message = 'Senha redefinida com sucesso! Você já pode fazer login com a sua nova senha.';
        $message_type = 'success';
        $reset_done = true;
    }
}

include_once 'includes/header.php';
?>

<h2>Redefinir Senha</h2>

<?php if ($message): ?>
    <div class="alert alert-<?= acir_e($message_type) ?>" role="alert">
        <?= acir_e($message) ?>
    </div>
<?php endif; ?>

<?php if ($reset_done): ?>
    <div class="form-actions">
        <a href="index.php?page=login" class="btn btn-primary">Voltar para o login</a>
    </div>
<?php elseif (!$token_valid): ?>
    <div class="links" style="margin-top: 0;">
        <a href="index.php?page=esqueci_senha">Solicitar nova redefinição de senha</a>
    </div>
    <div class="form-actions">
        <a href="index.php?page=login" class="btn btn-secondary">Voltar para o login</a>
    </div>
<?php else: ?>
    <form action="index.php?page=redefinir_senha&token=<?= acir_e($token) ?>" method="POST">
        <?= acir_csrf_field() ?>
        <div class="field">
            <label for="password">Nova Senha</label>
            <input type="password" id="password" name="password" required autocomplete="new-password">
        </div>
        <div class="field">
            <label for="password_confirm">Confirmar Nova Senha</label>
            <input type="password" id="password_confirm" name="password_confirm" required autocomplete="new-password">
        </div>
        <div class="form-actions">
            <button type="submit" class="btn btn-primary">Redefinir Senha</button>
            <a href="index.php?page=login" class="btn btn-secondary">Voltar para o login</a>
        </div>
    </form>
<?php endif; ?>

<?php include_once 'includes/footer.php'; ?>
