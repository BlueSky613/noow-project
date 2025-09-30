<?php

echo "=== LIMPEZA DE DUPLICATAS ===\n\n";

try {
    $pdo = new PDO('mysql:host=localhost;dbname=movy_local', 'root', '');
    $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);

    echo "✅ Conectado ao banco\n\n";

    // Verificar duplicatas
    echo "1. VERIFICANDO DUPLICATAS:\n";
    $stmt = $pdo->prepare("SELECT `key`, COUNT(*) as count FROM business_settings WHERE `key` IN ('multibanco_machine_on_delivery', 'guest_checkout_status') GROUP BY `key` HAVING count > 1");
    $stmt->execute();
    $duplicates = $stmt->fetchAll(PDO::FETCH_ASSOC);

    if (empty($duplicates)) {
        echo "   ✅ Nenhuma duplicata encontrada\n";
    } else {
        foreach ($duplicates as $dup) {
            echo "   ❌ {$dup['key']}: {$dup['count']} registros\n";
        }
    }

    // Limpar duplicatas mantendo apenas o último registro
    echo "\n2. LIMPANDO DUPLICATAS:\n";

    // Para guest_checkout_status
    $stmt = $pdo->prepare("
        DELETE t1 FROM business_settings t1
        INNER JOIN business_settings t2
        WHERE t1.id < t2.id
        AND t1.key = t2.key
        AND t1.key = 'guest_checkout_status'
    ");
    $deleted_guest = $stmt->execute() ? $stmt->rowCount() : 0;
    echo "   Guest checkout: {$deleted_guest} duplicatas removidas\n";

    // Para multibanco_machine_on_delivery
    $stmt = $pdo->prepare("
        DELETE t1 FROM business_settings t1
        INNER JOIN business_settings t2
        WHERE t1.id < t2.id
        AND t1.key = t2.key
        AND t1.key = 'multibanco_machine_on_delivery'
    ");
    $deleted_multibanco = $stmt->execute() ? $stmt->rowCount() : 0;
    echo "   Multibanco: {$deleted_multibanco} duplicatas removidas\n";

    // Garantir que os valores finais estão corretos
    echo "\n3. GARANTINDO VALORES CORRETOS:\n";

    $stmt = $pdo->prepare("
        UPDATE business_settings
        SET `value` = '1', updated_at = NOW()
        WHERE `key` = 'guest_checkout_status'
    ");
    $stmt->execute();
    echo "   ✅ Guest checkout atualizado para '1'\n";

    $stmt = $pdo->prepare("
        UPDATE business_settings
        SET `value` = '{\"status\": 1}', updated_at = NOW()
        WHERE `key` = 'multibanco_machine_on_delivery'
    ");
    $stmt->execute();
    echo "   ✅ Multibanco atualizado para '{\"status\": 1}'\n";

    // Verificação final
    echo "\n4. VERIFICAÇÃO FINAL:\n";
    $stmt = $pdo->prepare("SELECT `key`, `value` FROM business_settings WHERE `key` IN ('multibanco_machine_on_delivery', 'guest_checkout_status') ORDER BY `key`");
    $stmt->execute();
    $final_configs = $stmt->fetchAll(PDO::FETCH_ASSOC);

    foreach ($final_configs as $config) {
        echo "   {$config['key']}: {$config['value']}\n";
    }

    echo "\n✅ LIMPEZA CONCLUÍDA COM SUCESSO!\n";

} catch (Exception $e) {
    echo "❌ ERRO: " . $e->getMessage() . "\n";
}

echo "\n=== FIM ===\n";

?>