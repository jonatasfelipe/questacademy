<?php
// ============================================================
// ARQUIVO: missoes.php
// Descrição: Lista de missões para o aluno ver e completar
// ============================================================
require_once 'config.php';
exigirLogin();

// Só alunos acessam esta página
if ($_SESSION['tipo'] === 'professor') {
    header('Location: professor.php');
    exit;
}

$pdo  = conectar();
$uid  = $_SESSION['usuario_id'];
$erro = '';
$sucesso = '';

// ============================
// MARCAR MISSÃO COMO CONCLUÍDA
// ============================
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['missao_id'])) {
    $missao_id = (int) $_POST['missao_id'];

    // Verifica se a missão existe e está ativa
    $stmt = $pdo->prepare("SELECT id FROM missoes WHERE id = ? AND ativa = 1");
    $stmt->execute([$missao_id]);

    if ($stmt->fetch()) {
        // Verifica se o aluno ainda não entregou esta missão
        $stmt = $pdo->prepare(
            "SELECT id FROM progresso_missoes WHERE usuario_id = ? AND missao_id = ?"
        );
        $stmt->execute([$uid, $missao_id]);

        if ($stmt->fetch()) {
            $erro = 'Você já enviou essa missão anteriormente.';
        } else {
            // Registra como pendente (aguardando validação do professor)
            $stmt = $pdo->prepare(
                "INSERT INTO progresso_missoes (usuario_id, missao_id, status) VALUES (?, ?, 'pendente')"
            );
            $stmt->execute([$uid, $missao_id]);
            $sucesso = 'Missão enviada para validação! Aguarde a aprovação do professor.';
        }
    } else {
        $erro = 'Missão não encontrada.';
    }
}

// ============================
// FILTRAGEM
// ============================
$filtro = $_GET['filtro'] ?? 'disponivel'; // disponivel | pendente | concluida | rejeitada | todas

// ============================
// BUSCA DAS MISSÕES
// ============================

// Busca todas as missões ativas com o status do aluno (JOIN LEFT para incluir as sem progresso)
$sql = "
    SELECT
        m.id,
        m.titulo,
        m.descricao,
        m.xp_recompensa,
        pm.status,
        pm.enviado_em
    FROM missoes m
    LEFT JOIN progresso_missoes pm ON pm.missao_id = m.id AND pm.usuario_id = ?
    WHERE m.ativa = 1
";

// Aplica filtro
if ($filtro === 'disponivel') {
    $sql .= " AND pm.id IS NULL"; // Missões que o aluno ainda não enviou
} elseif ($filtro === 'pendente') {
    $sql .= " AND pm.status = 'pendente'";
} elseif ($filtro === 'concluida') {
    $sql .= " AND pm.status = 'concluida'";
} elseif ($filtro === 'rejeitada') {
    $sql .= " AND pm.status = 'rejeitada'";
}
// 'todas' não adiciona WHERE adicional

$sql .= " ORDER BY m.criado_em DESC";

$stmt = $pdo->prepare($sql);
$stmt->execute([$uid]);
$missoes = $stmt->fetchAll();

// Contagens para os botões de filtro
$contagens_sql = "
    SELECT
        SUM(CASE WHEN pm.id IS NULL THEN 1 ELSE 0 END) AS disponivel,
        SUM(CASE WHEN pm.status = 'pendente'  THEN 1 ELSE 0 END) AS pendente,
        SUM(CASE WHEN pm.status = 'concluida' THEN 1 ELSE 0 END) AS concluida,
        SUM(CASE WHEN pm.status = 'rejeitada' THEN 1 ELSE 0 END) AS rejeitada,
        COUNT(m.id) AS todas
    FROM missoes m
    LEFT JOIN progresso_missoes pm ON pm.missao_id = m.id AND pm.usuario_id = ?
    WHERE m.ativa = 1
";
$stmt = $pdo->prepare($contagens_sql);
$stmt->execute([$uid]);
$contagens = $stmt->fetch();

$titulo_pagina = 'Missões';
$pagina_ativa  = 'missoes';
require_once 'includes/cabecalho.php';
?>

