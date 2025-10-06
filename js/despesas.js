// ==========================================================================
//          LÓGICA DA PÁGINA DE DESPESAS (v1)
// ==========================================================================

document.addEventListener('DOMContentLoaded', () => {
    // Garante que o script só rode na página de despesas
    if (!document.getElementById('expense-form')) {
        return;
    }

    const pageDespesas = {
        despesas: [],
        
        async init() {
            this.vincularEventos();
            await this.carregarDespesas();
        },

        vincularEventos() {
            document.getElementById('expense-form').addEventListener('submit', e => {
                e.preventDefault();
                this.adicionarDespesa();
            });

            document.getElementById('busca').addEventListener('input', e => {
                this.renderizarTabela(e.target.value);
            });

            document.getElementById('despesasBody').addEventListener('click', e => {
                const botaoExcluir = e.target.closest('.btn-excluir');
                if (botaoExcluir) {
                    this.removerDespesa(botaoExcluir.dataset.id);
                }
            });
        },

        async carregarDespesas() {
            const response = await api('api_financeiro.php?acao=despesas');
            if (response?.status === 'sucesso') {
                this.despesas = response.dados;
                this.renderizarTabela();
            }
        },

        renderizarTabela(filtro = '') {
            const tbody = document.getElementById('despesasBody');
            const termo = filtro.toLowerCase();

            const despesasFiltradas = this.despesas.filter(d => 
                d.descricao.toLowerCase().includes(termo)
            );

            if (despesasFiltradas.length === 0) {
                tbody.innerHTML = '<tr><td colspan="5" style="text-align:center;">Nenhuma despesa encontrada.</td></tr>';
                return;
            }

            tbody.innerHTML = despesasFiltradas.map(d => `
                <tr>
                    <td>${new Date(d.data + 'T00:00:00').toLocaleDateString('pt-BR')}</td>
                    <td>${d.descricao}</td>
                    <td>${d.categoria}</td>
                    <td>R$ ${parseFloat(d.valor).toFixed(2)}</td>
                    <td class="acoes">
                        <button class="botao btn-excluir" data-id="${d.id}" title="Excluir"><i class="fas fa-trash"></i></button>
                    </td>
                </tr>
            `).join('');
        },

        async adicionarDespesa() {
            const novaDespesa = {
                descricao: document.getElementById('expense-description').value,
                valor: parseFloat(document.getElementById('expense-amount').value),
                categoria: document.getElementById('expense-category').value,
                data: document.getElementById('expense-date').value,
            };

            if (!novaDespesa.descricao || isNaN(novaDespesa.valor) || !novaDespesa.data) {
                mostrarFeedback('Preencha todos os campos da despesa.', 'erro');
                return;
            }

            const response = await api('api_financeiro.php', {
                method: 'POST',
                headers: { 'Content-Type': 'application/json' },
                body: JSON.stringify(novaDespesa)
            });

            if (response?.status === 'sucesso') {
                mostrarFeedback('Despesa adicionada com sucesso!', 'sucesso');
                document.getElementById('expense-form').reset();
                await this.carregarDespesas();
            }
        },

        async removerDespesa(id) {
            if (!confirm('Tem certeza que deseja excluir esta despesa?')) return;

            const response = await api(`api_financeiro.php?id=${id}`, { method: 'DELETE' });

            if (response?.status === 'sucesso') {
                mostrarFeedback('Despesa removida com sucesso!');
                await this.carregarDespesas();
            }
        }
    };

    pageDespesas.init();
});