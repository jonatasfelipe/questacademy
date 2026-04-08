<?php
// ============================================================
// ARQUIVO: config.php
// Descrição: Configurações do banco de dados e funções globais
// ============================================================

// --- Configurações do banco de dados ---
define('DB_HOST', 'localhost');
define('DB_USER', 'root');        // Altere para seu usuário MySQL
define('DB_PASS', '');            // Altere para sua senha MySQL
define('DB_NAME', 'rpg_educacional');

// --- Conexão com o banco de dados usando PDO ---
function conectar() {
    try {
        $dsn = "mysql:host=" . DB_HOST . ";dbname=" . DB_NAME . ";charset=utf8mb4";
        $pdo = new PDO($dsn, DB_USER, DB_PASS);
        // Configura para lançar exceções em caso de erro
        $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
        // Retorna objetos como arrays associativos por padrão
        $pdo->setAttribute(PDO::ATTR_DEFAULT_FETCH_MODE, PDO::FETCH_ASSOC);
        return $pdo;
    } catch (PDOException $e) {
        die("Erro ao conectar ao banco: " . $e->getMessage());
    }
}

// --- Inicia a sessão se ainda não iniciada ---
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

// --- Funções auxiliares ---

/**
 * Calcula o nível do personagem baseado no XP
 * A cada 100 XP = 1 nível
 */
function calcularNivel($xp) {
    return floor($xp / 100) + 1;
}

/**
 * Calcula o XP necessário para o próximo nível
 */
function xpProximoNivel($xp) {
    $nivel = calcularNivel($xp);
    return ($nivel * 100) - $xp;
}

/**
 * Calcula a porcentagem de XP dentro do nível atual (para a barra)
 */
function porcentagemXP($xp) {
    return $xp % 100;
}

/**
 * Retorna o título baseado no nível
 */
function obterTitulo($nivel) {
    if ($nivel >= 20) return 'Lendário';
    if ($nivel >= 15) return 'Mestre';
    if ($nivel >= 10) return 'Veterano';
    if ($nivel >= 5)  return 'Aventureiro';
    if ($nivel >= 3)  return 'Aprendiz';
    return 'Novato';
}

/**
 * Retorna a cor CSS associada à classe do personagem
 */
function corDaClasse($classe) {
    $cores = [
        'guerreiro' => '#e74c3c',
        'mago'      => '#9b59b6',
        'arqueiro'  => '#27ae60',
        'clerigo'   => '#f39c12',
        'ladino'    => '#2c3e50',
    ];
    return $cores[$classe] ?? '#7f8c8d';
}

/**
 * Retorna ícone emoji para cada classe
 */
function iconeDaClasse($classe) {
    $icones = [
        'guerreiro' => '⚔️',
        'mago'      => '🔮',
        'arqueiro'  => '🏹',
        'clerigo'   => '✨',
        'ladino'    => '🗡️',
    ];
    return $icones[$classe] ?? '👤';
}

/**
 * Retorna a descrição de cada classe
 */
function descricaoDaClasse($classe) {
    $descricoes = [
        'guerreiro' => 'Alta resistência e força física. Especialista em combate corpo a corpo.',
        'mago'      => 'Especialista em conhecimento e magia arcana. Domina os segredos do universo.',
        'arqueiro'  => 'Ágil e preciso. Ataca de longa distância com maestria incomparável.',
        'clerigo'   => 'Especialista em suporte e cura. Mantém seus aliados vivos na batalha.',
        'ladino'    => 'Furtividade e estratégia. Usa a inteligência para superar os inimigos.',
    ];
    return $descricoes[$classe] ?? '';
}

/**
 * Verifica se o usuário está logado. Se não, redireciona para o login.
 */
function exigirLogin() {
    if (!isset($_SESSION['usuario_id'])) {
        header('Location: index.php');
        exit;
    }
}

/**
 * Verifica se o usuário logado é professor. Se não, redireciona.
 */
function exigirProfessor() {
    exigirLogin();
    if ($_SESSION['tipo'] !== 'professor') {
        header('Location: painel.php');
        exit;
    }
}

/**
 * Escapa strings para evitar XSS
 */
function h($texto) {
    return htmlspecialchars($texto, ENT_QUOTES, 'UTF-8');
}
