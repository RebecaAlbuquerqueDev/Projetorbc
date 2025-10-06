<?php
require 'verifica_login.php';
// Apenas admin e gerente podem acessar
if (!in_array($_SESSION['usuario_tipo'], ['admin', 'gerente'])) {
    die('Acesso negado.');
}
?>
<!DOCTYPE html>
<html lang="pt-br">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Gestão de Despesas - Restaurante</title>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0-beta3/css/all.min.css">
    <link rel="stylesheet" href="css/despesas.css">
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
        <h1><i class="fas fa-wallet"></i> Gestão de Despesas</h1>

        <div class="management-grid">
            <div class="form-container">
                <h2><i class="fas fa-plus-circle"></i> Adicionar Despesa</h2>
                <form id="expense-form">
                    <div class="form-group">
                        <label for="expense-description">Descrição:</label>
                        <input type="text" id="expense-description" class="input-estilo" required>
                    </div>
                    <div class="form-group">
                        <label for="expense-amount">Valor (R$):</label>
                        <input type="number" id="expense-amount" class="input-estilo" step="0.01" required>
                    </div>
                    <div class="form-group">
                        <label for="expense-category">Categoria:</label>
                        <select id="expense-category" class="input-estilo">
                            <option value="Fornecedores">Fornecedores</option>
                            <option value="Marketing">Marketing</option>
                            <option value="Manutenção">Manutenção</option>
                            <option value="Recursos Humanos">Recursos Humanos</option>
                            <option value="Outros">Outros</option>
                        </select>
                    </div>
                     <div class="form-group">
                        <label for="expense-date">Data:</label>
                        <input type="date" id="expense-date" class="input-estilo" required>
                    </div>
                    <button type="submit" class="botao"><i class="fas fa-plus"></i> Adicionar Despesa</button>
                </form>
            </div>

            <div class="list-container">
                <h2><i class="fas fa-history"></i> Histórico de Despesas</h2>
                 <div class="form-group">
                    <input type="text" id="busca" class="input-estilo" placeholder="Buscar por descrição...">
                </div>
                <table id="tabelaDespesas">
                    <thead>
                        <tr>
                            <th>Data</th>
                            <th>Descrição</th>
                            <th>Categoria</th>
                            <th>Valor</th>
                            <th>Ações</th>
                        </tr>
                    </thead>
                    <tbody id="despesasBody">
                        </tbody>
                </table>
            </div>
        </div>
    </div>

<script src="js/scripts.js" defer></script>
<script src="js/despesas.js" defer></script>
</body>
</html>