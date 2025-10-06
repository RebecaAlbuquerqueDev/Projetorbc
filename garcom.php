<?php require_once 'verifica_login.php'; ?>
<!DOCTYPE html>
<html lang="pt-br">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Área do Garçom - Restaurante</title>
    <link rel="stylesheet" href="css/garcom.css">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0-beta3/css/all.min.css">
    
    <script>
        // Passa os dados do usuário logado da sessão PHP para o JavaScript
        const usuarioLogado = {
            id: <?php echo json_encode($_SESSION['usuario_id']); ?>,
            username: <?php echo json_encode($_SESSION['usuario_username']); ?>,
            tipo: <?php echo json_encode($_SESSION['usuario_tipo']); ?>
        };
    </script>
</head>
<body>
    <button id="menuButton" class="menu-button">
        <i class="fas fa-bars"></i>
    </button>

    <div id="sidebar" class="sidebar"></div>

    <div class="container">
        <h1>
            <i class="fas fa-concierge-bell"></i> Área do Garçom 
            <span id="nomeGarcom" style="font-weight: normal; font-size: 1.2rem;"></span>
        </h1>
        
        <div class="mesas-container">
            <div class="grid-mesas">
                </div>
        </div>
    </div>

    <div id="abaPedidos" class="aba-pedidos">
        <button id="fecharAba" class="close-button">×</button>
        <h2><i class="fas fa-clipboard-list"></i> Pedidos da <span id="mesaSelecionadaTitulo">Mesa</span></h2>

        <div class="filtros-categoria">
            <button class="filtro-botao ativo" data-categoria="todos">Todos</button>
            <button class="filtro-botao" data-categoria="comida">Comida</button>
            <button class="filtro-botao" data-categoria="bebida">Bebida</button>
            <button class="filtro-botao" data-categoria="sobremesa">Sobremesa</button>
        </div>

        <div class="barra-busca">
            <input type="text" id="buscaItem" class="input-estilo" placeholder="Buscar item...">
        </div>

        <div class="grade" id="gradeItens"></div>
        
        <h3 style="margin-top: 20px; border-top: 1px solid #eee; padding-top: 15px;">Itens Adicionados</h3>
        <ul id="listaPedidos"></ul>

        <p><strong>Total: R$ <span id="totalPedido">0.00</span></strong></p>
        <button class="botao-finalizar"><i class="fas fa-check-circle"></i> Enviar para o Caixa</button>
    </div>
    
    <script src="js/scripts.js"></script>
</body>
</html>