<?php
// ============================================================
// ARQUIVO: professor.php
// Descrição: Painel completo do professor (criar missões + validar)
// ============================================================
require_once 'config.php';
exigirProfessor(); // Exige login e tipo 'professor'

$pdo  = conectar();
$uid  = $_SESSION['usuario_id'];
$erro = '';
$sucesso = '';

// ===============================
// PROCESSAR AÇÕES DO PROFESSOR
// ===============================
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $acao = $_POST['acao'] ?? '';

    // --- CRIAR NOVA MISSÃO ---
    if ($acao === 'criar_missao') {
        $titulo      = trim($_POST['titulo']      ?? '');
        $descricao   = trim($_POST['descricao']   ?? '');
        $xp_recompensa = (int) ($_POST['xp_recompensa'] ?? 0);

        if (empty($titulo) || empty($descricao)) {
            $erro = 'Título e descrição são obrigatórios.';
        } elseif ($xp_recompensa < 1 || $xp_recompensa > 500) {
            $erro = 'O valor de XP deve estar entre 1 e 500.';
        } else {
            $stmt = $pdo->prepare(
                "INSERT INTO missoes (professor_id, titulo, descricao, xp_recompensa) VALUES (?, ?, ?, ?)"
            );
            $stmt->execute([$uid, $titulo, $descricao, $xp_recompensa]);
            $sucesso = "Missão \"$titulo\" criada com sucesso!";
        }
    }

    // --- VALIDAR MISSÃO (aprovar) ---
    if ($acao === 'validar') {
        $progresso_id = (int) ($_POST['progresso_id'] ?? 0);

        // Busca o progresso e a missão
        $stmt = $pdo->prepare("
            SELECT pm.*, m.xp_recompensa
            FROM progresso_missoes pm
            JOIN missoes m ON m.id = pm.missao_id
            WHERE pm.id = ? AND pm.status = 'pendente'
        ");
        $stmt->execute([$progresso_id]);
        $progresso = $stmt->fetch();

        if ($progresso) {
            // Marca como concluída
            $stmt = $pdo->prepare("
                UPDATE progresso_missoes
                SET status = 'concluida', validado_em = NOW()
                WHERE id = ?
            ");
            $stmt->execute([$progresso_id]);

            // Adiciona XP ao personagem do aluno
            $stmt = $pdo->prepare("
                UPDATE personagens
                SET xp = xp + ?
                WHERE usuario_id = ?
            ");
            $stmt->execute([$progresso['xp_recompensa'], $progresso['usuario_id']]);

            $sucesso = "Missão validada! O aluno recebeu {$progresso['xp_recompensa']} XP.";
        } else {
            $erro = 'Progresso não encontrado ou já processado.';
        }
    }

    // --- REJEITAR MISSÃO ---
    if ($acao === 'rejeitar') {
        $progresso_id = (int) ($_POST['progresso_id'] ?? 0);

        $stmt = $pdo->prepare("
            UPDATE progresso_missoes
            SET status = 'rejeitada', validado_em = NOW()
            WHERE id = ? AND status = 'pendente'
        ");
        $stmt->execute([$progresso_id]);

        if ($stmt->rowCount() > 0) {
            $sucesso = 'Missão rejeitada. O aluno poderá reenviar.';
        } else {
            $erro = 'Não foi possível rejeitar. Já processado?';
        }
    }

    // --- EXCLUIR MISSÃO ---
    if ($acao === 'excluir_missao') {
        $missao_id = (int) ($_POST['missao_id'] ?? 0);
        // Desativa a missão (soft delete)
        $stmt = $pdo->prepare("UPDATE missoes SET ativa = 0 WHERE id = ? AND professor_id = ?");
        $stmt->execute([$missao_id, $uid]);
        $sucesso = 'Missão removida.';
    }
}

// ============================
// QUAL ABA ESTÁ ATIVA?
// ============================
$aba = $_GET['aba'] ?? 'painel'; // painel | missoes | validar

// ============================
// BUSCA DE DADOS
// ============================

// Estatísticas gerais
$stmt = $pdo->query("SELECT COUNT(*) FROM usuarios WHERE tipo = 'aluno'");
$total_alunos = $stmt->fetchColumn();

$stmt = $pdo->query("SELECT COUNT(*) FROM missoes WHERE ativa = 1");
$total_missoes = $stmt->fetchColumn();

$stmt = $pdo->query("SELECT COUNT(*) FROM progresso_missoes WHERE status = 'pendente'");
$total_pendentes = $stmt->fetchColumn();

$stmt = $pdo->query("SELECT COUNT(*) FROM progresso_missoes WHERE status = 'concluida'");
$total_concluidas = $stmt->fetchColumn();

// Lista de missões ativas (criadas pelo professor)
$stmt = $pdo->prepare("
    SELECT m.*, 
           (SELECT COUNT(*) FROM progresso_missoes pm WHERE pm.missao_id = m.id AND pm.status = 'concluida') AS qtd_concluidas,
           (SELECT COUNT(*) FROM progresso_missoes pm WHERE pm.missao_id = m.id AND pm.status = 'pendente')  AS qtd_pendentes
    FROM missoes m
    WHERE m.ativa = 1 AND m.professor_id = ?
    ORDER BY m.criado_em DESC
");
$stmt->execute([$uid]);
$lista_missoes = $stmt->fetchAll();

// Missões pendentes de validação
$pendentes = $pdo->query("
    SELECT pm.*, m.titulo, m.xp_recompensa, u.nome AS aluno_nome, p.nome_personagem, p.classe
    FROM progresso_missoes pm
    JOIN missoes m ON m.id = pm.missao_id
    JOIN usuarios u ON u.id = pm.usuario_id
    JOIN personagens p ON p.usuario_id = pm.usuario_id
    WHERE pm.status = 'pendente'
    ORDER BY pm.enviado_em ASC
")->fetchAll();

$titulo_pagina = 'Painel do Professor';
$pagina_ativa  = 'professor';
require_once 'includes/cabecalho.php';
?>

<div class="container">

    <h1 class="page-title">🧑‍🏫 Painel do Professor</h1>
    <p class="page-subtitle">Gerencie missões, valide entregas e acompanhe os aventureiros.</p>

    <!-- Feedback -->
    <?php if ($sucesso): ?><div class="alerta alerta-sucesso">✅ <?= h($sucesso) ?></div><?php endif; ?>
    <?php if ($erro):    ?><div class="alerta alerta-erro">⚠️ <?= h($erro) ?></div><?php endif; ?>

    <!-- ===== ABAS DE NAVEGAÇÃO ===== -->
    <div style="display:flex; gap:0.5rem; margin-bottom:2rem; border-bottom:1px solid #2e2a1e; padding-bottom:1rem;">
        <a href="professor.php?aba=painel"
           class="btn <?= $aba === 'painel'  ? 'btn-primario' : 'btn-secundario' ?>">
            📊 Visão Geral
        </a>
        <a href="professor.php?aba=missoes"
           class="btn <?= $aba === 'missoes' ? 'btn-primario' : 'btn-secundario' ?>">
            ➕ Gerenciar Missões
        </a>
        <a href="professor.php?aba=validar"
           class="btn <?= $aba === 'validar' ? 'btn-primario' : 'btn-secundario' ?>">
            ✅ Validar
            <?php if ($total_pendentes > 0): ?>
            <span style="background:rgba(231,76,60,0.8); color:#fff; border-radius:20px; padding:0 0.4rem; font-size:0.75rem; margin-left:0.2rem;">
                <?= $total_pendentes ?>
            </span>
            <?php endif; ?>
        </a>
    </div>

    <!-- =========================================
         ABA 1: VISÃO GERAL / PAINEL
         ========================================= -->
    <?php if ($aba === 'painel'): ?>

        <!-- Stats gerais -->
        <div class="stats-grid">
            <div class="stat-card">
                <span class="stat-numero"><?= $total_alunos ?></span>
                <span class="stat-label">Aventureiros</span>
            </div>
            <div class="stat-card">
                <span class="stat-numero"><?= $total_missoes ?></span>
                <span class="stat-label">Missões Ativas</span>
            </div>
            <div class="stat-card">
                <span class="stat-numero" style="color:#f39c12"><?= $total_pendentes ?></span>
                <span class="stat-label">Aguardando Validação</span>
            </div>
            <div class="stat-card">
                <span class="stat-numero" style="color:#2ecc71"><?= $total_concluidas ?></span>
                <span class="stat-label">Missões Validadas</span>
            </div>
        </div>

        <!-- Top alunos por XP (Top 5) -->
        <h2 class="page-title" style="margin-top:1rem;">🏆 Top Aventureiros</h2>
        <p class="page-subtitle">Os alunos com mais XP acumulado.</p>

        <?php
        $top_alunos = $pdo->query("
            SELECT p.nome_personagem, p.classe, p.xp, u.nome
            FROM personagens p
            JOIN usuarios u ON u.id = p.usuario_id
            ORDER BY p.xp DESC
            LIMIT 5
        ")->fetchAll();
        ?>

        <div class="card" style="padding:0; overflow:hidden;">
            <?php if (empty($top_alunos)): ?>
                <p class="texto-fraco texto-centro" style="padding:1.5rem; font-style:italic;">
                    Nenhum aluno cadastrado ainda.
                </p>
            <?php else: ?>
                <?php foreach ($top_alunos as $pos => $aluno): ?>
                <div class="ranking-item">
                    <div class="ranking-posicao <?= $pos === 0 ? 'ouro' : ($pos === 1 ? 'prata' : ($pos === 2 ? 'bronze' : '')) ?>">
                        <?= $pos === 0 ? '🥇' : ($pos === 1 ? '🥈' : ($pos === 2 ? '🥉' : ($pos + 1) . 'º')) ?>
                    </div>
                    <div style="font-size:1.5rem; color:<?= corDaClasse($aluno['classe']) ?>">
                        <?= iconeDaClasse($aluno['classe']) ?>
                    </div>
                    <div class="ranking-info">
                        <div class="ranking-nome"><?= h($aluno['nome_personagem']) ?></div>
                        <div class="ranking-classe"><?= h($aluno['nome']) ?> · <?= h(ucfirst($aluno['classe'])) ?></div>
                    </div>
                    <div class="ranking-xp">
                        ✨ <?= $aluno['xp'] ?> XP<br>
                        <span style="font-size:0.8rem; color:#8a8070;">Nível <?= calcularNivel($aluno['xp']) ?></span>
                    </div>
                </div>
                <?php endforeach; ?>
            <?php endif; ?>
        </div>

        <div class="mt-2 texto-direita">
            <a href="ranking.php" class="btn btn-secundario" style="font-size:0.8rem;">Ver ranking completo →</a>
        </div>

    <?php endif; ?>

    <!-- =========================================
         ABA 2: GERENCIAR MISSÕES
         ========================================= -->
    <?php if ($aba === 'missoes'): ?>

        <div class="grid-2" style="align-items:start; gap:2rem;">

            <!-- Formulário de nova missão -->
            <div>
                <h2 class="page-title">➕ Nova Missão</h2>
                <p class="page-subtitle">Crie uma missão para seus alunos completarem.</p>

                <div class="card">
                    <form method="POST" action="professor.php?aba=missoes">
                        <input type="hidden" name="acao" value="criar_missao">

                        <div class="form-grupo">
                            <label for="titulo">Título da Missão</label>
                            <input type="text" id="titulo" name="titulo"
                                   placeholder="Ex: Exercícios de Álgebra"
                                   value="<?= h($_POST['titulo'] ?? '') ?>"
                                   required maxlength="200">
                        </div>

                        <div class="form-grupo">
                            <label for="descricao">Descrição / Instrução</label>
                            <textarea id="descricao" name="descricao"
                                      placeholder="Descreva o que o aluno precisa fazer para completar esta missão..."
                                      required><?= h($_POST['descricao'] ?? '') ?></textarea>
                        </div>

                        <div class="form-grupo">
                            <label for="xp_recompensa">Recompensa em XP (1 a 500)</label>
                            <input type="number" id="xp_recompensa" name="xp_recompensa"
                                   min="1" max="500"
                                   value="<?= h($_POST['xp_recompensa'] ?? '50') ?>"
                                   required>
                            <span style="font-size:0.8rem; color:#8a8070; margin-top:0.3rem; display:block;">
                                💡 Dica: use 30–50 XP para tarefas simples, 100+ para projetos grandes.
                            </span>
                        </div>

                        <button type="submit" class="btn btn-primario btn-bloco">
                            ✨ Criar Missão
                        </button>
                    </form>
                </div>
            </div>

            <!-- Lista de missões existentes -->
            <div>
                <h2 class="page-title">📋 Missões Ativas</h2>
                <p class="page-subtitle">Missões que você criou.</p>

                <?php if (empty($lista_missoes)): ?>
                    <div class="card texto-centro">
                        <p class="texto-fraco" style="padding:1rem; font-style:italic;">
                            Nenhuma missão criada ainda.
                        </p>
                    </div>
                <?php else: ?>
                    <?php foreach ($lista_missoes as $m): ?>
                    <div class="missao-card mb-2">
                        <div style="display:flex; justify-content:space-between; align-items:start; gap:0.5rem;">
                            <h3 class="missao-titulo"><?= h($m['titulo']) ?></h3>
                            <span style="color:#c9a84c; font-family:'Cinzel',serif; font-size:0.85rem; white-space:nowrap;">
                                ✨ <?= $m['xp_recompensa'] ?> XP
                            </span>
                        </div>
                        <p class="missao-descricao"><?= h($m['descricao']) ?></p>
                        <div style="display:flex; gap:0.7rem; font-size:0.8rem; color:#8a8070; font-family:'Cinzel',serif;">
                            <span>✅ <?= $m['qtd_concluidas'] ?> concluídas</span>
                            <span>⏳ <?= $m['qtd_pendentes']  ?> pendentes</span>
                        </div>
                        <!-- Botão excluir missão -->
                        <div style="text-align:right;">
                            <form method="POST" action="professor.php?aba=missoes"
                                  onsubmit="return confirmar('Excluir a missão \'<?= h(addslashes($m['titulo'])) ?>\'? Alunos não poderão mais acessá-la.')">
                                <input type="hidden" name="acao"     value="excluir_missao">
                                <input type="hidden" name="missao_id" value="<?= $m['id'] ?>">
                                <button type="submit" class="btn btn-perigo" style="font-size:0.75rem; padding:0.3rem 0.7rem;">
                                    🗑️ Excluir
                                </button>
                            </form>
                        </div>
                    </div>
                    <?php endforeach; ?>
                <?php endif; ?>
            </div>

        </div><!-- /grid-2 -->

    <?php endif; ?>

    <!-- =========================================
         ABA 3: VALIDAR MISSÕES
         ========================================= -->
    <?php if ($aba === 'validar'): ?>

        <h2 class="page-title">✅ Validar Entregas</h2>
        <p class="page-subtitle">
            Aprove ou rejeite as missões enviadas pelos alunos.
        </p>

        <?php if (empty($pendentes)): ?>
            <div class="card texto-centro">
                <p style="padding:2rem; font-style:italic; color:#8a8070; font-size:1.1rem;">
                    🎉 Nenhuma missão aguardando validação! Tudo em dia.
                </p>
            </div>
        <?php else: ?>
            <div class="alerta alerta-aviso">
                ⚠️ <?= count($pendentes) ?> missão(ões) aguardando sua validação.
            </div>

            <?php foreach ($pendentes as $p): ?>
            <div class="card mb-2" style="border-left:3px solid #f39c12;">
                <div class="grid-2" style="gap:1rem; align-items:center;">
                    <!-- Info do aluno -->
                    <div>
                        <div style="display:flex; align-items:center; gap:0.7rem; margin-bottom:0.5rem;">
                            <span style="font-size:1.8rem; color:<?= corDaClasse($p['classe']) ?>">
                                <?= iconeDaClasse($p['classe']) ?>
                            </span>
                            <div>
                                <div style="font-family:'Cinzel',serif; color:#e8e0d0; font-size:0.95rem;">
                                    <?= h($p['nome_personagem']) ?>
                                </div>
                                <div class="texto-fraco" style="font-size:0.85rem;">
                                    <?= h($p['aluno_nome']) ?> · <?= ucfirst($p['classe']) ?>
                                </div>
                            </div>
                        </div>

                        <div style="font-family:'Cinzel',serif; color:#c9a84c; font-size:0.9rem; margin-bottom:0.3rem;">
                            📜 <?= h($p['titulo']) ?>
                        </div>
                        <div class="texto-fraco" style="font-size:0.8rem;">
                            Enviado em: <?= date('d/m/Y \à\s H:i', strtotime($p['enviado_em'])) ?>
                        </div>
                        <div style="color:#c9a84c; font-family:'Cinzel',serif; font-size:0.85rem; margin-top:0.3rem;">
                            ✨ Recompensa: <?= $p['xp_recompensa'] ?> XP
                        </div>
                    </div>

                    <!-- Botões de ação -->
                    <div style="display:flex; gap:0.7rem; justify-content:flex-end; flex-wrap:wrap;">
                        <!-- Aprovar -->
                        <form method="POST" action="professor.php?aba=validar"
                              onsubmit="return confirmar('Aprovar esta missão? O aluno receberá <?= $p['xp_recompensa'] ?> XP.')">
                            <input type="hidden" name="acao"         value="validar">
                            <input type="hidden" name="progresso_id" value="<?= $p['id'] ?>">
                            <button type="submit" class="btn btn-sucesso">
                                ✅ Aprovar
                            </button>
                        </form>

                        <!-- Rejeitar -->
                        <form method="POST" action="professor.php?aba=validar"
                              onsubmit="return confirmar('Rejeitar esta missão? O aluno poderá reenviar.')">
                            <input type="hidden" name="acao"         value="rejeitar">
                            <input type="hidden" name="progresso_id" value="<?= $p['id'] ?>">
                            <button type="submit" class="btn btn-perigo">
                                ❌ Rejeitar
                            </button>
                        </form>
                    </div>
                </div>
            </div>
            <?php endforeach; ?>
        <?php endif; ?>

    <?php endif; ?>

</div><!-- /container -->

<?php require_once 'includes/rodape.php'; ?>
