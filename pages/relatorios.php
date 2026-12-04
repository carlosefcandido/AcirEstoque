<?php
require_once 'includes/db.php';
acir_require_admin();

// Report 1: Current Stock Levels
$stmt_stock = $pdo->query("SELECT nome, quantidade FROM itens WHERE ativo = 1 ORDER BY nome");
$stock_levels = $stmt_stock->fetchAll(PDO::FETCH_ASSOC);

// Report 2: Requisition Summary by Status
$stmt_requisition_summary = $pdo->query("SELECT status, COUNT(*) as total FROM requisicoes GROUP BY status");
$requisition_summary = $stmt_requisition_summary->fetchAll(PDO::FETCH_ASSOC);

// Report 3: Total Quantity of Items Disbursed per Cost Center
$stmt_items_per_cost_center = $pdo->query("SELECT cc.nome AS centro_de_custo, SUM(s.quantidade) AS total_quantidade_saida
                                            FROM saidas s
                                            JOIN centros_de_custo cc ON s.centro_de_custo_id = cc.id
                                            GROUP BY cc.nome
                                            ORDER BY total_quantidade_saida DESC");
$items_per_cost_center = $stmt_items_per_cost_center->fetchAll(PDO::FETCH_ASSOC);

// Report 4: Quantity of Requisitions per Cost Center
$stmt_requisitions_per_cost_center = $pdo->query("SELECT cc.nome AS centro_de_custo, COUNT(r.id) AS total_requisicoes
                                                    FROM requisicoes r
                                                    JOIN centros_de_custo cc ON r.centro_de_custo_id = cc.id
                                                    GROUP BY cc.nome
                                                    ORDER BY total_requisicoes DESC");
$requisitions_per_cost_center = $stmt_requisitions_per_cost_center->fetchAll(PDO::FETCH_ASSOC);

// Report 5: Quantity of Requisitions per User
$stmt_requisitions_per_user = $pdo->query("SELECT u.name AS usuario, COUNT(r.id) AS total_requisicoes
                                            FROM requisicoes r
                                            JOIN users u ON r.user_id = u.id
                                            GROUP BY u.name
                                            ORDER BY total_requisicoes DESC");
$requisitions_per_user = $stmt_requisitions_per_user->fetchAll(PDO::FETCH_ASSOC);

$report_tabs = [
    'estoque' => ['label' => 'Estoque', 'count' => count($stock_levels)],
    'status' => ['label' => 'Por status', 'count' => count($requisition_summary)],
    'saidas-centro' => ['label' => 'Saídas por centro', 'count' => count($items_per_cost_center)],
    'req-centro' => ['label' => 'Requisições por centro', 'count' => count($requisitions_per_cost_center)],
    'req-usuario' => ['label' => 'Requisições por usuário', 'count' => count($requisitions_per_user)],
];

$active_tab = $_GET['tab'] ?? 'estoque';
if (!isset($report_tabs[$active_tab])) {
    $active_tab = 'estoque';
}

include_once 'includes/header.php';
?>

<div class="page-head">
    <div>
        <h1>Relatórios</h1>
        <p>Visão consolidada do estoque e das requisições.</p>
    </div>
</div>

<nav class="report-tabs" aria-label="Relatórios">
    <?php foreach ($report_tabs as $tab_key => $tab_info): ?>
        <a class="nav-link <?= $active_tab === $tab_key ? 'active' : '' ?>"
           href="index.php?page=relatorios&amp;tab=<?= acir_e($tab_key) ?>"
           <?= $active_tab === $tab_key ? 'aria-current="page"' : '' ?>>
            <?= acir_e($tab_info['label']) ?>
            <span class="badge bg-secondary"><?= (int) $tab_info['count'] ?></span>
        </a>
    <?php endforeach; ?>
</nav>

<?php if ($active_tab === 'estoque'): ?>
    <div class="card">
        <div class="card-header">Níveis atuais de estoque</div>
        <div class="table-wrap">
            <table class="table table-striped">
                <thead>
                    <tr>
                        <th>Item</th>
                        <th>Quantidade em estoque</th>
                    </tr>
                </thead>
                <tbody>
                    <?php if (count($stock_levels) > 0): ?>
                        <?php foreach ($stock_levels as $item): ?>
                            <tr>
                                <td><?= acir_e($item['nome']) ?></td>
                                <td><?= (int) $item['quantidade'] ?></td>
                            </tr>
                        <?php endforeach; ?>
                    <?php else: ?>
                        <tr>
                            <td colspan="2" class="text-center text-muted">Nenhum item encontrado.</td>
                        </tr>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>
    </div>
<?php elseif ($active_tab === 'status'): ?>
    <div class="card">
        <div class="card-header">Resumo de requisições por status</div>
        <div class="table-wrap">
            <table class="table table-striped">
                <thead>
                    <tr>
                        <th>Status</th>
                        <th>Total</th>
                    </tr>
                </thead>
                <tbody>
                    <?php if (count($requisition_summary) > 0): ?>
                        <?php foreach ($requisition_summary as $summary): ?>
                            <tr>
                                <td><?= acir_e($summary['status']) ?></td>
                                <td><?= (int) $summary['total'] ?></td>
                            </tr>
                        <?php endforeach; ?>
                    <?php else: ?>
                        <tr>
                            <td colspan="2" class="text-center text-muted">Nenhuma requisição encontrada.</td>
                        </tr>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>
    </div>
<?php elseif ($active_tab === 'saidas-centro'): ?>
    <div class="card">
        <div class="card-header">Quantidade total de itens saídos por centro de custo</div>
        <div class="table-wrap">
            <table class="table table-striped">
                <thead>
                    <tr>
                        <th>Centro de custo</th>
                        <th>Quantidade total saída</th>
                    </tr>
                </thead>
                <tbody>
                    <?php if (count($items_per_cost_center) > 0): ?>
                        <?php foreach ($items_per_cost_center as $data): ?>
                            <tr>
                                <td><?= acir_e($data['centro_de_custo']) ?></td>
                                <td><?= (int) $data['total_quantidade_saida'] ?></td>
                            </tr>
                        <?php endforeach; ?>
                    <?php else: ?>
                        <tr>
                            <td colspan="2" class="text-center text-muted">Nenhuma saída registrada por centro de custo.</td>
                        </tr>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>
    </div>
<?php elseif ($active_tab === 'req-centro'): ?>
    <div class="card">
        <div class="card-header">Número de requisições por centro de custo</div>
        <div class="table-wrap">
            <table class="table table-striped">
                <thead>
                    <tr>
                        <th>Centro de custo</th>
                        <th>Total de requisições</th>
                    </tr>
                </thead>
                <tbody>
                    <?php if (count($requisitions_per_cost_center) > 0): ?>
                        <?php foreach ($requisitions_per_cost_center as $data): ?>
                            <tr>
                                <td><?= acir_e($data['centro_de_custo']) ?></td>
                                <td><?= (int) $data['total_requisicoes'] ?></td>
                            </tr>
                        <?php endforeach; ?>
                    <?php else: ?>
                        <tr>
                            <td colspan="2" class="text-center text-muted">Nenhuma requisição encontrada por centro de custo.</td>
                        </tr>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>
    </div>
<?php else: ?>
    <div class="card">
        <div class="card-header">Número de requisições por usuário</div>
        <div class="table-wrap">
            <table class="table table-striped">
                <thead>
                    <tr>
                        <th>Usuário</th>
                        <th>Total de requisições</th>
                    </tr>
                </thead>
                <tbody>
                    <?php if (count($requisitions_per_user) > 0): ?>
                        <?php foreach ($requisitions_per_user as $data): ?>
                            <tr>
                                <td><?= acir_e($data['usuario']) ?></td>
                                <td><?= (int) $data['total_requisicoes'] ?></td>
                            </tr>
                        <?php endforeach; ?>
                    <?php else: ?>
                        <tr>
                            <td colspan="2" class="text-center text-muted">Nenhuma requisição encontrada por usuário.</td>
                        </tr>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>
    </div>
<?php endif; ?>

<?php include_once 'includes/footer.php'; ?>
