<?php
require_once 'includes/db.php';
acir_require_manager();
acir_require_csrf();

$erro = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $nome = trim($_POST['nome'] ?? '');
    $cnpj = trim($_POST['cnpj'] ?? '');
    $telefone = trim($_POST['telefone'] ?? '');
    $email = trim($_POST['email'] ?? '');
    $endereco = trim($_POST['endereco'] ?? '');

    if ($nome === '') {
        $erro = 'O nome do fornecedor é obrigatório.';
    } else {
        try {
            $stmt = $pdo->prepare("INSERT INTO fornecedores (nome, cnpj, telefone, email, endereco) VALUES (?, ?, ?, ?, ?)");
            $stmt->execute([$nome, $cnpj, $telefone, $email, $endereco]);

            acir_flash_set('success', 'Fornecedor cadastrado com sucesso!');
            header('Location: index.php?page=fornecedores');
            exit;
        } catch (PDOException $e) {
            $erro = 'Erro ao salvar fornecedor: ' . $e->getMessage();
        }
    }
}

include_once 'includes/header.php';
?>

<div class="page-head">
    <div>
        <h1>Adicionar Fornecedor</h1>
        <p>Cadastre uma empresa fornecedora de materiais.</p>
    </div>
    <div class="actions">
        <a href="index.php?page=fornecedores" class="btn btn-secondary">Voltar para a lista</a>
    </div>
</div>

<?php if ($erro): ?>
    <div class="alert alert-danger"><?= acir_e($erro) ?></div>
<?php endif; ?>

<div class="card">
    <div class="card-body">
        <form action="index.php?page=adicionar_fornecedor" method="POST">
            <?= acir_csrf_field() ?>
            <div class="form-grid cols-2">
                <div class="field">
                    <label for="nome">Nome <span class="req">*</span></label>
                    <input type="text" id="nome" name="nome" required value="<?= acir_e($_POST['nome'] ?? '') ?>">
                </div>
                <div class="field">
                    <label for="cnpj">CNPJ</label>
                    <input type="text" id="cnpj" name="cnpj" value="<?= acir_e($_POST['cnpj'] ?? '') ?>">
                </div>
                <div class="field">
                    <label for="telefone">Telefone</label>
                    <input type="text" id="telefone" name="telefone" value="<?= acir_e($_POST['telefone'] ?? '') ?>">
                </div>
                <div class="field">
                    <label for="email">E-mail</label>
                    <input type="email" id="email" name="email" value="<?= acir_e($_POST['email'] ?? '') ?>">
                </div>
            </div>
            <div class="field">
                <label for="endereco">Endereço</label>
                <textarea id="endereco" name="endereco" rows="3"><?= acir_e($_POST['endereco'] ?? '') ?></textarea>
            </div>
            <div class="form-actions">
                <button type="submit" class="btn btn-primary">Salvar</button>
                <a href="index.php?page=fornecedores" class="btn btn-secondary">Cancelar</a>
            </div>
        </form>
    </div>
</div>

<?php include_once 'includes/footer.php'; ?>
