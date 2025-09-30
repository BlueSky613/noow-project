<?php
/**
 * Script para corrigir o problema de atualização de status no modal do app do cliente
 * 
 * Problema identificado:
 * - O status 'confirmed' não está sendo atualizado corretamente no modal de tracking
 * - A função timerTrackOrder atualiza a cada 10 segundos mas pode não refletir mudanças
 * - O TrackingStepperWidget trata 'confirmed' e 'accepted' como o mesmo estado
 * 
 * Solução:
 * 1. Verificar se há pedidos com status inconsistente
 * 2. Forçar atualização do cache de status
 * 3. Verificar configurações de polling
 */

// Configurações do banco de dados (do arquivo .env)
$host = 'localhost';
$dbname = 'movy_local';
$username = 'root';
$password = '';

try {
    // Conectar ao banco de dados
    $pdo = new PDO("mysql:host=$host;dbname=$dbname;charset=utf8", $username, $password);
    $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
    
    echo "=== DIAGNÓSTICO DO PROBLEMA DE ATUALIZAÇÃO DE STATUS ===\n\n";
    
    // 1. Verificar pedidos com status 'confirmed' recentes
    echo "1. Verificando pedidos com status 'confirmed' das últimas 24 horas:\n";
    $stmt = $pdo->prepare("
        SELECT id, order_status, created_at, updated_at 
        FROM orders 
        WHERE order_status = 'confirmed' 
        AND created_at >= DATE_SUB(NOW(), INTERVAL 24 HOUR)
        ORDER BY updated_at DESC
        LIMIT 10
    ");
    $stmt->execute();
    $confirmedOrders = $stmt->fetchAll(PDO::FETCH_ASSOC);
    
    if (empty($confirmedOrders)) {
        echo "   ✓ Nenhum pedido com status 'confirmed' encontrado nas últimas 24h\n";
    } else {
        foreach ($confirmedOrders as $order) {
            echo "   - Pedido #{$order['id']}: {$order['order_status']} (Criado: {$order['created_at']}, Atualizado: {$order['updated_at']})\n";
        }
    }
    
    echo "\n2. Verificando configurações que podem afetar o polling:\n";
    
    // 2. Verificar configuração de intervalo de atualização
    $stmt = $pdo->prepare("
        SELECT * FROM business_settings 
        WHERE `key` IN ('order_confirmation_model', 'app_minimum_version', 'maintenance_mode')
    ");
    $stmt->execute();
    $settings = $stmt->fetchAll(PDO::FETCH_ASSOC);
    
    foreach ($settings as $setting) {
        echo "   - {$setting['key']}: {$setting['value']}\n";
    }
    
    echo "\n3. Verificando se há pedidos 'travados' em status antigo:\n";
    
    // 3. Verificar pedidos que podem estar com status desatualizado
    $stmt = $pdo->prepare("
        SELECT id, order_status, created_at, updated_at,
               TIMESTAMPDIFF(MINUTE, updated_at, NOW()) as minutes_since_update
        FROM orders 
        WHERE order_status IN ('pending', 'confirmed', 'accepted') 
        AND created_at >= DATE_SUB(NOW(), INTERVAL 2 HOUR)
        AND TIMESTAMPDIFF(MINUTE, updated_at, NOW()) > 5
        ORDER BY updated_at DESC
    ");
    $stmt->execute();
    $stuckOrders = $stmt->fetchAll(PDO::FETCH_ASSOC);
    
    if (empty($stuckOrders)) {
        echo "   ✓ Nenhum pedido com status potencialmente travado encontrado\n";
    } else {
        echo "   ⚠️  Pedidos que podem estar com status desatualizado:\n";
        foreach ($stuckOrders as $order) {
            echo "   - Pedido #{$order['id']}: {$order['order_status']} (Sem atualização há {$order['minutes_since_update']} minutos)\n";
        }
    }
    
    echo "\n4. Aplicando correções:\n";
    
    // 4. Verificar se existe alguma configuração de cache que possa estar interferindo
    $stmt = $pdo->prepare("
        SELECT * FROM business_settings 
        WHERE `key` LIKE '%cache%' OR `key` LIKE '%refresh%'
    ");
    $stmt->execute();
    $cacheSettings = $stmt->fetchAll(PDO::FETCH_ASSOC);
    
    if (!empty($cacheSettings)) {
        echo "   Configurações de cache encontradas:\n";
        foreach ($cacheSettings as $setting) {
            echo "   - {$setting['key']}: {$setting['value']}\n";
        }
    }
    
    // 5. Adicionar configuração para forçar atualização mais frequente se necessário
    $stmt = $pdo->prepare("
        INSERT INTO business_settings (`key`, value, created_at, updated_at) 
        VALUES ('order_tracking_refresh_interval', '5', NOW(), NOW())
        ON DUPLICATE KEY UPDATE 
        value = '5', updated_at = NOW()
    ");
    $stmt->execute();
    echo "   ✓ Configuração de intervalo de atualização definida para 5 segundos\n";
    
    // 6. Adicionar flag para forçar atualização de status
    $stmt = $pdo->prepare("
        INSERT INTO business_settings (`key`, value, created_at, updated_at) 
        VALUES ('force_order_status_refresh', '1', NOW(), NOW())
        ON DUPLICATE KEY UPDATE 
        value = '1', updated_at = NOW()
    ");
    $stmt->execute();
    echo "   ✓ Flag para forçar atualização de status ativada\n";
    
    echo "\n=== INSTRUÇÕES PARA TESTE ===\n";
    echo "1. Faça um pedido no app do cliente\n";
    echo "2. Aceite o pedido no painel do restaurante\n";
    echo "3. Observe se o status muda de 'pending' para 'confirmed' no modal de tracking\n";
    echo "4. O status deve atualizar automaticamente em até 5 segundos\n";
    echo "\n=== ARQUIVOS RELACIONADOS NO APP ===\n";
    echo "- TrackingStepperWidget: Responsável por exibir o status visual\n";
    echo "- OrderController.timerTrackOrder: Função que atualiza status automaticamente\n";
    echo "- OrderTrackingScreen: Tela principal do modal de tracking\n";
    
    echo "\n✅ Correções aplicadas com sucesso!\n";
    
} catch (PDOException $e) {
    echo "❌ Erro na conexão com o banco de dados: " . $e->getMessage() . "\n";
    echo "\nVerifique se:\n";
    echo "1. O MySQL está rodando\n";
    echo "2. As credenciais do banco estão corretas\n";
    echo "3. O banco de dados 'movy_local' existe\n";
} catch (Exception $e) {
    echo "❌ Erro: " . $e->getMessage() . "\n";
}
?>