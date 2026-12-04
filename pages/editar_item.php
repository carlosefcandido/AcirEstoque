<?php
require_once 'includes/db.php';
acir_require_manager();
acir_require_csrf();

$id = $_GET['id'] ?? null;

if (!$id) {
    header('Location: index.php?page=itens');
    exit;
}

$erro = '';

// Handle form submission for updating
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $nome = trim($_POST['nome'] ?? '');
    $descricao = trim($_POST['descricao'] ?? '');
    $quantidade = $_POST['quantidade'] ?? 0;

    if ($nome === '' || !is_numeric($quantidade)) {
        $erro = 'Nome e quantidade são obrigatórios.';
    } else {
        try {
            $stmt = $pdo->prepare("UPDATE itens SET nome = ?, descricao = ?, quantidade = ? WHERE id = ?");
            $stmt->execute([$nome, $descricao, (int) $quantidade, $id]);

            acir_flash_set('success', 'Item atualizado com sucesso!');
            header('Location: index.php?page=itens');
            exit;
        } catch (PDOException $e) {
            $erro = 'Erro ao atualizar item: ' . $e->getMessage();
        }
    }
}

// Fetch the item to edit
try {
    $stmt = $pdo->prepare("SELECT * FROM itens WHERE id = ?");
    $stmt->execute([$id]);
    $item = $stmt->fetch(PDO::FETCH_ASSOC);

    if (!$item) {
        header('Location: index.php?page=itens');
        exit;
    }
} catch (PDOException $e) {
    die("Erro ao buscar item: " . $e->getMessage());
}

include_once 'includes/header.php';
?>

<div class="page-head">
    <div>
        <h1>Editar Item</h1>
        <p>Atualize os dados do material.</p>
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
        <form action="index.php?page=editar_item&id=<?= (int) $id ?>" method="POST">
            <?= acir_csrf_field() ?>
            <div class="form-grid cols-2">
                <div class="field">
                    <label for="nome">Nome <span class="req">*</span></label>
                    <input type="text" id="nome" name="nome" required value="<?= acir_e($item['nome']) ?>">
                </div>
                <div class="field">
                    <label for="quantidade">Quantidade em estoque <span class="req">*</span></label>
                    <input type="number" id="quantidade" name="quantidade" min="0" required value="<?= (int) $item['quantidade'] ?>">
                </div>
            </div>
            <div class="field">
                <label for="descricao">Descrição</label>
                <textarea id="descricao" name="descricao" rows="3"><?= acir_e($item['descricao']) ?></textarea>
            </div>
            <div class="form-actions">
                <button type="submit" class="btn btn-primary">Salvar Alterações</button>
                <a href="index.php?page=itens" class="btn btn-secondary">Cancelar</a>
            </div>
        </form>
    </div>
</div>

<?php include_once 'includes/footer.php'; ?>
