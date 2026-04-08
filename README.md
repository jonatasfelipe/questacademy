# ⚔️ Quest Academy — RPG Educacional

Sistema web de RPG educacional onde alunos evoluem personagens ao completar missões escolares validadas pelo professor.

---

## 🗂️ Estrutura de Arquivos

```
rpg-educacional/
│
├── index.php           → Login e cadastro de novos alunos
├── cadastro.php        → Criação de personagem (pós-login)
├── painel.php          → Dashboard do aluno
├── missoes.php         → Lista de missões disponíveis
├── professor.php       → Painel completo do professor
├── ranking.php         → Ranking geral por XP
├── logout.php          → Encerra a sessão
├── config.php          → Banco de dados + funções auxiliares
├── banco.sql           → Script SQL para criar o banco
├── .htaccess           → Configurações do Apache
│
├── assets/
│   ├── css/
│   │   └── estilo.css  → Estilos principais (tema medieval RPG)
│   └── js/
│       └── script.js   → Interações JavaScript
│
└── includes/
    ├── cabecalho.php   → Header/Navbar reutilizável
    └── rodape.php      → Footer reutilizável
```

---

## 🚀 Como Instalar

### Pré-requisitos
- PHP 7.4 ou superior
- MySQL 5.7 ou superior
- Servidor Apache (XAMPP, WAMP, Laragon, etc.)

### Passo a Passo

1. **Copie a pasta do projeto** para a raiz do seu servidor:
   - XAMPP → `C:/xampp/htdocs/rpg-educacional/`
   - Laragon → `C:/laragon/www/rpg-educacional/`

2. **Crie o banco de dados:**
   - Abra o phpMyAdmin (http://localhost/phpmyadmin)
   - Clique em "Importar" e selecione o arquivo `banco.sql`
   - Ou execute o conteúdo do arquivo no terminal MySQL

3. **Configure o banco de dados** em `config.php`:
   ```php
   define('DB_HOST', 'localhost');
   define('DB_USER', 'root');     // seu usuário MySQL
   define('DB_PASS', '');         // sua senha MySQL
   define('DB_NAME', 'rpg_educacional');
   ```

4. **Acesse no navegador:**
   ```
   http://localhost/rpg-educacional/
   ```

---

## 👤 Usuários de Demonstração

| Tipo       | E-mail                    | Senha         |
|------------|---------------------------|---------------|
| Professor  | professor@escola.com      | professor123  |
| Aluno      | aluno@escola.com          | aluno123      |

> ⚠️ **Em produção**, altere estas senhas e remova os dados de demo do banco.

---

## 🗃️ Estrutura do Banco de Dados

### Tabela `usuarios`
| Campo      | Tipo         | Descrição                    |
|------------|--------------|------------------------------|
| id         | INT PK AUTO  | Identificador único          |
| nome       | VARCHAR(100) | Nome completo                |
| email      | VARCHAR(150) | E-mail (único, usado no login)|
| senha      | VARCHAR(255) | Senha com hash bcrypt        |
| tipo       | ENUM         | 'aluno' ou 'professor'       |
| criado_em  | DATETIME     | Data de cadastro             |

### Tabela `personagens`
| Campo           | Tipo        | Descrição                       |
|-----------------|-------------|---------------------------------|
| id              | INT PK AUTO | Identificador único             |
| usuario_id      | INT FK      | Referência ao usuário           |
| nome_personagem | VARCHAR(100)| Nome do personagem RPG          |
| classe          | ENUM        | guerreiro/mago/arqueiro/clerigo/ladino |
| xp              | INT         | XP acumulado                    |
| criado_em       | DATETIME    | Data de criação                 |

### Tabela `missoes`
| Campo         | Tipo         | Descrição                    |
|---------------|--------------|------------------------------|
| id            | INT PK AUTO  | Identificador único          |
| professor_id  | INT FK       | Quem criou a missão          |
| titulo        | VARCHAR(200) | Título da missão             |
| descricao     | TEXT         | Instrução detalhada          |
| xp_recompensa | INT          | XP ganho ao completar        |
| ativa         | TINYINT(1)   | 1 = ativa, 0 = excluída      |
| criado_em     | DATETIME     | Data de criação              |

### Tabela `progresso_missoes`
| Campo       | Tipo     | Descrição                              |
|-------------|----------|----------------------------------------|
| id          | INT PK   | Identificador único                    |
| usuario_id  | INT FK   | O aluno que enviou                     |
| missao_id   | INT FK   | A missão enviada                       |
| status      | ENUM     | pendente / concluida / rejeitada       |
| enviado_em  | DATETIME | Quando o aluno marcou como concluída   |
| validado_em | DATETIME | Quando o professor validou/rejeitou    |

---

## 📈 Sistema de Progressão

- **XP → Nível:** `nivel = floor(xp / 100) + 1`
- **Exemplo:** 250 XP = Nível 3

### Títulos por Nível
| Nível   | Título      |
|---------|-------------|
| 1–2     | Novato      |
| 3–4     | Aprendiz    |
| 5–9     | Aventureiro |
| 10–14   | Veterano    |
| 15–19   | Mestre      |
| 20+     | Lendário    |

---

## 🧙 Classes Disponíveis

| Classe    | Ícone | Descrição                                      |
|-----------|-------|------------------------------------------------|
| Guerreiro | ⚔️   | Alta resistência e força física                |
| Mago      | 🔮   | Especialista em conhecimento e magia arcana    |
| Arqueiro  | 🏹   | Ágil e preciso, ataca de longa distância       |
| Clérigo   | ✨   | Especialista em suporte e cura                 |
| Ladino    | 🗡️   | Furtividade e estratégia                       |

---

## 🔒 Segurança Implementada

- ✅ Senhas com hash bcrypt (`password_hash` / `password_verify`)
- ✅ Queries com PDO e Prepared Statements (previne SQL Injection)
- ✅ Escape de saída com `htmlspecialchars` (previne XSS)
- ✅ Verificação de sessão em todas as páginas protegidas
- ✅ Verificação de tipo de usuário (aluno vs professor)

---

## 💡 Possíveis Extensões

- Sistema de badges/conquistas especiais
- Notificações para o aluno quando missão for validada
- Upload de arquivo como prova de conclusão
- Sistema de turmas (cada professor gerencia seus alunos)
- Painel com gráficos de evolução do aluno
- Exportar relatório em PDF

---

## 📝 Tecnologias Utilizadas

- **PHP** (procedural + PDO) — back-end e lógica
- **MySQL** — banco de dados relacional
- **HTML5 + CSS3** — estrutura e estilos
- **JavaScript** — interações e animações
- **Google Fonts** — tipografia (Cinzel + Crimson Text + Uncial Antiqua)

---

*Desenvolvido com fins educacionais. Código comentado para facilitar o aprendizado.*
