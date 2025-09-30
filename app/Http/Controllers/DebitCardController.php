<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Routing\Controller;
use Illuminate\Support\Facades\Validator;
use Illuminate\Support\Facades\Log;
use App\Traits\Processor;
use App\Models\PaymentRequest;
use Illuminate\Support\Facades\Redirect;
use GuzzleHttp\Client;

class DebitCardController extends Controller
{
    use Processor;

    private $config_values;
    private $base_url;
    private PaymentRequest $payment;
    private $client;

    private $transaction_id;

    private $reference;

    private $payment_id;

    public function __construct(PaymentRequest $payment)
    {
        $config = $this->payment_config('debitcard', 'payment_config');
        if (!is_null($config) && $config->mode == 'live') {
            $this->config_values = json_decode($config->live_values);
        } elseif (!is_null($config) && $config->mode == 'test') {
            $this->config_values = json_decode($config->test_values);
        }
        if($config){
            $this->base_url = $this->config_values->endpoint ?? 'https://clientes.eupago.pt';
        }
        $this->payment = $payment;
        $this->client = new Client();
    }

    /**
     * Initiate payment and generate reference
     */
    public function payment(Request $request)
    {
        $validator = Validator::make($request->all(), [
            'payment_id' => 'required|uuid'
        ]);

        if ($validator->fails()) {
            return response()->json($this->response_formatter(GATEWAYS_DEFAULT_400, null, $this->error_processor($validator)), 400);
        }

        $data = $this->payment::where(['id' => $request['payment_id']])->where(['is_paid' => 0])->first();
        if (!isset($data)) {
            return response()->json($this->response_formatter(GATEWAYS_DEFAULT_204), 200);
        }

        return view(('payment-views.debit'));
    }

    /**
     * Cancel payment
     */

    public function authenticate(Request $request) {
        $validator = Validator::make($request->all(), [
            'iban' => 'required|string',
            'bic' => 'required|string',
            'name' => 'required|string',
            'email' => 'required|email',
            'street' => 'nullable|string',
            'zipCode' => 'nullable|string',
            'locality' => 'nullable|string',
            'country' => 'nullable|string',
            'date' => 'nullable|date_format:Y-m-d',
            'amount' => 'required|numeric',
            'periodicity' => 'nullable|string',
            'limitDate' => 'required|date_format:Y-m-d',
            'type' => 'nullable|string',
        ]);

        if ($validator->fails()) {
            return response()->json(['status' => false, 'errors' => $validator->errors()], 400);
        }

        $data = $this->payment::where(['id' => $request['payment_id']])->where(['is_paid' => 0])->first();
        $this->payment_id = $data->id ?? null;
        $payload = [
            'identifier' => $data->id,
            'adminCallback' => "https://exemplo.pt",
            'debtor' => [
                'name' => $request->input('name'),
                'email' => $request->input('email'),
                'iban' => $request->input('iban'),
                'bic' => $request->input('bic'),
                'address' => [
                    'street' => $request->input('street'),
                    'zipCode' => $request->input('zipCode'),
                    'locality' => $request->input('locality'),
                    'country' => $request->input('country')
                ]
            ],
            'payment' => [
                'date' => $request->input('date'),
                'amount' => number_format((float)$request->input('amount'), 2, '.', ''),
                'autoProcess' => "1",
                'periodicity' => $request->input('periodicity'),
                'limitDate' => $request->input('limitDate'),
                'type' => $request->input('type')
            ]
        ];

        // If configured, forward to external API
        try {
            $endpoint = $this->base_url . '/api/v1.02/directdebit/authenticate';
            $response = $this->client->post($endpoint, [
                'headers' => [
                    'Authorization' => 'ApiKey ' . ($this->config_values->api_key ?? ''),
                    'Content-Type' => 'application/json',
                    'Accept' => 'application/json'
                ],
                'body' => json_encode($payload)
            ]);

            $result = json_decode($response->getBody(), true);
            if($result['transactionStatus'] == "Success") {
                $this->transaction_id = $result['transactionId'] ?? null;
                $this->reference = $result['reference'];
                return view(('payment-views.debitpay'), compact($result['reference']));
            } else {
                return response()->json(['status' => false, 'message' => $result['text'] ?? 'Authentication failed', 'payload' => $payload], 400);
            }
        } catch (\Exception $e) {
            // If external call fails, return payload for debugging
            Log::error('DebitCard authenticate error: ' . $e->getMessage());
            return response()->json(['status' => false, 'message' => $e->getMessage(), 'payload' => $payload], 500);
        }
    }

