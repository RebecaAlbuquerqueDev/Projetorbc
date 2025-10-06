// ==========================================================================
//          Sistema de Gerenciamento de Restaurante - v5.0 (Composição do Cardápio)
// ==========================================================================
//  - NOVO: A página de gestão de cardápio agora permite vincular ingredientes do estoque a um item.
//  - NOVO: API de cardápio foi atualizada para salvar e carregar essa composição.
//  - MELHORIA: O formulário de cardápio é mais robusto e interativo.
// ==========================================================================


// ==========================================================================
//          INICIALIZAÇÃO E FUNÇÕES GLOBAIS
// ==========================================================================

function mostrarFeedback(mensagem, tipo = "sucesso") {
    const icone = tipo === "sucesso" ? "fa-check-circle" : "fa-exclamation-circle";
    const feedback = document.createElement("div");
    feedback.className = `feedback-mensagem ${tipo}`;
    feedback.innerHTML = `<i class="fas ${icone}"></i> ${mensagem}`;
    document.body.appendChild(feedback);
    setTimeout(() => {
        feedback.style.opacity = '0';
        feedback.addEventListener('transitionend', () => feedback.remove());
    }, 3500);
}

async function api(url, options = {}) {
    try {
        const response = await fetch(url, options);
        if (!response.ok) {
            const data = await response.json().catch(() => null);
            throw new Error(data?.mensagem || `Erro no servidor: ${response.status}`);
        }
        const text = await response.text();
        try {
            return JSON.parse(text);
        } catch (e) {
            console.error("A resposta da API não é um JSON válido:", text);
            throw new Error("Ocorreu um erro inesperado no servidor.");
        }

    } catch (error) {
        console.error('Erro na chamada da API:', url, error);
        mostrarFeedback(error.message || 'Erro de comunicação com o servidor.', 'erro');
        return null;
    }
}


// ==========================================================================
//          LÓGICA COMUM DA INTERFACE (SIDEBAR)
// ==========================================================================

function inicializarInterfaceComum() {
    if (typeof usuarioLogado === 'undefined') return;
    construirMenuLateral(usuarioLogado);
    document.getElementById("menuButton")?.addEventListener("click", () => document.getElementById("sidebar").classList.toggle("open"));
}

function construirMenuLateral(usuario) {
    const sidebarContainer = document.getElementById('sidebar');
    if (!sidebarContainer) return;

    let menuItens = '';
    const tipo = usuario.tipo;

    if (['admin', 'gerente', 'caixa', 'garcom'].includes(tipo)) {
         if (['admin', 'gerente', 'garcom'].includes(tipo)) menuItens += `<li><a href="garcom.php"><i class="fas fa-utensils"></i> Área do Garçom</a></li>`;
         if (['admin', 'gerente', 'caixa'].includes(tipo)) menuItens += `<li><a href="caixa.php"><i class="fas fa-cash-register"></i> Área do Caixa</a></li>`;
         if (['admin', 'gerente'].includes(tipo)) {
            menuItens += `
                <li><a href="relatorio.php"><i class="fas fa-chart-line"></i> Financeiro</a></li>
                <li><a href="despesas.php"><i class="fas fa-wallet"></i> Despesas</a></li>
                <li><a href="estoque.php"><i class="fas fa-boxes"></i> Estoque</a></li>
                <li><a href="cardapio.php"><i class="fas fa-book-open"></i> Cardápio</a></li>
                <li><a href="configuracoes.php"><i class="fas fa-cog"></i> Configurações</a></li>
            `;
         }
    }

    menuItens += `<li><a href="logout.php"><i class="fas fa-sign-out-alt"></i> Sair</a></li>`;

    sidebarContainer.innerHTML = `
        <button id="closeButton" class="close-button">×</button>
        <h2>Menu</h2>
        <p class="user-info">Olá, <strong>${usuario.username}</strong></p>
        <ul>${menuItens}</ul>
    `;

    document.getElementById("closeButton")?.addEventListener("click", () => sidebarContainer.classList.remove("open"));

    const currentPage = window.location.pathname.split('/').pop();
    sidebarContainer.querySelector(`a[href="${currentPage}"]`)?.classList.add('active');

    const nomeGarcomEl = document.getElementById('nomeGarcom');
    if (nomeGarcomEl) {
        nomeGarcomEl.textContent = `- ${usuario.username}`;
    }
}


