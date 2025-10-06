<?php require 'verifica_login.php'; ?>
<!DOCTYPE html>
<html lang="pt-BR">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Gestão de Estoque - Restaurante</title>
    <link rel="stylesheet" href="css/estoque.css">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0-beta3/css/all.min.css">

    <script>
        const usuarioLogado = {
            id: "<?php echo htmlspecialchars($_SESSION['usuario_id']); ?>",
            username: "<?php echo htmlspecialchars($_SESSION['usuario_username']); ?>",
            tipo: "<?php echo htmlspecialchars($_SESSION['usuario_tipo']); ?>"
        };
    </script>
</head>
<body>
    <div id="sidebar" class="sidebar"></div>
    <button id="menuButton" class="menu-button"><i class="fas fa-bars"></i></button>

    <div class="container">
        <h1><i class="fas fa-boxes"></i> Gestão de Estoque</h1>
        
        <div class="management-grid">
            <div class="form-container">
                <h2><i class="fas fa-edit"></i> Adicionar/Editar Item</h2>
                <form id="itemForm">
                    <input type="hidden" id="itemId">
                    <div class="form-group">
                        <label for="nome">Nome do Item:</label>
                        <input type="text" id="nome" class="input-estilo" required>
                    </div>
                    
                    <div class="form-grid-2-cols">
                        <div class="form-group">
                            <label for="quantidade">Quantidade:</label>
                            <input type="number" id="quantidade" class="input-estilo" min="0" step="0.01" required>
                        </div>
                        <div class="form-group">
                            <label for="unidade">Unidade:</label>
                            <select id="unidade" class="input-estilo" required>
                                <option value="kg">Quilograma (kg)</option>
                                <option value="g">Grama (g)</option>
                                <option value="l">Litro (l)</option>
                                <option value="ml">Mililitro (ml)</option>
                                <option value="un">Unidade (un)</option>
                            </select>
                        </div>
                    </div>

                    <div class="form-grid-2-cols">
                        <div class="form-group">
                            <label for="valor">Valor Unitário (R$):</label>
                            <input type="number" id="valor" class="input-estilo" min="0" step="0.01" required>
                        </div>
                        <div class="form-group">
                            <label for="validade">Validade:</label>
                            <input type="date" id="validade" class="input-estilo">
                        </div>
                    </div>

                    <div class="form-group">
                        <label for="fornecedor">Fornecedor:</label>
                        <input type="text" id="fornecedor" class="input-estilo">
                    </div>

                    <button type="submit" class="botao"><i class="fas fa-save"></i> Salvar</button>
                    <button type="button" class="botao" id="btnCancelar" style="background-color:#6c757d;"><i class="fas fa-times"></i> Cancelar</button>
                </form>
            </div>
            
            <div class="list-container">
                <h2><i class="fas fa-clipboard-list"></i> Itens em Estoque</h2>
                <div class="form-group">
                     <input type="text" id="busca" class="input-estilo" placeholder="Buscar item...">
                </div>
                
                <table id="tabelaEstoque">
                    <thead>
                        <tr>
                            <th>Nome</th>
                            <th>Quantidade</th>
                            <th>Valor Unit.</th>
                            <th>Valor Total</th>
                            <th>Ações</th>
                        </tr>
                    </thead>
                    <tbody id="estoqueBody"></tbody>
                </table>
            </div>
        </div>
    </div>
    
    <script src="js/scripts.js" defer></script>
</body>
</html>