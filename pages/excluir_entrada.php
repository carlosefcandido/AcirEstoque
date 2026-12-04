<?php
require_once 'includes/db.php';
acir_require_manager();

if ($_SERVER['REQUEST_METHOD'] !== 'POST' || !acir_csrf_valid()) {
    acir_flash_set('danger', 'Ação inválida. Tente novamente.');
    header('Location: index.php?page=entradas');
    exit;
}

$id = isset($_POST['id']) ? (int) $_POST['id'] : 0;
if ($id <= 0) {
    acir_flash_set('danger', 'Entrada inválida.');
    header('Location: index.php?page=entradas');
    exit;
}

try {
    $pdo->beginTransaction();

    $stmt = $pdo->prepare("SELECT item_id, quantidade FROM entradas WHERE id = ? FOR UPDATE");
    $stmt->execute([$id]);
    $entrada = $stmt->fetch(PDO::FETCH_ASSOC);

    if (!$entrada) {
        acir_flash_set('warning', 'Entrada não encontrada.');
    } else {
        // Só permite desfazer a entrada se o estoque ainda comportar a baixa.
        $stmt = $pdo->prepare(
            "UPDATE itens
             SET quantidade = quantidade - ?
             WHERE id = ? AND quantidade >= ?"
        );
        $stmt->execute([$entrada['quantidade'], $entrada['item_id'], $entrada['quantidade']]);

        if ($stmt->rowCount() === 0) {
            acir_flash_set(
                'danger',
                'Não é possível excluir esta entrada: o estoque atual é menor que a quantidade registrada.'
            );
        } else {
            $stmt = $pdo->prepare("DELETE FROM entradas WHERE id = ?");
            $stmt->execute([$id]);
            acir_flash_set('success', 'Entrada excluída e estoque ajustado com sucesso.');
        }
    }

    $pdo->commit();
} catch (PDOException $e) {
    if ($pdo->inTransaction()) {
        $pdo->rollBack();
    }
    error_log('Erro ao excluir entrada: ' . $e->getMessage());
    acir_flash_set('danger', 'Erro ao excluir entrada. Tente novamente.');
}

header('Location: index.php?page=entradas');
exit;
