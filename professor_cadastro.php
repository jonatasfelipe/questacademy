<?php

require_once 'config.php';

// Já logado? Redireciona
if (isset($_SESSION['usuario_id'])) {
    header('Location: ' . ($_SESSION['tipo'] === 'professor' ? 'professor.php' : 'painel.php'));
    exit;
}

// Código de convite válido (em produção, guarde isso no banco ou em variável de ambiente)
define('CODIGO_PROFESSOR', 'QUEST2026');

$erro    = '';
$sucesso = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $nome   = trim($_POST['nome']   ?? '');
    $email  = trim($_POST['email']  ?? '');
    $senha  = $_POST['senha']   ?? '';
    $senha2 = $_POST['senha2']  ?? '';
    $codigo = strtoupper(trim($_POST['codigo'] ?? ''));

    if (empty($nome) || empty($email) || empty($senha) || empty($codigo)) {
        $erro = 'Preencha todos os campos.';
    } elseif ($codigo !== CODIGO_PROFESSOR) {
        $erro = 'Código de convite inválido. Solicite ao administrador.';
    } elseif ($senha !== $senha2) {
        $erro = 'As senhas não coincidem.';
    } elseif (strlen($senha) < 6) {
        $erro = 'Senha deve ter pelo menos 6 caracteres.';
    } else {
        $pdo  = conectar();
        $stmt = $pdo->prepare("SELECT id FROM usuarios WHERE email = ?");
        $stmt->execute([$email]);
        if ($stmt->fetch()) {
            $erro = 'Este e-mail já está cadastrado.';
        } else {
            $hash = password_hash($senha, PASSWORD_DEFAULT);
            $stmt = $pdo->prepare(
                "INSERT INTO usuarios (nome, email, senha, tipo, status) VALUES (?, ?, ?, 'professor', 'ativo')"
            );
            $stmt->execute([$nome, $email, $hash]);
            $sucesso = 'Conta de professor criada! Faça login para começar.';
        }
    }
}
?>
<!DOCTYPE html>
<html lang="pt-BR">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Quest Academy — Cadastro de Professor</title>
    <link rel="stylesheet" href="assets/css/estilo.css">
</head>
<body>
<div class="login-container">
    <div class="login-card">
        <div class="login-logo">
            <span class="login-logo-icone">🧑‍🏫</span>
            <div class="login-logo-titulo">Cadastro de Professor</div>
            <p class="texto-fraco mt-1" style="font-size:.85rem; font-style:italic;">
                Use o código de convite fornecido pela escola.
            </p>
        </div>

        <?php if ($erro):    ?><div class="alerta alerta-erro"   >⚠️ <?= h($erro)   ?></div><?php endif; ?>
        <?php if ($sucesso): ?><div class="alerta alerta-sucesso">✅ <?= h($sucesso) ?></div><?php endif; ?>

        <?php if (!$sucesso): ?>
        <form method="POST" action="professor_cadastro.php">
            <div class="form-grupo">
                <label for="nome">Nome Completo</label>
                <input type="text" id="nome" name="nome"
                       placeholder="Prof. Maria Oliveira"
                       value="<?= h($_POST['nome'] ?? '') ?>" required maxlength="100">
            </div>
            <div class="form-grupo">
                <label for="email">E-mail Institucional</label>
                <input type="email" id="email" name="email"
                       placeholder="professor@escola.com"
                       value="<?= h($_POST['email'] ?? '') ?>" required>
            </div>
            <div class="form-grupo">
                <label for="senha">Senha</label>
                <input type="password" id="senha" name="senha"
                       placeholder="Mínimo 6 caracteres" required minlength="6">
            </div>
            <div class="form-grupo">
                <label for="senha2">Confirmar Senha</label>
                <input type="password" id="senha2" name="senha2"
                       placeholder="Repita a senha" required>
            </div>
            <div class="form-grupo">
                <label for="codigo">Código de Convite</label>
                <input type="text" id="codigo" name="codigo"
                       placeholder="Ex: QUEST2024"
                       value="<?= h($_POST['codigo'] ?? '') ?>"
                       required maxlength="50"
                       style="letter-spacing:2px; text-transform:uppercase;">
                <span style="font-size:.75rem; color:#8a8070; display:block; margin-top:.3rem;">
                    🔑 O código é fornecido pela coordenação escolar.
                </span>
            </div>

            <button type="submit" class="btn btn-primario btn-bloco" style="padding:.75rem;">
                🧑‍🏫 Criar Conta de Professor
            </button>
        </form>
        <?php endif; ?>

        <div class="mt-3 texto-centro">
            <a href="index.php" style="color:#8a8070; font-family:'Cinzel',serif; font-size:.78rem; text-decoration:none;">
                ← Voltar para o Login
            </a>
        </div>
    </div>
</div>
</body>
</html>
