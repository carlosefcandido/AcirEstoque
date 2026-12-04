<?php
require_once 'includes/db.php';
acir_require_manager();
acir_require_csrf();

// Itens disponíveis para entrada
$stmt = $pdo->query("SELECT id, nome FROM itens WHERE ativo = 1 ORDER BY nome");
$itens = $stmt->fetchAll(PDO::FETCH_ASSOC);

$erro = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $item_id = $_POST['item_id'] ?? null;
    $quantidade = $_POST['quantidade'] ?? 0;
    $data_entrada = $_POST['data_entrada'] ?? date('Y-m-d');

    if (empty($item_id) || !is_numeric($quantidade) || $quantidade <= 0) {
        $erro = 'Todos os campos são obrigatórios e a quantidade deve ser maior que zero.';
    } else {
        try {
            $pdo->beginTransaction();

            $stmt = $pdo->prepare("INSERT INTO entradas (item_id, quantidade, data_entrada) VALUES (?, ?, ?)");
            $stmt->execute([$item_id, $quantidade, $data_entrada]);

            $stmt = $pdo->prepare("UPDATE itens SET quantidade = quantidade + ? WHERE id = ?");
            $stmt->execute([$quantidade, $item_id]);

            $pdo->commit();

            acir_flash_set('success', 'Entrada registrada com sucesso!');
            header('Location: index.php?page=entradas');
            exit;
        } catch (PDOException $e) {
            if ($pdo->inTransaction()) {
                $pdo->rollBack();
            }
            $erro = 'Erro ao salvar entrada: ' . $e->getMessage();
        }
    }
}

include_once 'includes/header.php';
?>

<div class="page-head">
    <div>
        <h1>Adicionar Entrada</h1>
        <p>Registre o recebimento de materiais no estoque.</p>
    </div>
    <div class="actions">
        <a href="index.php?page=entradas" class="btn btn-secondary">Voltar para a lista</a>
    </div>
</div>

<?php if ($erro): ?>
    <div class="alert alert-danger"><?= acir_e($erro) ?></div>
<?php endif; ?>

<div class="card">
    <div class="card-body">
        <form action="index.php?page=adicionar_entrada" method="POST">
            <?= acir_csrf_field() ?>
            <div class="field">
                <label for="item_id">Item <span class="req">*</span></label>
                <select id="item_id" name="item_id" required>
                    <option selected disabled value="">Selecione um item</option>
                    <?php foreach ($itens as $item): ?>
                        <option value="<?= (int) $item['id'] ?>"><?= acir_e($item['nome']) ?></option>
                    <?php endforeach; ?>
                </select>
            </div>
            <div class="form-grid cols-2">
                <div class="field">
                    <label for="quantidade">Quantidade <span class="req">*</span></label>
                    <input type="number" id="quantidade" name="quantidade" min="1" required value="<?= acir_e($_POST['quantidade'] ?? '') ?>">
                </div>
                <div class="field">
                    <label for="data_entrada">Data <span class="req">*</span></label>
                    <input type="date" id="data_entrada" name="data_entrada" value="<?= acir_e($_POST['data_entrada'] ?? date('Y-m-d')) ?>" required>
                </div>
            </div>
            <div class="form-actions">
                <button type="submit" class="btn btn-primary">Salvar</button>
                <a href="index.php?page=entradas" class="btn btn-secondary">Cancelar</a>
            </div>
        </form>
    </div>
</div>

<?php include_once 'includes/footer.php'; ?>
