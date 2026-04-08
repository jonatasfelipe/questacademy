<?php
// ============================================================
// ARQUIVO: index.php
// Descrição: Página inicial com formulários de login e cadastro
// ============================================================
require_once 'config.php';

// Se já estiver logado, redireciona para o painel correto
if (isset($_SESSION['usuario_id'])) {
    if ($_SESSION['tipo'] === 'professor') {
        header('Location: professor.php');
    } else {
        header('Location: painel.php');
    }
    exit;
}

$erro   = '';
$sucesso = '';
$aba     = $_GET['aba'] ?? 'login'; // 'login' ou 'cadastro'

// ============================
// PROCESSAMENTO DO FORMULÁRIO
// ============================
if ($_SERVER['REQUEST_METHOD'] === 'POST') {

    $acao = $_POST['acao'] ?? '';
    $pdo  = conectar();

    // --- LOGIN ---
    if ($acao === 'login') {
        $email = trim($_POST['email'] ?? '');
        $senha = $_POST['senha'] ?? '';

        if (empty($email) || empty($senha)) {
            $erro = 'Preencha e-mail e senha.';
        } else {
            // Busca o usuário pelo email
            $stmt = $pdo->prepare("SELECT * FROM usuarios WHERE email = ? LIMIT 1");
            $stmt->execute([$email]);
            $usuario = $stmt->fetch();

            // Verifica senha com hash bcrypt
            if ($usuario && password_verify($senha, $usuario['senha'])) {
                // Salva dados na sessão
                $_SESSION['usuario_id'] = $usuario['id'];
                $_SESSION['nome']       = $usuario['nome'];
                $_SESSION['email']      = $usuario['email'];
                $_SESSION['tipo']       = $usuario['tipo'];

                // Verifica se o aluno já tem personagem
                if ($usuario['tipo'] === 'aluno') {
                    $stmt2 = $pdo->prepare("SELECT id FROM personagens WHERE usuario_id = ? LIMIT 1");
                    $stmt2->execute([$usuario['id']]);
                    $_SESSION['tem_personagem'] = (bool) $stmt2->fetch();

                    if (!$_SESSION['tem_personagem']) {
                        header('Location: cadastro.php');
                        exit;
                    }
                    header('Location: painel.php');
                } else {
                    header('Location: professor.php');
                }
                exit;
            } else {
                $erro = 'E-mail ou senha incorretos.';
            }
        }
        $aba = 'login';
    }

    // --- CADASTRO DE NOVO USUÁRIO (ALUNO) ---
    if ($acao === 'cadastro') {
        $nome  = trim($_POST['nome']  ?? '');
        $email = trim($_POST['email'] ?? '');
        $senha = $_POST['senha']      ?? '';
        $senha2= $_POST['senha2']     ?? '';

        // Validações básicas
        if (empty($nome) || empty($email) || empty($senha)) {
            $erro = 'Preencha todos os campos.';
        } elseif ($senha !== $senha2) {
            $erro = 'As senhas não coincidem.';
        } elseif (strlen($senha) < 6) {
            $erro = 'A senha deve ter pelo menos 6 caracteres.';
        } else {
            // Verifica se o email já está cadastrado
            $stmt = $pdo->prepare("SELECT id FROM usuarios WHERE email = ?");
            $stmt->execute([$email]);
            if ($stmt->fetch()) {
                $erro = 'Este e-mail já está cadastrado.';
            } else {
                // Cria o usuário com senha criptografada
                $senhaHash = password_hash($senha, PASSWORD_DEFAULT);
                $stmt = $pdo->prepare("INSERT INTO usuarios (nome, email, senha, tipo) VALUES (?, ?, ?, 'aluno')");
                $stmt->execute([$nome, $email, $senhaHash]);
                $sucesso = 'Conta criada com sucesso! Faça login para continuar.';
                $aba = 'login';
            }
        }
        if ($erro) $aba = 'cadastro';
    }
}
?>
<!DOCTYPE html>
<html lang="pt-BR">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Quest Academy — RPG Educacional</title>
    <link rel="stylesheet" href="assets/css/estilo.css">
    <style>
        /* Estilos exclusivos da página de login */
        .abas {
            display: flex;
            gap: 0;
            margin-bottom: 1.5rem;
            border-bottom: 1px solid #2e2a1e;
        }
        .aba-btn {
            flex: 1;
            padding: 0.7rem;
            background: none;
            border: none;
            border-bottom: 2px solid transparent;
            color: #8a8070;
            font-family: 'Cinzel', serif;
            font-size: 0.85rem;
            letter-spacing: 1px;
            cursor: pointer;
            transition: all 0.3s ease;
            text-transform: uppercase;
        }
        .aba-btn.ativa {
            color: #c9a84c;
            border-bottom-color: #c9a84c;
        }
        .painel-aba { display: none; }
        .painel-aba.ativo { display: block; }
    </style>
