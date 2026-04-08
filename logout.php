<?php
// ============================================================
// ARQUIVO: logout.php
// Descrição: Encerra a sessão do usuário e redireciona ao login
// ============================================================
require_once 'config.php';

// Destrói todos os dados da sessão
$_SESSION = [];
session_destroy();

// Redireciona para a página de login
header('Location: index.php');
exit;
