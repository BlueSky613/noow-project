<?php

/**
 * Script para corrigir a configuração de confirmação de pedidos
 * Altera order_confirmation_model para 'store' para que restaurantes tenham que aceitar manualmente
 */

require_once 'vendor/autoload.php';

// Carregar variáveis de ambiente
$dotenv = Dotenv\Dotenv::createImmutable(__DIR__);
$dotenv->load();

// Configurações do banco de dados
$host = $_ENV['DB_HOST'] ?? 'localhost';
$port = $_ENV['DB_PORT'] ?? '3306';
$database = $_ENV['DB_DATABASE'] ?? 'movy_local';
$username = $_ENV['DB_USERNAME'] ?? 'root';
$password = $_ENV['DB_PASSWORD'] ?? '';

echo "=== CORREÇÃO DA CONFIGURAÇÃO DE CONFIRMAÇÃO DE PEDIDOS ===\n\n";

try {
    // Conectar ao banco de dados
    $dsn = "mysql:host={$host};port={$port};dbname={$database};charset=utf8mb4";
    $pdo = new PDO($dsn, $username, $password, [
        PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
        PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
    ]);
    
    echo "✅ Conectado ao banco de dados MySQL\n\n";
    
    // 1. Verificar configuração atual
    echo "1. Verificando configuração atual...\n";
    $stmt = $pdo->prepare("SELECT `key`, `value` FROM business_settings WHERE `key` = 'order_confirmation_model'");
    $stmt->execute();
    $current = $stmt->fetch();
    
    if ($current) {
        echo "   Configuração atual: {$current['key']} = {$current['value']}\n";
    } else {
        echo "   ⚠️  Configuração não encontrada no banco\n";
    }
    
    // 2. Alterar para 'store'
    echo "\n2. Alterando order_confirmation_model para 'store'...\n";
    $stmt = $pdo->prepare("
        INSERT INTO business_settings (`key`, `value`, created_at, updated_at)
        VALUES ('order_confirmation_model', 'store', NOW(), NOW())
        ON DUPLICATE KEY UPDATE `value` = 'store', updated_at = NOW()
    ");
    $stmt->execute();
    echo "   ✅ Configuração alterada com sucesso\n";
    
    // 3. Verificar se a alteração foi aplicada
    echo "\n3. Verificando alteração...\n";
    $stmt = $pdo->prepare("SELECT `key`, `value` FROM business_settings WHERE `key` = 'order_confirmation_model'");
    $stmt->execute();
    $updated = $stmt->fetch();
    
    if ($updated && $updated['value'] === 'store') {
        echo "   ✅ Configuração aplicada: {$updated['key']} = {$updated['value']}\n";
    } else {
        echo "   ❌ Erro: Configuração não foi aplicada corretamente\n";
    }
    
    // 4. Verificar outras configurações relacionadas
    echo "\n4. Verificando outras configurações relacionadas...\n";
    $stmt = $pdo->prepare("
        SELECT `key`, `value` FROM business_settings 
        WHERE `key` IN ('order_confirmation_model', 'guest_checkout_status', 'canceled_by_store', 'canceled_by_deliveryman')
        ORDER BY `key`
    ");
    $stmt->execute();
    $configs = $stmt->fetchAll();
    
    foreach ($configs as $config) {
        echo "   {$config['key']} = {$config['value']}\n";
    }
    
    echo "\n=== RESULTADO ===\n";
    echo "✅ Configuração alterada com sucesso!\n";
    echo "\n📋 O QUE MUDOU:\n";
    echo "   • order_confirmation_model = 'store'\n";
    echo "   • Agora os RESTAURANTES devem aceitar manualmente os pedidos\n";
    echo "   • Os pedidos não serão mais aceitos automaticamente\n";
    echo "\n🔄 PRÓXIMOS PASSOS:\n";
    echo "   1. Testar um novo pedido no app\n";
    echo "   2. Verificar se o restaurante precisa aceitar manualmente\n";
    echo "   3. Confirmar que não há mais aceitação automática\n";
    
} catch (PDOException $e) {
    echo "❌ Erro de conexão: " . $e->getMessage() . "\n\n";
    echo "🔧 VERIFICAÇÕES NECESSÁRIAS:\n";
    echo "   1. MySQL está rodando?\n";
    echo "   2. Credenciais do .env estão corretas?\n";
    echo "   3. Banco 'movy_local' existe?\n";
    echo "\n💡 COMANDOS PARA VERIFICAR:\n";
    echo "   • Iniciar XAMPP/MySQL\n";
    echo "   • Verificar se o banco existe\n";
    echo "   • Testar conexão manualmente\n";
} catch (Exception $e) {
    echo "❌ Erro geral: " . $e->getMessage() . "\n";
}

echo "\n=== FIM DO SCRIPT ===\n";
?>