<?php
require_once 'includes/db.php';
require_once 'includes/mailer.php';

// Check if user is logged in and is a cost_center_employee
if (!isset($_SESSION['user_id'])) {
    header('Location: index.php?page=login');
    exit();
}

$user_centro_de_custo_id = $_SESSION['centro_de_custo_id'];
$user_role = $_SESSION['role'];

// Fetch items for the dropdown
$stmt_itens = $pdo->query("SELECT id, nome, quantidade FROM itens WHERE ativo = 1 ORDER BY nome");
$itens = $stmt_itens->fetchAll(PDO::FETCH_ASSOC);

// Fetch cost centers if the user is an admin or stock manager
$centros_de_custo = [];
if ($user_role === 'admin' || $user_role === 'estoquista') {
    $stmt_centros = $pdo->query("SELECT id, nome FROM centros_de_custo ORDER BY nome");
    $centros_de_custo = $stmt_centros->fetchAll(PDO::FETCH_ASSOC);
}

$message = '';
$message_type = '';

// Handle form submission
if ($_SERVER['REQUEST_METHOD'] === 'POST' && !acir_csrf_valid()) {
    $message = 'Sessão expirada. Recarregue a página e tente novamente.';
    $message_type = 'danger';
} elseif ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $items = $_POST['items'] ?? [];
    $data_requisicao = date('Y-m-d');
    $user_id = $_SESSION['user_id'];
    $centro_de_custo_id = ($user_role === 'admin' || $user_role === 'estoquista') ? ($_POST['centro_de_custo_id'] ?? null) : $user_centro_de_custo_id;

    if (empty($centro_de_custo_id)) {
        $message = 'Selecione um centro de custo.';
        $message_type = 'danger';
    } elseif (!empty($items)) {
        $pdo->beginTransaction();
        try {
            // Inserir na tabela requisicoes
            $stmt = $pdo->prepare("INSERT INTO requisicoes (centro_de_custo_id, user_id, data_requisicao, status) VALUES (?, ?, ?, 'Pendente')");
            $stmt->execute([$centro_de_custo_id, $user_id, $data_requisicao]);
            $requisicao_id = $pdo->lastInsertId();

            // Inserir na tabela requisicao_itens
            $stmt_item = $pdo->prepare("INSERT INTO requisicao_itens (requisicao_id, item_id, quantidade) VALUES (?, ?, ?)");
            $stmt_item_ativo = $pdo->prepare("SELECT id FROM itens WHERE id = ? AND ativo = 1");
            $itens_inseridos = 0;

            foreach ($items as $item) {
                $item_id = isset($item['id']) ? (int) $item['id'] : 0;
                $quantidade = isset($item['quantidade']) ? (int) $item['quantidade'] : 0;

                if ($item_id <= 0 || $quantidade <= 0) {
                    continue;
                }

                $stmt_item_ativo->execute([$item_id]);
                if (!$stmt_item_ativo->fetchColumn()) {
                    continue; // item inexistente ou excluído
                }

                $stmt_item->execute([$requisicao_id, $item_id, $quantidade]);
                $itens_inseridos++;
            }

            if ($itens_inseridos === 0) {
                $pdo->rollBack();
                $message = 'Adicione pelo menos um item válido à requisição.';
                $message_type = 'danger';
            } else {
                $pdo->commit();

                // Notifica administradores/estoquistas e o solicitante. Uma falha
                // de e-mail não deve impedir o registro da requisição.
                acir_notificar_nova_requisicao($pdo, (int) $requisicao_id);

                $message = 'Requisição enviada com sucesso!';
                $message_type = 'success';
            }
        } catch (PDOException $e) {
            if ($pdo->inTransaction()) {
                $pdo->rollBack();
            }
            $message = 'Erro ao enviar requisição: ' . $e->getMessage();
            $message_type = 'danger';
        }
    } else {
        $message = 'Adicione pelo menos um item à requisição.';
        $message_type = 'danger';
    }
}

include_once 'includes/header.php';
?>

<div class="page-head">
    <div>
        <h1>Fazer Requisição de Material</h1>
        <p>Selecione os itens e as quantidades desejadas.</p>
    </div>
    <div class="actions">
        <a href="index.php?page=minhas_requisicoes" class="btn btn-secondary">Minhas requisições</a>
    </div>