// ==========================================================================
//          MÓDULO DA PÁGINA DO GARÇOM (garcom.php)
// ==========================================================================
const pageGarcom = {
    mesasData: [],
    mesaSelecionada: null,
    cardapioCompleto: [],

    async init() {
        if (!document.querySelector('.grid-mesas')) return;
        await this.carregarDadosIniciais();
        this.vincularEventos();
    },

    vincularEventos() {
        document.getElementById('fecharAba')?.addEventListener('click', () => this.toggleAbaPedidos(false));
        document.querySelector('.botao-finalizar')?.addEventListener('click', () => this.finalizarPedido());

        document.querySelectorAll('.filtro-botao').forEach(b => b.addEventListener('click', e => this.filtrarCardapio(e.currentTarget)));
        document.getElementById("buscaItem")?.addEventListener('input', e => {
            const catAtiva = document.querySelector('.filtro-botao.ativo').dataset.categoria;
            this.renderizarItensCardapio(catAtiva, e.target.value);
        });
    },

    async carregarDadosIniciais() {
        await this.carregarMesas();
        await this.carregarCardapio();
    },

    async carregarMesas() {
        const response = await api('api_mesas.php');
        if (response?.status === 'sucesso') {
            this.mesasData = response.dados;
            this.renderizarMesas();
        }
    },

    renderizarMesas() {
        const gridMesas = document.querySelector('.grid-mesas');
        if (!gridMesas) return;
        gridMesas.innerHTML = '';

        this.mesasData.forEach(mesa => {
            const ehMinhaMesa = mesa.garcom === usuarioLogado.username;
            const mesaDiv = document.createElement('div');
            mesaDiv.className = `mesa-button ${mesa.status} ${ehMinhaMesa ? 'minha-mesa' : ''}`;

            mesaDiv.innerHTML = `
                <i class="fas fa-table"></i>
                <span>Mesa ${mesa.numero_mesa}</span>
                <div class="mesa-info">
                    <span class="status-text">${mesa.status.replace(/_/g, ' ')}</span>
                    <small>${mesa.garcom ? `Garçom: ${mesa.garcom}` : 'Livre'}</small>
                </div>
                ${ (mesa.status !== 'aguardando_pagamento') ?
                    `<div class="mesa-actions">
                        <button class="mesa-action-btn">
                            <i class="fas ${ehMinhaMesa ? 'fa-user-minus' : 'fa-user-plus'}"></i> ${ehMinhaMesa ? 'Liberar' : 'Atender'}
                        </button>
                    </div>` : ''
                }
            `;

            gridMesas.appendChild(mesaDiv);

            mesaDiv.addEventListener('click', (e) => {
                if (!e.target.closest('.mesa-action-btn')) this.selecionarMesa(mesa.id);
            });

            mesaDiv.querySelector('.mesa-action-btn')?.addEventListener('click', (e) => {
                e.stopPropagation();
                this.atribuirMesa(mesa.id);
            });
        });
    },

    async atribuirMesa(mesaId) {
        const response = await api('api_mesas.php', {
            method: 'POST',
            headers: { 'Content-Type': 'application/json' },
            body: JSON.stringify({ acao: 'atribuir_mesa', mesaId: mesaId })
        });
        if (response?.status === 'sucesso') {
            mostrarFeedback(response.mensagem);
            await this.carregarMesas();
        }
    },

    selecionarMesa(mesaId) {
        this.mesaSelecionada = this.mesasData.find(m => m.id === mesaId);
        if (!this.mesaSelecionada) return;

        if (this.mesaSelecionada.garcom && this.mesaSelecionada.garcom !== usuarioLogado.username) {
            mostrarFeedback('Esta mesa está sendo atendida por outro garçom!', 'erro');
            return;
        }

        if (this.mesaSelecionada.status === 'aguardando_pagamento') {
             mostrarFeedback('Mesa aguardando pagamento no caixa.', 'aviso');
             return;
        }

        document.getElementById("mesaSelecionadaTitulo").textContent = `Mesa ${this.mesaSelecionada.numero_mesa}`;
        this.atualizarListaPedidos();
        this.toggleAbaPedidos(true);
    },

    async carregarCardapio() {
        const response = await api('api_cardapio.php');
        if (response?.status === 'sucesso') {
            this.cardapioCompleto = response.dados;
            this.renderizarItensCardapio();
        }
    },

    filtrarCardapio(botaoClicado) {
        document.querySelectorAll('.filtro-botao').forEach(b => b.classList.remove('ativo'));
        botaoClicado.classList.add('ativo');
        const termoBusca = document.getElementById("buscaItem").value;
        this.renderizarItensCardapio(botaoClicado.dataset.categoria, termoBusca);
    },

    renderizarItensCardapio(categoria = 'todos', termoBusca = '') {
        const gradeItens = document.getElementById('gradeItens');
        if (!gradeItens) return;

        const termo = termoBusca.toLowerCase();
        const itensFiltrados = this.cardapioCompleto.filter(item =>
            (categoria === 'todos' || item.categoria === categoria) && item.nome.toLowerCase().includes(termo)
        );

        if (itensFiltrados.length === 0) {
            gradeItens.innerHTML = `<div class="mensagem-sem-itens"><p>Nenhum item encontrado.</p></div>`;
            return;
        }

        gradeItens.innerHTML = itensFiltrados.map(item => `
            <div class="item" data-item-id="${item.id}">
                <h3>${item.nome}</h3>
                <p>R$ ${parseFloat(item.preco).toFixed(2)}</p>
                <button><i class="fas fa-plus"></i> Adicionar</button>
            </div>
        `).join('');

        gradeItens.querySelectorAll('.item button').forEach(btn => {
            const itemEl = btn.closest('.item');
            const item = this.cardapioCompleto.find(i => i.id == itemEl.dataset.itemId);
            btn.addEventListener('click', () => this.adicionarAoPedido(item));
        });
    },

    async adicionarAoPedido(item) {
        if (!this.mesaSelecionada) return mostrarFeedback('Selecione uma mesa!', 'erro');

        const response = await api('api_pedidos.php', {
            method: 'POST',
            headers: { 'Content-Type': 'application/json' },
            body: JSON.stringify({ mesaId: this.mesaSelecionada.id, item: item })
        });

        if (response?.status === 'sucesso') {
            await this.carregarMesas();
            this.mesaSelecionada = this.mesasData.find(m => m.id === this.mesaSelecionada.id);
            this.atualizarListaPedidos();
            mostrarFeedback('Item adicionado!');
        }
    },

    async removerItemPedido(itemId) {
        if (!confirm('Deseja remover este item?')) return;
        const response = await api(`api_pedidos.php?id=${itemId}`, { method: 'DELETE' });
        if (response?.status === 'sucesso') {
             await this.carregarMesas();
             this.mesaSelecionada = this.mesasData.find(m => m.id === this.mesaSelecionada.id);
             this.atualizarListaPedidos();
             mostrarFeedback('Item removido!');
        }
    },

    async finalizarPedido() {
        const { mesaSelecionada } = this;
        if (!mesaSelecionada || !mesaSelecionada.pedidos || mesaSelecionada.pedidos.length === 0) {
            return mostrarFeedback('Não há itens no pedido para finalizar!', 'erro');
        }

        const response = await api('api_mesas.php', {
            method: 'POST',
            headers: { 'Content-Type': 'application/json' },
            body: JSON.stringify({ acao: 'atualizar_status', mesaId: mesaSelecionada.id, status: 'aguardando_pagamento' })
        });

        if (response?.status === 'sucesso') {
            mostrarFeedback('Pedido enviado ao caixa!');
            this.toggleAbaPedidos(false);
            await this.carregarMesas();
        }
    },

    atualizarListaPedidos() {
        const listaPedidos = document.getElementById("listaPedidos");
        const totalPedidoEl = document.getElementById("totalPedido");
        if (!listaPedidos || !totalPedidoEl || !this.mesaSelecionada) return;

        listaPedidos.innerHTML = "";
        let total = 0;

        if (this.mesaSelecionada.pedidos?.length > 0) {
            this.mesaSelecionada.pedidos.forEach(pedido => {
                const li = document.createElement("li");
                li.innerHTML = `
                    <span>${pedido.nome}</span>
                    <span>R$ ${parseFloat(pedido.preco).toFixed(2)}</span>
                    <button class="btn-remover-item"><i class="fas fa-trash"></i></button>
                `;
                li.querySelector('.btn-remover-item').addEventListener('click', () => this.removerItemPedido(pedido.id));
                listaPedidos.appendChild(li);
                total += parseFloat(pedido.preco);
            });
        } else {
            listaPedidos.innerHTML = "<li class='item-vazio'>Nenhum item adicionado.</li>";
        }

        totalPedidoEl.textContent = total.toFixed(2);
    },

    toggleAbaPedidos(abrir) {
        document.getElementById("abaPedidos")?.classList.toggle("open", abrir);
    }
};


