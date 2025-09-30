<?php

// Verificação direta no banco sem Laravel

echo "=== VERIFICAÇÃO DIRETA NO BANCO ===\n";
echo "Data/Hora: " . date('Y-m-d H:i:s') . "\n\n";

try {
    // Conectar diretamente ao MySQL
    $pdo = new PDO('mysql:host=localhost;dbname=movy_local;charset=utf8', 'root', '');
    $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);

    echo "✅ Conexão com banco estabelecida\n\n";

    // Verificar se a configuração existe
    $stmt = $pdo->prepare("SELECT `key`, `value` FROM business_settings WHERE `key` = ?");
    $stmt->execute(['multibanco_machine_on_delivery']);
    $result = $stmt->fetch(PDO::FETCH_ASSOC);

    if ($result) {
        echo "✅ Configuração encontrada:\n";
        echo "   Key: {$result['key']}\n";
        echo "   Value: {$result['value']}\n";

        $decoded = json_decode($result['value'], true);
        if ($decoded !== null) {
            echo "   JSON válido: SIM\n";
            echo "   Status: " . (isset($decoded['status']) ? $decoded['status'] : 'N/A') . "\n";
            echo "   Status tipo: " . (isset($decoded['status']) ? gettype($decoded['status']) : 'N/A') . "\n";

            if (isset($decoded['status']) && $decoded['status']) {
                echo "   ✅ CONFIGURAÇÃO HABILITADA\n";
            } else {
                echo "   ❌ CONFIGURAÇÃO DESABILITADA\n";
            }
        } else {
            echo "   ❌ JSON inválido\n";
        }
    } else {
        echo "❌ Configuração NÃO encontrada\n";
        echo "\n🔧 Criando configuração...\n";

        $insertStmt = $pdo->prepare("INSERT INTO business_settings (`key`, `value`, created_at, updated_at) VALUES (?, ?, NOW(), NOW())");
        $value = json_encode(['status' => 1]);

        if ($insertStmt->execute(['multibanco_machine_on_delivery', $value])) {
            echo "✅ Configuração criada com sucesso!\n";
            echo "   Valor inserido: {$value}\n";
        } else {
            echo "❌ Erro ao criar configuração\n";
        }
    }

    echo "\n";

    // Verificar todas as configurações relacionadas
    echo "=== TODAS AS CONFIGURAÇÕES DE PAGAMENTO ===\n";
    $stmt = $pdo->query("SELECT `key`, `value` FROM business_settings WHERE `key` LIKE '%payment%' OR `key` LIKE '%multibanco%' OR `key` LIKE '%delivery%' ORDER BY `key`");

    while ($row = $stmt->fetch(PDO::FETCH_ASSOC)) {
        echo "{$row['key']}: {$row['value']}\n";
    }

} catch (PDOException $e) {
    echo "❌ Erro de conexão: " . $e->getMessage() . "\n";
} catch (Exception $e) {
    echo "❌ Erro geral: " . $e->getMessage() . "\n";
}

echo "\n=== FIM DA VERIFICAÇÃO ===\n";