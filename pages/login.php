<?php
require_once 'includes/db.php';
acir_require_csrf();

$error_message = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $email = trim($_POST['email'] ?? '');
    $password = $_POST['password'] ?? '';

    if (empty($email) || empty($password)) {
        $error_message = 'Por favor, preencha todos os campos.';
    } else {
        $stmt = $pdo->prepare('SELECT id, name, email, password, role, centro_de_custo_id FROM users WHERE email = ?');
        $stmt->execute([$email]);
        $user = $stmt->fetch(PDO::FETCH_ASSOC);

        if ($user && password_verify($password, $user['password'])) {
            session_regenerate_id(true);

            $_SESSION['user_id'] = $user['id'];
            $_SESSION['name'] = $user['name'];
            $_SESSION['email'] = $user['email'];
            $_SESSION['role'] = $user['role'];
            $_SESSION['centro_de_custo_id'] = $user['centro_de_custo_id'];
            header('Location: index.php');
            exit();
        } else {
            $error_message = 'E-mail ou senha inválidos.';
        }
    }
}

include_once 'includes/header.php';
?>

<h2>Entrar</h2>

<?php if ($error_message): ?>
    <div class="alert alert-danger" role="alert">
        <?= acir_e($error_message) ?>
    </div>
<?php endif; ?>

<form action="index.php?page=login" method="POST">
    <?= acir_csrf_field() ?>
    <div class="field">
        <label for="email">E-mail</label>
        <input type="email" id="email" name="email" required autocomplete="email">
    </div>
    <div class="field">
        <label for="password">Senha</label>
        <input type="password" id="password" name="password" required autocomplete="current-password">
    </div>
    <div class="form-actions">
        <button type="submit" class="btn btn-primary">Entrar</button>
    </div>
    <div class="links">
        <a href="index.php?page=esqueci_senha">Esqueci a senha</a>
    </div>
</form>

<?php include_once 'includes/footer.php'; ?>
