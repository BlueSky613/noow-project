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

class MbWayController extends Controller
{
    use Processor;

    private $config_values;
    private $base_url;
    private PaymentRequest $payment;
    private $client;

    private $transaction_id;

    public function __construct(PaymentRequest $payment)
    {
        $config = $this->payment_config('mbway', 'payment_config');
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

        $business_name = "my_business";
        if ($data['additional_data'] != null) {
            $business = json_decode($data['additional_data']);
            $business_name = $business->business_name ?? $business_name;
        }


        // Prepare JSON body for credit card payment
        $payload = [
            "payment" => [
                "amount" => [
                    "currency" => "EUR",
                    "value" => (float) $data->payment_amount
                ],
                "lang" => "PT",
                "minutesFormUp" => 1440,
                "identifier" => $data->id,
                "successUrl" => route('mbway.success',['payment_id' => $data->id]),
                "failUrl" => "https://eupago.pt",
                "backUrl" => "https://eupago.pt",
                "customerPhone" => preg_replace('/^'.preg_quote($data->payer_information->country_code, '/').'/', '',$data->payer_information->phone) ?? "912345678",
                "countryCode" => $data->payer_information->country_code ?? "+351",
            ],
            "customer" => [
                "notify" => true,
                "email" => $data->payer_information->email ?? "teste@eupago.pt"
            ]
        ];

        $response = $this->client->post($this->base_url . '/api/v1.02/mbway/create', [
            'headers' => [
                'Authorization' => 'ApiKey ' . $this->config_values->api_key,
                'Content-Type' => 'application/json',
                'Accept' => 'application/json'
            ],
            'body' => json_encode($payload)
        ]);

        $result = json_decode($response->getBody(), true);

        if($result['transactionStatus'] == "Success") {
            $this->transaction_id = $result['transactionId'] ?? null;
            return view(('payment-views.mbway'));
        } else {
            return response()->json([
                'status' => false,
                'message' => $result['text'] ?? 'Error creating EuPago reference'
            ]);
        }

        // if (isset($result['estado']) && $result['estado'] == 0) {
        //     // Show reference, entity, and amount to user
        //     return view('payment-views.eupago', [
        //         'data' => $data,
        //         'entity' => $result['estado'],
        //         'reference' => $result['referencia'],
        //         'amount' => $result['valor']
        //     ]);
        // } else {
        //     return response()->json([
        //         'status' => false,
        //         'message' => $result['mensagem'] ?? 'Error creating EuPago reference'
        //     ]);
        // }
    }

    /**
     * Cancel payment
     */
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
            'payment_method' => 'creditcard',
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