<?php

echo "=== CORRIGINDO JSON DO MULTIBANCO ===\n";
echo "Data/Hora: " . date('Y-m-d H:i:s') . "\n\n";

// Configurações do banco
$host = 'localhost';
$username = 'root';
$password = '';
$database = 'movy_local';

try {
    // Conectar ao MySQL
    $pdo = new PDO("mysql:host=$host;dbname=$database;charset=utf8mb4", $username, $password);
    $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);

    echo "✅ Conectado ao banco de dados: $database\n\n";

    // Verificar valor atual
    echo "1. VERIFICANDO VALOR ATUAL\n";
    echo "===========================\n";

    $stmt = $pdo->prepare("SELECT `value` FROM business_settings WHERE `key` = 'multibanco_machine_on_delivery'");
    $stmt->execute();
    $result = $stmt->fetch(PDO::FETCH_ASSOC);

    if ($result) {
        echo "📋 Valor atual: " . $result['value'] . "\n";

        // Tentar decodificar JSON
        $decoded = json_decode($result['value'], true);
        if ($decoded === null) {
            echo "❌ JSON inválido detectado!\n";
            echo "🔧 Corrigindo...\n\n";

            // Corrigir o JSON
            $correctJson = '{"status":1}';

            $updateStmt = $pdo->prepare("UPDATE business_settings SET `value` = ?, updated_at = NOW() WHERE `key` = 'multibanco_machine_on_delivery'");

            if ($updateStmt->execute([$correctJson])) {
                echo "✅ JSON corrigido com sucesso!\n";
                echo "📋 Novo valor: $correctJson\n\n";
            } else {
                echo "❌ Erro ao corrigir JSON\n";
                exit(1);
            }
        } else {
            echo "✅ JSON já está válido\n";
            if (isset($decoded['status']) && $decoded['status'] == 1) {
                echo "✅ Multibanco está habilitado\n\n";
            } else {
                echo "❌ Multibanco está desabilitado\n";
                echo "🔧 Habilitando...\n";

                $correctJson = '{"status":1}';
                $updateStmt = $pdo->prepare("UPDATE business_settings SET `value` = ?, updated_at = NOW() WHERE `key` = 'multibanco_machine_on_delivery'");

                if ($updateStmt->execute([$correctJson])) {
                    echo "✅ Multibanco habilitado!\n\n";
                } else {
                    echo "❌ Erro ao habilitar\n";
                }
            }
        }
    } else {
        echo "❌ Configuração não encontrada!\n";
        echo "🔧 Criando configuração...\n";

        $correctJson = '{"status":1}';
        $insertStmt = $pdo->prepare("INSERT INTO business_settings (`key`, `value`, created_at, updated_at) VALUES (?, ?, NOW(), NOW())");

        if ($insertStmt->execute(['multibanco_machine_on_delivery', $correctJson])) {
            echo "✅ Configuração criada e habilitada!\n\n";
        } else {
            echo "❌ Erro ao criar configuração\n";
        }
    }

    // Verificação final
    echo "2. VERIFICAÇÃO FINAL\n";
    echo "====================\n";

    $stmt = $pdo->prepare("SELECT `value` FROM business_settings WHERE `key` = 'multibanco_machine_on_delivery'");
    $stmt->execute();
    $finalResult = $stmt->fetch(PDO::FETCH_ASSOC);

    if ($finalResult) {
        echo "📋 Valor final: " . $finalResult['value'] . "\n";

        $decoded = json_decode($finalResult['value'], true);
        if ($decoded && isset($decoded['status']) && $decoded['status'] == 1) {
            echo "🎉 SUCESSO: Multibanco está habilitado e com JSON válido!\n";
            echo "\n📋 PRÓXIMOS PASSOS:\n";
            echo "1. Teste no painel administrativo\n";
            echo "2. Verifique se aparece no app Flutter\n";
            echo "3. Faça um pedido de teste\n";
        } else {
            echo "❌ FALHA: Ainda há problemas na configuração\n";
        }
    } else {
        echo "❌ ERRO: Configuração não encontrada após correção\n";
    }

} catch (PDOException $e) {
    echo "❌ ERRO DE CONEXÃO: " . $e->getMessage() . "\n";
} catch (Exception $e) {
    echo "❌ ERRO GERAL: " . $e->getMessage() . "\n";
}

echo "\n=== FIM DA CORREÇÃO ===\n";
