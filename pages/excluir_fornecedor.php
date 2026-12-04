<?php
require_once 'includes/db.php';
acir_require_manager();

if ($_SERVER['REQUEST_METHOD'] !== 'POST' || !acir_csrf_valid()) {
    acir_flash_set('danger', 'Ação inválida. Tente novamente.');
    header('Location: index.php?page=fornecedores');
    exit;
}

$id = isset($_POST['id']) ? (int) $_POST['id'] : 0;
if ($id <= 0) {
    acir_flash_set('danger', 'Fornecedor inválido.');
    header('Location: index.php?page=fornecedores');
    exit;
}

try {
    $stmt = $pdo->prepare("DELETE FROM fornecedores WHERE id = ?");
    $stmt->execute([$id]);

    if ($stmt->rowCount() > 0) {
        acir_flash_set('success', 'Fornecedor excluído com sucesso.');
    } else {
        acir_flash_set('warning', 'Fornecedor não encontrado.');
    }
} catch (PDOException $e) {
    error_log('Erro ao excluir fornecedor: ' . $e->getMessage());
    acir_flash_set('danger', 'Não foi possível excluir o fornecedor. Ele pode estar em uso.');
}

header('Location: index.php?page=fornecedores');
exit;
