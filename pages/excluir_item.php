<?php
require_once 'includes/db.php';

if (!acir_is_manager()) {
    header('Location: index.php?page=itens');
    exit;
}

if ($_SERVER['REQUEST_METHOD'] !== 'POST' || !acir_csrf_valid()) {
    acir_flash_set('danger', 'Ação inválida. Tente novamente.');
    header('Location: index.php?page=itens');
    exit;
}

$id = isset($_POST['id']) ? (int) $_POST['id'] : 0;
if ($id <= 0) {
    acir_flash_set('danger', 'Item inválido.');
    header('Location: index.php?page=itens');
    exit;
}

try {
    // Exclusão lógica: preserva o histórico de requisições e saídas já
    // registradas e remove o item das listas/novas requisições.
    $stmt = $pdo->prepare("UPDATE itens SET ativo = 0 WHERE id = ? AND ativo = 1");
    $stmt->execute([$id]);

    if ($stmt->rowCount() > 0) {
        acir_flash_set('success', 'Item excluído com sucesso.');
    } else {
        acir_flash_set('warning', 'Item não encontrado ou já excluído.');
    }
} catch (PDOException $e) {
    acir_flash_set('danger', 'Erro ao excluir item: ' . $e->getMessage());
}

header('Location: index.php?page=itens');
exit;
