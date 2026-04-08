<?php
// ============================================================
// ARQUIVO: ranking.php
// Descrição: Ranking geral dos aventureiros por XP
// ============================================================
require_once 'config.php';
exigirLogin();

$pdo = conectar();
$uid = $_SESSION['usuario_id'];

// Busca todos os personagens ordenados por XP
$ranking = $pdo->query("
    SELECT
        p.nome_personagem,
        p.classe,
        p.xp,
        u.nome AS nome_aluno,
        u.id AS usuario_id
    FROM personagens p
    JOIN usuarios u ON u.id = p.usuario_id
    ORDER BY p.xp DESC
")->fetchAll();

// Busca o personagem do usuário logado (se for aluno)
$meu_personagem = null;
if ($_SESSION['tipo'] === 'aluno') {
    $stmt = $pdo->prepare("SELECT * FROM personagens WHERE usuario_id = ?");
    $stmt->execute([$uid]);
    $meu_personagem = $stmt->fetch();
}

$titulo_pagina = 'Ranking';
$pagina_ativa  = 'ranking';
require_once 'includes/cabecalho.php';
?>

<div class="container">

    <h1 class="page-title">🏆 Salão da Glória</h1>
    <p class="page-subtitle">Os mais poderosos aventureiros da academia, ordenados por XP.</p>

    <?php if (empty($ranking)): ?>
        <div class="card texto-centro">
            <p class="texto-fraco" style="padding:2rem; font-style:italic;">
                Nenhum aventureiro registrado ainda.
            </p>
        </div>
    <?php else: ?>

        <!-- Pódio (Top 3) -->
        <?php if (count($ranking) >= 3): ?>
        <div class="card mb-3" style="background: linear-gradient(135deg, #1a150a, #0f0f0f); border-color: var(--cor-dourado);">
            <div style="display:flex; justify-content:center; align-items:flex-end; gap:1.5rem; padding:1rem 0 0.5rem; flex-wrap:wrap;">

                <!-- 2º Lugar -->
                <div class="texto-centro" style="min-width:120px;">
                    <div style="font-size:2.5rem; color:<?= corDaClasse($ranking[1]['classe']) ?>">
                        <?= iconeDaClasse($ranking[1]['classe']) ?>
                    </div>
                    <div style="font-family:'Cinzel',serif; color:#c0c0c0; font-size:0.9rem; margin-top:0.3rem;">
                        <?= h($ranking[1]['nome_personagem']) ?>
                    </div>
                    <div class="texto-fraco" style="font-size:0.8rem;"><?= h(ucfirst($ranking[1]['classe'])) ?></div>
                    <div style="background:#2a2a2a; border:2px solid #c0c0c0; border-radius:8px 8px 0 0; padding:0.8rem 1.2rem; margin-top:0.5rem; height:80px; display:flex; align-items:center; justify-content:center; flex-direction:column;">
                        <div style="font-size:1.5rem;">🥈</div>
                        <div style="color:#c0c0c0; font-family:'Cinzel',serif; font-size:0.8rem;"><?= $ranking[1]['xp'] ?> XP</div>
                    </div>
                </div>

                <!-- 1º Lugar -->
                <div class="texto-centro" style="min-width:140px;">
                    <div style="font-size:3rem; color:<?= corDaClasse($ranking[0]['classe']) ?>; filter:drop-shadow(0 0 10px rgba(255,215,0,0.5))">
                        <?= iconeDaClasse($ranking[0]['classe']) ?>
                    </div>
                    <div style="font-family:'Cinzel',serif; color:#ffd700; font-size:1rem; margin-top:0.3rem; text-shadow: 0 0 10px rgba(255,215,0,0.4);">
                        <?= h($ranking[0]['nome_personagem']) ?>
                    </div>
                    <div class="texto-fraco" style="font-size:0.8rem;"><?= h(ucfirst($ranking[0]['classe'])) ?></div>
                    <div style="background:#1a1500; border:2px solid #ffd700; border-radius:8px 8px 0 0; padding:0.8rem 1.2rem; margin-top:0.5rem; height:110px; display:flex; align-items:center; justify-content:center; flex-direction:column; box-shadow: 0 0 15px rgba(255,215,0,0.2)">
                        <div style="font-size:1.8rem;">🥇</div>
                        <div style="color:#ffd700; font-family:'Cinzel',serif; font-size:0.9rem;"><?= $ranking[0]['xp'] ?> XP</div>
                    </div>
                </div>

                <!-- 3º Lugar -->
                <div class="texto-centro" style="min-width:120px;">
                    <div style="font-size:2.5rem; color:<?= corDaClasse($ranking[2]['classe']) ?>">
                        <?= iconeDaClasse($ranking[2]['classe']) ?>
                    </div>
                    <div style="font-family:'Cinzel',serif; color:#cd7f32; font-size:0.9rem; margin-top:0.3rem;">
                        <?= h($ranking[2]['nome_personagem']) ?>
                    </div>
                    <div class="texto-fraco" style="font-size:0.8rem;"><?= h(ucfirst($ranking[2]['classe'])) ?></div>
                    <div style="background:#2a2a2a; border:2px solid #cd7f32; border-radius:8px 8px 0 0; padding:0.8rem 1.2rem; margin-top:0.5rem; height:60px; display:flex; align-items:center; justify-content:center; flex-direction:column;">
                        <div style="font-size:1.5rem;">🥉</div>
                        <div style="color:#cd7f32; font-family:'Cinzel',serif; font-size:0.8rem;"><?= $ranking[2]['xp'] ?> XP</div>
                    </div>
                </div>

            </div>
        </div>
        <?php endif; ?>

        <!-- Lista completa de ranking -->
        <div class="card" style="padding:0; overflow:hidden;">
            <table class="tabela">
                <thead>
                    <tr>
                        <th style="width:50px">#</th>
                        <th>Personagem</th>
                        <th>Classe</th>
                        <th>Nível</th>
                        <th>Título</th>
                        <th>XP Total</th>
                        <th>Progresso</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($ranking as $pos => $av):
                        $nivel_av  = calcularNivel($av['xp']);
                        $titulo_av = obterTitulo($nivel_av);
                        $pct_av    = porcentagemXP($av['xp']);
                        $eh_eu     = ($av['usuario_id'] == $uid);
                    ?>
                    <tr style="<?= $eh_eu ? 'background:rgba(201,168,76,0.05); outline:1px solid rgba(201,168,76,0.2);' : '' ?>">

                        <!-- Posição -->
                        <td style="font-family:'Cinzel',serif; text-align:center;">
                            <?php if ($pos === 0): ?>
                                <span style="font-size:1.2rem;">🥇</span>
                            <?php elseif ($pos === 1): ?>
                                <span style="font-size:1.2rem;">🥈</span>
                            <?php elseif ($pos === 2): ?>
                                <span style="font-size:1.2rem;">🥉</span>
                            <?php else: ?>
                                <span style="color:#8a8070;"><?= $pos + 1 ?>º</span>
                            <?php endif; ?>
                        </td>

                        <!-- Personagem -->
                        <td>
                            <div style="display:flex; align-items:center; gap:0.6rem;">
                                <span style="font-size:1.3rem; color:<?= corDaClasse($av['classe']) ?>">
                                    <?= iconeDaClasse($av['classe']) ?>
                                </span>
                                <div>
                                    <div style="font-family:'Cinzel',serif; font-size:0.95rem; <?= $eh_eu ? 'color:#c9a84c;' : '' ?>">
                                        <?= h($av['nome_personagem']) ?>
                                        <?= $eh_eu ? ' <span style="font-size:0.7rem;color:#8a8070;">(você)</span>' : '' ?>
                                    </div>
                                    <div class="texto-fraco" style="font-size:0.8rem;"><?= h($av['nome_aluno']) ?></div>
                                </div>
                            </div>
                        </td>

                        <!-- Classe -->
                        <td class="capitalizar texto-fraco" style="font-size:0.9rem;">
                            <?= h(ucfirst($av['classe'])) ?>
                        </td>

                        <!-- Nível -->
                        <td style="font-family:'Cinzel',serif; text-align:center; color:#c9a84c;">
                            <?= $nivel_av ?>
                        </td>

                        <!-- Título -->
                        <td>
                            <span class="badge badge-disponivel" style="font-size:0.72rem;">
                                <?= h($titulo_av) ?>
                            </span>
                        </td>

                        <!-- XP Total -->
                        <td style="font-family:'Cinzel',serif; color:#c9a84c; font-size:0.9rem;">
                            ✨ <?= $av['xp'] ?>
                        </td>

                        <!-- Barra de progresso do nível -->
                        <td style="min-width:100px;">
                            <div class="xp-barra-container" style="height:8px;">
                                <div class="xp-barra-preenchida" data-xp="<?= $pct_av ?>"
                                     style="width:<?= $pct_av ?>%; animation:none;">
                                </div>
                            </div>
                            <div style="font-size:0.72rem; color:#8a8070; text-align:right; margin-top:0.2rem; font-family:'Cinzel',serif;">
                                <?= $pct_av ?>%
                            </div>
                        </td>
                    </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>

    <?php endif; ?>

</div><!-- /container -->

<?php require_once 'includes/rodape.php'; ?>
