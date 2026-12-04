<?php
require_once 'includes/db.php';
acir_require_manager();

if ($_SERVER['REQUEST_METHOD'] !== 'POST' || !acir_csrf_valid()) {
    acir_flash_set('danger', 'Ação inválida. Tente novamente.');
    header('Location: index.php?page=saidas');
    exit;
}

$id = isset($_POST['id']) ? (int) $_POST['id'] : 0;
if ($id <= 0) {
    acir_flash_set('danger', 'Saída inválida.');
    header('Location: index.php?page=saidas');
    exit;
}

try {
    $pdo->beginTransaction();

    $stmt = $pdo->prepare("SELECT item_id, quantidade FROM saidas WHERE id = ? FOR UPDATE");
    $stmt->execute([$id]);
    $saida = $stmt->fetch(PDO::FETCH_ASSOC);

    if (!$saida) {
        acir_flash_set('warning', 'Saída não encontrada.');
    } else {
        $stmt = $pdo->prepare("UPDATE itens SET quantidade = quantidade + ? WHERE id = ?");
        $stmt->execute([$saida['quantidade'], $saida['item_id']]);

        $stmt = $pdo->prepare("DELETE FROM saidas WHERE id = ?");
        $stmt->execute([$id]);

        acir_flash_set('success', 'Saída excluída e estoque ajustado com sucesso.');
    }

    $pdo->commit();
} catch (PDOException $e) {
    if ($pdo->inTransaction()) {
        $pdo->rollBack();
    }
    error_log('Erro ao excluir saída: ' . $e->getMessage());
    acir_flash_set('danger', 'Erro ao excluir saída. Tente novamente.');
}

header('Location: index.php?page=saidas');
exit;
