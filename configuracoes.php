<?php 
require 'verifica_login.php'; // VERIFICA SE O USUÁRIO ESTÁ LOGADO 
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
    <title>Configurações - Sistema de Restaurante</title>
    <link rel="stylesheet" href="css/configuracoes.css">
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
        <h1><i class="fas fa-cog"></i> Configurações</h1>

        <div class="configuracoes-grid">
            
            <section class="config-card">
                <h2><i class="fas fa-store-alt"></i> Configurações Gerais</h2>
                <form id="formConfigGerais">
                    <div class="form-group">
                        <label for="nomeRestaurante"><i class="fas fa-utensils"></i> Nome do Restaurante:</label>
                        <input type="text" id="nomeRestaurante" class="input-estilo">
                    </div>
                    <div class="form-group">
                        <label for="horarioFuncionamento"><i class="fas fa-clock"></i> Horário de Funcionamento:</label>
                        <input type="text" id="horarioFuncionamento" class="input-estilo" placeholder="Ex: 18h às 23h">
                    </div>
                    <div class="form-group">
                        <label for="taxaServico"><i class="fas fa-percentage"></i> Taxa de Serviço (%):</label>
                        <input type="number" id="taxaServico" class="input-estilo" min="0" step="1" value="10">
                    </div>
                    <button type="submit" class="botao"><i class="fas fa-save"></i> Salvar Gerais</button>
                </form>
            </section>

            <section class="config-card">
                <h2><i class="fas fa-users-cog"></i> Gerenciar Colaboradores</h2>
                <form id="formAdicionarUsuario">
                    <h3 style="margin-top: 10px; margin-bottom: 10px; font-size: 1.1rem;">Adicionar Novo</h3>
                    <div class="form-group">
                        <label for="nomeCompleto">Nome Completo:</label>
                        <input type="text" id="nomeCompleto" class="input-estilo" required>
                    </div>
                     <div class="form-group">
                        <label for="salarioColaborador">Salário (R$):</label>
                        <input type="number" id="salarioColaborador" class="input-estilo" step="0.01" required>
                    </div>
                    <div class="form-group">
                        <label for="novoUsuario">Nome de Usuário (login):</label>
                        <input type="text" id="novoUsuario" class="input-estilo" required>
                    </div>
                    <div class="form-group">
                        <label for="novaSenha">Senha:</label>
                        <input type="password" id="novaSenha" class="input-estilo" required>
                    </div>
                    <div class="form-group">
                        <label for="tipoUsuario">Tipo de Acesso:</label>
                        <select id="tipoUsuario" class="input-estilo">
                            <option value="garcom">Garçom</option>
                            <option value="caixa">Caixa</option>
                            <option value="gerente">Gerente</option>
                            <option value="admin">Administrador</option>
                        </select>
                    </div>
                    <button type="submit" class="botao"><i class="fas fa-user-plus"></i> Adicionar Colaborador</button>
                </form>

                <h3 style="margin-top: 20px;"><i class="fas fa-list"></i> Colaboradores Cadastrados</h3>
                <ul id="listaUsuarios" class="lista-itens">
                    <li class="item-vazio">Carregando...</li>
                </ul>
            </section>
            
            <section class="config-card">
                 <h2><i class="fas fa-table"></i> Gerenciar Mesas</h2>
                 <form id="formAdicionarMesa">
                    <h3 style="margin-top: 10px; margin-bottom: 10px; font-size: 1.1rem;">Adicionar Nova Mesa</h3>
                    <div class="form-group">
                        <label for="numeroMesa">Número da Mesa:</label>
                        <input type="number" id="numeroMesa" class="input-estilo" required min="1">
                    </div>
                    <button type="submit" class="botao"><i class="fas fa-plus"></i> Adicionar Mesa</button>
                 </form>

                 <h3 style="margin-top: 20px;"><i class="fas fa-list"></i> Mesas Cadastradas</h3>
                 <ul id="listaMesas" class="lista-itens">
                    <li class="item-vazio">Carregando...</li>
                 </ul>
            </section>

        </div>
    </div>

    <?php // O modal de edição já estava no seu arquivo, mantive ele aqui. A lógica para abri-lo precisa ser implementada no futuro. ?>
    <div id="modalEditarFuncionario" class="modal" style="display:none;">
        <div class="modal-content">
            <span class="close" id="fecharModalEditar">&times;</span>
            <h2><i class="fas fa-user-edit"></i> Editar Colaborador</h2>
            <form id="formEditarFuncionario">
                <input type="hidden" id="editFuncionarioId">
                <div class="form-group">
                    <label for="editNomeCompleto">Nome Completo:</label>
                    <input type="text" id="editNomeCompleto" class="input-estilo" required>
                </div>
                <div class="form-group">
                    <label for="editSalarioColaborador">Salário (R$):</label>
                    <input type="number" id="editSalarioColaborador" class="input-estilo" step="0.01" required>
                </div>
                <div class="form-group">
                    <label for="editTipoUsuario">Tipo de Acesso:</label>
                    <select id="editTipoUsuario" class="input-estilo">
                        <option value="garcom">Garçom</option>
                        <option value="caixa">Caixa</option>
                        <option value="gerente">Gerente</option>
                        <option value="admin">Administrador</option>
                    </select>
                </div>
                <button type="submit" class="botao">Salvar Alterações</button>
            </form>
        </div>
    </div>

<script src="js/scripts.js" defer></script>
</body>
</html>