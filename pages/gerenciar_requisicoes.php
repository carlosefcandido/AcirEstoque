<?php
require_once 'includes/db.php';
acir_require_manager();

$message = '';
$message_type = '';

// Handle approval/rejection
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $requisicao_id = isset($_POST['requisicao_id']) ? (int) $_POST['requisicao_id'] : 0;
    $action = $_POST['action'] ?? null; // 'approve' or 'reject'
    $observacoes = trim($_POST['observacoes'] ?? '');
    $aprovador_user_id = (int) $_SESSION['user_id'];
    $data_aprovacao = date('Y-m-d');

    if (!acir_csrf_valid()) {
        $message = 'Sessão expirada. Recarregue a página e tente novamente.';
        $message_type = 'danger';
    } elseif ($requisicao_id <= 0 || !in_array($action, ['approve', 'reject'], true)) {
        $message = 'Ação inválida.';
        $message_type = 'danger';
    } else {
        try {
            $pdo->beginTransaction();

            $stmt_req = $pdo->prepare("SELECT * FROM requisicoes WHERE id = ? AND status = 'Pendente' FOR UPDATE");
            $stmt_req->execute([$requisicao_id]);
            $requisicao = $stmt_req->fetch(PDO::FETCH_ASSOC);

            if (!$requisicao) {
                $message = 'Requisição não encontrada ou já processada.';
                $message_type = 'danger';
            } elseif ($action === 'reject') {
                $stmt = $pdo->prepare(
                    "UPDATE requisicoes
                     SET status = 'Rejeitada', data_aprovacao = ?, aprovador_user_id = ?, observacoes = ?
                     WHERE id = ?"
                );
                $stmt->execute([$data_aprovacao, $aprovador_user_id, $observacoes ?: null, $requisicao_id]);

                $message = 'Requisição rejeitada com sucesso!';
                $message_type = 'success';
            } else {
                // -----------------------------------------------------------------
                // Aprovação com quantidade efetivamente liberada por item
                // -----------------------------------------------------------------
                $stmt_items = $pdo->prepare(
                    "SELECT ri.id AS requisicao_item_id, ri.item_id,
                            ri.quantidade AS quantidade_solicitada,
                            i.nome, i.quantidade AS estoque_atual, i.ativo
                     FROM requisicao_itens ri
                     JOIN itens i ON i.id = ri.item_id
                     WHERE ri.requisicao_id = ?
                     ORDER BY i.nome"
                );
                $stmt_items->execute([$requisicao_id]);
                $requisicao_itens = $stmt_items->fetchAll(PDO::FETCH_ASSOC);

                if (empty($requisicao_itens)) {
                    $message = 'Esta requisição não possui itens.';
                    $message_type = 'danger';
                } else {
                    $liberadas = $_POST['quantidades_liberadas'] ?? [];
                    $quantidades = [];   // requisicao_item_id => quantidade liberada
                    $por_item = [];      // item_id => dados agregados
                    $erro = '';

                    foreach ($requisicao_itens as $item) {
                        $ri_id = (int) $item['requisicao_item_id'];
                        $solicitada = (int) $item['quantidade_solicitada'];
                        $estoque = (int) $item['estoque_atual'];
                        $ativo = (int) $item['ativo'] === 1;

                        // Compatibilidade: se o formulário antigo enviar apenas
                        // "approve", libera a quantidade total solicitada.
                        $raw = is_array($liberadas) && array_key_exists($ri_id, $liberadas)
                            ? $liberadas[$ri_id]
                            : $solicitada;

                        if (!is_numeric($raw) || (int) $raw != $raw || (int) $raw < 0) {
                            $erro = "Informe uma quantidade liberada válida para o item '{$item['nome']}'.";
                            break;
                        }

                        $liberada = (int) $raw;

                        if ($liberada > $solicitada) {
                            $erro = "A quantidade liberada do item '{$item['nome']}' não pode ser maior que a solicitada ({$solicitada}).";
                            break;
                        }

                        if (!$ativo && $liberada > 0) {
                            $erro = "O item '{$item['nome']}' foi excluído e não pode mais ser liberado.";
                            break;
                        }

                        $quantidades[$ri_id] = $liberada;

                        if (!isset($por_item[$item['item_id']])) {
                            $por_item[$item['item_id']] = [
                                'nome' => $item['nome'],
                                'estoque' => $estoque,
                                'liberada' => 0,
                            ];
                        }
                        $por_item[$item['item_id']]['liberada'] += $liberada;
                    }

                    if ($erro === '') {
                        foreach ($por_item as $dados) {
                            if ($dados['liberada'] > max(0, $dados['estoque'])) {
                                $erro = "Estoque insuficiente para o item '{$dados['nome']}'. "
                                    . "Disponível: {$dados['estoque']}, liberado: {$dados['liberada']}.";
                                break;
                            }
                        }
                    }

                    $total_liberado = array_sum($quantidades);

                    if ($erro === '') {
                        if ($total_liberado <= 0) {
                            $erro = 'Informe pelo menos uma quantidade maior que zero para liberar a requisição.';
                        }
                    }

                    if ($erro !== '') {
                        $message = $erro;
                        $message_type = 'danger';
                    } else {
                        $stmt = $pdo->prepare(
                            "UPDATE requisicoes
                             SET status = 'Aprovada', data_aprovacao = ?, aprovador_user_id = ?,
                                 observacoes = COALESCE(NULLIF(?, ''), observacoes)
                             WHERE id = ?"
                        );
                        $stmt->execute([$data_aprovacao, $aprovador_user_id, $observacoes, $requisicao_id]);

                        $stmt_liberada = $pdo->prepare(
                            "UPDATE requisicao_itens SET quantidade_liberada = ? WHERE id = ? AND requisicao_id = ?"
                        );
                        $stmt_saida = $pdo->prepare(
                            "INSERT INTO saidas (item_id, quantidade, data_saida, centro_de_custo_id, user_id)
                             VALUES (?, ?, ?, ?, ?)"
                        );
                        $stmt_update_item = $pdo->prepare(
                            "UPDATE itens SET quantidade = quantidade - ? WHERE id = ?"
                        );

                        foreach ($quantidades as $ri_id => $liberada) {
                            $stmt_liberada->execute([$liberada, $ri_id, $requisicao_id]);
                        }

                        foreach ($por_item as $item_id => $dados) {
                            if ($dados['liberada'] > 0) {
                                $stmt_saida->execute([
                                    $item_id,
                                    $dados['liberada'],
                                    $data_aprovacao,
                                    $requisicao['centro_de_custo_id'],
                                    $aprovador_user_id,
                                ]);
                                $stmt_update_item->execute([$dados['liberada'], $item_id]);
                            }
                        }

                        $message = 'Requisição aprovada e quantidades liberadas registradas com sucesso!';
                        $message_type = 'success';
                    }
                }
            }

            if ($message_type === 'danger') {
                $pdo->rollBack();
            } else {
                $pdo->commit();
            }
        } catch (PDOException $e) {
            if ($pdo->inTransaction()) {
                $pdo->rollBack();
            }
            $message = 'Erro ao processar requisição: ' . $e->getMessage();
            $message_type = 'danger';
        }
    }
}

