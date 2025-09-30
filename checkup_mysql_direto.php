<?php

echo "=== CHECKUP MULTIBANCO - CONEXÃO DIRETA MYSQL ===\n";
echo "Data/Hora: " . date('Y-m-d H:i:s') . "\n\n";

// Configurações do banco (ajuste conforme necessário)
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
    
    // 1. Verificar se a tabela business_settings existe
    echo "1. VERIFICANDO TABELA BUSINESS_SETTINGS\n";
    echo "=========================================\n";
    
    $stmt = $pdo->query("SHOW TABLES LIKE 'business_settings'");
    if ($stmt->rowCount() > 0) {
        echo "✅ Tabela 'business_settings' existe\n";
        
        // Contar registros na tabela
        $stmt = $pdo->query("SELECT COUNT(*) as total FROM business_settings");
        $total = $stmt->fetch(PDO::FETCH_ASSOC)['total'];
        echo "📊 Total de configurações: $total\n\n";
        
    } else {
        echo "❌ ERRO CRÍTICO: Tabela 'business_settings' não existe!\n";
        exit(1);
    }
    
    // 2. Verificar configuração do Multibanco
    echo "2. VERIFICANDO CONFIGURAÇÃO MULTIBANCO\n";
    echo "======================================\n";
    
    $stmt = $pdo->prepare("SELECT * FROM business_settings WHERE `key` = 'multibanco_machine_on_delivery'");
    $stmt->execute();
    $config = $stmt->fetch(PDO::FETCH_ASSOC);
    
    if ($config) {
        echo "✅ Configuração encontrada:\n";
        echo "   ID: " . $config['id'] . "\n";
        echo "   Key: " . $config['key'] . "\n";
        echo "   Value: " . $config['value'] . "\n";
        echo "   Created: " . $config['created_at'] . "\n";
        echo "   Updated: " . $config['updated_at'] . "\n";
        
        // Verificar se está habilitado
        $value = json_decode($config['value'], true);
        if ($value && isset($value['status'])) {
            if ($value['status'] == 1) {
                echo "✅ STATUS: HABILITADO\n";
            } else {
                echo "❌ STATUS: DESABILITADO\n";
                
                // Tentar habilitar
                echo "🔧 Tentando habilitar...\n";
                $newValue = json_encode(['status' => 1]);
                $updateStmt = $pdo->prepare("UPDATE business_settings SET `value` = ?, updated_at = NOW() WHERE `key` = 'multibanco_machine_on_delivery'");
                if ($updateStmt->execute([$newValue])) {
                    echo "✅ Multibanco habilitado com sucesso!\n";
                } else {
                    echo "❌ Erro ao habilitar Multibanco\n";
                }
            }
        } else {
            echo "❌ Valor inválido na configuração\n";
        }
        
    } else {
        echo "❌ Configuração 'multibanco_machine_on_delivery' NÃO EXISTE\n";
        echo "🔧 Criando configuração...\n";
        
        $insertStmt = $pdo->prepare("INSERT INTO business_settings (`key`, `value`, created_at, updated_at) VALUES (?, ?, NOW(), NOW())");
        $value = json_encode(['status' => 1]);
        
        if ($insertStmt->execute(['multibanco_machine_on_delivery', $value])) {
            echo "✅ Configuração criada e habilitada com sucesso!\n";
        } else {
            echo "❌ Erro ao criar configuração\n";
        }
    }
    
    echo "\n";
    
    // 3. Verificar outras configurações de pagamento
    echo "3. VERIFICANDO OUTRAS CONFIGURAÇÕES DE PAGAMENTO\n";
    echo "================================================\n";
    
    $paymentConfigs = ['cash_on_delivery', 'digital_payment', 'offline_payment'];
    
    foreach ($paymentConfigs as $configKey) {
        $stmt = $pdo->prepare("SELECT `value` FROM business_settings WHERE `key` = ?");
        $stmt->execute([$configKey]);
        $result = $stmt->fetch(PDO::FETCH_ASSOC);
        
        if ($result) {
            $value = json_decode($result['value'], true);
            $status = (isset($value['status']) && $value['status']) ? 'HABILITADO' : 'DESABILITADO';
            echo "📋 $configKey: $status\n";
        } else {
            echo "📋 $configKey: NÃO CONFIGURADO\n";
        }
    }
    
    echo "\n";
    
    // 4. Verificar zonas e lojas
    echo "4. VERIFICANDO ZONAS E LOJAS\n";
    echo "=============================\n";
    
    // Verificar zonas
    $stmt = $pdo->query("SELECT COUNT(*) as total FROM zones");
    $totalZonas = $stmt->fetch(PDO::FETCH_ASSOC)['total'];
    
    $stmt = $pdo->query("SELECT COUNT(*) as ativas FROM zones WHERE status = 1");
    $zonasAtivas = $stmt->fetch(PDO::FETCH_ASSOC)['ativas'];
    
    echo "📍 Zonas: $zonasAtivas ativas de $totalZonas total\n";
    
    // Verificar lojas
    $stmt = $pdo->query("SELECT COUNT(*) as total FROM stores");
    $totalLojas = $stmt->fetch(PDO::FETCH_ASSOC)['total'];
    
    $stmt = $pdo->query("SELECT COUNT(*) as ativas FROM stores WHERE status = 1");
    $lojasAtivas = $stmt->fetch(PDO::FETCH_ASSOC)['ativas'];
    
    echo "🏪 Lojas: $lojasAtivas ativas de $totalLojas total\n";
    
    echo "\n";
    
    // 5. Verificar configuração final do Multibanco
    echo "5. VERIFICAÇÃO FINAL\n";
    echo "====================\n";
    
    $stmt = $pdo->prepare("SELECT `value` FROM business_settings WHERE `key` = 'multibanco_machine_on_delivery'");
    $stmt->execute();
    $finalConfig = $stmt->fetch(PDO::FETCH_ASSOC);
    
    if ($finalConfig) {
        $value = json_decode($finalConfig['value'], true);
        if ($value && isset($value['status']) && $value['status'] == 1) {
            echo "🎉 RESULTADO: MULTIBANCO ESTÁ HABILITADO!\n";
            echo "\n📋 PRÓXIMOS PASSOS:\n";
            echo "1. Teste no painel administrativo\n";
            echo "2. Verifique se aparece no app Flutter\n";
            echo "3. Faça um pedido de teste\n";
        } else {
            echo "❌ RESULTADO: MULTIBANCO AINDA ESTÁ DESABILITADO\n";
            echo "\n🔧 AÇÕES NECESSÁRIAS:\n";
            echo "1. Habilite manualmente no painel admin\n";
            echo "2. Verifique permissões do banco de dados\n";
        }
    } else {
        echo "❌ RESULTADO: CONFIGURAÇÃO NÃO EXISTE\n";
    }
    
} catch (PDOException $e) {
    echo "❌ ERRO DE CONEXÃO: " . $e->getMessage() . "\n";
    echo "\n🔧 VERIFIQUE:\n";
    echo "1. Se o MySQL está rodando\n";
    echo "2. Se as credenciais estão corretas\n";
    echo "3. Se o banco 'nova_movy_3' existe\n";
} catch (Exception $e) {
    echo "❌ ERRO GERAL: " . $e->getMessage() . "\n";
}

echo "\n=== FIM DO CHECKUP ===\n";