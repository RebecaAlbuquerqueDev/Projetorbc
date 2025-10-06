<?php
// Arquivo: login.php (Usa a tabela FUNCIONARIOS)

session_start();
require 'conexao.php';

if (isset($_POST['usuario']) && isset($_POST['senha'])) {
    
    $username = $_POST['usuario'];
    $password = $_POST['senha'];

    // Prepara a consulta para buscar o funcionário pelo username e senha
    $stmt = $pdo->prepare("SELECT * FROM funcionarios WHERE username = :username AND password = :password");
    
    $stmt->bindParam(':username', $username);
    $stmt->bindParam(':password', $password);
    
    $stmt->execute();
    
    $funcionario = $stmt->fetch(PDO::FETCH_ASSOC);

    if ($funcionario) {
        // Armazena os dados do funcionário na sessão
        $_SESSION['usuario_id'] = $funcionario['id'];
        $_SESSION['usuario_username'] = $funcionario['username'];
        $_SESSION['usuario_tipo'] = $funcionario['tipo'];
        
        // Redireciona para a página correta com base no tipo
        switch ($funcionario['tipo']) {
            case 'caixa':
                header('Location: caixa.php');
                break;
            case 'admin':
            case 'gerente':
                header('Location: relatorio.php');
                break;
            case 'garcom':
            default:
                header('Location: garcom.php');
                break;
        }
        exit();
    } else {
        // Se não encontrou, redireciona com erro
        header('Location: index.php?erro=1');
        exit();
    }
} else {
    // Acesso direto
    header('Location: index.php');
    exit();
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Document</title>
    <link rel="stylesheet" href="../base.css">
</head>
<body>
    
</body>
</html>