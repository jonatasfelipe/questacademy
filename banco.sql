-- ============================================================
-- BANCO DE DADOS: RPG Educacional
-- Arquivo: banco.sql
-- Descrição: Script para criar as tabelas do sistema
-- ============================================================

CREATE DATABASE IF NOT EXISTS rpg_educacional CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
USE rpg_educacional;

-- Tabela de Usuários (alunos e professores)
CREATE TABLE IF NOT EXISTS usuarios (
    id INT AUTO_INCREMENT PRIMARY KEY,
    nome VARCHAR(100) NOT NULL,
    email VARCHAR(150) NOT NULL UNIQUE,
    senha VARCHAR(255) NOT NULL,
    tipo ENUM('aluno', 'professor') NOT NULL DEFAULT 'aluno',
    criado_em DATETIME DEFAULT CURRENT_TIMESTAMP
);

-- Tabela de Personagens (um por aluno)
CREATE TABLE IF NOT EXISTS personagens (
    id INT AUTO_INCREMENT PRIMARY KEY,
    usuario_id INT NOT NULL,
    nome_personagem VARCHAR(100) NOT NULL,
    classe ENUM('guerreiro', 'mago', 'arqueiro', 'clerigo', 'ladino') NOT NULL,
    xp INT NOT NULL DEFAULT 0,
    criado_em DATETIME DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (usuario_id) REFERENCES usuarios(id) ON DELETE CASCADE
);

-- Tabela de Missões (criadas pelos professores)
CREATE TABLE IF NOT EXISTS missoes (
    id INT AUTO_INCREMENT PRIMARY KEY,
    professor_id INT NOT NULL,
    titulo VARCHAR(200) NOT NULL,
    descricao TEXT NOT NULL,
    xp_recompensa INT NOT NULL DEFAULT 10,
    ativa TINYINT(1) NOT NULL DEFAULT 1,
    criado_em DATETIME DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (professor_id) REFERENCES usuarios(id) ON DELETE CASCADE
);

-- Tabela de Progresso das Missões (relação aluno <-> missão)
CREATE TABLE IF NOT EXISTS progresso_missoes (
    id INT AUTO_INCREMENT PRIMARY KEY,
    usuario_id INT NOT NULL,
    missao_id INT NOT NULL,
    status ENUM('pendente', 'concluida', 'rejeitada') NOT NULL DEFAULT 'pendente',
    enviado_em DATETIME DEFAULT CURRENT_TIMESTAMP,
    validado_em DATETIME NULL,
    FOREIGN KEY (usuario_id) REFERENCES usuarios(id) ON DELETE CASCADE,
    FOREIGN KEY (missao_id) REFERENCES missoes(id) ON DELETE CASCADE,
    UNIQUE KEY unique_progresso (usuario_id, missao_id)
);

-- ============================================================
-- DADOS INICIAIS (seed)
-- ============================================================

-- Professor padrão (senha: professor123)
INSERT INTO usuarios (nome, email, senha, tipo) VALUES
('Professor Mestre', 'professor@escola.com', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'professor');

-- Aluno de exemplo (senha: aluno123)
INSERT INTO usuarios (nome, email, senha, tipo) VALUES
('João Silva', 'aluno@escola.com', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'aluno');

-- Personagem do aluno de exemplo
INSERT INTO personagens (usuario_id, nome_personagem, classe, xp) VALUES
(2, 'Thorin', 'guerreiro', 250);

-- Missões de exemplo
INSERT INTO missoes (professor_id, titulo, descricao, xp_recompensa) VALUES
(1, 'Lição de Matemática', 'Resolva os 10 exercícios da página 42 do livro de matemática.', 50),
(1, 'Redação: Meu Herói', 'Escreva uma redação de pelo menos 20 linhas sobre seu herói favorito.', 75),
(1, 'Quiz de História', 'Complete o questionário sobre a Revolução Industrial no portal da escola.', 40),
(1, 'Projeto de Ciências', 'Monte um pequeno experimento sobre estados da matéria e registre com fotos.', 100),
(1, 'Leitura Obrigatória', 'Leia o capítulo 5 do livro indicado e escreva um resumo de 10 linhas.', 30);
