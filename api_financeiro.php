<?php
// Arquivo: api_financeiro.php
header('Content-Type: application/json');
require 'conexao.php';
require 'verifica_login.php';

$metodo = $_SERVER['REQUEST_METHOD'];
$acao = $_GET['acao'] ?? '';
$dados = json_decode(file_get_contents('php://input'), true);

try {
    if ($metodo === 'GET') {
        // AÇÃO PARA BUSCAR APENAS DESPESAS MANUAIS
        if ($acao === 'despesas') {
            $stmt_despesas = $pdo->query("
                SELECT id, descricao, valor, categoria, data
                FROM despesas 
                WHERE origem = 'manual'
                ORDER BY data DESC
            ");
            $despesas = $stmt_despesas->fetchAll(PDO::FETCH_ASSOC);
            echo json_encode(['status' => 'sucesso', 'dados' => $despesas]);
            exit;
        }
        
        // AÇÃO PARA BUSCAR TRANSAÇÕES GERAIS (RELATÓRIOS)
        if ($acao === 'transacoes') {
            $periodo = $_GET['periodo'] ?? null;
            $data_inicio = $_GET['data_inicio'] ?? null;
            $data_fim = $_GET['data_fim'] ?? null;

            $where_vendas = "";
            $where_despesas = "";
            $params_vendas = [];
            $params_despesas = [];

            if ($data_inicio && $data_fim) {
                $where_vendas = " WHERE DATE(v.data_venda) BETWEEN :inicio AND :fim ";
                $where_despesas = " WHERE DATE(data) BETWEEN :inicio AND :fim ";
                $params_vendas = ['inicio' => $data_inicio, 'fim' => $data_fim];
                $params_despesas = ['inicio' => $data_inicio, 'fim' => $data_fim];
            } else {
                switch ($periodo) {
                    case 'hoje':
                        $where_vendas = " WHERE DATE(v.data_venda) = CURDATE() ";
                        $where_despesas = " WHERE DATE(data) = CURDATE() ";
                        break;
                    case 'semana':
                        $where_vendas = " WHERE v.data_venda >= CURDATE() - INTERVAL 7 DAY ";
                        $where_despesas = " WHERE data >= CURDATE() - INTERVAL 7 DAY ";
                        break;
                    case 'mes_atual':
                        $where_vendas = " WHERE YEAR(v.data_venda) = YEAR(CURDATE()) AND MONTH(v.data_venda) = MONTH(CURDATE()) ";
                        $where_despesas = " WHERE YEAR(data) = YEAR(CURDATE()) AND MONTH(data) = MONTH(CURDATE()) ";
                        break;
                    case 'mes':
                    default:
                        $where_vendas = " WHERE v.data_venda >= CURDATE() - INTERVAL 30 DAY ";
                        $where_despesas = " WHERE data >= CURDATE() - INTERVAL 30 DAY ";
                        break;
                }
            }


             // 1. Receitas de Vendas
            $stmt_vendas = $pdo->prepare("
                SELECT 
                    CONCAT('Venda - Mesa ', m.numero_mesa, ' (Pedido #', p.id, ')') AS descricao,
                    v.valor_total as valor, 
                    'receita' as tipo, 
                    DATE(v.data_venda) as data,
                    'automatico' as origem,
                    v.id
                FROM vendas v
                JOIN pedidos p ON v.id_pedido = p.id 
                JOIN mesas m ON p.id_mesa = m.id
                {$where_vendas}
            ");
            $stmt_vendas->execute($params_vendas);
            $receitas = $stmt_vendas->fetchAll(PDO::FETCH_ASSOC);

            // 2. Despesas Manuais
            $stmt_despesas = $pdo->prepare("
                SELECT 
                    descricao, 
                    valor, 
                    'despesa' as tipo, 
                    data,
                    'manual' as origem,
                    id,
                    categoria
                FROM despesas
                {$where_despesas}
            ");
            $stmt_despesas->execute($params_despesas);
            $despesas_manuais = $stmt_despesas->fetchAll(PDO::FETCH_ASSOC);
            
             // 3. Despesa com Salários (virtual, não salva no banco)
            $transacoes = array_merge($receitas, $despesas_manuais);
            
            // Adiciona salário apenas se for um período que represente um mês
            if ($periodo === 'mes_atual' || $periodo === 'mes'){
                $total_salarios = $pdo->query("SELECT SUM(salario) FROM funcionarios")->fetchColumn();
                $despesa_salario = [
                    'descricao' => 'Salário dos Funcionários (Estimativa Mensal)',
                    'valor' => (float)$total_salarios,
                    'tipo' => 'despesa',
                    'data' => date('Y-m-d'), 
                    'origem' => 'automatico',
                    'id' => null,
                    'categoria' => 'Recursos Humanos'
                ];
                $transacoes[] = $despesa_salario;
            }
            

            // Ordena por data
            usort($transacoes, fn($a, $b) => strtotime($b['data']) - strtotime($a['data']));

            echo json_encode(['status' => 'sucesso', 'dados' => $transacoes]);
        } 
        // AÇÃO PARA O HISTÓRICO DO CAIXA (MODIFICADA)
        elseif ($acao === 'historico_caixa') {
            $periodo = $_GET['periodo'] ?? 'hoje';
            $where = " WHERE DATE(v.data_venda) = CURDATE() ";
            if ($periodo === 'ontem') {
                $where = " WHERE DATE(v.data_venda) = CURDATE() - INTERVAL 1 DAY ";
            } elseif ($periodo === 'semana') {
                 $where = " WHERE v.data_venda >= CURDATE() - INTERVAL 7 DAY ";
            }
            
            $sql = "SELECT v.id, v.id_pedido, v.valor_total, v.data_venda, m.numero_mesa, g.username as garcom
                    FROM vendas v
                    JOIN pedidos p ON v.id_pedido = p.id
                    JOIN mesas m ON p.id_mesa = m.id
                    LEFT JOIN funcionarios g ON p.id_funcionario_garcom = g.id
                    {$where}
                    ORDER BY v.data_venda DESC";
            
            $stmt = $pdo->prepare($sql);
            $stmt->execute();
            $vendas = $stmt->fetchAll();

            // Para cada venda, buscar os itens
            foreach($vendas as $key => $venda) {
                $stmt_itens = $pdo->prepare("
                    SELECT pi.quantidade, c.nome, pi.preco_venda_registro 
                    FROM pedido_itens pi
                    JOIN cardapio c ON pi.id_cardapio = c.id
                    WHERE pi.id_pedido = :id_pedido
                ");
                $stmt_itens->execute(['id_pedido' => $venda['id_pedido']]);
                $vendas[$key]['itens'] = $stmt_itens->fetchAll();
            }

            echo json_encode(['status' => 'sucesso', 'dados' => $vendas]);
        }
    }
    // LÓGICA PARA ADICIONAR DESPESAS MANUAIS
    elseif ($metodo === 'POST') {
        if (!isset($dados['descricao'], $dados['valor'], $dados['data'], $dados['categoria'])) {
            throw new Exception('Dados da despesa incompletos.');
        }
        $sql = "INSERT INTO despesas (descricao, valor, data, categoria, id_funcionario_lancamento) VALUES (:desc, :val, :data, :cat, :id_func)";
        $stmt = $pdo->prepare($sql);
        $stmt->execute([
            'desc' => $dados['descricao'],
            'val' => $dados['valor'],
            'data' => $dados['data'],
            'cat' => $dados['categoria'],
            'id_func' => $_SESSION['usuario_id'] // Adiciona o ID do usuário da sessão
        ]);
        echo json_encode(['status' => 'sucesso', 'mensagem' => 'Despesa adicionada!']);
    }
    // LÓGICA PARA REMOVER DESPESAS MANUAIS
    elseif ($metodo === 'DELETE') {
        $id = $_GET['id'] ?? 0;
        if (!$id) throw new Exception('ID não fornecido.');
        // Garante que só se pode apagar despesas manuais
        $stmt = $pdo->prepare("DELETE FROM despesas WHERE id = :id AND origem = 'manual'");
        $stmt->execute(['id' => $id]);
        if ($stmt->rowCount() > 0) {
            echo json_encode(['status' => 'sucesso', 'mensagem' => 'Despesa removida!']);
        } else {
            throw new Exception('Despesa não encontrada ou não é manual.');
        }
    }
    
} catch (Exception $e) {
    http_response_code(500);
    echo json_encode(['status' => 'erro', 'mensagem' => $e->getMessage()]);
}
?>