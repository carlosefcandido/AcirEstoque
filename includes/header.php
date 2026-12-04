<?php
require_once __DIR__ . '/functions.php';

$currentPage = $page ?? ($_GET['page'] ?? 'home');
if (!is_string($currentPage)) {
    $currentPage = 'home';
}
$authPages = ['login', 'esqueci_senha', 'redefinir_senha'];
$isAuthPage = in_array($currentPage, $authPages, true) && !isset($_SESSION['user_id']);

$activeMap = [
    'adicionar_item' => 'itens',
    'editar_item' => 'itens',
    'excluir_item' => 'itens',
    'adicionar_entrada' => 'entradas',
    'adicionar_saida' => 'saidas',
    'adicionar_fornecedor' => 'fornecedores',
    'editar_fornecedor' => 'fornecedores',
    'excluir_fornecedor' => 'fornecedores',
    'adicionar_centro_de_custo' => 'centros_de_custo',
    'editar_centro_de_custo' => 'centros_de_custo',
    'excluir_centro_de_custo' => 'centros_de_custo',
];
$activePage = $activeMap[$currentPage] ?? $currentPage;

$roleLabels = [
    'admin' => 'Administrador',
    'estoquista' => 'Estoquista',
    'funcionario' => 'Funcionário',
];
$roleLabel = $roleLabels[$_SESSION['role'] ?? ''] ?? ($_SESSION['role'] ?? '');

$menu = [];
if (isset($_SESSION['user_id'])) {
    $menu[] = ['page' => 'itens', 'label' => 'Itens'];

    if (($_SESSION['role'] ?? '') === 'admin') {
        $menu[] = ['page' => 'entradas', 'label' => 'Entradas'];
        $menu[] = ['page' => 'saidas', 'label' => 'Saídas'];
        $menu[] = ['page' => 'fornecedores', 'label' => 'Fornecedores'];
        $menu[] = ['page' => 'centros_de_custo', 'label' => 'Centros'];
        $menu[] = ['page' => 'adicionar_usuario', 'label' => 'Novo Usuário'];
        $menu[] = ['page' => 'fazer_requisicao', 'label' => 'Requisição'];
        $menu[] = ['page' => 'minhas_requisicoes', 'label' => 'Minhas'];
        $menu[] = ['page' => 'gerenciar_requisicoes', 'label' => 'Gerenciar'];
        $menu[] = ['page' => 'relatorios', 'label' => 'Relatórios'];
    } elseif (($_SESSION['role'] ?? '') === 'estoquista') {
        $menu[] = ['page' => 'entradas', 'label' => 'Entradas'];
        $menu[] = ['page' => 'saidas', 'label' => 'Saídas'];
        $menu[] = ['page' => 'fornecedores', 'label' => 'Fornecedores'];
        $menu[] = ['page' => 'gerenciar_requisicoes', 'label' => 'Gerenciar'];
        $menu[] = ['page' => 'fazer_requisicao', 'label' => 'Requisição'];
        $menu[] = ['page' => 'minhas_requisicoes', 'label' => 'Minhas'];
    } elseif (($_SESSION['role'] ?? '') === 'funcionario') {
        $menu[] = ['page' => 'fazer_requisicao', 'label' => 'Nova Requisição'];
        $menu[] = ['page' => 'minhas_requisicoes', 'label' => 'Minhas Requisições'];
    }
}
?>
<!doctype html>
<html lang="pt-br">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="referrer" content="same-origin">
    <title>Acir Estoque</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet" integrity="sha384-QWTKZyjpPEjISv5WaRU9OFeRpok6YctnYmDr5pNlyT2bRjXh0JMhjY6hW+ALEwIH" crossorigin="anonymous">
    <link href="styles/style.css" rel="stylesheet">
    <link href="assets/css/style.css" rel="stylesheet">
</head>
<body<?= $isAuthPage ? ' class="auth"' : '' ?>>

<?php if ($isAuthPage): ?>
    <div class="auth-wrap">
        <div class="auth-brand">
            <span class="brand-mark">AC</span>
            <h1>Acir Estoque</h1>
            <p>Controle de materiais</p>
        </div>
        <div class="auth-card">
<?php acir_flash_render(); ?>
<?php else: ?>
    <header class="topbar">
        <div class="topbar-inner">
            <a class="brand text-decoration-none" href="index.php">
                <span class="brand-mark">AC</span>
                <span>
                    <strong>Acir Estoque</strong>
                    <small>Controle de materiais</small>
                </span>
            </a>

            <?php if (isset($_SESSION['user_id'])): ?>
                <div class="user-area">
                    <span class="user-chip">
                        <?= acir_e($_SESSION['name'] ?? '') ?>
                        <span class="badge-nivel"><?= acir_e($roleLabel) ?></span>
                    </span>
                    <form action="index.php" method="POST" class="d-inline">
                        <?= acir_csrf_field() ?>
                        <input type="hidden" name="logout" value="1">
                        <button type="submit" class="btn btn-ghost btn-sm">Sair</button>
                    </form>
                </div>
            <?php endif; ?>
        </div>

        <?php if (!empty($menu)): ?>
            <nav class="menu" aria-label="Menu principal">
                <div class="menu-inner">
                    <?php foreach ($menu as $menuItem): ?>
                        <a href="index.php?page=<?= acir_e($menuItem['page']) ?>"
                           class="<?= $activePage === $menuItem['page'] ? 'active' : '' ?>"
                           <?= $activePage === $menuItem['page'] ? 'aria-current="page"' : '' ?>>
                            <?= acir_e($menuItem['label']) ?>
                        </a>
                    <?php endforeach; ?>
                </div>
            </nav>
        <?php endif; ?>
    </header>

    <main class="page">
<?php acir_flash_render(); ?>
<?php endif; ?>
