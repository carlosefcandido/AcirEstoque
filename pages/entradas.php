<?php 
require_once 'includes/db.php';
acir_require_manager();
include_once 'includes/header.php'; 

$stmt = $pdo->query("SELECT e.id, i.nome AS item_nome, e.quantidade, e.data_entrada FROM entradas e JOIN itens i ON e.item_id = i.id ORDER BY e.data_entrada DESC");
$entradas = $stmt->fetchAll(PDO::FETCH_ASSOC);

?>

<div class="page-head">
    <div>
        <h1>Entradas</h1>
        <p>Histórico de materiais recebidos no estoque.</p>
    </div>
    <div class="actions">
        <a href="index.php?page=adicionar_entrada" class="btn btn-primary">Adicionar Entrada</a>
    </div>
</div>

<?php acir_flash_render(); ?>

<div class="table-wrap">
<table class="table table-striped">
    <thead>
        <tr>
            <th scope="col">#</th>
            <th scope="col">Item</th>
            <th scope="col">Quantidade</th>
            <th scope="col">Data</th>
        </tr>
    </thead>
    <tbody>
        <?php if (count($entradas) > 0): ?>
            <?php foreach ($entradas as $entrada): ?>
                <tr>
                    <th scope="row"><?= htmlspecialchars($entrada['id']) ?></th>
                    <td><?= htmlspecialchars($entrada['item_nome']) ?></td>
                    <td><?= htmlspecialchars($entrada['quantidade']) ?></td>
                    <td><?= htmlspecialchars(date('d/m/Y', strtotime($entrada['data_entrada']))) ?></td>
                </tr>
            <?php endforeach; ?>
        <?php else: ?>
            <tr>
                <td colspan="4" class="text-center">Nenhuma entrada cadastrada.</td>
            </tr>
        <?php endif; ?>
    </tbody>
</table>
</div>

<?php include_once 'includes/footer.php'; ?>