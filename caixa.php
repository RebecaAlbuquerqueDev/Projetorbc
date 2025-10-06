<?php
require_once 'verifica_login.php';
require_once 'conexao.php';

try {
    // Busca mesas que precisam de atenção do caixa
    $stmt_mesas = $pdo->query("
        SELECT m.id, m.numero_mesa, m.status, f.username as garcom
        FROM mesas m
        LEFT JOIN funcionarios f ON m.id_funcionario_garcom = f.id
        WHERE m.status IN ('ocupada', 'aguardando_pagamento')
        ORDER BY m.numero_mesa ASC
    ");
    $mesas_abertas = $stmt_mesas->fetchAll(PDO::FETCH_ASSOC);

    // Para cada mesa, busca os itens do pedido e calcula o total
    foreach ($mesas_abertas as $key => $mesa) {
        $stmt_pedidos = $pdo->prepare("
            SELECT c.nome, pi.quantidade, pi.preco_venda_registro as preco
            FROM pedido_itens pi
            JOIN cardapio c ON pi.id_cardapio = c.id
            JOIN pedidos p ON pi.id_pedido = p.id
            WHERE p.id_mesa = :id_mesa AND p.status = 'aberto'
        ");
        $stmt_pedidos->execute(['id_mesa' => $mesa['id']]);
        $pedidos_da_mesa = $stmt_pedidos->fetchAll(PDO::FETCH_ASSOC);
        $mesas_abertas[$key]['pedidos'] = $pedidos_da_mesa;
        
        $total = 0;
        foreach ($pedidos_da_mesa as $pedido) {
            $total += $pedido['preco'] * $pedido['quantidade'];
        }
        $mesas_abertas[$key]['total'] = $total;
    }

} catch (PDOException $e) {
    // Em caso de erro, define um array vazio e registra o erro
    $mesas_abertas = [];
    error_log("Erro ao buscar mesas abertas: " . $e->getMessage());
}

// Busca o histórico inicial (de hoje) - MODIFICADO
try {
    $stmt_historico = $pdo->query("
        SELECT v.id, v.id_pedido, v.valor_total, v.data_venda, m.numero_mesa, g.username as garcom
        FROM vendas v
        JOIN pedidos p ON v.id_pedido = p.id
        JOIN mesas m ON p.id_mesa = m.id
        LEFT JOIN funcionarios g ON p.id_funcionario_garcom = g.id
        WHERE DATE(v.data_venda) = CURDATE()
        ORDER BY v.data_venda DESC
    ");
    $historico_hoje = $stmt_historico->fetchAll(PDO::FETCH_ASSOC);

    // Para cada venda, buscar os itens
    foreach($historico_hoje as $key => $venda) {
        $stmt_itens = $pdo->prepare("
            SELECT pi.quantidade, c.nome, pi.preco_venda_registro 
            FROM pedido_itens pi
            JOIN cardapio c ON pi.id_cardapio = c.id
            WHERE pi.id_pedido = :id_pedido
        ");
        $stmt_itens->execute(['id_pedido' => $venda['id_pedido']]);
        $historico_hoje[$key]['itens'] = $stmt_itens->fetchAll();
    }

} catch (PDOException $e) {
    $historico_hoje = [];
    error_log("Erro ao buscar histórico: " . $e->getMessage());
}

?>
<!DOCTYPE html>
<html lang="pt-BR">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Caixa - Sistema de Restaurante</title>
    <link rel="stylesheet" href="css/caixa.css">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0-beta3/css/all.min.css">
    <script>
        // Passa dados do PHP para o JavaScript de forma segura
        const usuarioLogado = {
            id: <?php echo json_encode($_SESSION['usuario_id']); ?>,
            username: <?php echo json_encode($_SESSION['usuario_username']); ?>,
            tipo: <?php echo json_encode($_SESSION['usuario_tipo']); ?>
        };
    </script>
</head>
<body>
    <div id="sidebar" class="sidebar"></div>
    <button id="menuButton" class="menu-button"><i class="fas fa-bars"></i></button>

    <div class="container">
        <header><h1><i class="fas fa-cash-register"></i> Caixa</h1></header>

        <main class="caixa-grid">
            <section class="pedidos-section">
                <h2><i class="fas fa-clipboard-list"></i> Pedidos para Fechamento</h2>
                <div id="listaMesas" class="lista-mesas">
                    <?php if (empty($mesas_abertas)): ?>
                        <div class="mensagem-sem-itens"><i class="fas fa-receipt"></i><p>Nenhum pedido em aberto.</p></div>
                    <?php else: ?>
                        <?php foreach ($mesas_abertas as $mesa): ?>
                            <div class="mesa-caixa <?php echo $mesa['status'] === 'aguardando_pagamento' ? 'aguardando-pagamento' : ''; ?>">
                                <div class="mesa-header">
                                    <h3><i class="fas fa-table"></i> Mesa <?php echo htmlspecialchars($mesa['numero_mesa']); ?></h3>
                                    <?php if ($mesa['garcom']): ?>
                                        <small>Garçom: <?php echo htmlspecialchars($mesa['garcom']); ?></small>
                                    <?php endif; ?>
                                </div>
                                <ul class="lista-itens-pedido">
                                    <?php if (empty($mesa['pedidos'])): ?>
                                        <li class="item-vazio">Nenhum item lançado...</li>
                                    <?php else: ?>
                                        <?php foreach ($mesa['pedidos'] as $item): ?>
                                            <li>
                                                <span><?php echo htmlspecialchars($item['quantidade']); ?>x <?php echo htmlspecialchars($item['nome']); ?></span>
                                                <span>R$ <?php echo number_format($item['preco'] * $item['quantidade'], 2, ',', '.'); ?></span>
                                            </li>
                                        <?php endforeach; ?>
                                    <?php endif; ?>
                                </ul>
                                <p class="total">
                                    <span>Total do Pedido:</span>
                                    <span class="valor">R$ <?php echo number_format($mesa['total'], 2, ',', '.'); ?></span>
                                </p>
                                <div class="acoes-mesa">
                                     <?php if ($mesa['status'] === 'aguardando_pagamento'): ?>
                                        <button class="botao-finalizar" data-mesa='<?php echo json_encode($mesa, JSON_HEX_APOS | JSON_HEX_QUOT); ?>' data-total="<?php echo $mesa['total']; ?>">
                                            <i class="fas fa-check-circle"></i> Finalizar Pagamento
                                        </button>
                                     <?php else: ?>
                                        <p class="status-info"><i class="fas fa-info-circle"></i> Mesa ainda aberta pelo garçom.</p>
                                    <?php endif; ?>
                                </div>
                            </div>
                        <?php endforeach; ?>
                    <?php endif; ?>
                </div>
            </section>

            <section class="historico-section">
                <h2><i class="fas fa-history"></i> Histórico de Vendas</h2>
                <div class="filtros-historico">
                    <button class="botao ativo" data-periodo="hoje">Hoje</button>
                    <button class="botao" data-periodo="ontem">Ontem</button>
                    <button class="botao" data-periodo="semana">Últimos 7 dias</button>
                </div>
                <div id="listaHistorico" class="lista-historico">
                    <?php if (empty($historico_hoje)): ?>
                        <div class="item-vazio"><i class="fas fa-info-circle"></i><p>Nenhuma venda finalizada hoje.</p></div>
                    <?php else: ?>
                        <?php foreach ($historico_hoje as $venda): ?>
                            <div class="item-historico" id="venda-<?php echo $venda['id']; ?>">
                                <div class="info-principal">
                                    <div class="info-pedido">
                                        <div class="mesa"><i class="fas fa-table"></i> Mesa <?php echo htmlspecialchars($venda['numero_mesa']); ?></div>
                                        <div class="detalhes">
                                            <span><i class="fas fa-user"></i> <?php echo htmlspecialchars($venda['garcom'] ?? 'N/A'); ?></span>
                                            <span><i class="fas fa-clock"></i> <?php echo date('H:i', strtotime($venda['data_venda'])); ?></span>
                                        </div>
                                    </div>
                                    <div class="valor-e-acao">
                                        <span class="valor">R$ <?php echo number_format($venda['valor_total'], 2, ',', '.'); ?></span>
                                        <button class="botao-detalhes" data-id="<?php echo $venda['id']; ?>"><i class="fas fa-chevron-down"></i> Detalhes</button>
                                    </div>
                                </div>
                                <div class="detalhes-pedido-lista">
                                    <ul>
                                        <?php foreach ($venda['itens'] as $item): ?>
                                            <li>
                                                <span><?php echo htmlspecialchars($item['quantidade']); ?>x <?php echo htmlspecialchars($item['nome']); ?></span>
                                                <span>R$ <?php echo number_format($item['preco_venda_registro'] * $item['quantidade'], 2, ',', '.'); ?></span>
                                            </li>
                                        <?php endforeach; ?>
                                    </ul>
                                </div>
                            </div>
                        <?php endforeach; ?>
                    <?php endif; ?>
                </div>
                <div class="resumo-historico">
                    <?php
                        $total_periodo = array_sum(array_column($historico_hoje, 'valor_total'));
                        $qtd_pedidos = count($historico_hoje);
                    ?>
                    <p>Total do Período: <strong id="totalPeriodo">R$ <?php echo number_format($total_periodo, 2, ',', '.'); ?></strong></p>
                    <p>Nº de Pedidos: <strong id="qtdPedidos"><?php echo $qtd_pedidos; ?></strong></p>
                </div>
            </section>
        </main>
    </div>

<script src="js/scripts.js" defer></script>
</body>
</html>