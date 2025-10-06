<?php
// Arquivo: verifica_login.php

// Inicia a sessão para podermos acessar as variáveis de login
session_start();

// Verifica se a variável de sessão 'usuario_id' NÃO existe.
// Se não existir, significa que o usuário não está logado.
if (!isset($_SESSION['usuario_id'])) {
    // Destrói qualquer sessão existente para limpar os dados
    session_destroy();
    
    // Redireciona o usuário para a página de login (index.php) com uma mensagem de erro.
    // O erro=2 pode ser usado para indicar "Acesso negado, faça o login".
    header('Location: index.php?erro=2');
    
    // Encerra a execução do script para garantir que o redirecionamento aconteça.
    exit();
}
?>