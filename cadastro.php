<?php
// ============================================================
// ARQUIVO: cadastro.php (versão 2.0)
// Descrição: Criação de personagem com construtor de avatar
//            em camadas (SVG) — gênero + classe + 5 slots
// ============================================================
require_once 'config.php';
exigirLogin();

if ($_SESSION['tipo'] !== 'aluno') { header('Location: professor.php'); exit; }

$pdo  = conectar();
$uid  = $_SESSION['usuario_id'];

// Se já tem personagem, vai para o painel
$stmt = $pdo->prepare("SELECT id FROM personagens WHERE usuario_id = ? LIMIT 1");
$stmt->execute([$uid]);
if ($stmt->fetch()) { header('Location: painel.php'); exit; }

$erro = '';

// ============================================================
// SALVAR PERSONAGEM
// ============================================================
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $nome    = trim($_POST['nome_personagem'] ?? '');
    $classe  = $_POST['classe']  ?? '';
    $genero  = $_POST['genero']  ?? 'M';
    $av_cabeca = (int)($_POST['av_cabeca'] ?? 0);
    $av_topo   = (int)($_POST['av_topo']   ?? 0);
    $av_base   = (int)($_POST['av_base']   ?? 0);
    $av_md     = (int)($_POST['av_md']     ?? 0);
    $av_me     = (int)($_POST['av_me']     ?? 0);

    $classes_ok = ['guerreiro','mago','arqueiro','clerigo','ladino'];
    $generos_ok = ['M','F'];

    if (empty($nome))                          { $erro = 'Dê um nome ao seu personagem!'; }
    elseif (!in_array($classe, $classes_ok))   { $erro = 'Escolha uma classe válida.'; }
    elseif (!in_array($genero, $generos_ok))   { $erro = 'Gênero inválido.'; }
    else {
        $stmt = $pdo->prepare(
            "INSERT INTO personagens
             (usuario_id, nome_personagem, classe, genero, av_cabeca, av_topo, av_base, av_md, av_me, xp)
             VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, 0)"
        );
        $stmt->execute([$uid, $nome, $classe, $genero, $av_cabeca, $av_topo, $av_base, $av_md, $av_me]);
        $_SESSION['tem_personagem'] = true;
        header('Location: painel.php?novo=1');
        exit;
    }
}

// ============================================================
// DADOS DO CATÁLOGO DE ITENS DE AVATAR
// Cada slot tem opções por (gênero + classe) ou globais
// A estrutura: [ label, cores_svg ]
// ============================================================
// Formato de cada item: ['label' => 'Nome', 'svg_id' => 'id-unico']
// Os SVGs reais são renderizados via JS no lado do cliente.
// Aqui definimos o catálogo em JSON para o JavaScript consumir.