// ==========================================================================
//          MÓDULO DA PÁGINA DO CAIXA (caixa.php) - ATUALIZADO
// ==========================================================================
const pageCaixa = {
    init() {
        if (!document.querySelector('.caixa-grid')) return;
        this.vincularEventos();
    },

    vincularEventos() {
        document.querySelectorAll('.filtros-historico .botao').forEach(b => {
            b.addEventListener('click', e => this.filtrarHistorico(e.currentTarget));
        });

        document.getElementById('listaMesas').addEventListener('click', e => {
            const botao = e.target.closest('.botao-finalizar');
            if(botao){
                const mesaData = JSON.parse(botao.dataset.mesa);
                const total = parseFloat(botao.dataset.total);
                this.abrirModalPagamento(mesaData, total);
            }
        });

        // Event listener para os botões "Detalhes"
        document.getElementById('listaHistorico').addEventListener('click', e => {
            const botao = e.target.closest('.botao-detalhes');
            if (botao) {
                const itemHistorico = botao.closest('.item-historico');
                const listaDetalhes = itemHistorico.querySelector('.detalhes-pedido-lista');
                listaDetalhes.classList.toggle('visivel');
                botao.querySelector('i').classList.toggle('fa-chevron-down');
                botao.querySelector('i').classList.toggle('fa-chevron-up');
            }
        });
    },

    filtrarHistorico(botaoClicado) {
        document.querySelectorAll('.filtros-historico .botao').forEach(b => b.classList.remove('ativo'));
        botaoClicado.classList.add('ativo');
        this.carregarHistoricoCaixa(botaoClicado.dataset.periodo);
    },

    async abrirModalPagamento(mesa, total) {
        document.getElementById('modalFinalizarPagamento')?.remove();

        const configResponse = await api('api_configuracoes.php');
        const taxaServicoPercentual = parseFloat(configResponse?.dados?.taxa_servico) || 10;
        const valorTaxa = total * (taxaServicoPercentual / 100);

        const modalHTML = `
            <div id="modalFinalizarPagamento" class="modal" style="display: flex;">
                <div class="modal-content">
                    <span class="close" id="fecharModalPagamento">&times;</span>
                    <h2><i class="fas fa-cash-register"></i> Finalizar Pagamento</h2>
                    <p><strong>Mesa:</strong> ${mesa.numero_mesa}</p>
                    <p class="valor-subtotal"><strong>Subtotal:</strong> R$ ${total.toFixed(2)}</p>

                    <div class="taxa-servico-container">
                        <input type="checkbox" id="aplicarTaxa" checked>
                        <label for="aplicarTaxa">
                            Aplicar taxa de serviço (${taxaServicoPercentual}%)
                            <span class="valor-taxa">+ R$ ${valorTaxa.toFixed(2)}</span>
                        </label>
                    </div>

                    <p class="total-final"><strong>Total a Pagar:</strong> <span id="valorTotalModal" class="valor-destaque">R$ ${(total + valorTaxa).toFixed(2)}</span></p>

                    <div class="forma-pagamento">
                        <label for="formaPagamento"><strong>Forma de Pagamento:</strong></label>
                        <select id="formaPagamento" class="input-estilo">
                            <option value="dinheiro">Dinheiro</option>
                            <option value="cartao_credito">Cartão de Crédito</option>
                            <option value="cartao_debito">Cartão de Débito</option>
                            <option value="pix">PIX</option>
                        </select>
                    </div>
                    <div class="modal-botoes">
                        <button class="botao" id="btnCancelarPagamento"><i class="fas fa-times"></i> Cancelar</button>
                        <button id="btnConfirmarPagamento" class="botao-finalizar"><i class="fas fa-check"></i> Confirmar Pagamento</button>
                    </div>
                </div>
            </div>`;
        document.body.insertAdjacentHTML('beforeend', modalHTML);

        const modal = document.getElementById('modalFinalizarPagamento');
        const fechar = () => modal.remove();

        const chkTaxa = modal.querySelector('#aplicarTaxa');
        chkTaxa.addEventListener('change', () => {
            const novoTotal = chkTaxa.checked ? total + valorTaxa : total;
            modal.querySelector('#valorTotalModal').textContent = `R$ ${novoTotal.toFixed(2)}`;
        });

        modal.querySelector('#fecharModalPagamento').onclick = fechar;
        modal.querySelector('#btnCancelarPagamento').onclick = fechar;
        modal.querySelector('#btnConfirmarPagamento').onclick = () => this.finalizarPagamento(mesa.id);
    },

    async finalizarPagamento(mesaId) {
        const formaPagamento = document.getElementById('formaPagamento').value;
        const aplicarTaxa = document.getElementById('aplicarTaxa').checked;

        const response = await api('api_caixa.php', {
            method: 'POST',
            headers: { 'Content-Type': 'application/json' },
            body: JSON.stringify({
                acao: 'finalizar_pagamento',
                mesaId: mesaId,
                formaPagamento: formaPagamento,
                aplicarTaxa: aplicarTaxa
            })
        });

        if (response?.status === 'sucesso') {
            mostrarFeedback('Pagamento finalizado com sucesso!');
            window.location.reload();
        }
    },

    async carregarHistoricoCaixa(periodo) {
        const listaEl = document.getElementById('listaHistorico');
        const totalEl = document.getElementById('totalPeriodo');
        const qtdEl = document.getElementById('qtdPedidos');

        if (!listaEl || !totalEl || !qtdEl) return;
        listaEl.innerHTML = '<div class="item-vazio"><p>Carregando histórico...</p></div>';

        const response = await api(`api_financeiro.php?acao=historico_caixa&periodo=${periodo}`);

        if(!response || response.status !== 'sucesso') {
            listaEl.innerHTML = '<div class="item-vazio"><p>Erro ao carregar o histórico.</p></div>';
            totalEl.textContent = 'R$ 0,00';
            qtdEl.textContent = '0';
            return;
        }

        const vendas = response.dados;
        if(vendas.length === 0) {
            listaEl.innerHTML = `<div class="item-vazio"><i class="fas fa-info-circle"></i><p>Nenhuma venda no período.</p></div>`;
        } else {
            listaEl.innerHTML = vendas.map(venda => `
                <div class="item-historico" id="venda-${venda.id}">
                    <div class="info-principal">
                        <div class="info-pedido">
                            <div class="mesa"><i class="fas fa-table"></i> Mesa ${venda.numero_mesa}</div>
                            <div class="detalhes">
                                <span><i class="fas fa-user"></i> ${venda.garcom || 'N/A'}</span>
                                <span><i class="fas fa-clock"></i> ${new Date(venda.data_venda).toLocaleTimeString('pt-BR', { hour: '2-digit', minute: '2-digit' })}</span>
                            </div>
                        </div>
                        <div class="valor-e-acao">
                             <span class="valor">R$ ${parseFloat(venda.valor_total).toFixed(2)}</span>
                             <button class="botao-detalhes" data-id="${venda.id}"><i class="fas fa-chevron-down"></i> Detalhes</button>
                        </div>
                    </div>
                    <div class="detalhes-pedido-lista">
                         <ul>
                            ${venda.itens.map(item => `
                                <li>
                                    <span>${item.quantidade}x ${item.nome}</span>
                                    <span>R$ ${(item.preco_venda_registro * item.quantidade).toFixed(2)}</span>
                                </li>
                            `).join('')}
                        </ul>
                    </div>
                </div>
            `).join('');
        }

        const totalVendas = vendas.reduce((acc, venda) => acc + parseFloat(venda.valor_total), 0);
        totalEl.textContent = `R$ ${totalVendas.toFixed(2)}`;
        qtdEl.textContent = vendas.length;
    }
};


