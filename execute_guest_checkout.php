<?php

echo "=== EXECUTANDO GUEST CHECKOUT - CONEXÃO DIRETA MYSQL ===\n";
echo "Data/Hora: " . date('Y-m-d H:i:s') . "\n\n";

// Configurações do banco (do arquivo .env)
$host = 'localhost';
$username = 'root';
$password = '';
$database = 'movy_local';

try {
    // Conectar ao MySQL
    $pdo = new PDO("mysql:host=$host;dbname=$database;charset=utf8mb4", $username, $password);
    $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
    
    echo "✅ Conexão com MySQL estabelecida\n";
    echo "📊 Banco de dados: $database\n\n";
    
    // 1. Verificar configuração atual do guest checkout
    echo "1. VERIFICANDO CONFIGURAÇÃO ATUAL\n";
    echo "==================================\n";
    
    $stmt = $pdo->prepare("SELECT * FROM business_settings WHERE `key` = 'guest_checkout_status'");
    $stmt->execute();
    $config = $stmt->fetch(PDO::FETCH_ASSOC);
    
    if ($config) {
        echo "✅ Configuração encontrada:\n";
        echo "   Key: " . $config['key'] . "\n";
        echo "   Value: " . $config['value'] . "\n";
        echo "   Updated: " . $config['updated_at'] . "\n";
    } else {
        echo "❌ Configuração não encontrada\n";
    }
    
    // 2. Habilitar guest checkout
    echo "\n2. HABILITANDO GUEST CHECKOUT\n";
    echo "==============================\n";
    
    $sql = "INSERT INTO business_settings (`key`, `value`, created_at, updated_at) 
            VALUES ('guest_checkout_status', '1', NOW(), NOW()) 
            ON DUPLICATE KEY UPDATE `value` = '1', updated_at = NOW()";
    
    if ($pdo->exec($sql)) {
        echo "✅ Guest checkout habilitado com sucesso!\n";
    } else {
        echo "❌ Erro ao habilitar guest checkout\n";
    }
    
    // 3. Verificar resultado
    echo "\n3. VERIFICANDO RESULTADO\n";
    echo "========================\n";
    
    $stmt = $pdo->prepare("SELECT `key`, `value`, updated_at FROM business_settings WHERE `key` = 'guest_checkout_status'");
    $stmt->execute();
    $result = $stmt->fetch(PDO::FETCH_ASSOC);
    
    if ($result) {
        echo "✅ Configuração final:\n";
        echo "   Key: " . $result['key'] . "\n";
        echo "   Value: " . $result['value'] . "\n";
        echo "   Updated: " . $result['updated_at'] . "\n";
        
        if ($result['value'] == '1') {
            echo "\n🎉 SUCESSO! Guest checkout está HABILITADO\n";
        } else {
            echo "\n❌ PROBLEMA: Guest checkout ainda está desabilitado\n";
        }
    }
    
    // 4. Verificar também Multibanco
    echo "\n4. VERIFICANDO MULTIBANCO\n";
    echo "=========================\n";
    
    $stmt = $pdo->prepare("SELECT `key`, `value` FROM business_settings WHERE `key` = 'multibanco_machine_on_delivery'");
    $stmt->execute();
    $multibanco = $stmt->fetch(PDO::FETCH_ASSOC);
    
    if ($multibanco) {
        echo "✅ Multibanco encontrado: " . $multibanco['value'] . "\n";
        $decoded = json_decode($multibanco['value'], true);
        if ($decoded && isset($decoded['status']) && $decoded['status']) {
            echo "✅ Multibanco está HABILITADO\n";
        } else {
            echo "❌ Multibanco está DESABILITADO\n";
        }
    } else {
        echo "❌ Configuração do Multibanco não encontrada\n";
    }
    
    echo "\n=== CONFIGURAÇÃO CONCLUÍDA ===\n";
    echo "\nPróximos passos para teste:\n";
    echo "1. Teste no app Flutter com usuário logado\n";
    echo "2. Teste no app Flutter sem login (guest)\n";
    echo "3. Verifique se o Multibanco funciona em ambos os casos\n";
    echo "4. Confirme que não há mais erro 401 de autenticação\n";
    
} catch (PDOException $e) {
    echo "❌ ERRO DE CONEXÃO: " . $e->getMessage() . "\n";
    echo "\n🔧 VERIFIQUE:\n";
    echo "1. Se o MySQL está rodando\n";
    echo "2. Se as credenciais estão corretas\n";
    echo "3. Se o banco 'movy_local' existe\n";
} catch (Exception $e) {
    echo "❌ ERRO GERAL: " . $e->getMessage() . "\n";
}

echo "\n=== FIM DA EXECUÇÃO ===\n";

?>