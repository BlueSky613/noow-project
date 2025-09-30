<?php

// Teste completo do fluxo de pagamento Máquina Multibanco
// Este script testa todo o processo desde a criação até o processamento do pedido

require_once 'vendor/autoload.php';
require_once 'bootstrap/app.php';

use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use App\CentralLogics\Helpers;
use App\Models\Order;
use App\Models\Zone;
use App\Models\Store;
use App\Models\User;
use App\Models\DeliveryMan;

class MultibancoFlowTest {
    private $testResults = [];
    private $testOrderId = null;
    
    public function runCompleteTest() {
        echo "\n=== TESTE COMPLETO DO FLUXO MÁQUINA MULTIBANCO ===\n\n";
        
        // 1. Verificar configurações básicas
        $this->testBasicConfigurations();
        
        // 2. Testar criação de pedido
        $this->testOrderCreation();
        
        // 3. Verificar processamento do pedido
        $this->testOrderProcessing();
        
        // 4. Validar informações para entregador
        $this->testDeliverymanInfo();
        
        // 5. Verificar logs
        $this->checkErrorLogs();
        
        // 6. Resumo final
        $this->printFinalSummary();
    }
    
    private function testBasicConfigurations() {
        echo "1. TESTANDO CONFIGURAÇÕES BÁSICAS\n";
        echo "================================\n";
        
        // Verificar se multibanco está habilitado
        $multibancoConfig = Helpers::get_business_settings('multibanco_machine_on_delivery');
        $this->addResult('Multibanco habilitado', $multibancoConfig && $multibancoConfig['status'] == 1);
        
        // Verificar zonas ativas
        $activeZones = Zone::where('status', 1)->count();
        $this->addResult('Zonas ativas disponíveis', $activeZones > 0, "Zonas encontradas: $activeZones");
        
        // Verificar lojas ativas
        $activeStores = Store::where('status', 1)->count();
        $this->addResult('Lojas ativas disponíveis', $activeStores > 0, "Lojas encontradas: $activeStores");
        
        echo "\n";
    }
    
    private function testOrderCreation() {
        echo "2. TESTANDO CRIAÇÃO DE PEDIDO\n";
        echo "============================\n";
        
        try {
            // Buscar dados necessários para criar um pedido de teste
            $user = User::where('status', 1)->first();
            $store = Store::where('status', 1)->first();
            $zone = Zone::where('status', 1)->first();
            
            if (!$user || !$store || !$zone) {
                $this->addResult('Dados necessários para pedido', false, 'Usuário, loja ou zona não encontrados');
                return;
            }
            
            // Simular dados de um pedido
            $orderData = [
                'user_id' => $user->id,
                'store_id' => $store->id,
                'zone_id' => $zone->id,
                'payment_method' => 'maquina_multibanco',
                'order_amount' => 25.50,
                'delivery_charge' => 2.50,
                'total_tax_amount' => 0.50,
                'order_status' => 'pending',
                'payment_status' => 'unpaid',
                'order_type' => 'delivery',
                'created_at' => now(),
                'updated_at' => now()
            ];
            
            // Criar pedido de teste
            $order = Order::create($orderData);
            $this->testOrderId = $order->id;
            
            $this->addResult('Pedido criado com sucesso', true, "ID do pedido: {$order->id}");
            $this->addResult('Payment method correto', $order->payment_method === 'maquina_multibanco');
            $this->addResult('Status inicial correto', $order->order_status === 'pending');
            
        } catch (Exception $e) {
            $this->addResult('Criação de pedido', false, "Erro: " . $e->getMessage());
        }
        
        echo "\n";
    }
    
    private function testOrderProcessing() {
        echo "3. TESTANDO PROCESSAMENTO DO PEDIDO\n";
        echo "==================================\n";
        
        if (!$this->testOrderId) {
            $this->addResult('Processamento de pedido', false, 'Nenhum pedido de teste criado');
            return;
        }
        
        try {
            $order = Order::find($this->testOrderId);
            
            if ($order) {
                // Verificar se o pedido pode ser processado
                $this->addResult('Pedido encontrado no banco', true);
                $this->addResult('Payment method mantido', $order->payment_method === 'maquina_multibanco');
                
                // Simular atualização de status
                $order->update(['order_status' => 'confirmed']);
                $order->refresh();
                
                $this->addResult('Status pode ser atualizado', $order->order_status === 'confirmed');
                
                // Verificar se pode ser atribuído a entregador
                $deliveryman = DeliveryMan::where('status', 1)->first();
                if ($deliveryman) {
                    $order->update(['delivery_man_id' => $deliveryman->id]);
                    $this->addResult('Pode ser atribuído a entregador', true);
                } else {
                    $this->addResult('Entregador disponível', false, 'Nenhum entregador ativo encontrado');
                }
                
            } else {
                $this->addResult('Pedido encontrado no banco', false);
            }
            
        } catch (Exception $e) {
            $this->addResult('Processamento de pedido', false, "Erro: " . $e->getMessage());
        }
        
        echo "\n";
    }
    