// ==========================================================================
//          MÓDULO DA PÁGINA DE ESTOQUE (estoque.php)
// ==========================================================================
const pageEstoque = {
    estoque: [], itemEditandoId: null,

    async init() {
        if (!document.getElementById('itemForm')) return;
        this.vincularEventos();
        await this.carregarEstoque();
    },

    vincularEventos() {
        document.getElementById('itemForm')?.addEventListener('submit', e => { e.preventDefault(); this.salvarItem(); });
        document.getElementById('btnCancelar')?.addEventListener('click', () => this.limparFormulario());
        document.getElementById('busca')?.addEventListener('input', e => this.renderizarTabela(e.target.value));
    },

    async carregarEstoque() {
        const response = await api('api_estoque.php');
        if (response?.status === 'sucesso') {
            this.estoque = response.dados;
            this.renderizarTabela();
        }
    },

    renderizarTabela(filtro = '') {
        const tbody = document.getElementById('estoqueBody');
        if (!tbody) return;

        const termo = filtro.toLowerCase();
        const itensFiltrados = this.estoque.filter(item => item.nome.toLowerCase().includes(termo));

        if (itensFiltrados.length === 0) {
            tbody.innerHTML = '<tr><td colspan="5" class="item-vazio">Nenhum item encontrado.</td></tr>';
            return;
        }

        tbody.innerHTML = itensFiltrados.map(item => `
            <tr>
                <td>${item.nome}</td>
                <td>${parseFloat(item.quantidade || 0)} ${item.unidade}</td>
                <td>R$ ${parseFloat(item.valor || 0).toFixed(2)}</td>
                <td>R$ ${((item.quantidade || 0) * (item.valor || 0)).toFixed(2)}</td>
                <td class="acoes">
                    <button class="botao btn-editar" title="Editar" data-id="${item.id}"><i class="fas fa-edit"></i></button>
                    <button class="botao btn-excluir" title="Excluir" data-id="${item.id}"><i class="fas fa-trash"></i></button>
                </td>
            </tr>
        `).join('');

        tbody.querySelectorAll('.btn-editar').forEach(b => b.onclick = e => this.editarItem(e.currentTarget.dataset.id));
        tbody.querySelectorAll('.btn-excluir').forEach(b => b.onclick = e => this.excluirItem(e.currentTarget.dataset.id));
    },

    async salvarItem() {
        const item = {
            id: this.itemEditandoId,
            nome: document.getElementById('nome').value,
            quantidade: parseFloat(document.getElementById('quantidade').value),
            unidade: document.getElementById('unidade').value,
            valor: parseFloat(document.getElementById('valor').value),
            validade: document.getElementById('validade').value,
            fornecedor: document.getElementById('fornecedor').value
        };

        if(!item.nome || isNaN(item.quantidade) || isNaN(item.valor)){
            return mostrarFeedback('Nome, Quantidade e Valor são obrigatórios!', 'erro');
        }

        const response = await api('api_estoque.php', { method: 'POST', body: JSON.stringify(item) });
        if (response?.status === 'sucesso') {
            mostrarFeedback('Item salvo com sucesso!');
            this.limparFormulario();
            await this.carregarEstoque();
        }
    },

    async excluirItem(id) {
        if (!confirm('Tem certeza que deseja excluir este item do estoque?')) return;

        const response = await api(`api_estoque.php?id=${id}`, { method: 'DELETE' });
        if (response?.status === 'sucesso') {
            mostrarFeedback('Item excluído!');
            await this.carregarEstoque();
        }
    },

    editarItem(id) {
        const item = this.estoque.find(i => i.id == id);
        if(!item) return;
        this.itemEditandoId = id;

        document.getElementById('itemId').value = item.id;
        document.getElementById('nome').value = item.nome;
        document.getElementById('quantidade').value = item.quantidade;
        document.getElementById('unidade').value = item.unidade;
        document.getElementById('valor').value = item.valor;
        document.getElementById('validade').value = item.validade || '';
        document.getElementById('fornecedor').value = item.fornecedor || '';
        document.querySelector('.form-container').scrollIntoView({ behavior: 'smooth' });
    },

    limparFormulario() {
        document.getElementById('itemForm').reset();
        this.itemEditandoId = null;
        document.getElementById('itemId').value = '';
    }
};

