<?php

/**
 * Script para testar se a configuração de confirmação de pedidos está funcionando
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

echo "=== TESTE DA CONFIGURAÇÃO DE CONFIRMAÇÃO DE PEDIDOS ===\n\n";

try {
    // Conectar ao banco de dados
    $dsn = "mysql:host={$host};port={$port};dbname={$database};charset=utf8mb4";
    $pdo = new PDO($dsn, $username, $password, [
        PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
        PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
    ]);
    
    echo "✅ Conectado ao banco de dados MySQL\n\n";
    
    // Verificar configuração atual
    echo "📋 CONFIGURAÇÃO ATUAL:\n";
    $stmt = $pdo->prepare("SELECT `key`, `value` FROM business_settings WHERE `key` = 'order_confirmation_model'");
    $stmt->execute();
    $config = $stmt->fetch();
    
    if ($config) {
        echo "   order_confirmation_model = {$config['value']}\n\n";
        
        if ($config['value'] === 'store') {
            echo "✅ CONFIGURAÇÃO CORRETA!\n";
            echo "   • Os restaurantes devem aceitar pedidos manualmente\n";
            echo "   • Não há mais aceitação automática\n\n";
        } else {
            echo "❌ CONFIGURAÇÃO INCORRETA!\n";
            echo "   • Valor atual: {$config['value']}\n";
            echo "   • Valor esperado: store\n\n";
        }
    } else {
        echo "❌ CONFIGURAÇÃO NÃO ENCONTRADA!\n\n";
    }
    
    // Verificar se há duplicatas
    echo "🔍 VERIFICANDO DUPLICATAS:\n";
    $stmt = $pdo->prepare("SELECT COUNT(*) as total FROM business_settings WHERE `key` = 'order_confirmation_model'");
    $stmt->execute();
    $count = $stmt->fetch();
    
    if ($count['total'] == 1) {
        echo "   ✅ Apenas 1 configuração encontrada (correto)\n\n";
    } else {
        echo "   ⚠️  {$count['total']} configurações encontradas (pode causar problemas)\n\n";
    }
    
    // Verificar outras configurações importantes
    echo "📊 OUTRAS CONFIGURAÇÕES RELACIONADAS:\n";
    $stmt = $pdo->prepare("
        SELECT `key`, `value` FROM business_settings 
        WHERE `key` IN ('guest_checkout_status', 'canceled_by_store', 'canceled_by_deliveryman')
        ORDER BY `key`
    ");
    $stmt->execute();
    $configs = $stmt->fetchAll();
    
    foreach ($configs as $cfg) {
        echo "   {$cfg['key']} = {$cfg['value']}\n";
    }
    
    echo "\n=== RESULTADO DO TESTE ===\n";
    
    if ($config && $config['value'] === 'store' && $count['total'] == 1) {
        echo "🎉 TESTE PASSOU! A configuração está correta.\n\n";
        echo "📱 PRÓXIMOS PASSOS PARA TESTAR NO APP:\n";
        echo "   1. Abra o app Flutter\n";
        echo "   2. Faça login como cliente\n";
        echo "   3. Adicione itens ao carrinho\n";
        echo "   4. Finalize um pedido\n";
        echo "   5. Verifique se o pedido fica 'Pendente'\n";
        echo "   6. Acesse o painel do restaurante\n";
        echo "   7. Confirme que precisa aceitar manualmente\n\n";
        echo "✅ Se o pedido ficar pendente até o restaurante aceitar, a correção funcionou!\n";
    } else {
        echo "❌ TESTE FALHOU! Há problemas na configuração.\n\n";
        echo "🔧 AÇÕES NECESSÁRIAS:\n";
        echo "   1. Verificar se o script SQL foi executado corretamente\n";
        echo "   2. Limpar configurações duplicadas\n";
        echo "   3. Executar novamente o fix_order_confirmation.sql\n";
    }
    
} catch (PDOException $e) {
    echo "❌ Erro de conexão: " . $e->getMessage() . "\n";
} catch (Exception $e) {
    echo "❌ Erro geral: " . $e->getMessage() . "\n";
}

echo "\n=== FIM DO TESTE ===\n";
?>