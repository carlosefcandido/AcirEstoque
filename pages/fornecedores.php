<?php 
require_once 'includes/db.php';
acir_require_manager();
include_once 'includes/header.php'; 

$stmt = $pdo->query("SELECT * FROM fornecedores ORDER BY nome");
$fornecedores = $stmt->fetchAll(PDO::FETCH_ASSOC);

?>

<div class="page-head">
    <div>
        <h1>Fornecedores</h1>
        <p>Cadastro de empresas que fornecem materiais.</p>
    </div>
    <div class="actions">
        <a href="index.php?page=adicionar_fornecedor" class="btn btn-primary">Adicionar Fornecedor</a>
    </div>
</div>

<?php acir_flash_render(); ?>

<div class="table-wrap">
<table class="table table-striped">
    <thead>
        <tr>
            <th scope="col">#</th>
            <th scope="col">Nome</th>
            <th scope="col">CNPJ</th>
            <th scope="col">Telefone</th>
            <th scope="col">Ações</th>
        </tr>
    </thead>
    <tbody>
        <?php if (count($fornecedores) > 0): ?>
            <?php foreach ($fornecedores as $fornecedor): ?>
                <tr>
                    <th scope="row"><?= htmlspecialchars($fornecedor['id']) ?></th>
                    <td><?= htmlspecialchars($fornecedor['nome']) ?></td>
                    <td><?= htmlspecialchars($fornecedor['cnpj']) ?></td>
                    <td><?= htmlspecialchars($fornecedor['telefone']) ?></td>
                    <td>
                        <a href="index.php?page=editar_fornecedor&id=<?= $fornecedor['id'] ?>" class="btn btn-sm btn-warning">Editar</a>
                    </td>
                </tr>
            <?php endforeach; ?>
        <?php else: ?>
            <tr>
                <td colspan="5" class="text-center">Nenhum fornecedor cadastrado.</td>
            </tr>
        <?php endif; ?>
    </tbody>
</table>
</div>

<?php include_once 'includes/footer.php'; ?>