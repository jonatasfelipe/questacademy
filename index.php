<?php
// ============================================================
// ARQUIVO: index.php  (versão 2.0)
// Descrição: Login + cadastro de aluno inline
//            Link separado leva para cadastro de professor
// ============================================================
require_once 'config.php';

// Já logado? Redireciona para o painel correto
if (isset($_SESSION['usuario_id'])) {
    header('Location: ' . ($_SESSION['tipo'] === 'professor' ? 'professor.php' : 'painel.php'));
    exit;
}

$erro    = '';
$sucesso = '';
// Qual painel mostrar: 'login' | 'cadastro'
$painel  = $_GET['painel'] ?? 'login';

// ============================================================
// PROCESSAMENTO DOS FORMULÁRIOS
// ============================================================
if ($_SERVER['REQUEST_METHOD'] === 'POST') {

    $acao = $_POST['acao'] ?? '';
    $pdo  = conectar();

    // ── LOGIN ────────────────────────────────────────────────
    if ($acao === 'login') {
        $email = trim($_POST['email'] ?? '');
        $senha = $_POST['senha'] ?? '';

        if (empty($email) || empty($senha)) {
            $erro = 'Preencha e-mail e senha.';
        } else {
            $stmt = $pdo->prepare("SELECT * FROM usuarios WHERE email = ? LIMIT 1");
            $stmt->execute([$email]);
            $usuario = $stmt->fetch();

            if ($usuario && password_verify($senha, $usuario['senha'])) {

                // Verifica se a conta está ativa
                if (($usuario['status'] ?? 'ativo') === 'inativo') {
                    $erro = 'Sua conta está inativa. Entre em contato com o professor.';
                } else {
                    $_SESSION['usuario_id'] = $usuario['id'];
                    $_SESSION['nome']       = $usuario['nome'];
                    $_SESSION['email']      = $usuario['email'];
                    $_SESSION['tipo']       = $usuario['tipo'];

                    if ($usuario['tipo'] === 'aluno') {
                        $stmt2 = $pdo->prepare("SELECT id FROM personagens WHERE usuario_id = ? LIMIT 1");
                        $stmt2->execute([$usuario['id']]);
                        $_SESSION['tem_personagem'] = (bool) $stmt2->fetch();
                        header('Location: ' . ($_SESSION['tem_personagem'] ? 'painel.php' : 'cadastro.php'));
                    } else {
                        header('Location: professor.php');
                    }
                    exit;
                }

            } else {
                $erro = 'E-mail ou senha incorretos.';
            }
        }
        $painel = 'login';
    }

    // ── CADASTRO DE ALUNO ────────────────────────────────────
    if ($acao === 'cadastro_aluno') {
        $nome   = trim($_POST['nome']  ?? '');
        $email  = trim($_POST['email'] ?? '');
        $senha  = $_POST['senha']  ?? '';
        $senha2 = $_POST['senha2'] ?? '';

        if (empty($nome) || empty($email) || empty($senha)) {
            $erro = 'Preencha todos os campos.';
        } elseif ($senha !== $senha2) {
            $erro = 'As senhas não coincidem.';
        } elseif (strlen($senha) < 6) {
            $erro = 'A senha deve ter pelo menos 6 caracteres.';
        } else {
            $stmt = $pdo->prepare("SELECT id FROM usuarios WHERE email = ?");
            $stmt->execute([$email]);
            if ($stmt->fetch()) {
                $erro = 'Este e-mail já está cadastrado.';
            } else {
                $hash = password_hash($senha, PASSWORD_DEFAULT);
                $stmt = $pdo->prepare(
                    "INSERT INTO usuarios (nome, email, senha, tipo, status) VALUES (?, ?, ?, 'aluno', 'ativo')"
                );
                $stmt->execute([$nome, $email, $hash]);
                $sucesso = 'Conta criada! Faça login para escolher seu personagem.';
                $painel  = 'login';
            }
        }
        if ($erro) $painel = 'cadastro';
    }
}
?>
<!DOCTYPE html>
<html lang="pt-BR">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Quest Academy — Entrar</title>
    <link rel="stylesheet" href="assets/css/estilo.css">
    <style>
        /* ── Layout de duas colunas: visual + formulário ── */
        .login-wrapper {
            min-height: 100vh;
            display: grid;
            grid-template-columns: 1fr 440px;
        }

        /* Coluna esquerda — arte decorativa */
        .login-hero {
            background:
                radial-gradient(ellipse at 30% 60%, rgba(201,168,76,.12) 0%, transparent 55%),
                radial-gradient(ellipse at 75% 20%, rgba(155,89,182,.10) 0%, transparent 55%),
                #080808;
            display: flex;
            flex-direction: column;
            align-items: center;
            justify-content: center;
            padding: 3rem;
            border-right: 1px solid #2e2a1e;
            position: relative;
            overflow: hidden;
        }
        .hero-deco {
            font-size: 8rem;
            opacity: .06;
            position: absolute;
            top: -1rem; left: -2rem;
            line-height: 1;
            pointer-events: none;
        }
        .hero-title {
            font-family: 'Uncial Antiqua', cursive;
            font-size: clamp(2rem, 4vw, 3rem);
            color: #c9a84c;
            text-shadow: 0 0 30px rgba(201,168,76,.35);
            text-align: center;
            margin-bottom: 1rem;
            position: relative;
        }
        .hero-sub {
            font-family: 'Crimson Text', serif;
            font-style: italic;
            color: #8a8070;
            font-size: 1.1rem;
            text-align: center;
            max-width: 340px;
            line-height: 1.7;
            position: relative;
        }
        .hero-classes {
            display: flex;
            gap: 1.2rem;
            margin-top: 2.5rem;
            position: relative;
            flex-wrap: wrap;
            justify-content: center;
        }
        .hero-classe-item {
            text-align: center;
            opacity: .55;
            transition: opacity .3s;
        }
        .hero-classe-item:hover { opacity: 1; }
        .hero-classe-icone { font-size: 2rem; display: block; margin-bottom: .2rem; }
        .hero-classe-nome {
            font-family: 'Cinzel', serif;
            font-size: .65rem;
            color: #c9a84c;
            letter-spacing: 1px;
            text-transform: uppercase;
        }

        /* Coluna direita — formulário */
        .login-painel {
            background: #0d0d0d;
            display: flex;
            flex-direction: column;
            justify-content: center;
            padding: 2.5rem 2rem;
            overflow-y: auto;
        }

        /* Logo compacto */
        .login-logo-sm {
            text-align: center;
            margin-bottom: 1.8rem;
        }
        .login-logo-sm span {
            font-family: 'Uncial Antiqua', cursive;
            color: #c9a84c;
            font-size: 1.3rem;
            letter-spacing: 2px;
            text-shadow: 0 0 12px rgba(201,168,76,.3);
        }

        /* Abas Login / Cadastro */
        .abas {
            display: flex;
            border-bottom: 1px solid #2e2a1e;
            margin-bottom: 1.5rem;
        }
        .aba-btn {
            flex: 1;
            padding: .65rem;
            background: none;
            border: none;
            border-bottom: 2px solid transparent;
            color: #8a8070;
            font-family: 'Cinzel', serif;
            font-size: .78rem;
            letter-spacing: 1px;
            cursor: pointer;
            transition: .25s;
            text-transform: uppercase;
        }
        .aba-btn.ativa { color: #c9a84c; border-bottom-color: #c9a84c; }
        .painel-aba { display: none; }
        .painel-aba.ativo { display: block; }

        /* Separador "Área do Professor" */
        .prof-sep {
            margin-top: 1.8rem;
            padding-top: 1.4rem;
            border-top: 1px dashed #2e2a1e;
            text-align: center;
        }
        .prof-sep-label {
            display: flex;
            align-items: center;
            gap: .6rem;
            margin-bottom: .8rem;
            color: #5a5040;
        }
        .prof-sep-label::before,
        .prof-sep-label::after {
            content: '';
            flex: 1;
            height: 1px;
            background: #2e2a1e;
        }
        .prof-sep-label span {
            font-family: 'Cinzel', serif;
            font-size: .7rem;
            letter-spacing: 1px;
            text-transform: uppercase;
            white-space: nowrap;
        }
        .btn-professor {
            display: inline-flex;
            align-items: center;
            gap: .5rem;
            font-family: 'Cinzel', serif;
            font-size: .78rem;
            letter-spacing: .8px;
            color: #8a8070;
            border: 1px solid #3a3530;
            padding: .5rem 1.4rem;
            border-radius: 6px;
            text-decoration: none;
            transition: .25s;
            background: transparent;
        }
        .btn-professor:hover {
            color: #c9a84c;
            border-color: rgba(201,168,76,.5);
            background: rgba(201,168,76,.05);
        }

        /* Demo box */
        .demo-box {
            background: #0f0f0f;
            border: 1px solid #2e2a1e;
            border-radius: 7px;
            padding: .7rem 1rem;
            margin-top: 1rem;
            font-family: 'Cinzel', serif;
            font-size: .72rem;
            color: #8a8070;
            line-height: 1.9;
        }
        .demo-box strong { color: #c9a84c; }

        /* Responsive */
        @media (max-width: 700px) {
            .login-wrapper { grid-template-columns: 1fr; }
            .login-hero { display: none; }
            .login-painel { padding: 2rem 1.2rem; }
        }
    </style>
</head>
<body>

<div class="login-wrapper">

    <!-- ══════════════ COLUNA ESQUERDA — ARTE ══════════════ -->
    <div class="login-hero">
        <div class="hero-deco">⚔️</div>
        <div class="hero-title">Quest Academy</div>
        <p class="hero-sub">
            Embarque numa jornada de conhecimento.<br>
            Complete missões, evolua seu personagem<br>
            e conquiste o topo do ranking.
        </p>
        <div class="hero-classes">
            <?php
            $cls_hero = [
                ['⚔️','Guerreiro'],['🔮','Mago'],['🏹','Arqueiro'],
                ['✨','Clérigo'],['🗡️','Ladino'],
            ];
            foreach ($cls_hero as $c): ?>
            <div class="hero-classe-item">
                <span class="hero-classe-icone"><?= $c[0] ?></span>
                <span class="hero-classe-nome"><?= $c[1] ?></span>
            </div>
            <?php endforeach; ?>
        </div>
    </div>

    <!-- ══════════════ COLUNA DIREITA — FORMULÁRIO ══════════════ -->
    <div class="login-painel">

        <div class="login-logo-sm">
            <span>⚔️ Quest Academy</span>
        </div>

        <!-- Mensagens de feedback -->
        <?php if ($erro):    ?><div class="alerta alerta-erro"   >⚠️ <?= h($erro)    ?></div><?php endif; ?>
        <?php if ($sucesso): ?><div class="alerta alerta-sucesso">✅ <?= h($sucesso)  ?></div><?php endif; ?>

        <!-- Abas -->
        <div class="abas">
            <button class="aba-btn <?= $painel === 'login'    ? 'ativa' : '' ?>"
                    onclick="trocarAba('login',this)">🔑 Entrar</button>
            <button class="aba-btn <?= $painel === 'cadastro' ? 'ativa' : '' ?>"
                    onclick="trocarAba('cadastro',this)">📜 Cadastrar</button>
        </div>

        <!-- ──────── PAINEL LOGIN ──────── -->
        <div id="painel-login" class="painel-aba <?= $painel === 'login' ? 'ativo' : '' ?>">
            <form method="POST" action="index.php">
                <input type="hidden" name="acao" value="login">

                <div class="form-grupo">
                    <label for="login-email">E-mail</label>
                    <input type="email" id="login-email" name="email"
                           placeholder="seu@email.com"
                           value="<?= h($_POST['email'] ?? '') ?>" required>
                </div>
                <div class="form-grupo">
                    <label for="login-senha">Senha</label>
                    <input type="password" id="login-senha" name="senha"
                           placeholder="••••••••" required>
                </div>

                <button type="submit" class="btn btn-primario btn-bloco mt-2"
                        style="padding:.75rem; font-size:.9rem;">
                    Entrar na Aventura →
                </button>
            </form>

            <div class="demo-box">
                🧙 <strong>DEMO Professor:</strong> professor@escola.com / 123456<br>
                ⚔️ <strong>DEMO Aluno:</strong> aluno@escola.com / 123456
            </div>

            <!-- ── Separador Professor ── -->
            <div class="prof-sep">
                <div class="prof-sep-label"><span>Área do Professor</span></div>
                <a href="professor_cadastro.php" class="btn-professor">
                    🧑‍🏫 Cadastro de Professor
                </a>
            </div>
        </div>

        <!-- ──────── PAINEL CADASTRO ALUNO ──────── -->
        <div id="painel-cadastro" class="painel-aba <?= $painel === 'cadastro' ? 'ativo' : '' ?>">
            <form method="POST" action="index.php?painel=cadastro">
                <input type="hidden" name="acao" value="cadastro_aluno">

                <div class="form-grupo">
                    <label for="cad-nome">Seu Nome Completo</label>
                    <input type="text" id="cad-nome" name="nome"
                           placeholder="Ex: João da Silva"
                           value="<?= h($_POST['nome'] ?? '') ?>"
                           required maxlength="100">
                </div>
                <div class="form-grupo">
                    <label for="cad-email">E-mail</label>
                    <input type="email" id="cad-email" name="email"
                           placeholder="seu@email.com"
                           value="<?= h($_POST['email'] ?? '') ?>" required>
                </div>
                <div class="form-grupo">
                    <label for="cad-senha">Senha</label>
                    <input type="password" id="cad-senha" name="senha"
                           placeholder="Mínimo 6 caracteres" required minlength="6">
                </div>
                <div class="form-grupo">
                    <label for="cad-senha2">Confirmar Senha</label>
                    <input type="password" id="cad-senha2" name="senha2"
                           placeholder="Repita a senha" required>
                </div>

                <p style="font-size:.8rem; color:#8a8070; margin-bottom:.9rem; font-style:italic; line-height:1.5;">
                    📌 Após criar a conta você vai montar seu personagem com avatar personalizado!
                </p>

                <button type="submit" class="btn btn-primario btn-bloco"
                        style="padding:.75rem; font-size:.9rem;">
                    ⚔️ Criar Conta de Aventureiro
                </button>
            </form>

            <!-- ── Separador Professor ── -->
            <div class="prof-sep">
                <div class="prof-sep-label"><span>É professor?</span></div>
                <a href="professor_cadastro.php" class="btn-professor">
                    🧑‍🏫 Cadastro de Professor
                </a>
            </div>
        </div>

    </div><!-- /login-painel -->
</div><!-- /login-wrapper -->

<script>
function trocarAba(aba, btn) {
    document.querySelectorAll('.painel-aba').forEach(p => p.classList.remove('ativo'));
    document.querySelectorAll('.aba-btn').forEach(b => b.classList.remove('ativa'));
    document.getElementById('painel-' + aba).classList.add('ativo');
    btn.classList.add('ativa');
}
</script>
</body>
</html>
