<?php
require_once 'includes/db.php';
acir_require_admin();
acir_require_csrf();

$message = '';
$message_type = '';

// Fetch cost centers for the dropdown
$stmt_centros = $pdo->query("SELECT id, nome FROM centros_de_custo ORDER BY nome");
$centros_de_custo = $stmt_centros->fetchAll(PDO::FETCH_ASSOC);

// Handle form submission
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $name = $_POST['name'] ?? '';
    $email = $_POST['email'] ?? '';
    $password = $_POST['password'] ?? '';
    $role = $_POST['role'] ?? '';
    $centro_de_custo_id = $_POST['centro_de_custo_id'] ?? null;

    if (empty($name) || empty($email) || empty($password) || empty($role)) {
        $message = 'Por favor, preencha todos os campos obrigatórios.';
        $message_type = 'danger';
    } else {
        // Hash the password
        $hashed_password = password_hash($password, PASSWORD_DEFAULT);

        // Validate role and centro_de_custo_id
        if ($role === 'funcionario' && empty($centro_de_custo_id)) {
            $message = 'Funcionários de centro de custo devem ter um centro de custo associado.';
            $message_type = 'danger';
        } elseif ($role !== 'funcionario') {
            $centro_de_custo_id = null; // Ensure it's null for other roles
        }

        if (empty($message)) {
            try {
                $stmt = $pdo->prepare("INSERT INTO users (name, email, password, role, centro_de_custo_id) VALUES (?, ?, ?, ?, ?)");
                $stmt->execute([$name, $email, $hashed_password, $role, $centro_de_custo_id]);

                $message = 'Usuário cadastrado com sucesso!';
                $message_type = 'success';
            } catch (PDOException $e) {
                if ($e->getCode() == '23000') { // Duplicate entry for unique constraint
                    $message = 'E-mail já existe. Por favor, escolha outro.';
                } else {
                    $message = 'Erro ao cadastrar usuário: ' . $e->getMessage();
                }
                $message_type = 'danger';
            }
        }
    }
}
include_once 'includes/header.php';
?>

<div class="page-head">
    <div>
        <h1>Adicionar Novo Usuário</h1>
        <p>Cadastre administradores, estoquistas ou funcionários de setor.</p>
    </div>
</div>

<?php if ($message): ?>
    <div class="alert alert-<?= acir_e($message_type) ?>">
        <?= acir_e($message) ?>
    </div>
<?php endif; ?>

<div class="card">
    <div class="card-body">
        <form action="index.php?page=adicionar_usuario" method="POST">
            <?= acir_csrf_field() ?>
            <div class="form-grid cols-2">
                <div class="field">
                    <label for="name">Nome completo <span class="req">*</span></label>
                    <input type="text" id="name" name="name" required value="<?= acir_e($_POST['name'] ?? '') ?>">
                </div>
                <div class="field">
                    <label for="email">E-mail <span class="req">*</span></label>
                    <input type="email" id="email" name="email" required value="<?= acir_e($_POST['email'] ?? '') ?>">
                </div>
                <div class="field">
                    <label for="password">Senha <span class="req">*</span></label>
                    <input type="password" id="password" name="password" required autocomplete="new-password">
                </div>
                <div class="field">
                    <label for="role">Função <span class="req">*</span></label>
                    <select id="role" name="role" required>
                        <option selected disabled value="">Selecione a função</option>
                        <option value="admin" <?= ($_POST['role'] ?? '') === 'admin' ? 'selected' : '' ?>>Administrador</option>
                        <option value="estoquista" <?= ($_POST['role'] ?? '') === 'estoquista' ? 'selected' : '' ?>>Gerente de Estoque</option>
                        <option value="funcionario" <?= ($_POST['role'] ?? '') === 'funcionario' ? 'selected' : '' ?>>Funcionário de Centro de Custo</option>
                    </select>
                </div>
            </div>
            <div class="field" id="centro_de_custo_div" style="display: <?= (($_POST['role'] ?? '') === 'funcionario') ? 'block' : 'none' ?>;">
                <label for="centro_de_custo_id">Centro de Custo (para Funcionário de Centro de Custo)</label>
                <select id="centro_de_custo_id" name="centro_de_custo_id">
                    <option selected value="">Nenhum</option>
                    <?php foreach ($centros_de_custo as $centro): ?>
                        <option value="<?= (int) $centro['id'] ?>" <?= ((int) ($_POST['centro_de_custo_id'] ?? 0) === (int) $centro['id']) ? 'selected' : '' ?>><?= acir_e($centro['nome']) ?></option>
                    <?php endforeach; ?>
                </select>
            </div>
            <div class="form-actions">
                <button type="submit" class="btn btn-primary">Cadastrar Usuário</button>
            </div>
        </form>
    </div>
</div>

<script>
    document.getElementById('role').addEventListener('change', function() {
        var centroDeCustoDiv = document.getElementById('centro_de_custo_div');
        if (this.value === 'funcionario') {
            centroDeCustoDiv.style.display = 'block';
            document.getElementById('centro_de_custo_id').setAttribute('required', 'required');
        } else {
            centroDeCustoDiv.style.display = 'none';
            document.getElementById('centro_de_custo_id').removeAttribute('required');
            document.getElementById('centro_de_custo_id').value = ''; // Clear selection
        }
    });
</script>

<?php include_once 'includes/footer.php'; ?>