<?php require 'verifica_login.php'; // VERIFICA SE O USUÁRIO ESTÁ LOGADO ?>
<!DOCTYPE html>
<html lang="pt-BR">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Gestão de Cardápio - Restaurante</title>
    <link rel="stylesheet" href="css/estoque.css">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0-beta3/css/all.min.css">

    <?php // PASSA OS DADOS DO PHP PARA O JAVASCRIPT ?>
    <script>
        const usuarioLogado = {
            id: "<?php echo htmlspecialchars($_SESSION['usuario_id']); ?>",
            username: "<?php echo htmlspecialchars($_SESSION['usuario_username']); ?>",
            tipo: "<?php echo htmlspecialchars($_SESSION['usuario_tipo']); ?>"
        };
    </script>
</head>
<body>
    <div id="sidebar" class="sidebar">
        <?php /* O conteúdo do menu será gerado pelo scripts.js */ ?>
    </div>

    <button id="menuButton" class="menu-button">
        <i class="fas fa-bars"></i>
    </button>

    <div class="container">
        <h1><i class="fas fa-book-open"></i> Gestão de Cardápio</h1>
        
        <div class="management-grid">
            <div class="form-container">
                <h2><i class="fas fa-plus-circle"></i> Adicionar/Editar Item</h2>
                <form id="cardapioForm">
                    <input type="hidden" id="itemId">
                    
                    <div class="form-group">
                        <label for="nome"><i class="fas fa-tag"></i> Nome do Item:</label>
                        <input type="text" id="nome" class="input-estilo" required>
                    </div>
                     <div class="form-group">
                        <label for="descricao"><i class="fas fa-align-left"></i> Descrição:</label>
                        <textarea id="descricao" class="input-estilo" rows="2"></textarea>
                    </div>

                    <div class="form-grid-2-cols">
                        <div class="form-group">
                            <label for="preco"><i class="fas fa-dollar-sign"></i> Preço (R$):</label>
                            <input type="number" id="preco" class="input-estilo" min="0" step="0.01" required>
                        </div>
                        <div class="form-group">
                            <label for="categoria"><i class="fas fa-utensils"></i> Categoria:</label>
                            <select id="categoria" class="input-estilo" required>
                                <option value="comida">Comida</option>
                                <option value="bebida">Bebida</option>
                                <option value="sobremesa">Sobremesa</option>
                            </select>
                        </div>
                    </div>

                     <div class="form-group switch-container">
                         <label class="switch">
                            <input type="checkbox" id="disponivel" checked>
                            <span class="slider round"></span>
                        </label>
                        <span>Disponível no cardápio</span>
                    </div>

                    <button type="submit" class="botao"><i class="fas fa-save"></i> Salvar Item</button>
                    <button type="button" class="botao" id="btnCancelar" style="background-color: #6c757d;"><i class="fas fa-times"></i> Cancelar</button>
                </form>
            </div>
            
            <div class="list-container">
                <h2><i class="fas fa-clipboard-list"></i> Itens do Cardápio</h2>
                 <div class="form-group">
                    <input type="text" id="busca" class="input-estilo" placeholder="Buscar item...">
                </div>
                
                <table id="tabelaCardapio">
                    <thead>
                        <tr>
                            <th>Nome</th>
                            <th>Categoria</th>
                            <th>Preço</th>
                            <th>Disponível</th>
                            <th>Ações</th>
                        </tr>
                    </thead>
                    <tbody id="cardapioBody">
                        </tbody>
                </table>
            </div>
        </div>
    </div>

<script src="js/scripts.js" defer></script>
</body>
</html>