</head>
<body>

<div class="login-container">
    <div class="login-card">

        <!-- Logo / Título -->
        <div class="login-logo">
            <span class="login-logo-icone">⚔️</span>
            <div class="login-logo-titulo">Quest Academy</div>
            <p class="texto-fraco mt-1" style="font-style:italic; font-size:0.9rem;">
                "O conhecimento é a arma mais poderosa"
            </p>
        </div>

        <!-- Mensagens de feedback -->
        <?php if ($erro):   ?><div class="alerta alerta-erro"  >⚠️ <?= h($erro)   ?></div><?php endif; ?>
        <?php if ($sucesso): ?><div class="alerta alerta-sucesso">✅ <?= h($sucesso) ?></div><?php endif; ?>

        <!-- Abas Login / Cadastro -->
        <div class="abas">
            <button class="aba-btn <?= $aba === 'login'    ? 'ativa' : '' ?>"
                    onclick="trocarAba('login')">🔑 Entrar</button>
            <button class="aba-btn <?= $aba === 'cadastro' ? 'ativa' : '' ?>"
                    onclick="trocarAba('cadastro')">📜 Criar Conta</button>
        </div>

        <!-- ===== ABA DE LOGIN ===== -->
        <div id="painel-login" class="painel-aba <?= $aba === 'login' ? 'ativo' : '' ?>">
            <form id="form-login" method="POST" action="index.php">
                <input type="hidden" name="acao" value="login">

                <div class="form-grupo">
                    <label for="email">E-mail</label>
                    <input type="email" id="email" name="email"
                           placeholder="seu@email.com"
                           value="<?= h($_POST['email'] ?? '') ?>"
                           required>
                </div>

                <div class="form-grupo">
                    <label for="senha">Senha</label>
                    <input type="password" id="senha" name="senha"
                           placeholder="••••••••" required>
                </div>

                <button type="submit" class="btn btn-primario btn-bloco mt-2">
                    Entrar na Aventura →
                </button>
            </form>

            <!-- Dica de acesso professor -->
            <div class="mt-3" style="background:#111; padding:0.8rem; border-radius:8px; border:1px solid #2e2a1e;">
                <p class="texto-fraco" style="font-size:0.82rem; font-family:'Cinzel',serif; letter-spacing:0.5px;">
                    🧙‍♂️ <strong style="color:#c9a84c">DEMO:</strong> professor@escola.com / professor123<br>
                    🗡️ <strong style="color:#c9a84c">DEMO:</strong> aluno@escola.com / aluno123
                </p>
            </div>
        </div>

        <!-- ===== ABA DE CADASTRO ===== -->
        <div id="painel-cadastro" class="painel-aba <?= $aba === 'cadastro' ? 'ativo' : '' ?>">
            <form method="POST" action="index.php?aba=cadastro">
                <input type="hidden" name="acao" value="cadastro">

                <div class="form-grupo">
                    <label for="nome">Seu Nome Completo</label>
                    <input type="text" id="nome" name="nome"
                           placeholder="João da Silva"
                           value="<?= h($_POST['nome'] ?? '') ?>"
                           required maxlength="100">
                </div>

                <div class="form-grupo">
                    <label for="email_cad">E-mail</label>
                    <input type="email" id="email_cad" name="email"
                           placeholder="seu@email.com"
                           value="<?= h($_POST['email'] ?? '') ?>"
                           required>
                </div>

                <div class="form-grupo">
                    <label for="senha_cad">Senha</label>
                    <input type="password" id="senha_cad" name="senha"
                           placeholder="Mínimo 6 caracteres" required minlength="6">
                </div>

                <div class="form-grupo">
                    <label for="senha2">Confirmar Senha</label>
                    <input type="password" id="senha2" name="senha2"
                           placeholder="Repita a senha" required>
                </div>

                <p class="texto-fraco mb-2" style="font-size:0.8rem;">
                    📌 Após criar a conta, você escolherá seu personagem!
                </p>

                <button type="submit" class="btn btn-primario btn-bloco">
                    Criar Conta de Aventureiro
                </button>
            </form>
        </div>

    </div><!-- /login-card -->
</div>

<script src="assets/js/script.js"></script>
<script>
    // Troca entre as abas de Login e Cadastro
    function trocarAba(aba) {
        document.querySelectorAll('.painel-aba').forEach(p => p.classList.remove('ativo'));
        document.querySelectorAll('.aba-btn').forEach(b => b.classList.remove('ativa'));
        document.getElementById('painel-' + aba).classList.add('ativo');
        event.currentTarget.classList.add('ativa');
    }
</script>
</body>
</html>
