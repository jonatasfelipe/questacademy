<?php
// ============================================================
// ARQUIVO: painel.php
// Descrição: Painel principal do aluno (dashboard)
// ============================================================
require_once 'config.php';
exigirLogin();

// Garante que é aluno
if ($_SESSION['tipo'] === 'professor') {
    header('Location: professor.php');
    exit;
}

$pdo = conectar();
$uid = $_SESSION['usuario_id'];

// Busca o personagem do aluno
$stmt = $pdo->prepare("SELECT * FROM personagens WHERE usuario_id = ? LIMIT 1");
$stmt->execute([$uid]);
$personagem = $stmt->fetch();

// Se não tem personagem ainda, redireciona para criação
if (!$personagem) {
    header('Location: cadastro.php');
    exit;
}

// Calcula nível e título
$nivel  = calcularNivel($personagem['xp']);
$titulo = obterTitulo($nivel);
$pct_xp = porcentagemXP($personagem['xp']); // Porcentagem dentro do nível atual

// ── Estatísticas do aluno ──────────────────────────────────

// Total de missões disponíveis
$stmt = $pdo->prepare("
    SELECT COUNT(*) FROM missoes m
    WHERE m.ativa = 1
    AND m.id NOT IN (
        SELECT missao_id FROM progresso_missoes WHERE usuario_id = ?
    )
");
$stmt->execute([$uid]);
$missoes_disponiveis = $stmt->fetchColumn();

// Missões pendentes (enviadas, aguardando validação)
$stmt = $pdo->prepare("SELECT COUNT(*) FROM progresso_missoes WHERE usuario_id = ? AND status = 'pendente'");
$stmt->execute([$uid]);
$missoes_pendentes = $stmt->fetchColumn();

// Missões concluídas
$stmt = $pdo->prepare("SELECT COUNT(*) FROM progresso_missoes WHERE usuario_id = ? AND status = 'concluida'");
$stmt->execute([$uid]);
$missoes_concluidas = $stmt->fetchColumn();

// Últimas atividades (5 mais recentes)
$stmt = $pdo->prepare("
    SELECT pm.*, m.titulo, m.xp_recompensa
    FROM progresso_missoes pm
    JOIN missoes m ON m.id = pm.missao_id
    WHERE pm.usuario_id = ?
    ORDER BY pm.enviado_em DESC
    LIMIT 5
");
$stmt->execute([$uid]);
$atividades = $stmt->fetchAll();

// Posição no ranking
$stmt = $pdo->query("
    SELECT usuario_id, RANK() OVER (ORDER BY xp DESC) AS posicao
    FROM personagens
");
$ranking_todos = $stmt->fetchAll(PDO::FETCH_KEY_PAIR);
$posicao_ranking = $ranking_todos[$uid] ?? '—';

// Mensagem de boas-vindas se personagem recém criado
$novo_personagem = isset($_GET['novo']) && $_GET['novo'] == '1';

$titulo_pagina = 'Painel do Aventureiro';
$pagina_ativa  = 'painel';
require_once 'includes/cabecalho.php';
?>

<div class="container">

    <!-- Mensagem de boas-vindas para novo personagem -->
    <?php if ($novo_personagem): ?>
    <div class="alerta alerta-sucesso">
        🎉 Bem-vindo, <strong><?= h($personagem['nome_personagem']) ?></strong>!
        Sua jornada começa agora. Acesse as <a href="missoes.php" style="color:inherit;font-weight:bold;">Missões</a> e comece a ganhar XP!
    </div>
    <?php endif; ?>

    <!-- ===== GRID PRINCIPAL: Perfil + Stats ===== -->
    <div class="grid-2" style="align-items:start;">

        <!-- Card de Perfil do Personagem -->
        <div class="perfil-card">
            <!-- Ícone da classe -->
            <div class="perfil-avatar" style="color: <?= corDaClasse($personagem['classe']) ?>">
                <?= iconeDaClasse($personagem['classe']) ?>
            </div>

            <!-- Nome e Classe -->
            <div class="perfil-nome"><?= h($personagem['nome_personagem']) ?></div>
            <div class="perfil-classe">
                <?= iconeDaClasse($personagem['classe']) ?> <?= h(ucfirst($personagem['classe'])) ?>
            </div>
            <div class="perfil-classe" style="font-size:0.85rem; margin-top:0.3rem;">
                <?= h($_SESSION['nome']) ?>
            </div>

            <!-- Nível e Título -->
            <div class="perfil-nivel">Nível <?= $nivel ?></div>
            <div class="perfil-titulo-badge">🏅 <?= h($titulo) ?></div>

            <!-- Barra de XP -->
            <div class="xp-barra-container">
                <div class="xp-barra-preenchida" data-xp="<?= $pct_xp ?>"></div>
            </div>
            <div class="xp-info">
                <span><?= $personagem['xp'] ?> XP total</span>
                <span id="info-xp" data-xp="<?= $personagem['xp'] ?>">
                    Faltam <?= xpProximoNivel($personagem['xp']) ?> XP
                </span>
            </div>

            <!-- Descrição da classe -->
            <p class="texto-fraco mt-2" style="font-style:italic; font-size:0.9rem; line-height:1.5;">
                "<?= h(descricaoDaClasse($personagem['classe'])) ?>"
            </p>
        </div>
        <!-- /perfil-card -->

        <!-- Stats rápidas -->
        <div>
            <div class="stats-grid" style="grid-template-columns: repeat(2, 1fr);">
                <div class="stat-card">
                    <span class="stat-numero" style="color:#3498db"><?= $missoes_disponiveis ?></span>
                    <span class="stat-label">Disponíveis</span>
                </div>
                <div class="stat-card">
                    <span class="stat-numero" style="color:#f39c12"><?= $missoes_pendentes ?></span>
                    <span class="stat-label">Pendentes</span>
                </div>
                <div class="stat-card">
                    <span class="stat-numero" style="color:#2ecc71"><?= $missoes_concluidas ?></span>
                    <span class="stat-label">Concluídas</span>
                </div>
                <div class="stat-card">
                    <span class="stat-numero">🏆 <?= $posicao_ranking ?>º</span>
                    <span class="stat-label">Ranking</span>
                </div>
            </div>

            <!-- Ações rápidas -->
            <div class="card" style="margin-top:0;">
                <h3 class="card-titulo">⚡ Ações Rápidas</h3>
                <div style="display:flex; flex-direction:column; gap:0.8rem;">
                    <a href="missoes.php" class="btn btn-primario">
                        📜 Ver Missões Disponíveis
                    </a>
                    <a href="missoes.php?filtro=pendente" class="btn btn-secundario">
                        ⏳ Minhas Missões Pendentes
                    </a>
                    <a href="ranking.php" class="btn btn-secundario">
                        🏆 Ver Ranking Geral
                    </a>
                </div>
            </div>
        </div>

    </div><!-- /grid-2 -->

    <hr class="divisor">

    <!-- ===== ÚLTIMAS ATIVIDADES ===== -->
    <h2 class="page-title">📋 Últimas Atividades</h2>
    <p class="page-subtitle">Histórico das suas missões mais recentes.</p>

    <?php if (empty($atividades)): ?>
        <div class="card texto-centro">
            <p class="texto-fraco" style="padding:1rem; font-style:italic;">
                Nenhuma atividade ainda. <a href="missoes.php" style="color:#c9a84c;">Comece uma missão!</a>
            </p>
        </div>
    <?php else: ?>
        <div class="card" style="padding:0; overflow:hidden;">
            <table class="tabela">
                <thead>
                    <tr>
                        <th>Missão</th>
                        <th>Status</th>
                        <th>XP</th>
                        <th>Data</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($atividades as $ativ): ?>
                    <tr>
                        <td><?= h($ativ['titulo']) ?></td>
                        <td>
                            <?php
                            $badge_map = [
                                'pendente'  => 'badge-pendente',
                                'concluida' => 'badge-concluida',
                                'rejeitada' => 'badge-rejeitada',
                            ];
                            $status_label = [
                                'pendente'  => '⏳ Pendente',
                                'concluida' => '✅ Concluída',
                                'rejeitada' => '❌ Rejeitada',
                            ];
                            $classe_badge = $badge_map[$ativ['status']] ?? '';
                            ?>
                            <span class="badge <?= $classe_badge ?>">
                                <?= $status_label[$ativ['status']] ?? $ativ['status'] ?>
                            </span>
                        </td>
                        <td>
                            <?php if ($ativ['status'] === 'concluida'): ?>
                                <span style="color:#c9a84c; font-family:'Cinzel',serif;">
                                    +<?= $ativ['xp_recompensa'] ?> XP
                                </span>
                            <?php else: ?>
                                <span class="texto-fraco">—</span>
                            <?php endif; ?>
                        </td>
                        <td class="texto-fraco" style="font-size:0.85rem;">
                            <?= date('d/m/Y', strtotime($ativ['enviado_em'])) ?>
                        </td>
                    </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    <?php endif; ?>

</div><!-- /container -->

<?php require_once 'includes/rodape.php'; ?>
