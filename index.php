<?php
require_once __DIR__ . '/includes/functions.php';

// Logout apenas via POST com token CSRF.
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['logout'])) {
    if (acir_csrf_valid()) {
        session_destroy();
        header('Location: index.php?page=login');
        exit();
    }

    acir_flash_set('danger', 'Sessão expirada. Tente sair novamente.');
    header('Location: index.php');
    exit();
}

// Simple router
$page = $_GET['page'] ?? 'home';
if (!is_string($page)) {
    $page = 'home';
}

// Lista fixa de páginas permitidas (evita path traversal/LFI).
$allowed_pages = [
    'home',
    'login',
    'esqueci_senha',
    'redefinir_senha',
    'itens',
    'adicionar_item',
    'editar_item',
    'excluir_item',
    'entradas',
    'adicionar_entrada',
    'excluir_entrada',
    'saidas',
    'adicionar_saida',
    'excluir_saida',
    'fornecedores',
    'adicionar_fornecedor',
    'editar_fornecedor',
    'excluir_fornecedor',
    'centros_de_custo',
    'adicionar_centro_de_custo',
    'editar_centro_de_custo',
    'excluir_centro_de_custo',
    'adicionar_usuario',
    'fazer_requisicao',
    'minhas_requisicoes',
    'gerenciar_requisicoes',
    'relatorios',
];

if (!in_array($page, $allowed_pages, true)) {
    $page = 'home';
}

// Allow access to login page without authentication
$public_pages = ['login', 'esqueci_senha', 'redefinir_senha'];
if (!isset($_SESSION['user_id']) && !in_array($page, $public_pages, true)) {
    header('Location: index.php?page=login');
    exit();
}

$page_path = __DIR__ . "/pages/{$page}.php";

if (file_exists($page_path)) {
    include $page_path;
} else {
    include_once __DIR__ . '/includes/header.php';
    ?>
    <div class="page-head">
        <h1>Bem-vindo ao Acir Estoque</h1>
        <p>Selecione uma opção no menu acima para começar.</p>
    </div>
    <?php
    include_once __DIR__ . '/includes/footer.php';
}
