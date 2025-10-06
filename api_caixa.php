<?php
// Arquivo: api_caixa.php
header('Content-Type: application/json');
require 'conexao.php';
require 'verifica_login.php'; 

$metodo = $_SERVER['REQUEST_METHOD'];
$caixaId = $_SESSION['usuario_id'];

// Apenas usuários do tipo 'caixa' ou 'admin' podem finalizar pagamentos
if (!in_array($_SESSION['usuario_tipo'], ['caixa', 'admin', 'gerente'])) {
    http_response_code(403);
    echo json_encode(['status' => 'erro', 'mensagem' => 'Acesso negado.']);
    exit;
}

try {
    if ($metodo === 'POST') {
        $dados = json_decode(file_get_contents('php://input'), true);
        
        if (isset($dados['acao']) && $dados['acao'] === 'finalizar_pagamento') {
            $mesaId = $dados['mesaId'] ?? 0;
            $formaPagamento = $dados['formaPagamento'] ?? '';
            $aplicarTaxa = filter_var($dados['aplicarTaxa'] ?? false, FILTER_VALIDATE_BOOLEAN);

            if (!$mesaId || empty($formaPagamento)) {
                throw new Exception("Dados incompletos para finalizar o pagamento.");
            }

            $pdo->beginTransaction();

            // Pega o pedido que está 'aberto' para a mesa especificada
            $stmt_pedido = $pdo->prepare("SELECT id FROM pedidos WHERE id_mesa = :id_mesa AND status = 'aberto'");
            $stmt_pedido->execute(['id_mesa' => $mesaId]);
            $pedido = $stmt_pedido->fetch();

            if (!$pedido) {
                throw new Exception('Pedido não encontrado ou já finalizado para esta mesa.');
            }
            $pedidoId = $pedido['id'];

            // Calcula o valor total a partir dos itens do pedido
            $stmt_total = $pdo->prepare("SELECT SUM(preco_venda_registro * quantidade) as total FROM pedido_itens WHERE id_pedido = :id_pedido");
            $stmt_total->execute(['id_pedido' => $pedidoId]);
            $valorTotal = $stmt_total->fetchColumn() ?? 0;

            // Aplica a taxa de serviço se a opção foi marcada
            if ($aplicarTaxa) {
                $stmt_taxa = $pdo->query("SELECT valor FROM configuracoes WHERE chave = 'taxa_servico'");
                $taxa_servico_percentual = $stmt_taxa->fetchColumn();
                if ($taxa_servico_percentual > 0) {
                    $valorTotal *= (1 + ($taxa_servico_percentual / 100));
                }
            }
            
            // Insere o registro na tabela de vendas
            $stmt_venda = $pdo->prepare(
                "INSERT INTO vendas (id_pedido, valor_total, forma_pagamento, id_funcionario_caixa) 
                 VALUES (:id_pedido, :valor_total, :forma_pagamento, :id_caixa)"
            );
            $stmt_venda->execute([
                'id_pedido' => $pedidoId, 
                'valor_total' => $valorTotal, 
                'forma_pagamento' => $formaPagamento, 
                'id_caixa' => $caixaId
            ]);
            
            // Atualiza o status do pedido para 'finalizado'
            $stmt_fecha_pedido = $pdo->prepare(
                "UPDATE pedidos SET status = 'finalizado', valor_total = :valor_total, data_fechamento = NOW() 
                 WHERE id = :id_pedido"
            );
            $stmt_fecha_pedido->execute(['valor_total' => $valorTotal, 'id_pedido' => $pedidoId]);

            // Libera a mesa, deixando-a 'disponivel' novamente
            $stmt_libera_mesa = $pdo->prepare(
                "UPDATE mesas SET status = 'disponivel', id_funcionario_garcom = NULL WHERE id = :id_mesa"
            );
            $stmt_libera_mesa->execute(['id_mesa' => $mesaId]);
            
            $pdo->commit();
            echo json_encode(['status' => 'sucesso', 'mensagem' => 'Pagamento finalizado com sucesso!']);
        } else {
             throw new Exception('Ação inválida ou não fornecida.');
        }

    } else {
        http_response_code(405); // Método não permitido
        echo json_encode(['status' => 'erro', 'mensagem' => 'Método inválido.']);
    }

} catch (Exception $e) {
     if ($pdo->inTransaction()) $pdo->rollBack();
     http_response_code(500);
     echo json_encode(['status' => 'erro', 'mensagem' => 'Erro no servidor: ' . $e->getMessage()]);
}
?>