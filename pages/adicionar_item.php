<?php
require_once 'includes/db.php';
acir_require_manager();
acir_require_csrf();

$erro = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $nome = trim($_POST['nome'] ?? '');
    $descricao = trim($_POST['descricao'] ?? '');
    $quantidade = $_POST['quantidade'] ?? 0;

    if ($nome === '' || !is_numeric($quantidade)) {
        $erro = 'Nome e quantidade são obrigatórios.';
    } else {
        try {
            $stmt = $pdo->prepare("INSERT INTO itens (nome, descricao, quantidade) VALUES (?, ?, ?)");
            $stmt->execute([$nome, $descricao, (int) $quantidade]);

            acir_flash_set('success', 'Item cadastrado com sucesso!');
            header('Location: index.php?page=itens');
            exit;
        } catch (PDOException $e) {
            $erro = 'Erro ao salvar item: ' . $e->getMessage();
        }
    }
}

include_once 'includes/header.php';
?>

<div class="page-head">
    <div>
        <h1>Adicionar Item</h1>
        <p>Cadastre um novo material no estoque.</p>
    </div>
    <div class="actions">
        <a href="index.php?page=itens" class="btn btn-secondary">Voltar para a lista</a>
    </div>
</div>

<?php if ($erro): ?>
    <div class="alert alert-danger"><?= acir_e($erro) ?></div>
<?php endif; ?>

<div class="card">
    <div class="card-body">
        <form action="index.php?page=adicionar_item" method="POST">
            <?= acir_csrf_field() ?>
            <div class="form-grid cols-2">
                <div class="field">
                    <label for="nome">Nome <span class="req">*</span></label>
                    <input type="text" id="nome" name="nome" required value="<?= acir_e($_POST['nome'] ?? '') ?>">
                </div>
                <div class="field">
                    <label for="quantidade">Quantidade inicial <span class="req">*</span></label>
                    <input type="number" id="quantidade" name="quantidade" min="0" required value="<?= acir_e($_POST['quantidade'] ?? '') ?>">
                </div>
            </div>
            <div class="field">
                <label for="descricao">Descrição</label>
                <textarea id="descricao" name="descricao" rows="3"><?= acir_e($_POST['descricao'] ?? '') ?></textarea>
            </div>
            <div class="form-actions">
                <button type="submit" class="btn btn-primary">Salvar</button>
                <a href="index.php?page=itens" class="btn btn-secondary">Cancelar</a>
            </div>
        </form>
    </div>
</div>

<?php include_once 'includes/footer.php'; ?>
