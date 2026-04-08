<?php
// ============================================================
// ARQUIVO: cadastro.php
// Descrição: Criação de personagem (somente para alunos)
// ============================================================
require_once 'config.php';
exigirLogin(); // Exige que o usuário esteja logado

// Só alunos podem criar personagem
if ($_SESSION['tipo'] !== 'aluno') {
    header('Location: professor.php');
    exit;
}

$pdo  = conectar();
$erro = '';

// Verifica se o aluno já tem personagem
$stmt = $pdo->prepare("SELECT id FROM personagens WHERE usuario_id = ?");
$stmt->execute([$_SESSION['usuario_id']]);
if ($stmt->fetch()) {
    // Já tem personagem, vai para o painel
    header('Location: painel.php');
    exit;
}

// ============================
// PROCESSAMENTO DO FORMULÁRIO
// ============================
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $nome_personagem = trim($_POST['nome_personagem'] ?? '');
    $classe          = $_POST['classe'] ?? '';

    // Classes válidas
    $classes_validas = ['guerreiro', 'mago', 'arqueiro', 'clerigo', 'ladino'];

    if (empty($nome_personagem)) {
        $erro = 'Dê um nome ao seu personagem!';
    } elseif (!in_array($classe, $classes_validas)) {
        $erro = 'Escolha uma classe válida.';
    } else {
        // Cria o personagem no banco de dados
        $stmt = $pdo->prepare(
            "INSERT INTO personagens (usuario_id, nome_personagem, classe, xp) VALUES (?, ?, ?, 0)"
        );
        $stmt->execute([$_SESSION['usuario_id'], $nome_personagem, $classe]);

        // Atualiza a sessão
        $_SESSION['tem_personagem'] = true;

        // Redireciona para o painel com mensagem de boas-vindas
        header('Location: painel.php?novo=1');
        exit;
    }
}

// Dados das classes para exibição
$classes = [
    'guerreiro' => ['icone' => '⚔️',  'nome' => 'Guerreiro', 'desc' => 'Alta resistência e força física. Especialista em combate corpo a corpo.'],
    'mago'      => ['icone' => '🔮',  'nome' => 'Mago',      'desc' => 'Especialista em conhecimento e magia arcana. Domina os segredos do universo.'],
    'arqueiro'  => ['icone' => '🏹',  'nome' => 'Arqueiro',  'desc' => 'Ágil e preciso. Ataca de longa distância com maestria incomparável.'],
    'clerigo'   => ['icone' => '✨',  'nome' => 'Clérigo',   'desc' => 'Especialista em suporte e cura. Mantém seus aliados vivos na batalha.'],
    'ladino'    => ['icone' => '🗡️',  'nome' => 'Ladino',    'desc' => 'Furtividade e estratégia. Usa a inteligência para superar os inimigos.'],
];

$titulo_pagina = 'Criar Personagem';
$pagina_ativa  = 'cadastro';
require_once 'includes/cabecalho.php';
?>

<div class="container-estreito" style="max-width: 620px;">

    <div class="banner-boas-vindas" style="margin-top:2rem;">
        <div class="banner-titulo">⚔️ Forje seu Destino</div>
        <p class="banner-subtitulo">
            Olá, <strong><?= h($_SESSION['nome']) ?></strong>!
            Escolha sua classe e dê nome ao seu personagem. 
            Essa será sua identidade na aventura do conhecimento.
        </p>
    </div>

    <!-- Mensagem de erro -->
    <?php if ($erro): ?>
        <div class="alerta alerta-erro">⚠️ <?= h($erro) ?></div>
    <?php endif; ?>

    <!-- Formulário de criação -->
    <div class="card">
        <form method="POST" action="cadastro.php">

            <!-- Nome do personagem -->
            <div class="form-grupo">
                <label for="nome_personagem">Nome do Personagem</label>
                <input type="text" id="nome_personagem" name="nome_personagem"
                       placeholder="Ex: Thorin, Aelindra, Serafim..."
                       value="<?= h($_POST['nome_personagem'] ?? '') ?>"
                       required maxlength="100"
                       style="font-size:1.1rem;">
                <span style="font-size:0.8rem; color:#8a8070; margin-top:0.3rem; display:block;">
                    Este será o nome que outros aventureiros verão no ranking.
                </span>
            </div>

            <!-- Seletor de classe -->
            <div class="form-grupo">
                <label>Escolha sua Classe</label>
                <div class="classes-grid">
                    <?php foreach ($classes as $chave => $info): ?>
                    <div class="classe-opcao">
                        <input type="radio"
                               id="classe_<?= $chave ?>"
                               name="classe"
                               value="<?= $chave ?>"
                               <?= (($_POST['classe'] ?? '') === $chave) ? 'checked' : '' ?>
                               required>
                        <label class="classe-label" for="classe_<?= $chave ?>">
                            <span class="classe-icone"><?= $info['icone'] ?></span>
                            <span class="classe-nome"><?= $info['nome'] ?></span>
                            <span class="classe-desc"><?= $info['desc'] ?></span>
                        </label>
                    </div>
                    <?php endforeach; ?>
                </div>
            </div>

            <div class="separador-decorativo">✦ ✦ ✦</div>

            <button type="submit" class="btn btn-primario btn-bloco" style="font-size:1rem; padding:0.9rem;">
                ⚔️ Iniciar Aventura!
            </button>

        </form>
    </div><!-- /card -->

</div>

<?php require_once 'includes/rodape.php'; ?>
