<?php
// Arquivo: api_pedidos.php
header('Content-Type: application/json');
require 'conexao.php';
session_start();

$metodo = $_SERVER['REQUEST_METHOD'];
$dados = json_decode(file_get_contents('php://input'), true);
$garcomId = $_SESSION['usuario_id'] ?? 0;

if (!$garcomId) {
    http_response_code(403);
    echo json_encode(['status' => 'erro', 'mensagem' => 'Acesso negado.']);
    exit;
}

try {
    if ($metodo === 'POST') { // Adicionar item
        $mesaId = $dados['mesaId'];
        $item = $dados['item'];

        $stmt = $pdo->prepare("SELECT id FROM pedidos WHERE id_mesa = :id_mesa AND status = 'aberto'");
        $stmt->execute(['id_mesa' => $mesaId]);
        $pedido = $stmt->fetch();

        $pedidoId = null;
        if ($pedido) {
            $pedidoId = $pedido['id'];
        } else {
            $stmt_insert = $pdo->prepare("INSERT INTO pedidos (id_mesa, id_funcionario_garcom, status) VALUES (:id_mesa, :id_garcom, 'aberto')");
            $stmt_insert->execute(['id_mesa' => $mesaId, 'id_garcom' => $garcomId]);
            $pedidoId = $pdo->lastInsertId();

            $stmt_mesa = $pdo->prepare("UPDATE mesas SET status = 'ocupada', id_funcionario_garcom = :id_garcom WHERE id = :id_mesa");
            $stmt_mesa->execute(['id_garcom' => $garcomId, 'id_mesa' => $mesaId]);
        }

        $stmt_item = $pdo->prepare("INSERT INTO pedido_itens (id_pedido, id_cardapio, quantidade, preco_venda_registro) VALUES (:id_pedido, :id_cardapio, 1, :preco)");
        $stmt_item->execute([
            'id_pedido' => $pedidoId,
            'id_cardapio' => $item['id'],
            'preco' => $item['preco']
        ]);
        $itemId = $pdo->lastInsertId();

        echo json_encode(['status' => 'sucesso', 'mensagem' => 'Item adicionado!', 'itemId' => $itemId]);

    } elseif ($metodo === 'DELETE') { // Remover item
        $itemId = $_GET['id'] ?? 0;

        if (!$itemId) throw new Exception('ID do item não fornecido.');

        $stmt = $pdo->prepare("DELETE FROM pedido_itens WHERE id = :id");
        $stmt->execute(['id' => $itemId]);

        if ($stmt->rowCount() > 0) {
            echo json_encode(['status' => 'sucesso', 'mensagem' => 'Item removido!']);
        } else {
            echo json_encode(['status' => 'erro', 'mensagem' => 'Item não encontrado.']);
        }
    }

} catch (Exception $e) {
    http_response_code(500);
    echo json_encode(['status' => 'erro', 'mensagem' => 'Erro ao processar pedido: ' . $e->getMessage()]);
}
?>