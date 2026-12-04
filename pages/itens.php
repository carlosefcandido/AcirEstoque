<?php
require_once 'includes/db.php';

// Check if user is logged in
if (!isset($_SESSION['user_id'])) {
    header('Location: index.php?page=login');
    exit();
}

include_once 'includes/header.php';

$stmt = $pdo->query("SELECT * FROM itens WHERE ativo = 1 ORDER BY nome");
$itens = $stmt->fetchAll(PDO::FETCH_ASSOC);
$pode_gerenciar = $_SESSION['role'] !== 'funcionario';
?>

<div class="page-head">
    <div>
        <h1>Itens</h1>
        <p>Consulte o estoque e mantenha o cadastro de materiais atualizado.</p>
    </div>
    <?php if ($pode_gerenciar): ?>
        <div class="actions">
            <a href="index.php?page=adicionar_item" class="btn btn-primary">Adicionar Item</a>
        </div>
    <?php endif; ?>
</div>

<?php acir_flash_render(); ?>

<div class="card">
    <div class="card-body">
        <div class="field">
            <label for="searchInput">Buscar item</label>
            <input type="text" id="searchInput" placeholder="Digite o nome do item...">
        </div>
    </div>
</div>

<div class="table-wrap">
    <table class="table table-striped align-middle">
    <thead>
        <tr>
            <th scope="col">#</th>
            <th scope="col">Nome</th>
            <th scope="col">Descrição</th>
            <th scope="col">Quantidade</th>
            <?php if ($pode_gerenciar): ?>
                <th scope="col">Ações</th>
            <?php endif; ?>
        </tr>
    </thead>
    <tbody id="itemsTableBody">
        <?php if (count($itens) > 0): ?>
            <?php foreach ($itens as $item): ?>
                <tr class="item-row">
                    <th scope="row"><?= (int) $item['id'] ?></th>
                    <td class="item-name"><?= acir_e($item['nome']) ?></td>
                    <td><?= acir_e($item['descricao']) ?></td>
                    <td><?= (int) $item['quantidade'] ?></td>
                    <?php if ($pode_gerenciar): ?>
                        <td class="text-nowrap">
                            <a href="index.php?page=editar_item&id=<?= (int) $item['id'] ?>" class="btn btn-sm btn-warning">Editar</a>
                            <form action="index.php?page=excluir_item" method="POST" class="d-inline"
                                  onsubmit="return confirm('Deseja realmente excluir este item? Ele deixará de aparecer nas listas e nas novas requisições.');">
                                <?= acir_csrf_field() ?>
                                <input type="hidden" name="id" value="<?= (int) $item['id'] ?>">
                                <button type="submit" class="btn btn-sm btn-danger">Excluir</button>
                            </form>
                        </td>
                    <?php endif; ?>
                </tr>
            <?php endforeach; ?>
        <?php else: ?>
            <tr>
                <td colspan="<?= $pode_gerenciar ? 5 : 4 ?>" class="text-center">Nenhum item cadastrado.</td>
            </tr>
        <?php endif; ?>
    </tbody>
</table>
</div>

<script>
document.addEventListener('DOMContentLoaded', function () {
    const searchInput = document.getElementById('searchInput');
    const tableBody = document.getElementById('itemsTableBody');
    const rows = tableBody.querySelectorAll('tr.item-row');

    if (!searchInput) {
        return;
    }

    searchInput.addEventListener('input', function () {
        const searchTerm = searchInput.value.toLowerCase();

        rows.forEach(function (row) {
            const itemName = row.querySelector('.item-name').textContent.toLowerCase();
            row.style.display = itemName.includes(searchTerm) ? '' : 'none';
        });
    });
});
</script>

<?php include_once 'includes/footer.php'; ?>
