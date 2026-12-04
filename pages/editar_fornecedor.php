<?php
require_once 'includes/db.php';
acir_require_manager();
acir_require_csrf();

$id = $_GET['id'] ?? null;

if (!$id) {
    header('Location: index.php?page=fornecedores');
    exit;
}

$erro = '';

// Handle form submission for updating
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
            $stmt = $pdo->prepare("UPDATE fornecedores SET nome = ?, cnpj = ?, telefone = ?, email = ?, endereco = ? WHERE id = ?");
            $stmt->execute([$nome, $cnpj, $telefone, $email, $endereco, $id]);

            acir_flash_set('success', 'Fornecedor atualizado com sucesso!');
            header('Location: index.php?page=fornecedores');
            exit;
        } catch (PDOException $e) {
            $erro = 'Erro ao atualizar fornecedor: ' . $e->getMessage();
        }
    }
}

// Fetch the supplier to edit
try {
    $stmt = $pdo->prepare("SELECT * FROM fornecedores WHERE id = ?");
    $stmt->execute([$id]);
    $fornecedor = $stmt->fetch(PDO::FETCH_ASSOC);

    if (!$fornecedor) {
        header('Location: index.php?page=fornecedores');
        exit;
    }
} catch (PDOException $e) {
    die("Erro ao buscar fornecedor: " . $e->getMessage());
}

include_once 'includes/header.php';
?>

<div class="page-head">
    <div>
        <h1>Editar Fornecedor</h1>
        <p>Atualize os dados da empresa fornecedora.</p>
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
        <form action="index.php?page=editar_fornecedor&id=<?= (int) $id ?>" method="POST">
            <?= acir_csrf_field() ?>
            <div class="form-grid cols-2">
                <div class="field">
                    <label for="nome">Nome <span class="req">*</span></label>
                    <input type="text" id="nome" name="nome" required value="<?= acir_e($fornecedor['nome']) ?>">
                </div>
                <div class="field">
                    <label for="cnpj">CNPJ</label>
                    <input type="text" id="cnpj" name="cnpj" value="<?= acir_e($fornecedor['cnpj']) ?>">
                </div>
                <div class="field">
                    <label for="telefone">Telefone</label>
                    <input type="text" id="telefone" name="telefone" value="<?= acir_e($fornecedor['telefone']) ?>">
                </div>
                <div class="field">
                    <label for="email">E-mail</label>
                    <input type="email" id="email" name="email" value="<?= acir_e($fornecedor['email']) ?>">
                </div>
            </div>
            <div class="field">
                <label for="endereco">Endereço</label>
                <textarea id="endereco" name="endereco" rows="3"><?= acir_e($fornecedor['endereco']) ?></textarea>
            </div>
            <div class="form-actions">
                <button type="submit" class="btn btn-primary">Salvar Alterações</button>
                <a href="index.php?page=fornecedores" class="btn btn-secondary">Cancelar</a>
            </div>
        </form>
    </div>
</div>

<?php include_once 'includes/footer.php'; ?>
