<?php
require_once 'includes/db.php';
acir_require_admin();
acir_require_csrf();

$id = $_GET['id'] ?? null;

if (!$id) {
    header('Location: index.php?page=centros_de_custo');
    exit;
}

$erro = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $nome = trim($_POST['nome'] ?? '');
    $sigla = strtoupper(trim($_POST['sigla'] ?? ''));

    if ($nome === '') {
        $erro = 'O nome do centro de custo é obrigatório.';
    } elseif (mb_strlen($sigla) > 20) {
        $erro = 'A sigla deve ter no máximo 20 caracteres.';
    } else {
        try {
            $stmt = $pdo->prepare("UPDATE centros_de_custo SET nome = ?, sigla = ? WHERE id = ?");
            $stmt->execute([$nome, $sigla !== '' ? $sigla : null, $id]);

            acir_flash_set('success', 'Centro de custo atualizado com sucesso!');
            header('Location: index.php?page=centros_de_custo');
            exit;
        } catch (PDOException $e) {
            $erro = $e->getCode() === '23000'
                ? 'Já existe um centro de custo com este nome ou sigla.'
                : 'Erro ao atualizar centro de custo: ' . $e->getMessage();
        }
    }
}

try {
    $stmt = $pdo->prepare("SELECT * FROM centros_de_custo WHERE id = ?");
    $stmt->execute([$id]);
    $centro_de_custo = $stmt->fetch(PDO::FETCH_ASSOC);

    if (!$centro_de_custo) {
        header('Location: index.php?page=centros_de_custo');
        exit;
    }
} catch (PDOException $e) {
    die("Erro ao buscar centro de custo: " . $e->getMessage());
}

include_once 'includes/header.php';
?>

<div class="page-head">
    <div>
        <h1>Editar Centro de Custo</h1>
        <p>Atualize o nome ou a sigla do setor.</p>
    </div>
    <div class="actions">
        <a href="index.php?page=centros_de_custo" class="btn btn-secondary">Voltar para a lista</a>
    </div>
</div>

<?php if ($erro): ?>
    <div class="alert alert-danger"><?= acir_e($erro) ?></div>
<?php endif; ?>

<div class="card">
    <div class="card-body">
        <form action="index.php?page=editar_centro_de_custo&id=<?= (int) $id ?>" method="POST">
            <?= acir_csrf_field() ?>
            <div class="form-grid cols-2">
                <div class="field">
                    <label for="nome">Nome <span class="req">*</span></label>
                    <input type="text" id="nome" name="nome" required
                           value="<?= acir_e($_POST['nome'] ?? $centro_de_custo['nome']) ?>">
                </div>
                <div class="field">
                    <label for="sigla">Sigla (opcional)</label>
                    <input type="text" id="sigla" name="sigla" maxlength="20" class="text-uppercase"
                           value="<?= acir_e($_POST['sigla'] ?? $centro_de_custo['sigla']) ?>">
                    <span class="hint">Use a mesma sigla do setor na planilha de controle de estoque.</span>
                </div>
            </div>
            <div class="form-actions">
                <button type="submit" class="btn btn-primary">Salvar Alterações</button>
                <a href="index.php?page=centros_de_custo" class="btn btn-secondary">Cancelar</a>
            </div>
        </form>
    </div>
</div>

<?php include_once 'includes/footer.php'; ?>