$catalogo = [
    // ── CABEÇA (cabelos, chapéus, acessórios) ─────────────────
    'cabeca' => [
        'global' => [
            ['label' => 'Sem acessório',   'key' => 'none'],
            ['label' => 'Cabelo curto',     'key' => 'hair_short'],
            ['label' => 'Cabelo longo',     'key' => 'hair_long'],
            ['label' => 'Bandana',          'key' => 'bandana'],
            ['label' => 'Chapéu de mago',  'key' => 'mage_hat'],
            ['label' => 'Elmo de ferro',   'key' => 'iron_helm'],
            ['label' => 'Capuz',            'key' => 'hood'],
            ['label' => 'Coroa de flores', 'key' => 'flower_crown'],
            ['label' => 'Tiara',            'key' => 'tiara'],
        ],
    ],
    // ── TOPO (camisetas, armaduras, topos) ───────────────────
    'topo' => [
        'global' => [
            ['label' => 'Camiseta simples', 'key' => 'shirt_plain'],
            ['label' => 'Armadura de ferro','key' => 'armor_iron'],
            ['label' => 'Manto de mago',   'key' => 'mage_robe_top'],
            ['label' => 'Colete de couro', 'key' => 'leather_vest'],
            ['label' => 'Túnica clerical', 'key' => 'cleric_tunic'],
            ['label' => 'Jaleco escolar',  'key' => 'school_jacket'],
            ['label' => 'Blusa com capuz', 'key' => 'hoodie'],
        ],
    ],
    // ── BASE (calças, saias, shorts) ─────────────────────────
    'base' => [
        'global' => [
            ['label' => 'Calça de tecido', 'key' => 'cloth_pants'],
            ['label' => 'Calça de couro',  'key' => 'leather_pants'],
            ['label' => 'Saia longa',       'key' => 'long_skirt'],
            ['label' => 'Shorts',           'key' => 'shorts'],
            ['label' => 'Kilt',             'key' => 'kilt'],
            ['label' => 'Calças de mago',  'key' => 'mage_pants'],
        ],
    ],
    // ── MÃO DIREITA (armas) ───────────────────────────────────
    'md' => [
        'global' => [
            ['label' => 'Mão vazia',       'key' => 'none'],
            ['label' => 'Espada longa',    'key' => 'sword_long'],
            ['label' => 'Espada curta',    'key' => 'sword_short'],
            ['label' => 'Cajado mágico',   'key' => 'staff_magic'],
            ['label' => 'Arco',            'key' => 'bow'],
            ['label' => 'Punhal',          'key' => 'dagger'],
            ['label' => 'Martelo sagrado', 'key' => 'holy_hammer'],
            ['label' => 'Livro arcano',    'key' => 'arcane_book'],
        ],
    ],
    // ── MÃO ESQUERDA (escudos, orbes, tochas) ────────────────
    'me' => [
        'global' => [
            ['label' => 'Mão vazia',       'key' => 'none'],
            ['label' => 'Escudo redondo',  'key' => 'shield_round'],
            ['label' => 'Escudo longo',    'key' => 'shield_long'],
            ['label' => 'Orbe de fogo',    'key' => 'orb_fire'],
            ['label' => 'Tocha mágica',    'key' => 'torch_magic'],
            ['label' => 'Flecha extra',    'key' => 'quiver'],
            ['label' => 'Símbolo sagrado', 'key' => 'holy_symbol'],
            ['label' => 'Adaga',           'key' => 'offhand_dagger'],
        ],
    ],
];
?>
<!DOCTYPE html>
<html lang="pt-BR">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Quest Academy — Criar Personagem</title>
    <link rel="stylesheet" href="assets/css/estilo.css">
    <style>
        /* ── Layout do construtor ── */
        .construtor-wrapper {
            max-width: 1000px;
            margin: 2rem auto;
            padding: 0 1rem;
        }
        .construtor-grid {
            display: grid;
            grid-template-columns: 280px 1fr;
            gap: 1.5rem;
            align-items: start;
        }

        /* ── Painel do avatar (coluna esquerda) ── */
        .avatar-painel {
            background: linear-gradient(160deg, #1a150a 0%, #0d0d0d 100%);
            border: 2px solid #c9a84c;
            border-radius: 12px;
            padding: 1.5rem;
            text-align: center;
            position: sticky;
            top: 1rem;
        }
        .avatar-titulo {
            font-family: 'Cinzel', serif;
            color: #c9a84c;
            font-size: .9rem;
            letter-spacing: 2px;
            text-transform: uppercase;
            margin-bottom: 1rem;
        }

        /* ── Tela do avatar SVG ── */
        .avatar-tela {
            width: 180px;
            height: 260px;
            margin: 0 auto 1rem;
            position: relative;
            border: 1px solid #2e2a1e;
            border-radius: 8px;
            background: #080808;
            overflow: visible;
        }
        .avatar-tela svg {
            width: 100%;
            height: 100%;
        }

        /* ── Seletor de gênero ── */
        .genero-selector {
            display: flex;
            gap: .5rem;
            justify-content: center;
            margin-bottom: 1rem;
        }
        .genero-btn {
            flex: 1;
            padding: .45rem;
            background: #111;
            border: 1.5px solid #2e2a1e;
            border-radius: 6px;
            color: #8a8070;
            font-family: 'Cinzel', serif;
            font-size: .75rem;
            cursor: pointer;
            transition: .2s;
            letter-spacing: 1px;
        }
        .genero-btn.ativo {
            border-color: #c9a84c;
            color: #c9a84c;
            background: rgba(201,168,76,.1);
        }

        /* ── Nome do personagem ── */
        .nome-preview {
            font-family: 'Cinzel', serif;
            color: #e8e0d0;
            font-size: 1rem;
            margin-bottom: .3rem;
            min-height: 1.4em;
        }
        .classe-preview {
            font-family: 'Crimson Text', serif;
            font-style: italic;
            color: #8a8070;
            font-size: .9rem;
        }

        /* ── Painel de configuração (coluna direita) ── */
        .config-painel {
            display: flex;
            flex-direction: column;
            gap: 1rem;
        }

        /* ── Seção do formulário ── */
        .secao {
            background: #1a1a1a;
            border: 1px solid #2e2a1e;
            border-radius: 10px;
            padding: 1.2rem;
        }
        .secao-titulo {
            font-family: 'Cinzel', serif;
            color: #c9a84c;
            font-size: .85rem;
            letter-spacing: 1.5px;
            text-transform: uppercase;
            margin-bottom: .9rem;
            display: flex;
            align-items: center;
            gap: .5rem;
        }
        .secao-titulo::after {
            content: '';
            flex: 1;
            height: 1px;
            background: #2e2a1e;
        }

        /* ── Grade de classes ── */
        .classes-grid {
            display: grid;
            grid-template-columns: repeat(5, 1fr);
            gap: .6rem;
        }
        .classe-opcao input[type="radio"] { display: none; }
        .classe-label {
            display: flex;
            flex-direction: column;
            align-items: center;
            gap: .3rem;
            padding: .7rem .4rem;
            background: #111;
            border: 1.5px solid #2e2a1e;
            border-radius: 8px;
            cursor: pointer;
            transition: .2s;
        }
        .classe-label:hover { border-color: rgba(201,168,76,.4); }
        .classe-opcao input:checked + .classe-label {
            border-color: #c9a84c;
            background: rgba(201,168,76,.1);
        }
        .cls-icone { font-size: 1.5rem; }
        .cls-nome  { font-family: 'Cinzel', serif; font-size: .65rem; color: #c9a84c; letter-spacing: .5px; }

        /* ── Seletor de peças (slot do avatar) ── */
        .slot-selector {
            display: flex;
            align-items: center;
            gap: .6rem;
        }
        .slot-seta {
            width: 32px; height: 32px;
            background: #111;
            border: 1px solid #2e2a1e;
            border-radius: 6px;
            color: #c9a84c;
            font-size: 1rem;
            cursor: pointer;
            display: flex; align-items: center; justify-content: center;
            flex-shrink: 0;
            transition: .2s;
        }
        .slot-seta:hover { border-color: #c9a84c; background: rgba(201,168,76,.1); }
        .slot-info {
            flex: 1;
            text-align: center;
        }
        .slot-label-item {
            font-family: 'Cinzel', serif;
            font-size: .8rem;
            color: #e8e0d0;
            display: block;
            margin-bottom: .15rem;
        }
        .slot-contador {
            font-size: .72rem;
            color: #8a8070;
        }
        .slot-preview-mini {
            width: 44px; height: 44px;
            background: #0d0d0d;
            border: 1px solid #2e2a1e;
            border-radius: 6px;
            display: flex; align-items: center; justify-content: center;
            flex-shrink: 0;
            font-size: 1.3rem;
        }

        /* ── Slots grid ── */
        .slots-grid {
            display: flex;
            flex-direction: column;
            gap: .7rem;
        }
        .slot-row {
            display: grid;
            grid-template-columns: 110px 1fr;
            gap: .8rem;
            align-items: center;
        }
        .slot-nome {
            font-family: 'Cinzel', serif;
            font-size: .72rem;
            color: #8a8070;
            letter-spacing: .5px;
            text-transform: uppercase;
            text-align: right;
        }

        /* ── Botão salvar ── */
        .btn-salvar {
            padding: .9rem;
            font-size: 1rem;
            letter-spacing: 1.5px;
        }

        /* Responsive */
        @media (max-width: 720px) {
            .construtor-grid { grid-template-columns: 1fr; }
            .avatar-painel { position: static; }
            .classes-grid { grid-template-columns: repeat(3, 1fr); }
        }
    </style>
</head>
<body>

<?php
$titulo_pagina = 'Criar Personagem';
$pagina_ativa  = 'cadastro';
require_once 'includes/cabecalho.php';
?>

<div class="construtor-wrapper">

    <h1 class="page-title" style="margin-bottom:.3rem;">⚔️ Forje seu Personagem</h1>
    <p class="page-subtitle">
        Olá, <strong><?= h($_SESSION['nome']) ?></strong>! Escolha sua classe, personalize seu avatar e comece a aventura.
    </p>

    <?php if ($erro): ?>
        <div class="alerta alerta-erro">⚠️ <?= h($erro) ?></div>
    <?php endif; ?>

    <form method="POST" action="cadastro.php" id="form-personagem">

        <!-- Campos ocultos: índices das peças selecionadas -->
        <input type="hidden" name="genero"    id="campo-genero"    value="M">
        <input type="hidden" name="av_cabeca" id="campo-av_cabeca" value="0">
        <input type="hidden" name="av_topo"   id="campo-av_topo"   value="0">
        <input type="hidden" name="av_base"   id="campo-av_base"   value="0">
        <input type="hidden" name="av_md"     id="campo-av_md"     value="0">
        <input type="hidden" name="av_me"     id="campo-av_me"     value="0">

        <div class="construtor-grid">

            <!-- ══════ COLUNA ESQUERDA: PREVIEW DO AVATAR ══════ -->
            <div class="avatar-painel">
                <div class="avatar-titulo">Seu Personagem</div>

                <!-- Seletor de Gênero -->
                <div class="genero-selector">
                    <button type="button" class="genero-btn ativo" id="btn-genero-M"
                            onclick="selecionarGenero('M')">♂ Masculino</button>
                    <button type="button" class="genero-btn" id="btn-genero-F"
                            onclick="selecionarGenero('F')">♀ Feminino</button>
                </div>

                <!-- Tela SVG do Avatar -->
                <div class="avatar-tela" id="avatar-tela">
                    <svg id="avatar-svg" viewBox="0 0 180 260"
                         xmlns="http://www.w3.org/2000/svg">
                        <!-- As camadas são inseridas via JavaScript -->
                        <!-- Ordem de renderização (de baixo para cima):
                             1. Corpo base (silhueta)
                             2. Perna base
                             3. Topo da roupa
                             4. Peça base (calça/saia)
                             5. Mão esquerda
                             6. Mão direita
                             7. Cabeça (rosto)
                             8. Acessório de cabeça
                        -->
                        <g id="camada-corpo"></g>
                        <g id="camada-base-roupa"></g>
                        <g id="camada-topo-roupa"></g>
                        <g id="camada-me"></g>
                        <g id="camada-md"></g>
                        <g id="camada-cabeca"></g>
                        <g id="camada-acessorio"></g>
                    </svg>
                </div>

                <!-- Nome e classe preview -->
                <div class="nome-preview" id="nome-preview">—</div>
                <div class="classe-preview" id="classe-preview">Escolha uma classe</div>
            </div>

            <!-- ══════ COLUNA DIREITA: CONFIGURAÇÃO ══════ -->
            <div class="config-painel">

                <!-- 1. Nome do Personagem -->
                <div class="secao">
                    <div class="secao-titulo">📛 Nome do Personagem</div>
                    <div class="form-grupo" style="margin-bottom:0">
                        <input type="text" id="input-nome" name="nome_personagem"
                               placeholder="Ex: Thorin, Serafim, Aelindra..."
                               required maxlength="100"
                               oninput="document.getElementById('nome-preview').textContent = this.value || '—'"
                               style="font-size:1.1rem;">
                        <span style="font-size:.78rem; color:#8a8070; margin-top:.3rem; display:block;">
                            Este nome aparecerá no ranking para todos os jogadores.
                        </span>
                    </div>
                </div>

                <!-- 2. Escolha da Classe -->
                <div class="secao">
                    <div class="secao-titulo">🏆 Classe</div>
                    <div class="classes-grid">
                        <?php
                        $classes = [
                            'guerreiro' => ['⚔️','Guerreiro','Alta resistência e força física'],
                            'mago'      => ['🔮','Mago',     'Mestre do conhecimento arcano'],
                            'arqueiro'  => ['🏹','Arqueiro', 'Ágil e preciso a distância'],
                            'clerigo'   => ['✨','Clérigo',  'Suporte e cura dos aliados'],
                            'ladino'    => ['🗡️','Ladino',   'Furtividade e estratégia'],
                        ];
                        foreach ($classes as $chave => $info): ?>
                        <div class="classe-opcao">
                            <input type="radio" id="cls-<?= $chave ?>" name="classe"
                                   value="<?= $chave ?>" required
                                   onchange="selecionarClasse('<?= $chave ?>','<?= $info[0] ?>','<?= $info[1] ?>')">
                            <label class="classe-label" for="cls-<?= $chave ?>"
                                   title="<?= $info[2] ?>">
                                <span class="cls-icone"><?= $info[0] ?></span>
                                <span class="cls-nome"><?= $info[1] ?></span>
                            </label>
                        </div>
                        <?php endforeach; ?>
                    </div>
                    <p id="descricao-classe" style="margin-top:.7rem; font-style:italic; color:#8a8070; font-size:.88rem; line-height:1.5; min-height:1.4em;"></p>
                </div>

                <!-- 3. Customização do Avatar -->
                <div class="secao">
                    <div class="secao-titulo">🎨 Aparência</div>
                    <div class="slots-grid">

                        <!-- Slot: Cabeça -->
                        <div class="slot-row">
                            <div class="slot-nome">🎩 Cabeça</div>
                            <div class="slot-selector">
                                <button type="button" class="slot-seta"
                                        onclick="mudarSlot('av_cabeca',-1)">‹</button>
                                <div class="slot-preview-mini" id="preview-av_cabeca">—</div>
                                <div class="slot-info">
                                    <span class="slot-label-item" id="label-av_cabeca">Sem acessório</span>
                                    <span class="slot-contador" id="counter-av_cabeca">1 / 9</span>
                                </div>
                                <button type="button" class="slot-seta"
                                        onclick="mudarSlot('av_cabeca',+1)">›</button>
                            </div>
                        </div>

                        <!-- Slot: Topo -->
                        <div class="slot-row">
                            <div class="slot-nome">👕 Topo</div>
                            <div class="slot-selector">
                                <button type="button" class="slot-seta"
                                        onclick="mudarSlot('av_topo',-1)">‹</button>
                                <div class="slot-preview-mini" id="preview-av_topo">—</div>
                                <div class="slot-info">
                                    <span class="slot-label-item" id="label-av_topo">Camiseta simples</span>
                                    <span class="slot-contador" id="counter-av_topo">1 / 7</span>
                                </div>
                                <button type="button" class="slot-seta"
                                        onclick="mudarSlot('av_topo',+1)">›</button>
                            </div>
                        </div>

                        <!-- Slot: Base -->
                        <div class="slot-row">
                            <div class="slot-nome">👖 Inferior</div>
                            <div class="slot-selector">
                                <button type="button" class="slot-seta"
                                        onclick="mudarSlot('av_base',-1)">‹</button>
                                <div class="slot-preview-mini" id="preview-av_base">—</div>
                                <div class="slot-info">
                                    <span class="slot-label-item" id="label-av_base">Calça de tecido</span>
                                    <span class="slot-contador" id="counter-av_base">1 / 6</span>
                                </div>
                                <button type="button" class="slot-seta"
                                        onclick="mudarSlot('av_base',+1)">›</button>
                            </div>
                        </div>

                        <!-- Slot: Mão Direita -->
                        <div class="slot-row">
                            <div class="slot-nome">⚔️ Mão Dir.</div>
                            <div class="slot-selector">
                                <button type="button" class="slot-seta"
                                        onclick="mudarSlot('av_md',-1)">‹</button>
                                <div class="slot-preview-mini" id="preview-av_md">—</div>
                                <div class="slot-info">
                                    <span class="slot-label-item" id="label-av_md">Mão vazia</span>
                                    <span class="slot-contador" id="counter-av_md">1 / 8</span>
                                </div>
                                <button type="button" class="slot-seta"
                                        onclick="mudarSlot('av_md',+1)">›</button>
                            </div>
                        </div>

                        <!-- Slot: Mão Esquerda -->
                        <div class="slot-row">
                            <div class="slot-nome">🛡️ Mão Esq.</div>
                            <div class="slot-selector">
                                <button type="button" class="slot-seta"
                                        onclick="mudarSlot('av_me',-1)">‹</button>
                                <div class="slot-preview-mini" id="preview-av_me">—</div>
                                <div class="slot-info">
                                    <span class="slot-label-item" id="label-av_me">Mão vazia</span>
                                    <span class="slot-contador" id="counter-av_me">1 / 8</span>
                                </div>
                                <button type="button" class="slot-seta"
                                        onclick="mudarSlot('av_me',+1)">›</button>
                            </div>
                        </div>

                    </div><!-- /slots-grid -->
                </div>

                <!-- Botão Salvar -->
                <div>
                    <button type="submit" class="btn btn-primario btn-bloco btn-salvar">
                        ⚔️ Iniciar Minha Aventura!
                    </button>
                    <p class="texto-fraco mt-1" style="font-size:.78rem; text-align:center;">
                        Você poderá alterar o visual do seu personagem mais tarde no painel.
                    </p>
                </div>

            </div><!-- /config-painel -->
        </div><!-- /construtor-grid -->
    </form>
</div>

<!-- ============================================================
     CATÁLOGO DE ITENS (PHP → JSON → JavaScript)
     ============================================================ -->
<script>
// Catálogo vindo do PHP (índice global de todos os itens por slot)
const CATALOGO = <?= json_encode($catalogo) ?>;

// ── Estado atual do avatar ──────────────────────────────────
const estado = {
    genero:    'M',
    classe:    'guerreiro',
    av_cabeca: 0,
    av_topo:   0,
    av_base:   0,
    av_md:     0,
    av_me:     0,
};

// Mapeamento slot → campo oculto
const SLOTS = ['av_cabeca','av_topo','av_base','av_md','av_me'];

// ── Ícones de preview para cada peça ───────────────────────
const ICONES_PREVIEW = {
    // Cabeça
    none:         '—',   hair_short:  '💇', hair_long:    '👱',
    bandana:      '🎀',  mage_hat:    '🎩', iron_helm:    '⛑️',
    hood:         '🧣',  flower_crown:'💐', tiara:        '👑',
    // Topo
    shirt_plain:  '👕',  armor_iron:  '🛡️', mage_robe_top:'🥼',
    leather_vest: '🧥',  cleric_tunic:'👗', school_jacket:'🎓',
    hoodie:       '🧢',
    // Base
    cloth_pants:  '👖',  leather_pants:'🩳', long_skirt:  '👘',
    shorts:       '🩲',  kilt:        '🏴', mage_pants:  '👘',
    // Mão direita
    sword_long:   '⚔️',  sword_short: '🗡️', staff_magic:  '🪄',
    bow:          '🏹',  dagger:      '🔪', holy_hammer:  '🔨',
    arcane_book:  '📖',
    // Mão esquerda
    shield_round: '🛡️',  shield_long: '🔰', orb_fire:    '🔮',
    torch_magic:  '🕯️',  quiver:      '🪶', holy_symbol:  '✝️',
    offhand_dagger:'🗡️',
};

// Descrições das classes
const DESCRICOES_CLASSE = {
    guerreiro: 'Alta resistência e força física. Especialista em combate corpo a corpo.',
    mago:      'Mestre do conhecimento arcano. Domina os segredos do universo.',
    arqueiro:  'Ágil e preciso. Ataca de longa distância com maestria incomparável.',
    clerigo:   'Especialista em suporte e cura. Mantém seus aliados vivos na batalha.',
    ladino:    'Furtividade e estratégia. Usa a inteligência para superar os inimigos.',
};

// ── Funções de Controle ────────────────────────────────────

function selecionarGenero(g) {
    estado.genero = g;
    document.getElementById('campo-genero').value = g;
    document.getElementById('btn-genero-M').classList.toggle('ativo', g === 'M');
    document.getElementById('btn-genero-F').classList.toggle('ativo', g === 'F');
    renderizarAvatar();
}

function selecionarClasse(chave, icone, nome) {
    estado.classe = chave;
    document.getElementById('classe-preview').textContent = icone + ' ' + nome;
    document.getElementById('descricao-classe').textContent = DESCRICOES_CLASSE[chave] || '';
    renderizarAvatar();
}

function mudarSlot(slot, delta) {
    const itens = CATALOGO[slot.replace('av_','')].global;
    const total = itens.length;
    estado[slot] = ((estado[slot] + delta) + total) % total;
    document.getElementById('campo-' + slot).value = estado[slot];
    atualizarUISlot(slot);
    renderizarAvatar();
}

function atualizarUISlot(slot) {
    const slotKey  = slot.replace('av_','');
    const itens    = CATALOGO[slotKey].global;
    const idx      = estado[slot];
    const item     = itens[idx];
    const icone    = ICONES_PREVIEW[item.key] || '?';

    document.getElementById('label-'   + slot).textContent   = item.label;
    document.getElementById('counter-' + slot).textContent   = (idx + 1) + ' / ' + itens.length;
    document.getElementById('preview-' + slot).textContent   = icone;
}

// ── Renderização do Avatar SVG ──────────────────────────────
// Cada camada é um SVG path desenhado dinamicamente.
// Gênero muda a silhueta; itens adicionam peças coloridas.

function renderizarAvatar() {
    const g      = estado.genero;
    const cls    = estado.classe;
    const cores  = COR_CLASSE[cls] || COR_CLASSE.guerreiro;

    // Camada 1: Corpo base (silhueta + pele)
    const corpoCamada = document.getElementById('camada-corpo');
    corpoCamada.innerHTML = SVG_CORPO[g];

    // Camada 2: Base da roupa (calça/saia)
    const slotBase = CATALOGO['base'].global[estado.av_base].key;
    document.getElementById('camada-base-roupa').innerHTML =
        SVG_BASE[slotBase] ? SVG_BASE[slotBase](cores, g) : '';

    // Camada 3: Topo da roupa
    const slotTopo = CATALOGO['topo'].global[estado.av_topo].key;
    document.getElementById('camada-topo-roupa').innerHTML =
        SVG_TOPO[slotTopo] ? SVG_TOPO[slotTopo](cores, g) : '';

    // Camada 4: Mão esquerda (atrás do corpo)
    const slotMe = CATALOGO['me'].global[estado.av_me].key;
    document.getElementById('camada-me').innerHTML =
        SVG_ME[slotMe] ? SVG_ME[slotMe](cores) : '';

    // Camada 5: Mão direita
    const slotMd = CATALOGO['md'].global[estado.av_md].key;
    document.getElementById('camada-md').innerHTML =
        SVG_MD[slotMd] ? SVG_MD[slotMd](cores) : '';

    // Camada 6: Cabeça (rosto)
    document.getElementById('camada-cabeca').innerHTML = SVG_CABECA[g];

    // Camada 7: Acessório de cabeça
    const slotCab = CATALOGO['cabeca'].global[estado.av_cabeca].key;
    document.getElementById('camada-acessorio').innerHTML =
        SVG_ACESSORIO[slotCab] ? SVG_ACESSORIO[slotCab](cores, g) : '';
}

// ── Paletas de cor por classe ──────────────────────────────
const COR_CLASSE = {
    guerreiro: { primaria:'#c0392b', secundaria:'#922b21', metal:'#bdc3c7', brilho:'#ecf0f1' },
    mago:      { primaria:'#8e44ad', secundaria:'#6c3483', metal:'#d7bde2', brilho:'#f9ebea'  },
    arqueiro:  { primaria:'#27ae60', secundaria:'#1e8449', metal:'#abebc6', brilho:'#d5f5e3'  },
    clerigo:   { primaria:'#d4ac0d', secundaria:'#9a7d0a', metal:'#fdebd0', brilho:'#fdfefe'  },
    ladino:    { primaria:'#1a252f', secundaria:'#17202a', metal:'#85929e', brilho:'#d6eaf8'  },
};

// ── SVG: Corpo base por gênero ─────────────────────────────
const SVG_CORPO = {
    M: `
        <!-- Masculino: ombros largos, quadril estreito -->
        <!-- Pernas -->
        <rect x="72" y="175" width="16" height="65" rx="4" fill="#f0c8a0"/>
        <rect x="92" y="175" width="16" height="65" rx="4" fill="#e8bc94"/>
        <!-- Botas -->
        <rect x="70" y="228" width="20" height="14" rx="4" fill="#5d4037"/>
        <rect x="90" y="228" width="20" height="14" rx="4" fill="#4e342e"/>
        <!-- Tronco -->
        <rect x="65" y="120" width="50" height="60" rx="6" fill="#f0c8a0"/>
        <!-- Braços -->
        <rect x="45" y="122" width="20" height="50" rx="6" fill="#f0c8a0"/>
        <rect x="115" y="122" width="20" height="50" rx="6" fill="#e8bc94"/>
        <!-- Mãos -->
        <ellipse cx="55" cy="174" rx="9" ry="8" fill="#f0c8a0"/>
        <ellipse cx="125" cy="174" rx="9" ry="8" fill="#f0c8a0"/>
    `,
    F: `
        <!-- Feminino: ombros mais finos, quadril mais largo -->
        <!-- Pernas -->
        <rect x="74" y="175" width="14" height="65" rx="4" fill="#f0c8a0"/>
        <rect x="92" y="175" width="14" height="65" rx="4" fill="#e8bc94"/>
        <!-- Botas -->
        <rect x="72" y="228" width="18" height="14" rx="4" fill="#7b1fa2"/>
        <rect x="90" y="228" width="18" height="14" rx="4" fill="#6a1b9a"/>
        <!-- Tronco (levemente mais estreito no topo) -->
        <path d="M68,120 Q90,118 112,120 L115,178 Q90,180 65,178 Z" fill="#f0c8a0"/>
        <!-- Braços mais finos -->
        <rect x="48" y="122" width="18" height="48" rx="6" fill="#f0c8a0"/>
        <rect x="114" y="122" width="18" height="48" rx="6" fill="#e8bc94"/>
        <!-- Mãos -->
        <ellipse cx="57" cy="172" rx="8" ry="7" fill="#f0c8a0"/>
        <ellipse cx="123" cy="172" rx="8" ry="7" fill="#f0c8a0"/>
    `,
};

// ── SVG: Cabeça por gênero ─────────────────────────────────
const SVG_CABECA = {
    M: `
        <!-- Pescoço -->
        <rect x="83" y="95" width="14" height="28" rx="3" fill="#f0c8a0"/>
        <!-- Cabeça (rosto masculino, mais quadrado) -->
        <rect x="60" y="35" width="60" height="65" rx="20" fill="#f5d5a8"/>
        <!-- Olhos -->
        <ellipse cx="78" cy="70" rx="6" ry="7" fill="white"/>
        <ellipse cx="102" cy="70" rx="6" ry="7" fill="white"/>
        <ellipse cx="79" cy="71" rx="4" ry="5" fill="#3d2b1f"/>
        <ellipse cx="103" cy="71" rx="4" ry="5" fill="#3d2b1f"/>
        <ellipse cx="80" cy="70" rx="2" ry="2.5" fill="black"/>
        <ellipse cx="104" cy="70" rx="2" ry="2.5" fill="black"/>
        <!-- Brilho do olho -->
        <ellipse cx="81" cy="68" rx="1" ry="1.2" fill="white" opacity=".8"/>
        <ellipse cx="105" cy="68" rx="1" ry="1.2" fill="white" opacity=".8"/>
        <!-- Sobrancelhas -->
        <path d="M72,62 Q78,58 84,62" stroke="#5d3a1a" stroke-width="2" fill="none" stroke-linecap="round"/>
        <path d="M96,62 Q102,58 108,62" stroke="#5d3a1a" stroke-width="2" fill="none" stroke-linecap="round"/>
        <!-- Nariz -->
        <path d="M90,77 Q87,83 84,84 Q90,86 96,84 Q93,83 90,77" fill="#e8b88a"/>
        <!-- Boca -->
        <path d="M81,93 Q90,98 99,93" stroke="#c0785a" stroke-width="2" fill="none" stroke-linecap="round"/>
        <!-- Orelhas -->
        <ellipse cx="60" cy="75" rx="7" ry="9" fill="#f0c8a0"/>
        <ellipse cx="120" cy="75" rx="7" ry="9" fill="#f0c8a0"/>
    `,
    F: `
        <!-- Pescoço mais fino -->
        <rect x="85" y="97" width="10" height="26" rx="3" fill="#f0c8a0"/>
        <!-- Cabeça (rosto feminino, mais oval) -->
        <ellipse cx="90" cy="68" rx="30" ry="34" fill="#f5d5a8"/>
        <!-- Olhos maiores -->
        <ellipse cx="78" cy="68" rx="7" ry="8" fill="white"/>
        <ellipse cx="102" cy="68" rx="7" ry="8" fill="white"/>
        <ellipse cx="79" cy="69" rx="5" ry="6" fill="#5d3a8e"/>
        <ellipse cx="103" cy="69" rx="5" ry="6" fill="#5d3a8e"/>
        <ellipse cx="80" cy="68" rx="2.5" ry="3" fill="black"/>
        <ellipse cx="104" cy="68" rx="2.5" ry="3" fill="black"/>
        <!-- Brilho olho -->
        <ellipse cx="81" cy="66" rx="1.2" ry="1.5" fill="white" opacity=".9"/>
        <ellipse cx="105" cy="66" rx="1.2" ry="1.5" fill="white" opacity=".9"/>
        <!-- Cílios -->
        <path d="M71,62 L73,58 M75,60 L76,56 M80,59 L80,55 M85,60 L86,56" stroke="#2c1810" stroke-width="1.2" stroke-linecap="round"/>
        <path d="M95,59 L95,55 M100,60 L101,56 M105,60 L107,56 M109,62 L111,58" stroke="#2c1810" stroke-width="1.2" stroke-linecap="round"/>
        <!-- Sobrancelhas arqueadas -->
        <path d="M71,60 Q78,55 85,60" stroke="#5d3a1a" stroke-width="1.8" fill="none" stroke-linecap="round"/>
        <path d="M95,60 Q102,55 109,60" stroke="#5d3a1a" stroke-width="1.8" fill="none" stroke-linecap="round"/>
        <!-- Nariz delicado -->
        <path d="M90,76 Q88,81 86,82 Q90,84 94,82 Q92,81 90,76" fill="#e8b88a" opacity=".7"/>
        <!-- Bochechas rosadas -->
        <ellipse cx="74" cy="80" rx="8" ry="5" fill="#f4a0a0" opacity=".35"/>
        <ellipse cx="106" cy="80" rx="8" ry="5" fill="#f4a0a0" opacity=".35"/>
        <!-- Boca menor -->
        <path d="M83,90 Q90,95 97,90" stroke="#d4607a" stroke-width="2" fill="none" stroke-linecap="round"/>
        <!-- Orelhas -->
        <ellipse cx="60" cy="72" rx="6" ry="8" fill="#f0c8a0"/>
        <ellipse cx="120" cy="72" rx="6" ry="8" fill="#f0c8a0"/>
    `,
};

// ── SVG: Acessórios de Cabeça ──────────────────────────────
const SVG_ACESSORIO = {
    none:         ()    => '',
    hair_short:   (c,g) => g === 'M'
        ? `<path d="M62,60 Q65,30 90,28 Q115,30 118,60 Q108,45 90,43 Q72,45 62,60 Z" fill="#5d3a1a"/>`
        : `<path d="M62,62 Q64,28 90,26 Q116,28 118,62 Q108,44 90,42 Q72,44 62,62 Z" fill="#8b4513"/>`,

    hair_long:    (c,g) => `
        <path d="M62,62 Q63,28 90,26 Q117,28 118,62 Q110,44 90,42 Q70,44 62,62 Z" fill="#3d1c02"/>
        <path d="M62,62 Q55,110 58,155" stroke="#3d1c02" stroke-width="14" fill="none" stroke-linecap="round"/>
        <path d="M118,62 Q125,110 122,155" stroke="#3d1c02" stroke-width="14" fill="none" stroke-linecap="round"/>
    `,

    bandana:      (c,g) => `
        <rect x="60" y="48" width="60" height="20" rx="4" fill="${c.primaria}"/>
        <path d="M62,52 Q90,46 118,52" stroke="${c.secundaria}" stroke-width="2" fill="none"/>
        <path d="M118,58 L130,52 L128,68 Z" fill="${c.primaria}"/>
    `,

    mage_hat:     (c,g) => `
        <ellipse cx="90" cy="48" rx="30" ry="8" fill="${c.secundaria}"/>
        <polygon points="90,2 68,50 112,50" fill="${c.primaria}"/>
        <ellipse cx="90" cy="48" rx="30" ry="8" fill="${c.secundaria}"/>
        <circle cx="90" cy="24" r="4" fill="#f1c40f"/>
    `,

    iron_helm:    (c,g) => `
        <rect x="63" y="36" width="54" height="45" rx="14" fill="${c.metal}"/>
        <rect x="72" y="60" width="36" height="8" rx="2" fill="${c.secundaria}"/>
        <rect x="80" y="58" width="20" height="12" rx="2" fill="#0d0d0d" opacity=".6"/>
    `,

    hood:         (c,g) => `
        <path d="M60,62 Q62,28 90,24 Q118,28 120,62 Q108,44 90,42 Q72,44 60,62 Z" fill="${c.primaria}"/>
        <ellipse cx="90" cy="62" rx="30" ry="10" fill="${c.secundaria}"/>
    `,

    flower_crown: (c,g) => `
        <path d="M62,52 Q90,38 118,52" stroke="#228b22" stroke-width="4" fill="none"/>
        <circle cx="74" cy="46" r="6" fill="#e91e63"/>
        <circle cx="90" cy="40" r="7" fill="#f44336"/>
        <circle cx="106" cy="46" r="6" fill="#ff9800"/>
    `,

    tiara:        (c,g) => `
        <path d="M65,54 Q90,42 115,54" stroke="${c.metal}" stroke-width="4" fill="none"/>
        <polygon points="90,34 86,52 94,52" fill="${c.brilho}"/>
        <circle cx="90" cy="33" r="4" fill="#a3d8f4"/>
        <circle cx="74" cy="51" r="3" fill="${c.brilho}"/>
        <circle cx="106" cy="51" r="3" fill="${c.brilho}"/>
    `,
};

// ── SVG: Tops (parte superior da roupa) ───────────────────
const SVG_TOPO = {
    shirt_plain:  (c,g) => `
        <rect x="65" y="120" width="50" height="55" rx="5" fill="#ecf0f1"/>
        <rect x="45" y="122" width="20" height="45" rx="5" fill="#dce1e3"/>
        <rect x="115" y="122" width="20" height="45" rx="5" fill="#dce1e3"/>
    `,
    armor_iron:   (c,g) => `
        <rect x="65" y="120" width="50" height="58" rx="4" fill="${c.metal}"/>
        <rect x="45" y="122" width="20" height="48" rx="4" fill="${c.metal}"/>
        <rect x="115" y="122" width="20" height="48" rx="4" fill="${c.metal}"/>
        <rect x="75" y="128" width="30" height="40" rx="3" fill="${c.secundaria}" opacity=".5"/>
        <path d="M80,130 L80,168 M90,128 L90,168 M100,130 L100,168" stroke="${c.brilho}" stroke-width="1" opacity=".4"/>
    `,
    mage_robe_top:(c,g) => `
        <path d="M65,120 Q90,116 115,120 L118,178 Q90,182 62,178 Z" fill="${c.primaria}"/>
        <rect x="45" y="122" width="20" height="52" rx="5" fill="${c.primaria}"/>
        <rect x="115" y="122" width="20" height="52" rx="5" fill="${c.primaria}"/>
        <path d="M82,120 L90,175 L98,120" fill="${c.secundaria}" opacity=".5"/>
        <path d="M45,142 L64,142" stroke="${c.metal}" stroke-width="2"/>
        <path d="M116,142 L135,142" stroke="${c.metal}" stroke-width="2"/>
    `,
    leather_vest: (c,g) => `
        <rect x="65" y="120" width="50" height="56" rx="4" fill="#795548"/>
        <rect x="45" y="122" width="18" height="46" rx="4" fill="#6d4c41"/>
        <rect x="117" y="122" width="18" height="46" rx="4" fill="#6d4c41"/>
        <path d="M80,122 L80,176 M90,120 L90,176 M100,122 L100,176" stroke="#5d4037" stroke-width="1.5" opacity=".6"/>
    `,
    cleric_tunic: (c,g) => `
        <rect x="65" y="120" width="50" height="58" rx="5" fill="#fdfefe"/>
        <rect x="45" y="122" width="20" height="48" rx="5" fill="#eaecee"/>
        <rect x="115" y="122" width="20" height="48" rx="5" fill="#eaecee"/>
        <path d="M90,122 L90,176" stroke="${c.primaria}" stroke-width="3" opacity=".7"/>
        <path d="M78,140 L102,140" stroke="${c.primaria}" stroke-width="3" opacity=".7"/>
    `,
    school_jacket:(c,g) => `
        <rect x="65" y="120" width="50" height="56" rx="4" fill="#1565c0"/>
        <rect x="45" y="122" width="20" height="46" rx="4" fill="#1565c0"/>
        <rect x="115" y="122" width="20" height="46" rx="4" fill="#1565c0"/>
        <path d="M65,120 Q90,115 115,120 L115,145 Q90,148 65,145 Z" fill="#0d47a1"/>
        <circle cx="90" cy="160" r="4" fill="#f1c40f"/>
        <circle cx="90" cy="148" r="4" fill="#f1c40f"/>
    `,
    hoodie:       (c,g) => `
        <rect x="63" y="120" width="54" height="58" rx="6" fill="#546e7a"/>
        <rect x="43" y="122" width="22" height="50" rx="6" fill="#546e7a"/>
        <rect x="115" y="122" width="22" height="50" rx="6" fill="#546e7a"/>
        <path d="M75,120 Q90,108 105,120 Q102,132 90,135 Q78,132 75,120" fill="#455a64"/>
    `,
};

// ── SVG: Base (calças, saias) ──────────────────────────────
const SVG_BASE = {
    cloth_pants:  (c,g) => `
        <rect x="68" y="172" width="20" height="62" rx="5" fill="#546e7a"/>
        <rect x="92" y="172" width="20" height="62" rx="5" fill="#455a64"/>
    `,
    leather_pants:(c,g) => `
        <rect x="68" y="172" width="20" height="62" rx="5" fill="#4e342e"/>
        <rect x="92" y="172" width="20" height="62" rx="5" fill="#3e2723"/>
        <path d="M70,185 L86,185 M94,185 L110,185" stroke="#6d4c41" stroke-width="1.5"/>
    `,
    long_skirt:   (c,g) => `
        <path d="M65,174 Q90,170 115,174 L120,238 Q90,242 60,238 Z" fill="${c.primaria}"/>
        <path d="M67,200 Q90,196 113,200" stroke="${c.secundaria}" stroke-width="2"/>
        <path d="M64,225 Q90,220 116,225" stroke="${c.secundaria}" stroke-width="2"/>
    `,
    shorts:       (c,g) => `
        <rect x="68" y="172" width="20" height="38" rx="5" fill="#1565c0"/>
        <rect x="92" y="172" width="20" height="38" rx="5" fill="#0d47a1"/>
    `,
    kilt:         (c,g) => `
        <rect x="62" y="172" width="56" height="48" rx="4" fill="${c.primaria}"/>
        <path d="M62,185 L118,185 M62,195 L118,195 M62,205 L118,205 M62,215 L118,215" stroke="${c.secundaria}" stroke-width="2"/>
        <path d="M85,172 L85,220 M95,172 L95,220" stroke="${c.secundaria}" stroke-width="2"/>
    `,
    mage_pants:   (c,g) => `
        <rect x="68" y="172" width="20" height="62" rx="5" fill="${c.secundaria}"/>
        <rect x="92" y="172" width="20" height="62" rx="5" fill="${c.primaria}"/>
        <path d="M70,190 Q78,185 86,190 M94,190 Q102,185 110,190" stroke="${c.metal}" stroke-width="1.5" fill="none"/>
    `,
};

// ── SVG: Mão Direita (armas) ──────────────────────────────
const SVG_MD = {
    none:         ()  => '',
    sword_long:   (c) => `
        <!-- Espada longa na mão direita -->
        <line x1="125" y1="172" x2="148" y2="100" stroke="${c.metal}" stroke-width="5" stroke-linecap="round"/>
        <line x1="125" y1="172" x2="148" y2="100" stroke="${c.brilho}" stroke-width="2" stroke-linecap="round" opacity=".6"/>
        <line x1="118" y1="168" x2="134" y2="168" stroke="${c.secundaria}" stroke-width="4" stroke-linecap="round"/>
        <ellipse cx="126" cy="173" rx="5" ry="5" fill="${c.secundaria}"/>
    `,
    sword_short:  (c) => `
        <line x1="125" y1="172" x2="143" y2="122" stroke="${c.metal}" stroke-width="5" stroke-linecap="round"/>
        <line x1="125" y1="172" x2="143" y2="122" stroke="${c.brilho}" stroke-width="2" opacity=".6" stroke-linecap="round"/>
        <line x1="119" y1="168" x2="132" y2="168" stroke="${c.secundaria}" stroke-width="4" stroke-linecap="round"/>
    `,
    staff_magic:  (c) => `
        <line x1="123" y1="174" x2="138" y2="80" stroke="#6d4c41" stroke-width="6" stroke-linecap="round"/>
        <circle cx="138" cy="76" r="12" fill="${c.primaria}" opacity=".9"/>
        <circle cx="138" cy="76" r="7"  fill="${c.brilho}" opacity=".7"/>
        <circle cx="138" cy="76" r="3"  fill="white"/>
    `,
    bow:          (c) => `
        <path d="M132,100 Q150,140 132,180" stroke="${c.secundaria}" stroke-width="5" fill="none" stroke-linecap="round"/>
        <line x1="132" y1="102" x2="132" y2="178" stroke="#c8a96e" stroke-width="1.5" stroke-dasharray="4,3"/>
        <line x1="118" y1="140" x2="148" y2="140" stroke="#c8a96e" stroke-width="2"/>
    `,
    dagger:       (c) => `
        <line x1="125" y1="172" x2="137" y2="135" stroke="${c.metal}" stroke-width="4" stroke-linecap="round"/>
        <polygon points="137,128 133,138 141,138" fill="${c.metal}"/>
        <rect x="121" y="168" x2="129" y2="176" width="8" height="6" rx="1" fill="${c.secundaria}"/>
    `,
    holy_hammer:  (c) => `
        <line x1="124" y1="174" x2="130" y2="116" stroke="#8d6e63" stroke-width="6" stroke-linecap="round"/>
        <rect x="118" y="110" width="24" height="16" rx="4" fill="${c.metal}"/>
        <rect x="124" y="107" width="12" height="6" rx="2" fill="${c.primaria}"/>
    `,
    arcane_book:  (c) => `
        <rect x="114" y="148" width="26" height="32" rx="4" fill="${c.primaria}"/>
        <rect x="116" y="150" width="22" height="28" rx="3" fill="${c.secundaria}" opacity=".5"/>
        <path d="M120,158 L136,158 M120,164 L136,164 M120,170 L130,170" stroke="${c.brilho}" stroke-width="1.5" opacity=".8"/>
        <rect x="113" y="148" width="4" height="32" rx="2" fill="#5d4037"/>
    `,
};

// ── SVG: Mão Esquerda (escudos, orbes) ───────────────────
const SVG_ME = {
    none:         ()  => '',
    shield_round: (c) => `
        <ellipse cx="52" cy="160" rx="18" ry="20" fill="${c.primaria}"/>
        <ellipse cx="52" cy="160" rx="12" ry="13" fill="${c.secundaria}" opacity=".6"/>
        <line x1="44" y1="152" x2="60" y2="168" stroke="${c.metal}" stroke-width="2" opacity=".5"/>
        <line x1="60" y1="152" x2="44" y2="168" stroke="${c.metal}" stroke-width="2" opacity=".5"/>
    `,
    shield_long:  (c) => `
        <path d="M40,138 Q40,110 54,108 Q68,110 68,138 L54,175 Z" fill="${c.primaria}"/>
        <path d="M43,140 Q43,115 54,113 Q65,115 65,140 L54,170 Z" fill="${c.secundaria}" opacity=".4"/>
        <path d="M47,140 L61,140" stroke="${c.metal}" stroke-width="2"/>
    `,
    orb_fire:     (c) => `
        <circle cx="52" cy="162" r="15" fill="#ff9800" opacity=".85"/>
        <circle cx="52" cy="162" r="9"  fill="#ff5722"/>
        <circle cx="52" cy="162" r="4"  fill="white" opacity=".8"/>
        <path d="M52,147 Q48,138 52,130 Q56,138 52,147" fill="#ff9800" opacity=".6"/>
    `,
    torch_magic:  (c) => `
        <line x1="52" y1="172" x2="52" y2="115" stroke="#8d6e63" stroke-width="5" stroke-linecap="round"/>
        <ellipse cx="52" cy="110" rx="8" ry="10" fill="#ff5722"/>
        <ellipse cx="52" cy="108" rx="5" ry="7"  fill="#ff9800"/>
        <ellipse cx="52" cy="106" rx="3" ry="4"  fill="#ffee58"/>
    `,
    quiver:       (c) => `
        <rect x="40" y="115" width="14" height="50" rx="5" fill="${c.secundaria}"/>
        <line x1="44" y1="118" x2="44" y2="162" stroke="${c.primaria}" stroke-width="1.5"/>
        <line x1="48" y1="116" x2="48" y2="112" stroke="${c.metal}" stroke-width="2"/>
        <line x1="44" y1="116" x2="44" y2="110" stroke="${c.metal}" stroke-width="2"/>
        <line x1="52" y1="117" x2="52" y2="113" stroke="${c.metal}" stroke-width="2"/>
    `,
    holy_symbol:  (c) => `
        <circle cx="52" cy="155" r="16" fill="${c.primaria}" opacity=".3" stroke="${c.metal}" stroke-width="2"/>
        <line x1="52" y1="143" x2="52" y2="167" stroke="${c.metal}" stroke-width="3"/>
        <line x1="43" y1="153" x2="61" y2="153" stroke="${c.metal}" stroke-width="3"/>
    `,
    offhand_dagger:(c)=> `
        <line x1="52" y1="172" x2="48" y2="138" stroke="${c.metal}" stroke-width="4" stroke-linecap="round"/>
        <polygon points="48,130 44,140 52,140" fill="${c.metal}"/>
    `,
};

// ── Inicialização ──────────────────────────────────────────
function inicializar() {
    // Atualiza todos os slots de UI
    SLOTS.forEach(slot => atualizarUISlot(slot));
    // Renderiza o avatar com estado padrão
    renderizarAvatar();
}

document.addEventListener('DOMContentLoaded', inicializar);
</script>

<?php require_once 'includes/rodape.php'; ?>