// ==========================================================================
//          MÓDULO DA PÁGINA DE CARDÁPIO (cardapio.php) - ATUALIZADO
// ==========================================================================
const pageCardapio = {
    cardapioItens: [],
    itemEditandoId: null,

    async init() {
        if (!document.getElementById('cardapioForm')) return;
        this.vincularEventos();
        await this.carregarItensCardapio();
    },

    vincularEventos() {
        document.getElementById('cardapioForm').addEventListener('submit', e => { e.preventDefault(); this.salvarItem(); });
        document.getElementById('btnCancelar').addEventListener('click', () => this.limparFormulario());
        document.getElementById('busca').addEventListener('input', e => this.renderizarTabela(e.target.value));
    },

    async carregarItensCardapio() {
        const response = await api('api_cardapio_admin.php');
        if (response?.status === 'sucesso') {
            this.cardapioItens = response.dados;
            this.renderizarTabela();
        }
    },

    renderizarTabela(filtro = '') {
        const tbody = document.getElementById('cardapioBody');
        const termo = filtro.toLowerCase();
        const itensFiltrados = this.cardapioItens.filter(item => item.nome.toLowerCase().includes(termo));

        if (itensFiltrados.length === 0) {
            tbody.innerHTML = '<tr><td colspan="5" class="item-vazio">Nenhum item encontrado.</td></tr>';
            return;
        }

        tbody.innerHTML = itensFiltrados.map(item => `
            <tr>
                <td>${item.nome}</td>
                <td>${item.categoria.charAt(0).toUpperCase() + item.categoria.slice(1)}</td>
                <td>R$ ${parseFloat(item.preco_venda).toFixed(2)}</td>
                <td><span class="status ${item.disponivel == 1 ? 'disponivel' : 'indisponivel'}">${item.disponivel == 1 ? 'Sim' : 'Não'}</span></td>
                <td class="acoes">
                    <button class="botao btn-editar" title="Editar" data-id="${item.id}"><i class="fas fa-edit"></i></button>
                    <button class="botao btn-excluir" title="Excluir" data-id="${item.id}"><i class="fas fa-trash"></i></button>
                </td>
            </tr>
        `).join('');

        tbody.querySelectorAll('.btn-editar').forEach(b => b.onclick = e => this.editarItem(e.currentTarget.dataset.id));
        tbody.querySelectorAll('.btn-excluir').forEach(b => b.onclick = e => this.excluirItem(e.currentTarget.dataset.id));
    },

    async salvarItem() {
        const item = {
            id: this.itemEditandoId,
            nome: document.getElementById('nome').value,
            descricao: document.getElementById('descricao').value,
            preco: parseFloat(document.getElementById('preco').value),
            categoria: document.getElementById('categoria').value,
            disponivel: document.getElementById('disponivel').checked,
        };

        if (!item.nome || isNaN(item.preco)) {
            return mostrarFeedback('Nome e Preço são obrigatórios!', 'erro');
        }
        
        const response = await api('api_cardapio_admin.php', { method: 'POST', body: JSON.stringify(item) });
        if (response?.status === 'sucesso') {
            mostrarFeedback('Item salvo com sucesso!');
            this.limparFormulario();
            await this.carregarItensCardapio();
        }
    },

    async excluirItem(id) {
        if (!confirm('Tem certeza que deseja excluir este item do cardápio?')) return;
        const response = await api(`api_cardapio_admin.php?id=${id}`, { method: 'DELETE' });
        if (response?.status === 'sucesso') {
            mostrarFeedback('Item excluído!');
            await this.carregarItensCardapio();
        }
    },

    async editarItem(id) {
        this.limparFormulario();
        const response = await api(`api_cardapio_admin.php?id=${id}`);
        if (response?.status !== 'sucesso') return;
        const item = response.dados;

        this.itemEditandoId = id;
        document.getElementById('itemId').value = item.id;
        document.getElementById('nome').value = item.nome;
        document.getElementById('descricao').value = item.descricao;
        document.getElementById('preco').value = parseFloat(item.preco_venda).toFixed(2);
        document.getElementById('categoria').value = item.categoria;
        document.getElementById('disponivel').checked = item.disponivel == 1;
        
        document.querySelector('.form-container').scrollIntoView({ behavior: 'smooth' });
    },

    limparFormulario() {
        document.getElementById('cardapioForm').reset();
        this.itemEditandoId = null;
        document.getElementById('itemId').value = '';
    }
};

