<?php
// ============================================================
// ARQUIVO: includes/cabecalho.php
// Descrição: Cabeçalho HTML reutilizável em todas as páginas
// ============================================================
// Recebe: $titulo_pagina (string) - título da aba/página
//         $pagina_ativa  (string) - qual item do menu destacar
// ============================================================

// Determina o tipo de usuário para montar o menu correto
$usuario_tipo  = $_SESSION['tipo']          ?? '';
$usuario_nome  = $_SESSION['nome']          ?? '';
$tem_personagem = $_SESSION['tem_personagem'] ?? false;
?>
<!DOCTYPE html>
<html lang="pt-BR">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= h($titulo_pagina ?? 'RPG Educacional') ?> — Quest Academy</title>
    <link rel="stylesheet" href="assets/css/estilo.css">
</head>
<body>

<!-- ===== BARRA DE NAVEGAÇÃO ===== -->
<nav class="navbar">
    <!-- Logo -->
    <a href="<?= $usuario_tipo === 'professor' ? '/professor.php' : '/painel.php' ?>" class="navbar-logo">
        ⚔️ <span>Quest</span>Academy
    </a>

    <!-- Menu de navegação -->
    <ul class="navbar-menu">
        <?php if ($usuario_tipo === 'aluno'): ?>
            <!-- Menu do Aluno -->
            <li>
                <a href="/painel.php"
                   class="<?= ($pagina_ativa ?? '') === 'painel' ? 'ativo' : '' ?>">
                    🏠 Painel
                </a>
            </li>
            <li>
                <a href="/missoes.php"
                   class="<?= ($pagina_ativa ?? '') === 'missoes' ? 'ativo' : '' ?>">
                    📜 Missões
                </a>
            </li>
            <li>
                <a href="/ranking.php"
                   class="<?= ($pagina_ativa ?? '') === 'ranking' ? 'ativo' : '' ?>">
                    🏆 Ranking
                </a>
            </li>
        <?php elseif ($usuario_tipo === 'professor'): ?>
            <!-- Menu do Professor -->
            <li>
                <a href="/professor.php"
                   class="<?= ($pagina_ativa ?? '') === 'professor' ? 'ativo' : '' ?>">
                    🧑‍🏫 Painel
                </a>
            </li>
            <li>
                <a href="/professor.php?aba=missoes"
                   class="<?= ($pagina_ativa ?? '') === 'criar-missao' ? 'ativo' : '' ?>">
                    ➕ Nova Missão
                </a>
            </li>
            <li>
                <a href="/professor.php?aba=validar"
                   class="<?= ($pagina_ativa ?? '') === 'validar' ? 'ativo' : '' ?>">
                    ✅ Validar
                </a>
            </li>
            <li>
                <a href="/ranking.php"
                   class="<?= ($pagina_ativa ?? '') === 'ranking' ? 'ativo' : '' ?>">
                    🏆 Ranking
                </a>
            </li>
        <?php endif; ?>

        <!-- Sair -->
        <?php if ($usuario_tipo): ?>
        <li>
            <a href="/logout.php" style="color: #e74c3c; border-color: #e74c3c;">
                🚪 Sair
            </a>
        </li>
        <?php endif; ?>
    </ul>
</nav>
<!-- /navbar -->
