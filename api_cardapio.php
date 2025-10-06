<?php
// Arquivo: api_cardapio.php
header('Content-Type: application/json');
require 'conexao.php';

try {
    // Busca apenas itens da tabela cardapio que estão marcados como disponíveis
    $stmt_cardapio = $pdo->query("SELECT id, nome, preco_venda as preco, categoria, 'cardapio' as origem FROM cardapio WHERE disponivel = 1");
    $cardapio_db = $stmt_cardapio->fetchAll(PDO::FETCH_ASSOC);

    echo json_encode(['status' => 'sucesso', 'dados' => $cardapio_db]);

} catch (PDOException $e) {
    http_response_code(500);
    echo json_encode(['status' => 'erro', 'mensagem' => 'Erro ao buscar cardápio: ' . $e->getMessage()]);
}
?>