// Fetch pending requisitions
$stmt = $pdo->query(
    "SELECT r.id, r.data_requisicao, c.nome AS centro_de_custo_nome, u.name AS solicitante_nome
     FROM requisicoes r
     JOIN centros_de_custo c ON r.centro_de_custo_id = c.id
     JOIN users u ON r.user_id = u.id
     WHERE r.status = 'Pendente'
     ORDER BY r.data_requisicao ASC, r.id ASC"
);
$requisicoes_pendentes = $stmt->fetchAll(PDO::FETCH_ASSOC);

// Itens de todas as requisições pendentes
$stmt = $pdo->query(
    "SELECT ri.requisicao_id, ri.id AS requisicao_item_id,
            ri.quantidade AS quantidade_solicitada,
            i.nome, i.quantidade AS estoque_atual, i.ativo
     FROM requisicao_itens ri
     JOIN itens i ON i.id = ri.item_id
     JOIN requisicoes r ON r.id = ri.requisicao_id
     WHERE r.status = 'Pendente'
     ORDER BY i.nome"
);
$itens_por_requisicao = [];
foreach ($stmt->fetchAll(PDO::FETCH_ASSOC) as $item) {
    $itens_por_requisicao[(int) $item['requisicao_id']][] = $item;
}

// Histórico das últimas requisições processadas (com quantidades liberadas)
$stmt = $pdo->query(
    "SELECT r.id, r.data_requisicao, r.status, r.data_aprovacao, r.observacoes,
            c.nome AS centro_de_custo_nome, u.name AS solicitante_nome,
            a.name AS aprovador_nome
     FROM requisicoes r
     JOIN centros_de_custo c ON r.centro_de_custo_id = c.id
     JOIN users u ON r.user_id = u.id
     LEFT JOIN users a ON a.id = r.aprovador_user_id
     WHERE r.status <> 'Pendente'
     ORDER BY r.id DESC
     LIMIT 30"
);
$requisicoes_processadas = $stmt->fetchAll(PDO::FETCH_ASSOC);

