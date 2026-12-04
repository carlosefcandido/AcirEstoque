<?php
require_once 'includes/db.php';

// Check if user is logged in and is a cost_center_employee
if (!isset($_SESSION['user_id'])) {
    header('Location: index.php?page=login');
    exit();
}

$user_id = (int) $_SESSION['user_id'];

$stmt = $pdo->prepare(
    "SELECT r.id, r.data_requisicao, r.status, r.observacoes
     FROM requisicoes r
     WHERE r.user_id = ?
     ORDER BY r.id DESC"
);
$stmt->execute([$user_id]);
$requisicoes = $stmt->fetchAll(PDO::FETCH_ASSOC);

$stmt = $pdo->prepare(
    "SELECT ri.requisicao_id, ri.quantidade, ri.quantidade_liberada, i.nome
     FROM requisicao_itens ri
     JOIN itens i ON i.id = ri.item_id
     JOIN requisicoes r ON r.id = ri.requisicao_id
     WHERE r.user_id = ?
     ORDER BY i.nome"
);
$stmt->execute([$user_id]);
$itens_por_requisicao = [];
foreach ($stmt->fetchAll(PDO::FETCH_ASSOC) as $item) {
    $itens_por_requisicao[(int) $item['requisicao_id']][] = $item;
}

$status_classes = [
    'Pendente' => 'secondary',
    'Aprovada' => 'success',
    'Rejeitada' => 'danger',
    'Concluída' => 'primary',
];

include_once 'includes/header.php';
?>

<div class="page-head">
    <div>
        <h1>Minhas Requisições</h1>
        <p>Acompanhe o status e as quantidades liberadas de cada solicitação.</p>
    </div>
    <div class="actions">
        <a href="index.php?page=fazer_requisicao" class="btn btn-primary">Nova requisição</a>
    </div>
</div>

<?php acir_flash_render(); ?>

<div class="table-wrap">
    <table class="table table-striped align-middle">
        <thead>
            <tr>
                <th scope="col">#</th>
                <th scope="col">Itens (solicitado → liberado)</th>
                <th scope="col">Data da Requisição</th>
                <th scope="col">Status</th>
                <th scope="col">Observações</th>
            </tr>
        </thead>
        <tbody>
            <?php if (count($requisicoes) > 0): ?>
                <?php foreach ($requisicoes as $requisicao): ?>
                    <?php
                        $itens = $itens_por_requisicao[(int) $requisicao['id']] ?? [];
                        $status = $requisicao['status'];
                        $classe = $status_classes[$status] ?? 'secondary';
                    ?>
                    <tr>
                        <th scope="row"><?= (int) $requisicao['id'] ?></th>
                        <td>
                            <?php if (count($itens) > 0): ?>
                                <ul class="mb-0 ps-3">
                                    <?php foreach ($itens as $item): ?>
                                        <li>
                                            <?= acir_e($item['nome']) ?>:
                                            <strong><?= (int) $item['quantidade'] ?></strong> solicitado(s)
                                            <?php if ($item['quantidade_liberada'] !== null): ?>
                                                → <strong><?= (int) $item['quantidade_liberada'] ?></strong> liberado(s)
                                            <?php elseif ($status === 'Pendente'): ?>
                                                <span class="text-muted">→ aguardando liberação</span>
                                            <?php endif; ?>
                                        </li>
                                    <?php endforeach; ?>
                                </ul>
                            <?php else: ?>
                                <span class="text-muted">Sem itens</span>
                            <?php endif; ?>
                        </td>
                        <td><?= acir_e(date('d/m/Y', strtotime($requisicao['data_requisicao']))) ?></td>
                        <td><span class="badge bg-<?= acir_e($classe) ?>"><?= acir_e($status) ?></span></td>
                        <td><?= $requisicao['observacoes'] ? acir_e($requisicao['observacoes']) : '<span class="text-muted">—</span>' ?></td>
                    </tr>
                <?php endforeach; ?>
            <?php else: ?>
                <tr>
                    <td colspan="5" class="text-center">Nenhuma requisição encontrada.</td>
                </tr>
            <?php endif; ?>
        </tbody>
    </table>
</div>

<?php include_once 'includes/footer.php'; ?>
