<?php
require_once 'includes/db.php';
acir_require_manager();
acir_require_csrf();

// Itens disponíveis para saída
$stmt_itens = $pdo->query("SELECT id, nome, quantidade FROM itens WHERE ativo = 1 ORDER BY nome");
$itens = $stmt_itens->fetchAll(PDO::FETCH_ASSOC);

// Centros de custo
$stmt_centros = $pdo->query("SELECT id, nome FROM centros_de_custo ORDER BY nome");
$centros_de_custo = $stmt_centros->fetchAll(PDO::FETCH_ASSOC);

$erro = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $item_id = filter_var($_POST['item_id'] ?? null, FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);
    $quantidade = filter_var($_POST['quantidade'] ?? null, FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);
    $data_saida = $_POST['data_saida'] ?? date('Y-m-d');
    $centro_de_custo_id = filter_var($_POST['centro_de_custo_id'] ?? null, FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);

    if ($item_id === false || $quantidade === false || $centro_de_custo_id === false) {
        $erro = 'Todos os campos são obrigatórios e a quantidade deve ser um número inteiro maior que zero.';
    } else {
        try {
            $pdo->beginTransaction();

            // Baixa atômica: só desconta se ainda houver estoque suficiente.
            $stmt = $pdo->prepare(
                "UPDATE itens
                 SET quantidade = quantidade - ?
                 WHERE id = ? AND ativo = 1 AND quantidade >= ?"
            );
            $stmt->execute([$quantidade, $item_id, $quantidade]);

            if ($stmt->rowCount() === 0) {
                $pdo->rollBack();
                $erro = 'Item não encontrado, excluído ou com estoque insuficiente.';
            } else {
                $stmt = $pdo->prepare("INSERT INTO saidas (item_id, quantidade, data_saida, centro_de_custo_id) VALUES (?, ?, ?, ?)");
                $stmt->execute([$item_id, $quantidade, $data_saida, $centro_de_custo_id]);

                $pdo->commit();

                acir_flash_set('success', 'Saída registrada com sucesso!');
                header('Location: index.php?page=saidas');
                exit;
            }
        } catch (PDOException $e) {
            if ($pdo->inTransaction()) {
                $pdo->rollBack();
            }
            error_log('Erro ao salvar saída: ' . $e->getMessage());
            $erro = 'Erro ao salvar saída. Tente novamente.';
        }
    }
}

include_once 'includes/header.php';
?>

<div class="page-head">
    <div>
        <h1>Adicionar Saída</h1>
        <p>Registre a retirada de materiais do estoque.</p>
    </div>
    <div class="actions">
        <a href="index.php?page=saidas" class="btn btn-secondary">Voltar para a lista</a>
    </div>
</div>

<?php if ($erro): ?>
    <div class="alert alert-danger"><?= acir_e($erro) ?></div>
<?php endif; ?>

<div class="card">
    <div class="card-body">
        <form action="index.php?page=adicionar_saida" method="POST">
            <?= acir_csrf_field() ?>
            <div class="field">
                <label for="item_id">Item <span class="req">*</span></label>
                <select id="item_id" name="item_id" required>
                    <option selected disabled value="">Selecione um item</option>
                    <?php foreach ($itens as $item): ?>
                        <option value="<?= (int) $item['id'] ?>">
                            <?= acir_e($item['nome']) ?> (estoque: <?= (int) $item['quantidade'] ?>)
                        </option>
                    <?php endforeach; ?>
                </select>
            </div>
            <div class="field">
                <label for="centro_de_custo_id">Centro de Custo <span class="req">*</span></label>
                <select id="centro_de_custo_id" name="centro_de_custo_id" required>
                    <option selected disabled value="">Selecione um centro de custo</option>
                    <?php foreach ($centros_de_custo as $centro): ?>
                        <option value="<?= (int) $centro['id'] ?>"><?= acir_e($centro['nome']) ?></option>
                    <?php endforeach; ?>
                </select>
            </div>
            <div class="form-grid cols-2">
                <div class="field">
                    <label for="quantidade">Quantidade <span class="req">*</span></label>
                    <input type="number" id="quantidade" name="quantidade" min="1" required value="<?= acir_e($_POST['quantidade'] ?? '') ?>">
                </div>
                <div class="field">
                    <label for="data_saida">Data <span class="req">*</span></label>
                    <input type="date" id="data_saida" name="data_saida" value="<?= acir_e($_POST['data_saida'] ?? date('Y-m-d')) ?>" required>
                </div>
            </div>
            <div class="form-actions">
                <button type="submit" class="btn btn-primary">Salvar</button>
                <a href="index.php?page=saidas" class="btn btn-secondary">Cancelar</a>
            </div>
        </form>
    </div>
</div>

<?php include_once 'includes/footer.php'; ?>
