<?php 
require_once 'includes/db.php';
acir_require_manager();
include_once 'includes/header.php'; 

$stmt = $pdo->query("SELECT s.id, i.nome AS item_nome, s.quantidade, s.data_saida, c.nome AS centro_de_custo_nome FROM saidas s JOIN itens i ON s.item_id = i.id LEFT JOIN centros_de_custo c ON s.centro_de_custo_id = c.id ORDER BY s.data_saida DESC");
$saidas = $stmt->fetchAll(PDO::FETCH_ASSOC);

?>

<div class="page-head">
    <div>
        <h1>Saídas</h1>
        <p>Histórico de materiais retirados do estoque.</p>
    </div>
    <div class="actions">
        <a href="index.php?page=adicionar_saida" class="btn btn-primary">Adicionar Saída</a>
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
            <th scope="col">Centro de Custo</th>
            <th scope="col">Data</th>
        </tr>
    </thead>
    <tbody>
        <?php if (count($saidas) > 0): ?>
            <?php foreach ($saidas as $saida): ?>
                <tr>
                    <th scope="row"><?= htmlspecialchars($saida['id']) ?></th>
                    <td><?= htmlspecialchars($saida['item_nome']) ?></td>
                    <td><?= htmlspecialchars($saida['quantidade']) ?></td>
                    <td><?= htmlspecialchars($saida['centro_de_custo_nome']) ?></td>
                    <td><?= htmlspecialchars(date('d/m/Y', strtotime($saida['data_saida']))) ?></td>
                </tr>
            <?php endforeach; ?>
        <?php else: ?>
            <tr>
                <td colspan="5" class="text-center">Nenhuma saída cadastrada.</td>
            </tr>
        <?php endif; ?>
    </tbody>
</table>
</div>

<?php include_once 'includes/footer.php'; ?>