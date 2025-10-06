<?php
// Arquivo: api_usuarios.php
header('Content-Type: application/json');
require 'conexao.php';
require 'verifica_login.php';

// Proteção: Apenas admin pode gerenciar usuários
if ($_SESSION['usuario_tipo'] !== 'admin') {
    http_response_code(403);
    echo json_encode(['status' => 'erro', 'mensagem' => 'Acesso negado. Apenas administradores podem gerenciar usuários.']);
    exit;
}

$metodo = $_SERVER['REQUEST_METHOD'];

try {
    switch ($metodo) {
        case 'GET':
            $stmt = $pdo->query("SELECT id, username, tipo FROM usuarios ORDER BY username ASC");
            $usuarios = $stmt->fetchAll();
            echo json_encode(['status' => 'sucesso', 'dados' => $usuarios]);
            break;

        case 'POST':
            $dados = json_decode(file_get_contents('php://input'), true);
            if (!isset($dados['username']) || empty(trim($dados['username'])) || !isset($dados['password']) || empty($dados['password']) || !isset($dados['tipo'])) {
                 throw new Exception('Todos os campos são obrigatórios.');
            }

            // Verifica se o usuário já existe
            $stmt_check = $pdo->prepare("SELECT id FROM usuarios WHERE username = :username");
            $stmt_check->execute(['username' => $dados['username']]);
            if ($stmt_check->fetch()) {
                throw new Exception('Este nome de usuário já está em uso.');
            }

            // Salva a senha como texto plano
            $sql = "INSERT INTO usuarios (username, password, tipo) VALUES (:username, :password, :tipo)";
            $stmt = $pdo->prepare($sql);
            $params = [
                'username' => trim($dados['username']),
                'password' => $dados['password'], // Senha em texto plano
                'tipo' => $dados['tipo']
            ];
            $stmt->execute($params);
            $novoId = $pdo->lastInsertId();

            echo json_encode(['status' => 'sucesso', 'mensagem' => 'Usuário adicionado com sucesso!', 'id' => $novoId]);
            break;

        case 'DELETE':
            $id = $_GET['id'] ?? 0;
            if (!$id) {
                throw new Exception('ID do usuário não fornecido.');
            }
            if ($id == $_SESSION['usuario_id']) {
                throw new Exception('Você não pode excluir o seu próprio usuário.');
            }
            if ($id == 1) { // Proteção para não excluir o admin principal
                throw new Exception('O usuário administrador principal não pode ser excluído.');
            }


            $stmt = $pdo->prepare("DELETE FROM usuarios WHERE id = :id");
            $stmt->execute(['id' => $id]);

            if ($stmt->rowCount() > 0) {
                 echo json_encode(['status' => 'sucesso', 'mensagem' => 'Usuário excluído!']);
            } else {
                 throw new Exception('Usuário não encontrado.');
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