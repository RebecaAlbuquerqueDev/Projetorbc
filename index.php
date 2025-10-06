<!DOCTYPE html>
<html lang="pt-br">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Login</title>
    <link rel="stylesheet" href="css/login.css">
</head>
<body>
    <div class="login-container">
        <h1>Login</h1>
        <form id="loginForm" action="login.php" method="POST">
            <input type="text" id="usuario" name="usuario" placeholder="Usuário" required>
            <input type="password" id="senha" name="senha" placeholder="Senha" required>
            <button type="submit">Login</button>
        </form>
        
        <?php
        // Verifica se há uma mensagem de erro na URL (enviada pelo login.php)
        if (isset($_GET['erro'])) {
            echo '<p id="mensagemErro" class="mensagem-erro" style="display:block;">Usuário ou senha incorretos!</p>';
        }
        ?>
    </div>
    
    </body>
</html>