<div class="container">

    <h1 class="page-title">📜 Missões</h1>
    <p class="page-subtitle">Complete as missões para ganhar XP e evoluir seu personagem.</p>

    <!-- Feedback -->
    <?php if ($sucesso): ?><div class="alerta alerta-sucesso">✅ <?= h($sucesso) ?></div><?php endif; ?>
    <?php if ($erro):    ?><div class="alerta alerta-erro">⚠️ <?= h($erro) ?></div><?php endif; ?>

    <!-- ===== FILTROS ===== -->
    <div style="display:flex; gap:0.5rem; flex-wrap:wrap; margin-bottom:1.5rem;">
        <?php
        $filtros = [
            'disponivel' => ['label' => '🗺️ Disponíveis', 'badge' => $contagens['disponivel'] ?? 0],
            'pendente'   => ['label' => '⏳ Pendentes',   'badge' => $contagens['pendente']   ?? 0],
            'concluida'  => ['label' => '✅ Concluídas',  'badge' => $contagens['concluida']  ?? 0],
            'rejeitada'  => ['label' => '❌ Rejeitadas',  'badge' => $contagens['rejeitada']  ?? 0],
            'todas'      => ['label' => '📋 Todas',       'badge' => $contagens['todas']      ?? 0],
        ];
        foreach ($filtros as $chave => $info):
            $ativo = $filtro === $chave;
        ?>
        <a href="missoes.php?filtro=<?= $chave ?>"
           class="btn <?= $ativo ? 'btn-primario' : 'btn-secundario' ?>"
           style="font-size:0.78rem; padding:0.4rem 0.9rem;">
            <?= $info['label'] ?>
            <span style="
                display:inline-block;
                background:<?= $ativo ? 'rgba(0,0,0,0.2)' : 'rgba(201,168,76,0.15)' ?>;
                color:<?= $ativo ? '#000' : '#c9a84c' ?>;
                border-radius:20px;
                padding:0 0.4rem;
                font-size:0.75rem;
                margin-left:0.3rem;
                font-family:'Cinzel',serif;
            "><?= $info['badge'] ?></span>
        </a>
        <?php endforeach; ?>
    </div>

    <!-- ===== LISTA DE MISSÕES ===== -->
    <?php if (empty($missoes)): ?>
        <div class="card texto-centro">
            <p style="padding:2rem; font-style:italic; color:#8a8070; font-size:1.1rem;">
                <?php if ($filtro === 'disponivel'): ?>
                    🎉 Parabéns! Você completou todas as missões disponíveis!
                <?php else: ?>
                    Nenhuma missão encontrada nesta categoria.
                <?php endif; ?>
            </p>
        </div>
    <?php else: ?>
        <div class="grid-2">
            <?php foreach ($missoes as $missao):
                // Determina o status para exibição
                $status = $missao['status'] ?? 'disponivel';
                $ja_enviada = !is_null($missao['status']);
            ?>
            <div class="missao-card">

                <!-- Cabeçalho da missão -->
                <div style="display:flex; justify-content:space-between; align-items:flex-start; gap:0.5rem;">
                    <h3 class="missao-titulo"><?= h($missao['titulo']) ?></h3>
                    <?php if ($status === 'disponivel'): ?>
                        <span class="badge badge-disponivel">Disponível</span>
                    <?php elseif ($status === 'pendente'): ?>
                        <span class="badge badge-pendente">Pendente</span>
                    <?php elseif ($status === 'concluida'): ?>
                        <span class="badge badge-concluida">Concluída</span>
                    <?php elseif ($status === 'rejeitada'): ?>
                        <span class="badge badge-rejeitada">Rejeitada</span>
                    <?php endif; ?>
                </div>

                <!-- Descrição -->
                <p class="missao-descricao"><?= h($missao['descricao']) ?></p>

                <!-- Rodapé: XP e Ação -->
                <div class="missao-footer">
                    <span class="missao-xp">✨ <?= $missao['xp_recompensa'] ?> XP</span>

                    <?php if (!$ja_enviada): ?>
                        <!-- Botão para marcar como concluída -->
                        <form method="POST" action="missoes.php?filtro=<?= $filtro ?>"
                              onsubmit="return confirm('Confirma que concluiu a missão \'<?= h(addslashes($missao['titulo'])) ?>\'? O professor irá validar.')">
                            <input type="hidden" name="missao_id" value="<?= $missao['id'] ?>">
                            <button type="submit" class="btn btn-sucesso" style="font-size:0.78rem; padding:0.4rem 0.9rem;">
                                ✅ Marcar como Concluída
                            </button>
                        </form>

                    <?php elseif ($status === 'pendente'): ?>
                        <span class="texto-fraco" style="font-size:0.85rem;">
                            ⏳ Aguardando professor
                        </span>

                    <?php elseif ($status === 'concluida'): ?>
                        <span style="color:#2ecc71; font-family:'Cinzel',serif; font-size:0.85rem;">
                            🏆 +<?= $missao['xp_recompensa'] ?> XP ganhos!
                        </span>

                    <?php elseif ($status === 'rejeitada'): ?>
                        <!-- Se rejeitada, permite reenviar -->
                        <form method="POST" action="missoes.php?filtro=<?= $filtro ?>"
                              onsubmit="return confirm('Reenviar esta missão para validação?')">
                            <input type="hidden" name="missao_id" value="<?= $missao['id'] ?>">
                            <button type="submit" class="btn btn-secundario" style="font-size:0.78rem; padding:0.4rem 0.9rem;">
                                🔄 Reenviar
                            </button>
                        </form>
                    <?php endif; ?>
                </div>

                <!-- Data de envio (se já enviada) -->
                <?php if ($missao['enviado_em']): ?>
                <div class="texto-fraco" style="font-size:0.78rem; border-top:1px solid #2e2a1e; padding-top:0.5rem; margin-top:0.2rem;">
                    Enviado em: <?= date('d/m/Y \à\s H:i', strtotime($missao['enviado_em'])) ?>
                </div>
                <?php endif; ?>

            </div><!-- /missao-card -->
            <?php endforeach; ?>
        </div><!-- /grid-2 -->
    <?php endif; ?>

</div><!-- /container -->

<?php require_once 'includes/rodape.php'; ?>
