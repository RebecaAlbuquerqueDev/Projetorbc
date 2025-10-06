<?php
// Arquivo: api_mesas.php
header('Content-Type: application/json');
require 'conexao.php';
require 'verifica_login.php';

$metodo = $_SERVER['REQUEST_METHOD'];
$dados = json_decode(file_get_contents('php://input'), true);

try {
    if ($metodo === 'GET') {
        $stmt = $pdo->query("
            SELECT m.id, m.numero_mesa, m.status, f.username as garcom
            FROM mesas m
            LEFT JOIN funcionarios f ON m.id_funcionario_garcom = f.id
            ORDER BY m.numero_mesa ASC
        ");
        $mesas = $stmt->fetchAll(PDO::FETCH_ASSOC);

        // Apenas para a visualização do garçom, podemos omitir os pedidos para a gestão
        if(!isset($_GET['gerenciamento'])){
            foreach ($mesas as $key => $mesa) {
                $stmt_pedidos = $pdo->prepare("
                    SELECT pi.id, c.nome, pi.quantidade, pi.preco_venda_registro as preco
                    FROM pedido_itens pi
                    JOIN cardapio c ON pi.id_cardapio = c.id
                    JOIN pedidos p ON pi.id_pedido = p.id
                    WHERE p.id_mesa = :id_mesa AND p.status = 'aberto'
                ");
                $stmt_pedidos->execute(['id_mesa' => $mesa['id']]);
                $mesas[$key]['pedidos'] = $stmt_pedidos->fetchAll(PDO::FETCH_ASSOC);
            }
        }

        echo json_encode(['status' => 'sucesso', 'dados' => $mesas]);
    }
    elseif ($metodo === 'POST') {
        $acao = $dados['acao'] ?? '';
        
        // --- NOVA AÇÃO PARA ADICIONAR MESA ---
        if ($acao === 'adicionar_mesa') {
            if (!in_array($_SESSION['usuario_tipo'], ['admin', 'gerente'])) throw new Exception('Acesso negado.');
            if (empty($dados['numero_mesa'])) throw new Exception('O número da mesa é obrigatório.');

            $stmt_check = $pdo->prepare("SELECT id FROM mesas WHERE numero_mesa = :numero");
            $stmt_check->execute(['numero' => $dados['numero_mesa']]);
            if ($stmt_check->fetch()) {
                throw new Exception('Uma mesa com este número já existe.');
            }

            $stmt = $pdo->prepare("INSERT INTO mesas (numero_mesa) VALUES (:numero)");
            $stmt->execute(['numero' => $dados['numero_mesa']]);
            $id_inserido = $pdo->lastInsertId();
            echo json_encode(['status' => 'sucesso', 'mensagem' => 'Mesa adicionada!', 'id' => $id_inserido]);
            exit;
        }

        $mesaId = $dados['mesaId'] ?? 0;
        $garcomId = $_SESSION['usuario_id'];

        if ($acao === 'atribuir_mesa') {
            $stmt = $pdo->prepare("SELECT id_funcionario_garcom FROM mesas WHERE id = :id");
            $stmt->execute(['id' => $mesaId]);
            $mesa_atual = $stmt->fetch();

            if (!$mesa_atual) throw new Exception('Mesa não encontrada.');
            if ($mesa_atual['id_funcionario_garcom'] && $mesa_atual['id_funcionario_garcom'] != $garcomId) {
                 echo json_encode(['status' => 'erro', 'mensagem' => 'Mesa já está sendo atendida por outro garçom!']);
                 exit;
            }

            $novoGarcomId = ($mesa_atual['id_funcionario_garcom'] == $garcomId) ? null : $garcomId;
            $mensagem = $novoGarcomId ? 'Mesa atribuída a você!' : 'Você liberou a mesa.';
            
            $stmt_update = $pdo->prepare("UPDATE mesas SET id_funcionario_garcom = :id_garcom WHERE id = :id_mesa");
            $stmt_update->execute(['id_garcom' => $novoGarcomId, 'id_mesa' => $mesaId]);

            echo json_encode(['status' => 'sucesso', 'mensagem' => $mensagem]);
        }
        elseif ($acao === 'atualizar_status') {
            $status = $dados['status'] ?? 'disponivel';
            $stmt_update = $pdo->prepare("UPDATE mesas SET status = :status WHERE id = :id");
            $stmt_update->execute(['status' => $status, 'id' => $mesaId]);
            echo json_encode(['status' => 'sucesso', 'mensagem' => 'Status da mesa atualizado!']);
        }
         else {
            throw new Exception('Ação inválida.');
        }
    }
    // --- NOVO MÉTODO PARA DELETAR MESA ---
    elseif ($metodo === 'DELETE') {
        if (!in_array($_SESSION['usuario_tipo'], ['admin', 'gerente'])) throw new Exception('Acesso negado.');
        
        $id = $_GET['id'] ?? 0;
        if (!$id) throw new Exception('ID da mesa não fornecido.');

        // Verifica se a mesa está ocupada
        $stmt_check = $pdo->prepare("SELECT status FROM mesas WHERE id = :id");
        $stmt_check->execute(['id' => $id]);
        $status_mesa = $stmt_check->fetchColumn();

        if ($status_mesa !== 'disponivel') {
             throw new Exception('Não é possível excluir uma mesa que está em uso.');
        }

        $stmt = $pdo->prepare("DELETE FROM mesas WHERE id = :id");
        $stmt->execute(['id' => $id]);
        if ($stmt->rowCount() > 0) {
            echo json_encode(['status' => 'sucesso', 'mensagem' => 'Mesa removida!']);
        } else {
            throw new Exception('Mesa não encontrada.');
        }
    }

} catch (Exception $e) {
    http_response_code(500);
    echo json_encode(['status' => 'erro', 'mensagem' => $e->getMessage()]);
}
?>