<?php

namespace App\Services;

use Illuminate\Support\Facades\Http;
use Psr\Log\LoggerInterface;

class VendusService
{
    protected $base;
    protected $token;
    protected $logger;
    protected $authType;

    public function __construct(LoggerInterface $logger)
    {
        $this->base = config('vendus.base_url');
        $this->token = config('vendus.api_token');
        $this->authType = config('vendus.auth_type', 'bearer');
        $this->logger = $logger;
    }

    protected function headers()
    {
        $headers = ['Accept' => 'application/json'];
        if ($this->authType === 'bearer') {
            $headers['Authorization'] = 'Bearer ' . $this->token;
        } else {
            $headers['X-API-Token'] = $this->token;
        }
        return $headers;
    }

    public function createCustomer(array $data)
    {
        try {
            $resp = Http::withHeaders($this->headers())->post($this->base . '/customers', $data);
            if ($resp->successful()) {
                return $resp->json();
            }
            $this->logger->error('Vendus createCustomer failed', ['body' => $resp->body()]);
            return null;
        } catch (\Exception $e) {
            $this->logger->error('Vendus createCustomer exception: ' . $e->getMessage());
            return null;
        }
    }

    public function createInvoice(array $data)
    {
        try {
            $resp = Http::withHeaders($this->headers())->post($this->base . '/invoices', $data);
            if ($resp->successful()) {
                return $resp->json();
            }
            $this->logger->error('Vendus createInvoice failed', ['body' => $resp->body()]);
            return null;
        } catch (\Exception $e) {
            $this->logger->error('Vendus createInvoice exception: ' . $e->getMessage());
            return null;
        }
    }
}