    public function confirm(Request $request)
    {
        $validator = Validator::make($request->all(), [
            'date' => 'required|date_format:Y-m-d',
            'amount' => 'required|numeric',
            'type' => 'required|in:RCUR,FNAL'
        ]);

        if ($validator->fails()) {
            return response()->json(['status' => false, 'errors' => $validator->errors()], 400);
        }

        $payload = [
            'date' => $request->input('date'),
            'amount' => number_format((float)$request->input('amount'), 2, '.', ''),
            'type' => $request->input('type')
        ];

        try {
            $endpoint = $this->base_url . '/api/v1.02/directdebit/payment/' . urlencode($this->reference);
            $response = $this->client->post($endpoint, [
                'headers' => [
                    'Authorization' => 'ApiKey ' . ($this->config_values->api_key ?? ''),
                    'Content-Type' => 'application/json',
                    'Accept' => 'application/json'
                ],
                'body' => json_encode($payload)
            ]);

            $result = json_decode($response->getBody(), true);

            if (isset($result['transactionStatus']) && $result['transactionStatus'] === 'Success') {
                // On success redirect to success route
                return redirect()->route('debitcard.success', ['payment_id' => $this->payment_id]);
            }

            return response()->json(['status' => false, 'external' => $result]);
        } catch (\Exception $e) {
            Log::error('DebitCard confirm error: ' . $e->getMessage());
            return response()->json(['status' => false, 'message' => $e->getMessage(), 'payload' => $payload], 500);
        }
    }

    public function cancel(Request $request)
    {
        $data = $this->payment::where(['id' => $request['payment_id']])->first();
        return $this->payment_response($data,'cancel');
    }

    /**
     * Callback from EuPago (webhook)
     */
    public function callback(Request $request)
    {
        $payment_id = $request->input('id');
        $status = $request->input('estado');
        $transaction_id = $request->input('referencia');

        $data = $this->payment::where(['id' => $payment_id])->first();

        if ($status == 'ok' && $data) {
            $data->payment_method = 'eupago';
            $data->is_paid = 1;
            $data->transaction_id = $transaction_id;
            $data->save();
            if (isset($data) && function_exists($data->success_hook)) {
                call_user_func($data->success_hook, $data);
            }
            return $this->payment_response($data, 'success');
        } else {
            if (isset($data) && function_exists($data->failure_hook)) {
                call_user_func($data->failure_hook, $data);
            }
            return $this->payment_response($data, 'fail');
        }
    }

    public function success(Request $request)
    {
        $this->payment::where(['id' => $request['payment_id']])->update([
            'payment_method' => 'debitcard',
            'is_paid' => 1,
            'transaction_id' => $this->transaction_id,
        ]);

        $data = $this->payment::where(['id' => $request['payment_id']])->first();

        if (isset($data) && function_exists($data->success_hook)) {
            call_user_func($data->success_hook, $data);
        }

        return $this->payment_response($data,'success');
    }

    /**
     * Verify payment status (optional)
     */
    public function verifyPayment(Request $request)
    {

        $response = $this->client->post($this->base_url . '/api/mb/consult', [
            'form_params' => [
                'chave' => $this->config_values->chave,
                'referencia' => $request['reference'],
                'entidade' => $request['entity'],
            ],
            'headers' => [
                'Authorization' => 'ApiKey ' . $this->config_values->chave
            ]
        ]);
        $result = json_decode($response->getBody(), true);

        $paymentData = $this->payment::where(['id' => $request['payment_id']])->first();

        if (isset($result['estado']) && $result['estado'] == 0 && $result['pago'] == 1) {
            $this->payment::where(['id' => $request['payment_id']])->update([
                'payment_method' => 'eupago',
                'is_paid' => 1,
                'transaction_id' => $request['reference'],
            ]);
            if (isset($paymentData) && function_exists($paymentData->success_hook)) {
                call_user_func($paymentData->success_hook, $paymentData);
            }
            return $this->payment_response($paymentData, 'success');
        } else {
            if (isset($paymentData) && function_exists($paymentData->failure_hook)) {
                call_user_func($paymentData->failure_hook, $paymentData);
            }
            return $this->payment_response($paymentData, 'fail');
        }
    }
}