$stmt = $pdo->query(
    "SELECT ri.requisicao_id, ri.quantidade, ri.quantidade_liberada, i.nome
     FROM requisicao_itens ri
     JOIN itens i ON i.id = ri.item_id
     JOIN requisicoes r ON r.id = ri.requisicao_id
     WHERE r.status <> 'Pendente'
     ORDER BY i.nome"
);
$itens_processados = [];
foreach ($stmt->fetchAll(PDO::FETCH_ASSOC) as $item) {
    $itens_processados[(int) $item['requisicao_id']][] = $item;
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
        <h1>Gerenciar Requisições</h1>
        <p>Libere as quantidades efetivamente entregues ou rejeite a solicitação.</p>
    </div>
</div>

<?php if ($message): ?>
    <div class="alert alert-<?= acir_e($message_type) ?>">
        <?= acir_e($message) ?>
    </div>
<?php endif; ?>

<h2 class="section-title">Requisições pendentes</h2>

<?php if (count($requisicoes_pendentes) > 0): ?>
    <div class="table-wrap">
        <table class="table table-striped table-bordered align-middle">
            <thead>
                <tr>
                    <th scope="col">#</th>
                    <th scope="col">Itens solicitados</th>
                    <th scope="col">Centro de Custo</th>
                    <th scope="col">Solicitante</th>
                    <th scope="col">Data da Requisição</th>
                    <th scope="col">Ações</th>
                </tr>
            </thead>
            <tbody>
                <?php foreach ($requisicoes_pendentes as $requisicao): ?>
                    <?php $itens = $itens_por_requisicao[(int) $requisicao['id']] ?? []; ?>
                    <tr>
                        <th scope="row"><?= (int) $requisicao['id'] ?></th>
                        <td>
                            <?php if (count($itens) > 0): ?>
                                <ul class="mb-0 ps-3">
                                    <?php foreach ($itens as $item): ?>
                                        <li>
                                            <?= acir_e($item['nome']) ?>
                                            <span class="text-muted">— solicitado: <?= (int) $item['quantidade_solicitada'] ?></span>
                                            <?php if ((int) $item['ativo'] !== 1): ?>
                                                <span class="badge bg-danger">item excluído</span>
                                            <?php endif; ?>
                                        </li>
                                    <?php endforeach; ?>
                                </ul>
                            <?php else: ?>
                                <span class="text-muted">Sem itens</span>
                            <?php endif; ?>
                        </td>
                        <td><?= acir_e($requisicao['centro_de_custo_nome']) ?></td>
                        <td><?= acir_e($requisicao['solicitante_nome']) ?></td>
                        <td><?= acir_e(date('d/m/Y', strtotime($requisicao['data_requisicao']))) ?></td>
                        <td class="text-nowrap">
                            <button type="button" class="btn btn-sm btn-success"
                                    data-bs-toggle="modal"
                                    data-bs-target="#approveModal<?= (int) $requisicao['id'] ?>">
                                Liberar
                            </button>
                            <button type="button" class="btn btn-sm btn-danger"
                                    data-bs-toggle="modal"
                                    data-bs-target="#rejectModal<?= (int) $requisicao['id'] ?>">
                                Rejeitar
                            </button>

                            <!-- Approve / release Modal -->
                            <div class="modal fade" id="approveModal<?= (int) $requisicao['id'] ?>" tabindex="-1"
                                 aria-labelledby="approveModalLabel<?= (int) $requisicao['id'] ?>" aria-hidden="true">
                                <div class="modal-dialog modal-lg">
                                    <div class="modal-content">
                                        <form action="index.php?page=gerenciar_requisicoes" method="POST">
                                            <?= acir_csrf_field() ?>
                                            <div class="modal-header">
                                                <h5 class="modal-title" id="approveModalLabel<?= (int) $requisicao['id'] ?>">
                                                    Liberar Requisição #<?= (int) $requisicao['id'] ?>
                                                </h5>
                                                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Fechar"></button>
                                            </div>
                                            <div class="modal-body">
                                                <input type="hidden" name="requisicao_id" value="<?= (int) $requisicao['id'] ?>">
                                                <input type="hidden" name="action" value="approve">

                                                <p class="text-muted">
                                                    Informe a quantidade efetivamente liberada de cada item.
                                                    Ela pode ser menor (ou zero) do que a quantidade solicitada.
                                                </p>

                                                <?php if (count($itens) > 0): ?>
                                                    <table class="table table-sm table-bordered align-middle">
                                                        <thead>
                                                            <tr>
                                                                <th>Item</th>
                                                                <th class="text-center">Solicitado</th>
                                                                <th class="text-center">Estoque</th>
                                                                <th style="width: 160px;">Qtd. liberada</th>
                                                            </tr>
                                                        </thead>
                                                        <tbody>
                                                            <?php foreach ($itens as $item): ?>
                                                                <?php
                                                                    $ri_id = (int) $item['requisicao_item_id'];
                                                                    $solicitada = (int) $item['quantidade_solicitada'];
                                                                    $estoque = (int) $item['estoque_atual'];
                                                                    $ativo = (int) $item['ativo'] === 1;
                                                                    $max = max(0, min($solicitada, $estoque));
                                                                    $sugerida = $ativo ? $max : 0;
                                                                ?>
                                                                <tr>
                                                                    <td>
                                                                        <?= acir_e($item['nome']) ?>
                                                                        <?php if (!$ativo): ?>
                                                                            <span class="badge bg-danger">item excluído</span>
                                                                        <?php endif; ?>
                                                                    </td>
                                                                    <td class="text-center"><?= $solicitada ?></td>
                                                                    <td class="text-center">
                                                                        <?= $estoque ?>
                                                                        <?php if ($estoque < $solicitada): ?>
                                                                            <span class="badge bg-warning text-dark">insuficiente</span>
                                                                        <?php endif; ?>
                                                                    </td>
                                                                    <td>
                                                                        <?php if ($ativo): ?>
                                                                            <input type="number"
                                                                                   class="form-control form-control-sm"
                                                                                   name="quantidades_liberadas[<?= $ri_id ?>]"
                                                                                   value="<?= $sugerida ?>"
                                                                                   min="0"
                                                                                   max="<?= $max ?>"
                                                                                   step="1"
                                                                                   required>
                                                                        <?php else: ?>
                                                                            <input type="hidden" name="quantidades_liberadas[<?= $ri_id ?>]" value="0">
                                                                            <input type="number" class="form-control form-control-sm" value="0" disabled>
                                                                        <?php endif; ?>
                                                                    </td>
                                                                </tr>
                                                            <?php endforeach; ?>
                                                        </tbody>
                                                    </table>
                                                <?php else: ?>
                                                    <div class="alert alert-warning">Esta requisição não possui itens.</div>
                                                <?php endif; ?>

                                                <div class="mb-3">
                                                    <label for="observacoes_aprovar<?= (int) $requisicao['id'] ?>" class="form-label">
                                                        Observações (opcional)
                                                    </label>
                                                    <textarea class="form-control" id="observacoes_aprovar<?= (int) $requisicao['id'] ?>"
                                                              name="observacoes" rows="2"></textarea>
                                                </div>
                                            </div>
                                            <div class="modal-footer">
                                                <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancelar</button>
                                                <button type="submit" class="btn btn-success">Confirmar liberação</button>
                                            </div>
                                        </form>
                                    </div>
                                </div>
                            </div>

                            <!-- Reject Modal -->
                            <div class="modal fade" id="rejectModal<?= (int) $requisicao['id'] ?>" tabindex="-1"
                                 aria-labelledby="rejectModalLabel<?= (int) $requisicao['id'] ?>" aria-hidden="true">
                                <div class="modal-dialog">
                                    <div class="modal-content">
                                        <form action="index.php?page=gerenciar_requisicoes" method="POST">
                                            <?= acir_csrf_field() ?>
                                            <div class="modal-header">
                                                <h5 class="modal-title" id="rejectModalLabel<?= (int) $requisicao['id'] ?>">
                                                    Rejeitar Requisição #<?= (int) $requisicao['id'] ?>
                                                </h5>
                                                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Fechar"></button>
                                            </div>
                                            <div class="modal-body">
                                                <input type="hidden" name="requisicao_id" value="<?= (int) $requisicao['id'] ?>">
                                                <input type="hidden" name="action" value="reject">
                                                <div class="mb-3">
                                                    <label for="observacoes<?= (int) $requisicao['id'] ?>" class="form-label">
                                                        Motivo / Observações
                                                    </label>
                                                    <textarea class="form-control" id="observacoes<?= (int) $requisicao['id'] ?>"
                                                              name="observacoes" rows="3"></textarea>
                                                </div>
                                            </div>
                                            <div class="modal-footer">
                                                <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancelar</button>
                                                <button type="submit" class="btn btn-danger">Rejeitar</button>
                                            </div>
                                        </form>
                                    </div>
                                </div>
                            </div>
                        </td>
                    </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
    </div>
<?php else: ?>
    <div class="alert alert-info">Nenhuma requisição pendente encontrada.</div>
<?php endif; ?>

<h2 class="h4 mt-5">Requisições processadas recentemente</h2>

<?php if (count($requisicoes_processadas) > 0): ?>
    <div class="table-wrap">
        <table class="table table-sm table-striped align-middle">
            <thead>
                <tr>
                    <th scope="col">#</th>
                    <th scope="col">Itens (solicitado → liberado)</th>
                    <th scope="col">Centro de Custo</th>
                    <th scope="col">Solicitante</th>
                    <th scope="col">Status</th>
                    <th scope="col">Liberado por</th>
                    <th scope="col">Data</th>
                    <th scope="col">Observações</th>
                </tr>
            </thead>
            <tbody>
                <?php foreach ($requisicoes_processadas as $requisicao): ?>
                    <?php
                        $itens = $itens_processados[(int) $requisicao['id']] ?? [];
                        $classe = $status_classes[$requisicao['status']] ?? 'secondary';
                        $data_historico = $requisicao['data_aprovacao'] ?: $requisicao['data_requisicao'];
                    ?>
                    <tr>
                        <th scope="row"><?= (int) $requisicao['id'] ?></th>
                        <td>
                            <?php if (count($itens) > 0): ?>
                                <ul class="mb-0 ps-3">
                                    <?php foreach ($itens as $item): ?>
                                        <li>
                                            <?= acir_e($item['nome']) ?>:
                                            <?= (int) $item['quantidade'] ?> solicitado(s)
                                            <?php if ($item['quantidade_liberada'] !== null): ?>
                                                → <strong><?= (int) $item['quantidade_liberada'] ?></strong> liberado(s)
                                            <?php endif; ?>
                                        </li>
                                    <?php endforeach; ?>
                                </ul>
                            <?php else: ?>
                                <span class="text-muted">Sem itens</span>
                            <?php endif; ?>
                        </td>
                        <td><?= acir_e($requisicao['centro_de_custo_nome']) ?></td>
                        <td><?= acir_e($requisicao['solicitante_nome']) ?></td>
                        <td><span class="badge bg-<?= acir_e($classe) ?>"><?= acir_e($requisicao['status']) ?></span></td>
                        <td><?= $requisicao['aprovador_nome'] ? acir_e($requisicao['aprovador_nome']) : '<span class="text-muted">—</span>' ?></td>
                        <td><?= acir_e(date('d/m/Y', strtotime($data_historico))) ?></td>
                        <td><?= $requisicao['observacoes'] ? acir_e($requisicao['observacoes']) : '<span class="text-muted">—</span>' ?></td>
                    </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
    </div>
<?php else: ?>
    <div class="alert alert-info">Nenhuma requisição processada até o momento.</div>
<?php endif; ?>

<?php include_once 'includes/footer.php'; ?>
