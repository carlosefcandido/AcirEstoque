<?php
require_once 'includes/db.php';
acir_require_admin();

if ($_SERVER['REQUEST_METHOD'] !== 'POST' || !acir_csrf_valid()) {
    acir_flash_set('danger', 'Ação inválida. Tente novamente.');
    header('Location: index.php?page=centros_de_custo');
    exit;
}

$id = isset($_POST['id']) ? (int) $_POST['id'] : 0;
if ($id <= 0) {
    acir_flash_set('danger', 'Centro de custo inválido.');
    header('Location: index.php?page=centros_de_custo');
    exit;
}

try {
    $stmt = $pdo->prepare("DELETE FROM centros_de_custo WHERE id = ?");
    $stmt->execute([$id]);

    if ($stmt->rowCount() > 0) {
        acir_flash_set('success', 'Centro de custo excluído com sucesso.');
    } else {
        acir_flash_set('warning', 'Centro de custo não encontrado.');
    }
} catch (PDOException $e) {
    error_log('Erro ao excluir centro de custo: ' . $e->getMessage());
    acir_flash_set('danger', 'Não foi possível excluir o centro de custo. Ele pode estar em uso.');
}

header('Location: index.php?page=centros_de_custo');
exit;