// ==========================================================================
//          MÓDULO DA PÁGINA DE RELATÓRIOS (relatorio.php)
// ==========================================================================
const pageRelatorios = {
     init() {
        if(!document.getElementById('revenueChart')) return;
        console.log("Página de relatórios iniciada. financeiro.js irá gerenciar os dados.");
     }
}

// ==========================================================================
//          MÓDULO DA PÁGINA DE CONFIGURAÇÕES (configuracoes.php)
// ==========================================================================
const pageConfiguracoes = {
    async init() {
        if(!document.getElementById('formConfigGerais')) return;
        this.vincularEventos();
        await this.carregarConfiguracoesGerais();
        if (['admin', 'gerente'].includes(usuarioLogado.tipo)) {
            await this.inicializarGerenciamentoColaboradores();
            await this.inicializarGerenciamentoMesas();
        } else {
            document.querySelector('#formAdicionarUsuario').closest('.config-card').remove();
            document.querySelector('#formAdicionarMesa').closest('.config-card').remove();
        }
    },

    vincularEventos() {
        document.getElementById('formConfigGerais')?.addEventListener('submit', e => {
            e.preventDefault();
            this.salvarConfiguracoesGerais();
        });
    },

    async carregarConfiguracoesGerais() {
        const response = await api('api_configuracoes.php');
        if(response?.status === 'sucesso') {
            const configs = response.dados;
            document.getElementById('nomeRestaurante').value = configs.nome_restaurante || '';
            document.getElementById('horarioFuncionamento').value = configs.horario_funcionamento || '';
            document.getElementById('taxaServico').value = configs.taxa_servico || 0;
        }
    },

    async salvarConfiguracoesGerais() {
        const configs = {
            nome_restaurante: document.getElementById('nomeRestaurante').value,
            horario_funcionamento: document.getElementById('horarioFuncionamento').value,
            taxa_servico: document.getElementById('taxaServico').value
        };
        const response = await api('api_configuracoes.php', { method: 'POST', body: JSON.stringify(configs) });
        if (response?.status === 'sucesso') {
            mostrarFeedback(response.mensagem);
        }
    },

    async inicializarGerenciamentoColaboradores() {
        const form = document.getElementById('formAdicionarUsuario');
        if (!form) return;
        form.addEventListener('submit', e => { e.preventDefault(); this.adicionarColaborador(); });
        await this.carregarColaboradores();

        document.getElementById('listaUsuarios').addEventListener('click', e => {
             const botaoRemover = e.target.closest('.btn-remover');
             if(botaoRemover){
                this.removerColaborador(botaoRemover.closest('li').dataset.id);
             }
        });
    },

    async carregarColaboradores() {
        const listaEl = document.getElementById('listaUsuarios');
        listaEl.innerHTML = '<li class="item-vazio">Carregando...</li>';
        const response = await api('api_funcionarios.php');

        if (response?.status === 'sucesso' && response.dados.length > 0) {
            listaEl.innerHTML = response.dados.map(user => `
                <li data-id="${user.id}">
                    <div class="item-info">
                        <span class="item-nome"><i class="fas fa-user"></i> ${user.nome} (@${user.username})</span>
                        <span class="item-valor" style="text-transform: capitalize;">${user.tipo}</span>
                    </div>
                    ${user.id != 1 ? 
                        `<button class="btn-remover"><i class="fas fa-trash"></i></button>` : ''
                    }
                </li>
            `).join('');
        } else {
            listaEl.innerHTML = '<li class="item-vazio">Nenhum colaborador cadastrado.</li>';
        }
    },

    async adicionarColaborador() {
        const colaborador = {
            nome: document.getElementById('nomeCompleto').value,
            salario: parseFloat(document.getElementById('salarioColaborador').value),
            username: document.getElementById('novoUsuario').value,
            password: document.getElementById('novaSenha').value,
            tipo: document.getElementById('tipoUsuario').value
        };

        if (!colaborador.nome || isNaN(colaborador.salario) || !colaborador.username || !colaborador.password) {
            return mostrarFeedback('Preencha todos os campos do colaborador!', 'erro');
        }

        const response = await api('api_funcionarios.php', { method: 'POST', body: JSON.stringify(colaborador) });
        if (response?.status === 'sucesso') {
            mostrarFeedback(response.mensagem);
            document.getElementById('formAdicionarUsuario').reset();
            await this.carregarColaboradores();
        }
    },

    async removerColaborador(id) {
        if (!confirm('Tem certeza que deseja remover este colaborador?')) return;
        const response = await api(`api_funcionarios.php?id=${id}`, { method: 'DELETE' });
        if (response?.status === 'sucesso') {
            mostrarFeedback(response.mensagem);
            await this.carregarColaboradores();
        }
    },

    async inicializarGerenciamentoMesas() {
        const form = document.getElementById('formAdicionarMesa');
        if (!form) return;
        form.addEventListener('submit', e => { e.preventDefault(); this.adicionarMesa(); });
        await this.carregarMesas();

        document.getElementById('listaMesas').addEventListener('click', e => {
            const botaoRemover = e.target.closest('.btn-remover');
            if (botaoRemover) {
                this.removerMesa(botaoRemover.closest('li').dataset.id);
            }
        });
    },

    async carregarMesas() {
        const listaEl = document.getElementById('listaMesas');
        listaEl.innerHTML = '<li class="item-vazio">Carregando...</li>';
        const response = await api('api_mesas.php?gerenciamento=1');

        if (response?.status === 'sucesso' && response.dados.length > 0) {
            listaEl.innerHTML = response.dados.map(mesa => `
                <li data-id="${mesa.id}">
                    <div class="item-info">
                        <span class="item-nome"><i class="fas fa-table"></i> Mesa ${mesa.numero_mesa}</span>
                        <span class="item-valor" style="text-transform: capitalize;">${mesa.status.replace('_', ' ')}</span>
                    </div>
                    <button class="btn-remover"><i class="fas fa-trash"></i></button>
                </li>
            `).join('');
        } else {
            listaEl.innerHTML = '<li class="item-vazio">Nenhuma mesa cadastrada.</li>';
        }
    },

    async adicionarMesa() {
        const numeroMesa = document.getElementById('numeroMesa').value;
        if (!numeroMesa) {
            return mostrarFeedback('Digite o número da mesa!', 'erro');
        }

        const response = await api('api_mesas.php', {
            method: 'POST',
            body: JSON.stringify({ acao: 'adicionar_mesa', numero_mesa: numeroMesa })
        });

        if (response?.status === 'sucesso') {
            mostrarFeedback(response.mensagem);
            document.getElementById('formAdicionarMesa').reset();
            await this.carregarMesas();
        }
    },

    async removerMesa(id) {
        if (!confirm('Tem certeza que deseja remover esta mesa? Apenas mesas disponíveis podem ser removidas.')) return;
        const response = await api(`api_mesas.php?id=${id}`, { method: 'DELETE' });
        if (response?.status === 'sucesso') {
            mostrarFeedback(response.mensagem);
            await this.carregarMesas();
        }
    }
};


// ==========================================================================
//          ROTEADOR E INICIALIZAÇÃO
// ==========================================================================

document.addEventListener('DOMContentLoaded', () => {
    inicializarInterfaceComum();
    const path = window.location.pathname;

    if (path.includes("garcom.php")) pageGarcom.init();
    else if (path.includes("caixa.php")) pageCaixa.init();
    else if (path.includes("estoque.php")) pageEstoque.init();
    else if (path.includes("cardapio.php")) pageCardapio.init();
    else if (path.includes("relatorio.php")) pageRelatorios.init();
    else if (path.includes("configuracoes.php")) pageConfiguracoes.init();
});




