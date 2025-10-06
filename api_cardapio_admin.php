<?php
// Arquivo: api_cardapio_admin.php
header('Content-Type: application/json');
require 'conexao.php';
session_start();

// Proteção básica: apenas admin e gerente podem modificar o cardápio
if (!isset($_SESSION['usuario_tipo']) || !in_array($_SESSION['usuario_tipo'], ['admin', 'gerente'])) {
    http_response_code(403);
    echo json_encode(['status' => 'erro', 'mensagem' => 'Acesso negado.']);
    exit;
}

$metodo = $_SERVER['REQUEST_METHOD'];
$dados = json_decode(file_get_contents('php://input'), true);

try {
    switch ($metodo) {
        case 'GET':
            // Se um ID for passado, busca apenas o item
            if(isset($_GET['id'])) {
                $id = $_GET['id'];
                $stmt_item = $pdo->prepare("SELECT * FROM cardapio WHERE id = :id");
                $stmt_item->execute(['id' => $id]);
                $item = $stmt_item->fetch();

                if(!$item) throw new Exception('Item não encontrado.');
                
                echo json_encode(['status' => 'sucesso', 'dados' => $item]);

            } else { // Senão, busca a lista geral
                $stmt = $pdo->query("SELECT id, nome, descricao, preco_venda, categoria, disponivel FROM cardapio ORDER BY nome ASC");
                $cardapio = $stmt->fetchAll();
                echo json_encode(['status' => 'sucesso', 'dados' => $cardapio]);
            }
            break;

        case 'POST': // Adicionar ou Editar
            if (!isset($dados['nome']) || !isset($dados['preco']) || !isset($dados['categoria'])) {
                 throw new Exception('Dados incompletos.');
            }

            $id = $dados['id'] ?? null;
            if ($id) { // Editar
                $sql = "UPDATE cardapio SET nome = :nome, descricao = :descricao, preco_venda = :preco, categoria = :categoria, disponivel = :disponivel WHERE id = :id";
            } else { // Inserir
                $sql = "INSERT INTO cardapio (nome, descricao, preco_venda, categoria, disponivel) VALUES (:nome, :descricao, :preco, :categoria, :disponivel)";
            }

            $stmt = $pdo->prepare($sql);
            $params = [
                'nome' => $dados['nome'],
                'descricao' => $dados['descricao'] ?? null,
                'preco' => $dados['preco'],
                'categoria' => $dados['categoria'],
                'disponivel' => $dados['disponivel'] ? 1 : 0
            ];
            if ($id) $params['id'] = $id;

            $stmt->execute($params);
            $cardapioId = $id ?: $pdo->lastInsertId();

            echo json_encode(['status' => 'sucesso', 'mensagem' => 'Item salvo com sucesso!', 'id' => $cardapioId]);
            break;

        case 'DELETE':
            $id = $_GET['id'] ?? 0;
            if (!$id) throw new Exception('ID não fornecido.');

            $stmt = $pdo->prepare("DELETE FROM cardapio WHERE id = :id");
            $stmt->execute(['id' => $id]);

            if ($stmt->rowCount() > 0) {
                 echo json_encode(['status' => 'sucesso', 'mensagem' => 'Item excluído!']);
            } else {
                 throw new Exception('Item não encontrado.');
            }
            break;

        default:
            http_response_code(405);
            echo json_encode(['status' => 'erro', 'mensagem' => 'Método não permitido.']);
            break;
    }
} catch (Exception $e) {
    http_response_code(500);
    echo json_encode(['status' => 'erro', 'mensagem' => $e->getMessage()]);
}
?>