</div>

<?php if ($message): ?>
    <div class="alert alert-<?= acir_e($message_type) ?>">
        <?= acir_e($message) ?>
    </div>
<?php endif; ?>

<div class="card">
    <div class="card-body">
        <form action="index.php?page=fazer_requisicao" method="POST">
            <?= acir_csrf_field() ?>
            <?php if ($user_role === 'admin' || $user_role === 'estoquista'): ?>
                <div class="field">
                    <label for="centro_de_custo_id">Centro de Custo <span class="req">*</span></label>
                    <select id="centro_de_custo_id" name="centro_de_custo_id" required>
                        <option selected disabled value="">Selecione um centro de custo</option>
                        <?php foreach ($centros_de_custo as $centro): ?>
                            <option value="<?= (int) $centro['id'] ?>"><?= acir_e($centro['nome']) ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>
            <?php endif; ?>

            <h2 class="section-title mt-2">Itens da requisição</h2>

            <div id="items-container">
                <div class="form-grid cols-3 item-row" style="margin-bottom: 14px; align-items: end;">
                    <div class="field">
                        <label>Item</label>
                        <select name="items[0][id]" required>
                            <option selected disabled value="">Selecione um item</option>
                            <?php foreach ($itens as $item): ?>
                                <option value="<?= (int) $item['id'] ?>">
                                    <?= acir_e($item['nome']) ?> (estoque: <?= (int) $item['quantidade'] ?>)
                                </option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <div class="field">
                        <label>Quantidade</label>
                        <input type="number" name="items[0][quantidade]" min="1" required>
                    </div>
                    <div class="field">
                        <label>&nbsp;</label>
                        <button type="button" class="btn btn-danger remove-item-btn" style="display:none;">Remover</button>
                    </div>
                </div>
            </div>

            <div class="form-actions">
                <button type="button" id="add-item-btn" class="btn btn-secondary">Adicionar outro item</button>
                <button type="submit" class="btn btn-primary">Enviar Requisição</button>
            </div>
        </form>
    </div>
</div>

<script>
document.addEventListener('DOMContentLoaded', function () {
    const itemsContainer = document.getElementById('items-container');
    const addItemBtn = document.getElementById('add-item-btn');
    let itemIndex = 1;

    addItemBtn.addEventListener('click', function () {
        const newItemRow = document.createElement('div');
        newItemRow.classList.add('form-grid', 'cols-3', 'item-row');
        newItemRow.style.marginBottom = '14px';
        newItemRow.style.alignItems = 'end';
        newItemRow.innerHTML = `
            <div class="field">
                <label>Item</label>
                <select name="items[${itemIndex}][id]" required>
                    <option selected disabled value="">Selecione um item</option>
                    <?php foreach ($itens as $item): ?>
                        <option value="<?= (int) $item['id'] ?>">
                            <?= acir_e($item['nome']) ?> (estoque: <?= (int) $item['quantidade'] ?>)
                        </option>
                    <?php endforeach; ?>
                </select>
            </div>
            <div class="field">
                <label>Quantidade</label>
                <input type="number" name="items[${itemIndex}][quantidade]" min="1" required>
            </div>
            <div class="field">
                <label>&nbsp;</label>
                <button type="button" class="btn btn-danger remove-item-btn">Remover</button>
            </div>
        `;
        itemsContainer.appendChild(newItemRow);
        itemIndex++;
        updateRemoveButtons();
    });

    itemsContainer.addEventListener('click', function (e) {
        if (e.target && e.target.classList.contains('remove-item-btn')) {
            e.target.closest('.item-row').remove();
            updateRemoveButtons();
        }
    });

    function updateRemoveButtons() {
        const removeButtons = itemsContainer.querySelectorAll('.remove-item-btn');
        if (removeButtons.length === 1) {
            removeButtons[0].style.display = 'none';
        } else {
            removeButtons.forEach(btn => btn.style.display = 'block');
        }
    }

    updateRemoveButtons();
});
</script>

<?php include_once 'includes/footer.php'; ?>