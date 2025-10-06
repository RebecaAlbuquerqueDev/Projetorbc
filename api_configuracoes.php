<?php
// Arquivo: api_configuracoes.php
header('Content-Type: application/json');
require 'conexao.php';
require 'verifica_login.php';

// Proteção: Apenas admin e gerente podem modificar
if (!in_array($_SESSION['usuario_tipo'], ['admin', 'gerente'])) {
    http_response_code(403);
    echo json_encode(['status' => 'erro', 'mensagem' => 'Acesso negado.']);
    exit;
}

$metodo = $_SERVER['REQUEST_METHOD'];

try {
    if ($metodo === 'GET') {
        $stmt = $pdo->query("SELECT chave, valor FROM configuracoes");
        $configuracoes = $stmt->fetchAll(PDO::FETCH_KEY_PAIR); // Transforma em array ['chave' => 'valor']
        echo json_encode(['status' => 'sucesso', 'dados' => $configuracoes]);
    } 
    elseif ($metodo === 'POST') {
        $dados = json_decode(file_get_contents('php://input'), true);
        
        $pdo->beginTransaction();
        foreach($dados as $chave => $valor) {
            $stmt = $pdo->prepare("UPDATE configuracoes SET valor = :valor WHERE chave = :chave");
            $stmt->execute(['valor' => $valor, 'chave' => $chave]);
        }
        $pdo->commit();

        echo json_encode(['status' => 'sucesso', 'mensagem' => 'Configurações salvas com sucesso!']);
    } else {
        http_response_code(405);
    }
} catch (Exception $e) {
    if ($pdo->inTransaction()) $pdo->rollBack();
    http_response_code(500);
    echo json_encode(['status' => 'erro', 'mensagem' => $e->getMessage()]);
}
?>