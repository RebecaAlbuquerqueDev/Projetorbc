<?php
// Arquivo: api_funcionarios.php
header('Content-Type: application/json');
require 'conexao.php';
require 'verifica_login.php';

$metodo = $_SERVER['REQUEST_METHOD'];
$dados = json_decode(file_get_contents('php://input'), true);

try {
    // Apenas admin pode gerenciar
    if ($_SESSION['usuario_tipo'] !== 'admin') {
        throw new Exception('Acesso negado.');
    }

    switch ($metodo) {
        case 'GET':
            $stmt = $pdo->query("SELECT id, nome, salario, username, tipo FROM funcionarios ORDER BY nome ASC");
            $funcionarios = $stmt->fetchAll();
            echo json_encode(['status' => 'sucesso', 'dados' => $funcionarios]);
            break;

        case 'POST': // Adicionar
            if (!isset($dados['nome']) || !isset($dados['salario']) || !isset($dados['username']) || !isset($dados['password']) || !isset($dados['tipo'])) {
                throw new Exception('Todos os campos são obrigatórios.');
            }
            $stmt_check = $pdo->prepare("SELECT id FROM funcionarios WHERE username = :username");
            $stmt_check->execute(['username' => $dados['username']]);
            if ($stmt_check->fetch()) {
                throw new Exception('Este nome de usuário já está em uso.');
            }
            $stmt = $pdo->prepare("INSERT INTO funcionarios (nome, salario, username, password, tipo) VALUES (:nome, :salario, :username, :password, :tipo)");
            $stmt->execute($dados);
            echo json_encode(['status' => 'sucesso', 'mensagem' => 'Funcionário adicionado!', 'id' => $pdo->lastInsertId()]);
            break;

        case 'PUT': // Editar
            $id = $dados['id'] ?? 0;
            if (!$id) throw new Exception('ID do funcionário não fornecido.');
            
            // Não permite alterar o próprio usuário ou o admin principal
            if ($id == 1 && $_SESSION['usuario_id'] != 1) throw new Exception('O admin principal não pode ser alterado por outro usuário.');
            
            $sql = "UPDATE funcionarios SET nome = :nome, salario = :salario, tipo = :tipo WHERE id = :id";
            $params = [
                'nome' => $dados['nome'],
                'salario' => $dados['salario'],
                'tipo' => $dados['tipo'],
                'id' => $id
            ];
            $stmt = $pdo->prepare($sql);
            $stmt->execute($params);
            echo json_encode(['status' => 'sucesso', 'mensagem' => 'Funcionário atualizado!']);
            break;

        case 'DELETE':
            $id = $_GET['id'] ?? 0;
            if (!$id) throw new Exception('ID do funcionário não fornecido.');
            if ($id == $_SESSION['usuario_id']) throw new Exception('Você não pode excluir seu próprio cadastro.');
            if ($id == 1) throw new Exception('O usuário administrador principal não pode ser excluído.');

            $stmt = $pdo->prepare("DELETE FROM funcionarios WHERE id = :id");
            $stmt->execute(['id' => $id]);
            if ($stmt->rowCount() > 0) {
                echo json_encode(['status' => 'sucesso', 'mensagem' => 'Funcionário removido!']);
            } else {
                throw new Exception('Funcionário não encontrado.');
            }
            break;

        default:
            http_response_code(405);
            break;
    }
} catch (Exception $e) {
    http_response_code(400);
    echo json_encode(['status' => 'erro', 'mensagem' => $e->getMessage()]);
}
?>