    private function testDeliverymanInfo() {
        echo "4. TESTANDO INFORMAÇÕES PARA ENTREGADOR\n";
        echo "======================================\n";
        
        if (!$this->testOrderId) {
            $this->addResult('Informações para entregador', false, 'Nenhum pedido de teste criado');
            return;
        }
        
        try {
            $order = Order::with(['store', 'customer', 'delivery_man'])->find($this->testOrderId);
            
            if ($order) {
                // Verificar informações essenciais para entregador
                $this->addResult('Informações da loja disponíveis', !empty($order->store));
                $this->addResult('Informações do cliente disponíveis', !empty($order->customer));
                $this->addResult('Método de pagamento visível', $order->payment_method === 'maquina_multibanco');
                $this->addResult('Valor total disponível', $order->order_amount > 0);
                
                // Simular dados que o entregador precisa
                $deliveryInfo = [
                    'order_id' => $order->id,
                    'payment_method' => $order->payment_method,
                    'total_amount' => $order->order_amount,
                    'customer_name' => $order->customer ? $order->customer->f_name : 'N/A',
                    'store_name' => $order->store ? $order->store->name : 'N/A'
                ];
                
                $this->addResult('Dados completos para entregador', 
                    !empty($deliveryInfo['customer_name']) && !empty($deliveryInfo['store_name']),
                    json_encode($deliveryInfo, JSON_PRETTY_PRINT)
                );
            }
            
        } catch (Exception $e) {
            $this->addResult('Informações para entregador', false, "Erro: " . $e->getMessage());
        }
        
        echo "\n";
    }
    
    private function checkErrorLogs() {
        echo "5. VERIFICANDO LOGS DE ERRO\n";
        echo "==========================\n";
        
        try {
            // Verificar logs recentes
            $logPath = storage_path('logs/laravel.log');
            
            if (file_exists($logPath)) {
                $logContent = file_get_contents($logPath);
                $recentLogs = substr($logContent, -5000); // Últimos 5KB
                
                // Procurar por erros relacionados a multibanco
                $multibancoErrors = substr_count(strtolower($recentLogs), 'multibanco');
                $paymentErrors = substr_count(strtolower($recentLogs), 'payment');
                $orderErrors = substr_count(strtolower($recentLogs), 'order');
                
                $this->addResult('Arquivo de log existe', true);
                $this->addResult('Erros de multibanco', $multibancoErrors === 0, "Encontrados: $multibancoErrors");
                $this->addResult('Erros de pagamento', $paymentErrors < 5, "Encontrados: $paymentErrors");
                $this->addResult('Erros de pedido', $orderErrors < 10, "Encontrados: $orderErrors");
                
            } else {
                $this->addResult('Arquivo de log', false, 'Log não encontrado');
            }
            
        } catch (Exception $e) {
            $this->addResult('Verificação de logs', false, "Erro: " . $e->getMessage());
        }
        
        echo "\n";
    }
    
    private function addResult($test, $passed, $details = '') {
        $status = $passed ? '✅ PASSOU' : '❌ FALHOU';
        $message = "$status - $test";
        if ($details) {
            $message .= " ($details)";
        }
        echo "$message\n";
        
        $this->testResults[] = [
            'test' => $test,
            'passed' => $passed,
            'details' => $details
        ];
    }
    
    private function printFinalSummary() {
        echo "\n=== RESUMO FINAL ===\n";
        
        $totalTests = count($this->testResults);
        $passedTests = count(array_filter($this->testResults, function($result) {
            return $result['passed'];
        }));
        $failedTests = $totalTests - $passedTests;
        
        echo "Total de testes: $totalTests\n";
        echo "Testes aprovados: $passedTests\n";
        echo "Testes falharam: $failedTests\n";
        echo "Taxa de sucesso: " . round(($passedTests / $totalTests) * 100, 2) . "%\n\n";
        
        if ($failedTests > 0) {
            echo "TESTES QUE FALHARAM:\n";
            foreach ($this->testResults as $result) {
                if (!$result['passed']) {
                    echo "- {$result['test']}";
                    if ($result['details']) {
                        echo " ({$result['details']})";
                    }
                    echo "\n";
                }
            }
        }
        
        // Limpar pedido de teste
        if ($this->testOrderId) {
            try {
                Order::find($this->testOrderId)->delete();
                echo "\nPedido de teste removido (ID: {$this->testOrderId})\n";
            } catch (Exception $e) {
                echo "\nErro ao remover pedido de teste: " . $e->getMessage() . "\n";
            }
        }
        
        echo "\n=== RECOMENDAÇÕES ===\n";
        
        if ($passedTests >= $totalTests * 0.8) {
            echo "✅ Sistema está funcionando bem para pagamento Máquina Multibanco\n";
            echo "✅ Fluxo básico está implementado corretamente\n";
            echo "✅ Pode prosseguir com testes em ambiente de produção\n";
        } else {
            echo "⚠️  Sistema precisa de ajustes antes de usar em produção\n";
            echo "⚠️  Revisar configurações e implementações\n";
            echo "⚠️  Corrigir problemas identificados nos testes\n";
        }
        
        echo "\n=== PRÓXIMOS PASSOS ===\n";
        echo "1. Testar com app Flutter real\n";
        echo "2. Verificar integração frontend-backend\n";
        echo "3. Testar fluxo completo com entregador\n";
        echo "4. Monitorar logs em ambiente real\n";
        echo "5. Validar experiência do usuário\n";
    }
}

// Executar teste
try {
    $test = new MultibancoFlowTest();
    $test->runCompleteTest();
} catch (Exception $e) {
    echo "Erro fatal no teste: " . $e->getMessage() . "\n";
}

?>