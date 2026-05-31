// URL da API usada para carregar dados de carros e motores
const API_URL = 'http://apiintranet.kryptonbpo.com.br/test-dev/exercise-1';

// Objeto que guarda os dados carregados em memória para o app
let dados = {
    carros: [],
    motores: []
};

// Referências aos elementos DOM usados na página
const lista = document.getElementById('carrosList');
const form = document.getElementById('formCarro');
const btnRef = document.getElementById('btnRefresh');
const selectMotor = document.getElementById('motorId');
const msg = document.getElementById('formMessage');
const modal = new bootstrap.Modal(document.getElementById('detailsModal'));
const titleModal = document.getElementById('modalTitle');
const bodyModal = document.getElementById('modalBody');

// Inicializa o app quando o DOM estiver pronto
document.addEventListener('DOMContentLoaded', () => {
    carregar(); // buscar os dados iniciais
    form.addEventListener('submit', adicionar); // cadastrar novo carro
    btnRef.addEventListener('click', carregar); // atualizar lista manualmente
});

// Função para carregar dados da API e atualizar a interface
async function carregar() {
    try {
        lista.innerHTML = '<p>Carregando...</p>';
        const res = await fetch(API_URL);
        dados = await res.json();
        preenchMotores();
        render();
    } catch (e) {
        lista.innerHTML = '<div class="alert alert-danger">Erro: ' + e.message + '</div>';
    }
}

// Preenche o select de motores com os dados recebidos da API
function preenchMotores() {
    selectMotor.innerHTML = '<option>Selecione</option>';
    dados.motores.forEach(m => {
        const opt = document.createElement('option');
        opt.value = m.id;
        opt.text = m.cilindros + ' cil - ' + m.litragem + 'cc';
        selectMotor.appendChild(opt);
    });
}

// Renderiza a lista de carros na área principal da página
function render() {
    if (dados.carros.length === 0) {
        lista.innerHTML = '<p>Sem carros</p>';
        return;
    }

    lista.innerHTML = dados.carros.map(c => {
        const mot = dados.motores.find(m => m.id === c.motor_id);
        return `
            <div class="carro-item mb-2">
                <h5>${c.marca} ${c.modelo}</h5>
                <p>Cor: ${c.cor}</p>
                ${mot ? `<p>Motor: ${mot.cilindros} cil - ${mot.litragem}cc</p>` : '<p>Motor: N/A</p>'}
                <button class="btn btn-sm btn-info" onclick="detalhe(${c.id})">Ver</button>
                <button class="btn btn-sm btn-danger" onclick="deletar(${c.id})">Deletar</button>
            </div>
        `;
    }).join('');
}

// Mostra os detalhes completos de um carro no modal
function detalhe(id) {
    const c = dados.carros.find(x => x.id === id);
    const mot = dados.motores.find(m => m.id === c.motor_id);

    titleModal.innerHTML = c.marca + ' ' + c.modelo;
    bodyModal.innerHTML = `
        <p><b>ID:</b> ${c.id}</p>
        <p><b>Marca:</b> ${c.marca}</p>
        <p><b>Modelo:</b> ${c.modelo}</p>
        <p><b>Cor:</b> ${c.cor}</p>
        <hr>
        <h6>Motor</h6>
        ${mot ? `
            <p><b>ID:</b> ${mot.id}</p>
            <p><b>Cilindros:</b> ${mot.cilindros}</p>
            <p><b>Posicionamento:</b> ${mot.posicionamento_cilindros}</p>
            <p><b>Litragem:</b> ${mot.litragem}cc</p>
            ${mot.observacao ? `<p><b>Obs:</b> ${mot.observacao}</p>` : ''}
        ` : '<p>Motor nao encontrado</p>'}
    `;

    modal.show();
}

// Adiciona um novo carro ao array local e atualiza a lista
function adicionar(e) {
    e.preventDefault();

    const marca = document.getElementById('marca').value;
    const modelo = document.getElementById('modelo').value;
    const cor = document.getElementById('cor').value;
    const motorId = parseInt(document.getElementById('motorId').value);

    if (!marca || !modelo || !cor || !motorId) {
        mostrar('Preencha todos os campos', 'error');
        return;
    }

    if (!dados.motores.find(m => m.id === motorId)) {
        mostrar('Motor invalido', 'error');
        return;
    }

    const id = Math.max(...dados.carros.map(c => c.id), 0) + 1;
    
    dados.carros.push({
        id: id,
        marca: marca,
        modelo: modelo,
        cor: cor,
        motor_id: motorId
    });

    form.reset();
    render();
    mostrar('Carro adicionado!', 'success');
}

// Remove um carro do array local após confirmação do usuário
function deletar(id) {
    const c = dados.carros.find(x => x.id === id);
    
    if (confirm('Deletar ' + c.marca + '?')) {
        dados.carros = dados.carros.filter(x => x.id !== id);
        render();
        mostrar('Deletado!', 'success');
    }
}

// Exibe mensagem de feedback no formulário
function mostrar(texto, tipo) {
    const cls = tipo === 'success' ? 'alert-success' : 'alert-danger';
    msg.innerHTML = `<div class="alert ${cls}">${texto}</div>`;
    
    setTimeout(() => {
        msg.innerHTML = '';
    }, 3000);
}
