-- ============================================================
-- BANCO DE DADOS COMPLETO: banco_completo.sql
-- Versão 2.0 — com avatar, tipo de usuário e status
-- ============================================================

CREATE DATABASE IF NOT EXISTS rpg_educacional CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
USE rpg_educacional;

-- ── Usuários (alunos e professores) ─────────────────────────
CREATE TABLE IF NOT EXISTS usuarios (
    id         INT AUTO_INCREMENT PRIMARY KEY,
    nome       VARCHAR(100)  NOT NULL,
    email      VARCHAR(150)  NOT NULL UNIQUE,
    senha      VARCHAR(255)  NOT NULL,
    tipo       ENUM('aluno','professor') NOT NULL DEFAULT 'aluno',
    status     ENUM('ativo','inativo')  NOT NULL DEFAULT 'ativo',
    criado_em  DATETIME DEFAULT CURRENT_TIMESTAMP
);

-- ── Personagens (um por aluno, com avatar) ───────────────────
-- av_* guardam o índice (0-based) da peça escolhida pelo aluno
CREATE TABLE IF NOT EXISTS personagens (
    id              INT AUTO_INCREMENT PRIMARY KEY,
    usuario_id      INT          NOT NULL,
    nome_personagem VARCHAR(100) NOT NULL,
    classe          ENUM('guerreiro','mago','arqueiro','clerigo','ladino') NOT NULL,
    genero          ENUM('M','F') NOT NULL DEFAULT 'M',
    av_cabeca       TINYINT UNSIGNED NOT NULL DEFAULT 0,  -- índice do acessório de cabeça
    av_topo         TINYINT UNSIGNED NOT NULL DEFAULT 0,  -- parte superior da roupa
    av_base         TINYINT UNSIGNED NOT NULL DEFAULT 0,  -- parte inferior da roupa
    av_md           TINYINT UNSIGNED NOT NULL DEFAULT 0,  -- mão direita
    av_me           TINYINT UNSIGNED NOT NULL DEFAULT 0,  -- mão esquerda
    xp              INT NOT NULL DEFAULT 0,
    criado_em       DATETIME DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (usuario_id) REFERENCES usuarios(id) ON DELETE CASCADE
);

-- ── Missões (criadas pelos professores) ─────────────────────
CREATE TABLE IF NOT EXISTS missoes (
    id             INT AUTO_INCREMENT PRIMARY KEY,
    professor_id   INT          NOT NULL,
    titulo         VARCHAR(200) NOT NULL,
    descricao      TEXT         NOT NULL,
    xp_recompensa  INT          NOT NULL DEFAULT 10,
    ativa          TINYINT(1)   NOT NULL DEFAULT 1,
    criado_em      DATETIME DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (professor_id) REFERENCES usuarios(id) ON DELETE CASCADE
);

-- ── Progresso das Missões ────────────────────────────────────
CREATE TABLE IF NOT EXISTS progresso_missoes (
    id          INT AUTO_INCREMENT PRIMARY KEY,
    usuario_id  INT NOT NULL,
    missao_id   INT NOT NULL,
    status      ENUM('pendente','concluida','rejeitada') NOT NULL DEFAULT 'pendente',
    enviado_em  DATETIME DEFAULT CURRENT_TIMESTAMP,
    validado_em DATETIME NULL,
    FOREIGN KEY (usuario_id) REFERENCES usuarios(id) ON DELETE CASCADE,
    FOREIGN KEY (missao_id)  REFERENCES missoes(id)  ON DELETE CASCADE,
    UNIQUE KEY unique_progresso (usuario_id, missao_id)
);

-- ── Dados de demonstração ────────────────────────────────────
-- Senha de todos os demos: "123456" / "123456"
-- (hash bcrypt gerado com password_hash no PHP)

INSERT INTO usuarios (nome, email, senha, tipo, status) VALUES
('Professor Mestre', 'professor@escola.com',
 '$2y$10$nEu0YyKSEN6lJqAl9x5g9usvtDTF/11kyi8H/4TZ3gR6KEGYwwoKq',
 'professor', 'ativo'),
('João Silva', 'aluno@escola.com',
 '$2y$10$nEu0YyKSEN6lJqAl9x5g9usvtDTF/11kyi8H/4TZ3gR6KEGYwwoKq',
 'aluno', 'ativo');

INSERT INTO personagens (usuario_id, nome_personagem, classe, genero, av_cabeca, av_topo, av_base, av_md, av_me, xp)
VALUES (2, 'Thorin', 'guerreiro', 'M', 0, 0, 0, 0, 0, 250);

INSERT INTO missoes (professor_id, titulo, descricao, xp_recompensa) VALUES
(1, 'Lição de Matemática',  'Resolva os 10 exercícios da página 42 do livro de matemática.', 50),
(1, 'Redação: Meu Herói',   'Escreva uma redação de pelo menos 20 linhas sobre seu herói.', 75),
(1, 'Quiz de História',     'Complete o questionário sobre a Revolução Industrial.', 40),
(1, 'Projeto de Ciências',  'Monte um experimento sobre estados da matéria e tire fotos.', 100),
(1, 'Leitura Obrigatória',  'Leia o capítulo 5 e escreva um resumo de 10 linhas.', 30);
