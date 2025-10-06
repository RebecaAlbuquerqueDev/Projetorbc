// ==========================================================================
//          LÓGICA DO PAINEL FINANCEIRO (v3 - Filtro de tipo)
// ==========================================================================

document.addEventListener('DOMContentLoaded', () => {
    // Garante que o script só rode na página de relatórios
    if (!document.getElementById('revenueChart')) {
        return;
    }

    // --- ELEMENTOS DO DOM ---
    const btnFiltrarPeriodo = document.getElementById('btnFiltrarPeriodo');

    // --- VARIÁVEIS GLOBAIS ---
    let revenueChartInstance = null;
    let todasTransacoes = []; // Armazena todas as transações da API
    let tipoFiltro = 'todos'; // 'todos', 'receita', ou 'despesa'

    // --- FUNÇÃO PRINCIPAL ---
    async function inicializarPainel() {
        // Carrega todos os dados na tela com o período padrão 'mes'
        await carregarDadosFinanceiros({ periodo: 'mes' });

        // Adiciona eventos aos botões de filtro rápido de período
        document.querySelectorAll('.filtros-relatorio .botao').forEach(button => {
            button.addEventListener('click', (e) => {
                const periodo = e.currentTarget.dataset.periodo;
                document.querySelectorAll('.filtros-relatorio .botao, #btnFiltrarPeriodo').forEach(btn => btn.classList.remove('ativo'));
                e.currentTarget.classList.add('ativo');
                carregarDadosFinanceiros({ periodo: periodo });
            });
        });

        // Adiciona evento ao botão de filtrar por data
        if(btnFiltrarPeriodo) {
            btnFiltrarPeriodo.addEventListener('click', () => {
                 const dataInicio = document.getElementById('data_inicio').value;
                 const dataFim = document.getElementById('data_fim').value;
                 
                 if (!dataInicio || !dataFim) {
                     mostrarFeedback('Por favor, selecione as duas datas.', 'erro');
                     return;
                 }
                 
                 document.querySelectorAll('.filtros-relatorio .botao').forEach(btn => btn.classList.remove('ativo'));
                 btnFiltrarPeriodo.classList.add('ativo');
                 carregarDadosFinanceiros({ data_inicio: dataInicio, data_fim: dataFim });
            });
        }

        // Adiciona eventos aos novos botões de filtro de tipo
        document.querySelectorAll('.filtros-tipo .botao').forEach(button => {
            button.addEventListener('click', (e) => {
                document.querySelectorAll('.filtros-tipo .botao').forEach(btn => btn.classList.remove('ativo'));
                e.currentTarget.classList.add('ativo');
                tipoFiltro = e.currentTarget.dataset.tipo;
                renderizarDadosFiltrados(); // Renderiza novamente com o novo filtro
            });
        });
    }

    // --- LÓGICA DE DADOS (API) ---
    async function carregarDadosFinanceiros(params) {
        
        let queryString = 'acao=transacoes';
        if (params.periodo) {
            queryString += `&periodo=${params.periodo}`;
        } else if (params.data_inicio && params.data_fim) {
            queryString += `&data_inicio=${params.data_inicio}&data_fim=${params.data_fim}`;
        }
        
        const response = await api(`api_financeiro.php?${queryString}`);
        if (response && response.status === 'sucesso') {
            todasTransacoes = response.dados; // Armazena os dados brutos
            renderizarDadosFiltrados(params); // Renderiza com base nos filtros atuais
        }
    }

    // --- RENDERIZAÇÃO NA TELA ---
    function renderizarDadosFiltrados(params = {}) {
        let transacoesFiltradas = todasTransacoes;

        if (tipoFiltro !== 'todos') {
            transacoesFiltradas = todasTransacoes.filter(t => t.tipo === tipoFiltro);
        }

        carregarResumos(todasTransacoes, params); // Resumos são sempre baseados em TUDO
        renderizarGraficoReceita(todasTransacoes); // Gráfico é sempre de receita
        renderizarHistorico(transacoesFiltradas); // Tabela é filtrada
    }


    function carregarResumos(transacoes, params) {
        const receita = transacoes
            .filter(t => t.tipo === 'receita')
            .reduce((sum, t) => sum + parseFloat(t.valor), 0);

        const despesas = transacoes
            .filter(t => t.tipo === 'despesa')
            .reduce((sum, t) => sum + parseFloat(t.valor), 0);

        const lucro = receita - despesas;
        
        let periodoTexto = 'Personalizado';
         if (Object.keys(params).length > 0) {
            if (params.periodo) {
               periodoTexto = {
                    'hoje': 'Hoje',
                    'semana': 'Últimos 7 dias',
                    'mes': 'Últimos 30 dias',
                    'mes_atual': 'Este Mês'
                }[params.periodo];
            } else if (params.data_inicio && params.data_fim) {
                const inicio = new Date(params.data_inicio + 'T00:00:00').toLocaleDateString('pt-BR');
                const fim = new Date(params.data_fim + 'T00:00:00').toLocaleDateString('pt-BR');
                periodoTexto = `${inicio} a ${fim}`;
            }
        } else {
             const periodoAtivo = document.querySelector('.filtros-relatorio .botao.ativo')?.dataset.periodo;
             if(periodoAtivo){
                 periodoTexto = { 'hoje': 'Hoje', 'semana': 'Últimos 7 dias', 'mes': 'Últimos 30 dias', 'mes_atual': 'Este Mês' }[periodoAtivo];
             }
        }

        document.querySelector('#summary-revenue').parentElement.querySelector('h4').innerHTML = `<i class="fas fa-dollar-sign"></i> Receita (${periodoTexto})`;
        document.querySelector('#summary-expenses').parentElement.querySelector('h4').innerHTML = `<i class="fas fa-arrow-down"></i> Despesas (${periodoTexto})`;
        document.querySelector('#summary-profit').parentElement.querySelector('h4').innerHTML = `<i class="fas fa-balance-scale"></i> Lucro (${periodoTexto})`;


        document.getElementById('summary-revenue').textContent = `R$ ${receita.toFixed(2)}`;
        document.getElementById('summary-expenses').textContent = `R$ ${despesas.toFixed(2)}`;
        document.getElementById('summary-profit').textContent = `R$ ${lucro.toFixed(2)}`;
        document.getElementById('summary-profit').style.color = lucro >= 0 ? '#27ae60' : '#e74c3c';
    }

    function renderizarGraficoReceita(transacoes) {
        const hoje = new Date();
        const labels = [];
        const data = [];

        for (let i = 0; i < 15; i++) {
            const dia = new Date();
            dia.setDate(hoje.getDate() - i);
            const diaFormatado = dia.toISOString().split('T')[0];
            labels.unshift(dia.toLocaleString('pt-BR', { day: '2-digit', month: '2-digit' }));

            const receitaDoDia = transacoes
                .filter(t => t.data === diaFormatado && t.tipo === 'receita')
                .reduce((sum, t) => sum + parseFloat(t.valor), 0);
            data.unshift(receitaDoDia);
        }

        const ctx = document.getElementById('revenueChart').getContext('2d');
        if (revenueChartInstance) {
            revenueChartInstance.destroy();
        }

        revenueChartInstance = new Chart(ctx, {
            type: 'bar',
            data: {
                labels: labels,
                datasets: [{
                    label: 'Receita Diária',
                    data: data,
                    backgroundColor: 'rgba(52, 152, 219, 0.7)',
                    borderColor: 'rgba(52, 152, 219, 1)',
                    borderWidth: 1
                }]
            },
            options: {
                responsive: true,
                maintainAspectRatio: false,
                scales: {
                    y: { beginAtZero: true, ticks: { callback: (value) => `R$ ${value}` } }
                }
            }
        });
    }

    function renderizarHistorico(transacoes) {
        const container = document.getElementById('transactions-container');
        if (!container) return;
        container.innerHTML = '';

        if (transacoes.length === 0) {
            container.innerHTML = '<p>Nenhuma transação encontrada para o filtro selecionado.</p>';
            return;
        }

        const table = document.createElement('table');
        table.className = 'tabela-financeiro';
        table.innerHTML = `
            <thead>
                <tr>
                    <th>Data</th>
                    <th>Descrição</th>
                    <th>Categoria</th>
                    <th>Valor</th>
                    <th>Origem</th>
                </tr>
            </thead>
            <tbody>
                ${transacoes.map(t => `
                    <tr class="${t.tipo === 'receita' ? 'linha-receita' : 'linha-despesa'}">
                        <td>${new Date(t.data + 'T00:00:00').toLocaleDateString('pt-BR')}</td>
                        <td>${t.descricao}</td>
                        <td>${t.categoria || 'N/A'}</td>
                        <td>R$ ${parseFloat(t.valor).toFixed(2)}</td>
                        <td>
                            ${t.origem === 'manual' ? 'Manual' : 'Automático'}
                        </td>
                    </tr>
                `).join('')}
            </tbody>
        `;

        container.appendChild(table);
    }

    // Inicia o painel
    inicializarPainel();
});