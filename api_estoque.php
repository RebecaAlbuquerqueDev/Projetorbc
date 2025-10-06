<?php
// Arquivo: api_estoque.php
header('Content-Type: application/json');
require 'conexao.php';

$metodo = $_SERVER['REQUEST_METHOD'];
$dados = json_decode(file_get_contents('php://input'), true);

try {
    switch ($metodo) {
        case 'GET':
            $stmt = $pdo->query("SELECT id, nome, quantidade_atual as quantidade, unidade_medida as unidade, custo_unitario as valor, data_validade as validade, fornecedor FROM estoque ORDER BY nome ASC");
            $estoque = $stmt->fetchAll();
            echo json_encode(['status' => 'sucesso', 'dados' => $estoque]);
            break;

        case 'POST': // Adicionar ou Editar
            $id = $dados['id'] ?? null;
            $sql = $id
                ? "UPDATE estoque SET nome = :nome, quantidade_atual = :quantidade, unidade_medida = :unidade, custo_unitario = :valor, data_validade = :validade, fornecedor = :fornecedor WHERE id = :id"
                : "INSERT INTO estoque (nome, quantidade_atual, unidade_medida, custo_unitario, data_validade, fornecedor) VALUES (:nome, :quantidade, :unidade, :valor, :validade, :fornecedor)";

            $stmt = $pdo->prepare($sql);
            $params = [
                'nome' => $dados['nome'],
                'quantidade' => $dados['quantidade'],
                'unidade' => $dados['unidade'],
                'valor' => $dados['valor'],
                'validade' => empty($dados['validade']) ? null : $dados['validade'],
                'fornecedor' => $dados['fornecedor']
            ];
            if ($id) $params['id'] = $id;

            $stmt->execute($params);
            $novoId = $id ?: $pdo->lastInsertId();

            echo json_encode(['status' => 'sucesso', 'mensagem' => 'Item salvo!', 'id' => $novoId]);
            break;

        case 'DELETE':
            $id = $_GET['id'] ?? 0;
            if (!$id) throw new Exception('ID não fornecido.');
            $stmt = $pdo->prepare("DELETE FROM estoque WHERE id = :id");
            $stmt->execute(['id' => $id]);
            echo json_encode(['status' => 'sucesso', 'mensagem' => 'Item excluído!']);
            break;

        case 'PUT': // Ação específica para remover quantidade
             if (isset($dados['acao']) && $dados['acao'] === 'remover_qtd') {
                $id = $dados['id'];
                $qtdRemover = $dados['quantidade'];

                // Transação para garantir consistência
                $pdo->beginTransaction();
                $stmt_select = $pdo->prepare("SELECT quantidade_atual FROM estoque WHERE id = :id FOR UPDATE");
                $stmt_select->execute(['id' => $id]);
                $item = $stmt_select->fetch();

                if ($item['quantidade_atual'] < $qtdRemover) {
                    $pdo->rollBack();
                    echo json_encode(['status' => 'erro', 'mensagem' => 'Quantidade insuficiente em estoque!']);
                    exit;
                }

                $stmt_update = $pdo->prepare("UPDATE estoque SET quantidade_atual = quantidade_atual - :qtd WHERE id = :id");
                $stmt_update->execute(['qtd' => $qtdRemover, 'id' => $id]);
                $pdo->commit();

                echo json_encode(['status' => 'sucesso', 'mensagem' => 'Quantidade removida!']);
             }
            break;

        default:
            http_response_code(405);
            echo json_encode(['status' => 'erro', 'mensagem' => 'Método não permitido.']);
            break;
    }
} catch (Exception $e) {
    if($pdo->inTransaction()) $pdo->rollBack();
    http_response_code(500);
    echo json_encode(['status' => 'erro', 'mensagem' => $e->getMessage()]);
}
?>