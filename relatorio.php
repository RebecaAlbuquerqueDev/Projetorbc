<?php
require 'verifica_login.php';
require 'conexao.php';

// A busca de funcionários foi removida daqui, pois não é mais necessária nesta página.
?>
<!DOCTYPE html>
<html lang="pt-br">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Financeiro - Restaurante</title>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0-beta3/css/all.min.css">
    <link rel="stylesheet" href="css/relatorios.css">
    <script src="https://cdn.jsdelivr.net/npm/chart.js"></script>

    <script>
        const usuarioLogado = {
            id: "<?php echo htmlspecialchars($_SESSION['usuario_id']); ?>",
            username: "<?php echo htmlspecialchars($_SESSION['usuario_username']); ?>",
            tipo: "<?php echo htmlspecialchars($_SESSION['usuario_tipo']); ?>"
        };
    </script>
    <style>
        .filtros-tipo .botao {
            background-color: #f1f1f1;
            color: var(--cor-texto-principal);
        }
        .filtros-tipo .botao.ativo {
            background-color: var(--cor-primaria);
            color: #fff;
        }
    </style>
</head>
<body>
    <div id="sidebar" class="sidebar"></div>
    <button id="menuButton" class="menu-button"><i class="fas fa-bars"></i></button>

    <div class="container">
        <h1><i class="fas fa-chart-line"></i> Financeiro</h1>

        <div class="filtros-container">
            <div class="filtros-relatorio" style="text-align: center; margin-bottom: 15px; display: flex; justify-content: center; gap: 10px; flex-wrap: wrap;">
                <button class="botao" data-periodo="hoje">Hoje</button>
                <button class="botao" data-periodo="semana">Últimos 7 dias</button>
                <button class="botao ativo" data-periodo="mes">Últimos 30 dias</button>
                <button class="botao" data-periodo="mes_atual">Este Mês</button>
            </div>

            <div class="filtros-tipo" style="text-align: center; margin-bottom: 15px; display: flex; justify-content: center; gap: 10px; flex-wrap: wrap;">
                <button class="botao ativo" data-tipo="todos">Todos</button>
                <button class="botao" data-tipo="receita">Receitas</button>
                <button class="botao" data-tipo="despesa">Despesas</button>
            </div>
            
            <div class="filtros-data" style="text-align: center; margin-bottom: 25px; display: flex; justify-content: center; align-items: center; gap: 10px; flex-wrap: wrap;">
                <div class="form-group">
                    <label for="data_inicio">De:</label>
                    <input type="date" id="data_inicio" class="input-estilo" style="padding: 8px;">
                </div>
                <div class="form-group">
                    <label for="data_fim">Até:</label>
                    <input type="date" id="data_fim" class="input-estilo" style="padding: 8px;">
                </div>
                <button class="botao" id="btnFiltrarPeriodo"><i class="fas fa-filter"></i> Filtrar por Período</button>
            </div>
        </div>


        <div class="acoes-relatorio" style="text-align: center; margin-bottom: 25px;">
            <a href="gerar_relatorio.php" class="botao" target="_blank">
                <i class="fas fa-file-alt"></i> Gerar Relatório em TXT
            </a>
        </div>

        <div class="financeiro-row">
            <div class="financeiro-col">
                <div class="financeiro-card">
                    <h4><i class="fas fa-dollar-sign"></i> Receita (Últimos 30 dias)</h4>
                    <p id="summary-revenue">R$ 0,00</p>
                </div>
            </div>
            <div class="financeiro-col">
                <div class="financeiro-card">
                    <h4><i class="fas fa-arrow-down"></i> Despesas (Últimos 30 dias)</h4>
                    <p id="summary-expenses">R$ 0,00</p>
                </div>
            </div>
            <div class="financeiro-col">
                <div class="financeiro-card">
                    <h4><i class="fas fa-balance-scale"></i> Lucro (Últimos 30 dias)</h4>
                    <p id="summary-profit">R$ 0,00</p>
                </div>
            </div>
        </div>

        <div class="financeiro-row">
            <div class="financeiro-full-col">
                <div class="financeiro-card">
                    <h5><i class="fas fa-chart-bar"></i> Desempenho de Receita (Últimos 15 dias)</h5>
                    <div class="chart-container">
                        <canvas id="revenueChart"></canvas>
                    </div>
                </div>
            </div>
        </div>
        
         <div class="financeiro-row" style="margin-top: 20px;">
            <div class="financeiro-full-col">
                <div class="financeiro-card">
                    <h5><i class="fas fa-history"></i> Histórico de Transações</h5>
                    <div id="transactions-container">
                        </div>
                </div>
            </div>
        </div>

    </div>

<script src="js/scripts.js" defer></script>
<script src="js/financeiro.js" defer></script>
</body>
</html>