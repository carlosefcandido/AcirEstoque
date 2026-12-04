<?php
require_once 'includes/db.php';
acir_require_admin();
acir_require_csrf();

$erro = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $nome = trim($_POST['nome'] ?? '');
    $sigla = strtoupper(trim($_POST['sigla'] ?? ''));

    if ($nome === '') {
        $erro = 'O nome do centro de custo é obrigatório.';
    } elseif (mb_strlen($sigla) > 20) {
        $erro = 'A sigla deve ter no máximo 20 caracteres.';
    } else {
        try {
            $stmt = $pdo->prepare("INSERT INTO centros_de_custo (nome, sigla) VALUES (?, ?)");
            $stmt->execute([$nome, $sigla !== '' ? $sigla : null]);

            acir_flash_set('success', 'Centro de custo cadastrado com sucesso!');
            header('Location: index.php?page=centros_de_custo');
            exit;
        } catch (PDOException $e) {
            $erro = $e->getCode() === '23000'
                ? 'Já existe um centro de custo com este nome ou sigla.'
                : 'Erro ao salvar centro de custo: ' . $e->getMessage();
        }
    }
}

include_once 'includes/header.php';
?>

<div class="page-head">
    <div>
        <h1>Adicionar Centro de Custo</h1>
        <p>Cadastre um setor ou uma despesa geral.</p>
    </div>
    <div class="actions">
        <a href="index.php?page=centros_de_custo" class="btn btn-secondary">Voltar para a lista</a>
    </div>
</div>

<?php if ($erro): ?>
    <div class="alert alert-danger"><?= acir_e($erro) ?></div>
<?php endif; ?>

<div class="card">
    <div class="card-body">
        <form action="index.php?page=adicionar_centro_de_custo" method="POST">
            <?= acir_csrf_field() ?>
            <div class="form-grid cols-2">
                <div class="field">
                    <label for="nome">Nome <span class="req">*</span></label>
                    <input type="text" id="nome" name="nome" required
                           value="<?= acir_e($_POST['nome'] ?? '') ?>">
                </div>
                <div class="field">
                    <label for="sigla">Sigla (opcional)</label>
                    <input type="text" id="sigla" name="sigla" maxlength="20"
                           class="text-uppercase" placeholder="Ex.: CTPG, COB, DP, RH"
                           value="<?= acir_e($_POST['sigla'] ?? '') ?>">
                    <span class="hint">Use a mesma sigla do setor na planilha de controle de estoque.</span>
                </div>
            </div>
            <div class="form-actions">
                <button type="submit" class="btn btn-primary">Salvar</button>
                <a href="index.php?page=centros_de_custo" class="btn btn-secondary">Cancelar</a>
            </div>
        </form>
    </div>
</div>

<?php include_once 'includes/footer.php'; ?>
