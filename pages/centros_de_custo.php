<?php
require_once 'includes/db.php';
acir_require_admin();

include_once 'includes/header.php';

$stmt = $pdo->query("SELECT id, nome, sigla FROM centros_de_custo ORDER BY nome");
$centros_de_custo = $stmt->fetchAll(PDO::FETCH_ASSOC);
?>

<div class="page-head">
    <div>
        <h1>Centros de Custo</h1>
        <p>Cada setor possui seu próprio centro de custo.</p>
    </div>
    <div class="actions">
        <a href="index.php?page=adicionar_centro_de_custo" class="btn btn-primary">Adicionar Centro de Custo</a>
    </div>
</div>

<?php acir_flash_render(); ?>

<p class="text-muted">
    O centro <strong>Geral</strong> deve ser usado para despesas que não pertencem a um setor específico.
</p>

<div class="table-wrap">
<table class="table table-striped align-middle">
    <thead>
        <tr>
            <th scope="col">#</th>
            <th scope="col">Sigla</th>
            <th scope="col">Nome</th>
            <th scope="col">Ações</th>
        </tr>
    </thead>
    <tbody>
        <?php if (count($centros_de_custo) > 0): ?>
            <?php foreach ($centros_de_custo as $centro): ?>
                <tr>
                    <th scope="row"><?= (int) $centro['id'] ?></th>
                    <td>
                        <?php if (!empty($centro['sigla'])): ?>
                            <span class="badge bg-secondary"><?= acir_e($centro['sigla']) ?></span>
                        <?php else: ?>
                            <span class="text-muted">—</span>
                        <?php endif; ?>
                    </td>
                    <td><?= acir_e($centro['nome']) ?></td>
                    <td>
                        <a href="index.php?page=editar_centro_de_custo&id=<?= (int) $centro['id'] ?>" class="btn btn-sm btn-warning">Editar</a>
                    </td>
                </tr>
            <?php endforeach; ?>
        <?php else: ?>
            <tr>
                <td colspan="4" class="text-center">Nenhum centro de custo cadastrado.</td>
            </tr>
        <?php endif; ?>
    </tbody>
</table>
</div>

<?php include_once 'includes/footer.php'; ?>
