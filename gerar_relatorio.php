<?php
// Arquivo: gerar_relatorio.php
require 'conexao.php';
require 'verifica_login.php';

// Apenas admin e gerente podem gerar relatórios
if (!in_array($_SESSION['usuario_tipo'], ['admin', 'gerente'])) {
    die('Acesso negado.');
}

try {
    // --- BUSCAR DADOS ---
    // 1. Receitas de Vendas
    $stmt_vendas = $pdo->query("
        SELECT 
            CONCAT('Venda - Mesa ', m.numero_mesa) as descricao,
            v.valor_total as valor, 
            'receita' as tipo, 
            DATE(v.data_venda) as data
        FROM vendas v
        JOIN pedidos p ON v.id_pedido = p.id 
        JOIN mesas m ON p.id_mesa = m.id
    ");
    $receitas = $stmt_vendas->fetchAll(PDO::FETCH_ASSOC);

    // 2. Despesas Manuais
    $stmt_despesas = $pdo->query("
        SELECT 
            descricao, 
            valor, 
            'despesa' as tipo, 
            data
        FROM despesas
    ");
    $despesas_manuais = $stmt_despesas->fetchAll(PDO::FETCH_ASSOC);

    // 3. Despesa com Salários
    $total_salarios = $pdo->query("SELECT SUM(salario) FROM funcionarios")->fetchColumn();
    $despesa_salario = [
        'descricao' => 'Salário dos Funcionários (Mensal)',
        'valor' => (float)$total_salarios,
        'tipo' => 'despesa',
        'data' => date('Y-m-d') // Data atual para referência
    ];

    // Junta todas as transações
    $transacoes = array_merge($receitas, $despesas_manuais, [$despesa_salario]);

    // Ordena por data
    usort($transacoes, fn($a, $b) => strtotime($b['data']) - strtotime($a['data']));

    // --- GERAR CONTEÚDO DO ARQUIVO DE TEXTO ---
    $nome_restaurante = $pdo->query("SELECT valor FROM configuracoes WHERE chave = 'nome_restaurante'")->fetchColumn();
    $data_geracao = date('d/m/Y H:i:s');
    
    $conteudo = "======================================================\n";
    $conteudo .= "      RELATÓRIO FINANCEIRO - " . ($nome_restaurante ?: 'Sistema') . "\n";
    $conteudo .= "======================================================\n\n";
    $conteudo .= "Gerado em: " . $data_geracao . "\n";
    $conteudo .= "------------------------------------------------------\n\n";
    
    $total_receitas = 0;
    $total_despesas = 0;

    $conteudo .= "LISTA DE TRANSAÇÕES:\n\n";
    foreach($transacoes as $t) {
        $data_fmt = date('d/m/Y', strtotime($t['data']));
        $valor_fmt = number_format((float)$t['valor'], 2, ',', '.');
        $tipo_str = strtoupper($t['tipo']);
        
        $conteudo .= "Data: " . $data_fmt . "\n";
        $conteudo .= "Tipo: " . $tipo_str . "\n";
        $conteudo .= "Descrição: " . $t['descricao'] . "\n";
        $conteudo .= "Valor: R$ " . ($t['tipo'] === 'despesa' ? '-' : '') . $valor_fmt . "\n";
        $conteudo .= "------------------------------------------------------\n";

        if ($t['tipo'] === 'receita') {
            $total_receitas += (float)$t['valor'];
        } else {
            $total_despesas += (float)$t['valor'];
        }
    }

    $lucro = $total_receitas - $total_despesas;

    $conteudo .= "\n======================================================\n";
    $conteudo .= "                     RESUMO TOTAL\n";
    $conteudo .= "======================================================\n";
    $conteudo .= "Total de Receitas: R$ " . number_format($total_receitas, 2, ',', '.') . "\n";
    $conteudo .= "Total de Despesas: R$ -" . number_format($total_despesas, 2, ',', '.') . "\n";
    $conteudo .= "Lucro / Prejuízo:  R$ " . number_format($lucro, 2, ',', '.') . "\n";
    $conteudo .= "======================================================\n";


    // --- CONFIGURAR HEADERS PARA DOWNLOAD ---
    header('Content-Type: text/plain; charset=utf-8');
    header('Content-Disposition: attachment; filename="relatorio_financeiro_'.date('Y-m-d').'.txt"');
    header('Pragma: no-cache');
    header('Expires: 0');

    // Envia o conteúdo para o navegador
    echo $conteudo;
    exit;

} catch (Exception $e) {
    // Em caso de erro, exibe uma mensagem simples
    header('Content-Type: text/plain');
    die("Erro ao gerar o relatório: " . $e->getMessage());
}
?>