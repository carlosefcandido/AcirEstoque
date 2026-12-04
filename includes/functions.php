<?php
/**
 * Funções auxiliares compartilhadas pelo sistema.
 */

if (session_status() === PHP_SESSION_NONE) {
    $secure = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off')
        || (($_SERVER['HTTP_X_FORWARDED_PROTO'] ?? '') === 'https');

    session_set_cookie_params([
        'httponly' => true,
        'samesite' => 'Lax',
        'secure' => $secure,
    ]);
    session_start();
}

/** Escapa texto para exibição segura em HTML. */
function acir_e($value): string
{
    return htmlspecialchars((string) ($value ?? ''), ENT_QUOTES, 'UTF-8');
}

/** Gera (uma vez por sessão) o token CSRF. */
function acir_csrf_token(): string
{
    if (empty($_SESSION['_csrf_token'])) {
        $_SESSION['_csrf_token'] = bin2hex(random_bytes(32));
    }
    return $_SESSION['_csrf_token'];
}

/** Campo oculto pronto para uso nos formulários. */
function acir_csrf_field(): string
{
    return '<input type="hidden" name="csrf_token" value="' . acir_e(acir_csrf_token()) . '">';
}

/** Valida o token CSRF enviado no POST. */
function acir_csrf_valid(?string $token = null): bool
{
    $token = $token ?? ($_POST['csrf_token'] ?? '');
    return is_string($token)
        && $token !== ''
        && !empty($_SESSION['_csrf_token'])
        && hash_equals($_SESSION['_csrf_token'], $token);
}

/** Guarda uma mensagem para exibir após um redirecionamento. */
function acir_flash_set(string $type, string $message): void
{
    $_SESSION['_flash'] = ['type' => $type, 'message' => $message];
}

/** Recupera (e remove) a mensagem guardada. */
function acir_flash_get(): ?array
{
    if (empty($_SESSION['_flash'])) {
        return null;
    }
    $flash = $_SESSION['_flash'];
    unset($_SESSION['_flash']);
    return $flash;
}

/** Exibe a mensagem guardada, no padrão de alerts do Bootstrap. */
function acir_flash_render(): void
{
    $flash = acir_flash_get();
    if (!$flash) {
        return;
    }
    $type = in_array($flash['type'] ?? '', ['success', 'danger', 'warning', 'info'], true)
        ? $flash['type']
        : 'info';
    echo '<div class="alert alert-' . $type . '">' . acir_e($flash['message'] ?? '') . '</div>';
}

/** O usuário logado pode liberar/gerenciar requisições e estoque? */
function acir_is_manager(): bool
{
    return isset($_SESSION['user_id'])
        && in_array($_SESSION['role'] ?? '', ['admin', 'estoquista'], true);
}

/** Interrompe a execução se o usuário não for administrador. */
function acir_require_admin(): void
{
    if (isset($_SESSION['user_id']) && ($_SESSION['role'] ?? '') === 'admin') {
        return;
    }

    acir_flash_set('danger', 'Você não tem permissão para acessar esta página.');
    header('Location: index.php?page=itens');
    exit;
}

/** Interrompe a execução se o usuário não for administrador/estoquista. */
function acir_require_manager(): void
{
    if (acir_is_manager()) {
        return;
    }

    acir_flash_set('danger', 'Você não tem permissão para acessar esta página.');
    header('Location: index.php?page=itens');
    exit;
}

/**
 * Valida o token CSRF em requisições POST.
 * Em caso de falha, volta para a mesma tela com uma mensagem de erro.
 */
function acir_require_csrf(): void
{
    if ($_SERVER['REQUEST_METHOD'] !== 'POST' || acir_csrf_valid()) {
        return;
    }

    acir_flash_set('danger', 'Sessão expirada. Recarregue a página e tente novamente.');

    $params = is_array($_GET) ? $_GET : [];
    unset($params['logout']);

    if (empty($params['page']) || !is_string($params['page'])) {
        $params['page'] = 'home';
    }

    header('Location: index.php?' . http_build_query($params));
    exit;
}
