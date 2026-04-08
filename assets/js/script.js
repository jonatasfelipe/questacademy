// ============================================================
// ARQUIVO: assets/js/script.js
// Descrição: JavaScript para interações do RPG Educacional
// ============================================================

/**
 * Anima a barra de XP ao carregar a página
 * Inicia em 0% e vai até o valor real definido no data-xp
 */
function animarBarraXP() {
    const barras = document.querySelectorAll('.xp-barra-preenchida[data-xp]');
    barras.forEach(function(barra) {
        const porcentagem = barra.getAttribute('data-xp');
        // Começa em 0 e anima até o valor
        barra.style.width = '0%';
        setTimeout(function() {
            barra.style.width = porcentagem + '%';
        }, 200);
    });
}

/**
 * Confirma ação antes de executar (ex: rejeitar missão)
 */
function confirmar(mensagem) {
    return confirm(mensagem);
}

/**
 * Exibe mensagem de alerta temporária e a remove após 4 segundos
 */
function autoRemoverAlertas() {
    const alertas = document.querySelectorAll('.alerta');
    alertas.forEach(function(alerta) {
        setTimeout(function() {
            alerta.style.transition = 'opacity 0.5s ease';
            alerta.style.opacity = '0';
            setTimeout(function() {
                alerta.remove();
            }, 500);
        }, 4000);
    });
}

/**
 * Destaca a classe selecionada com uma animação ao clicar
 */
function iniciarSeletorClasses() {
    const opcoes = document.querySelectorAll('.classe-opcao input[type="radio"]');
    opcoes.forEach(function(radio) {
        radio.addEventListener('change', function() {
            // Remove a classe 'selecionado' de todas as labels
            document.querySelectorAll('.classe-label').forEach(function(label) {
                label.style.transform = 'scale(1)';
            });
            // Adiciona destaque na label selecionada
            const label = this.nextElementSibling;
            label.style.transform = 'scale(1.03)';
        });
    });
}

/**
 * Valida o formulário de login antes de enviar
 */
function validarLogin(evento) {
    const email = document.getElementById('email');
    const senha = document.getElementById('senha');

    if (!email || !senha) return true;

    if (email.value.trim() === '') {
        mostrarErro(email, 'Por favor, informe seu e-mail.');
        evento.preventDefault();
        return false;
    }
    if (senha.value.trim() === '') {
        mostrarErro(senha, 'Por favor, informe sua senha.');
        evento.preventDefault();
        return false;
    }
    return true;
}

/**
 * Exibe uma mensagem de erro abaixo de um campo
 */
function mostrarErro(campo, mensagem) {
    // Remove erro anterior se existir
    const erroAnterior = campo.parentElement.querySelector('.campo-erro');
    if (erroAnterior) erroAnterior.remove();

    const erro = document.createElement('span');
    erro.className = 'campo-erro';
    erro.style.cssText = 'color: #e74c3c; font-size: 0.85rem; display: block; margin-top: 0.3rem;';
    erro.textContent = mensagem;
    campo.parentElement.appendChild(erro);
    campo.focus();
    campo.style.borderColor = '#e74c3c';
}

/**
 * Atualiza o texto do XP necessário para o próximo nível
 * dinamicamente na tela de perfil
 */
function atualizarInfoXP() {
    const infoXP = document.getElementById('info-xp');
    if (!infoXP) return;
    const xpAtual = parseInt(infoXP.getAttribute('data-xp') || '0');
    const xpParaSubir = 100 - (xpAtual % 100);
    infoXP.textContent = 'Faltam ' + xpParaSubir + ' XP para o próximo nível';
}

/**
 * Efeito de aparecimento gradual nos cards de missão
 */
function animarCards() {
    const cards = document.querySelectorAll('.missao-card, .card');
    cards.forEach(function(card, indice) {
        card.style.opacity = '0';
        card.style.transform = 'translateY(10px)';
        card.style.transition = 'opacity 0.4s ease, transform 0.4s ease';
        setTimeout(function() {
            card.style.opacity = '1';
            card.style.transform = 'translateY(0)';
        }, 80 * indice);
    });
}

// ============================================================
// Inicialização: executa quando a página terminar de carregar
// ============================================================
document.addEventListener('DOMContentLoaded', function() {
    animarBarraXP();
    autoRemoverAlertas();
    iniciarSeletorClasses();
    atualizarInfoXP();
    animarCards();

    // Vincula validação ao formulário de login
    const formLogin = document.getElementById('form-login');
    if (formLogin) {
        formLogin.addEventListener('submit', validarLogin);
    }
});
