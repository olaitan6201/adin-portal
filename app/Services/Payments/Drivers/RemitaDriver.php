<?php

namespace App\Services\Payments\Drivers;

use App\Models\PaymentTransaction as Payment;
use App\Services\Payments\Contracts\PaymentGatewayInterface;
use Illuminate\Support\Facades\Http;
use RuntimeException;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Support\Facades\Log;

class RemitaDriver implements PaymentGatewayInterface
{
    protected string $initUrl;
    protected string $paymentUrl;
    protected string $checkStatusUrl;
    protected string $merchantId;
    protected string $apiKey;
    protected string $serviceTypeId;

    public function __construct()
    {
        $this->initUrl = rtrim((string)config('services.remita.base_url'), '/');
        $this->paymentUrl = rtrim((string)config('services.remita.payment_url'), '/');
        $this->checkStatusUrl = rtrim((string)config('services.remita.check_status_url'), '/');
        $this->merchantId = (string)config('services.remita.merchant_id');
        $this->apiKey = (string)config('services.remita.api_key');
        $this->serviceTypeId = (string)config('services.remita.service_type_id');
    }

    public function initialize(Payment $payment, string $callbackUrl): array
    {
        $amount = number_format((float)$payment->amount, 2, '.', '');
        $orderId = $payment->reference;
        $apiHash = hash('sha512', $this->merchantId . $this->serviceTypeId . $orderId . $amount . $this->apiKey);

        try {
            $response = Http::connectTimeout(8)
                ->timeout(15)
                ->withHeaders([
                    'Content-Type' => 'application/json',
                    'Authorization' => "remitaConsumerKey={$this->merchantId},remitaConsumerToken={$apiHash}",
                ])
                ->post($this->initUrl, [
                    'serviceTypeId' => $this->serviceTypeId,
                    'amount' => $amount,
                    'orderId' => $orderId,
                    'payerName' => $payment->user->name,
                    'payerEmail' => $payment->user->email,
                    'payerPhone' => $payment->user->phone ?? '08000000000',
                    'description' => sprintf(
                        '%s (%s)',
                        $payment->payment_type->label(),
                        $payment->application?->application_number ?? $payment->reference
                    ),
                ]);
        } catch (ConnectionException $e) {
            Log::warning('Remita connection failed during initialization', [
                'order_id' => $orderId,
                'url' => $this->initUrl,
                'error' => $e->getMessage(),
            ]);

            throw new RuntimeException(
                'Unable to reach Remita payment gateway. Please check your internet connection and try again.',
                0,
                $e
            );
        }

        $rawText = trim((string)$response->body());
        $rawText = preg_replace('/^jsonp\s*\((.*)\)$/s', '$1', $rawText);
        $body = json_decode($rawText, true) ?? [];

        $statusCode = (string)($body['statuscode'] ?? '');
        $rrr = isset($body['RRR']) ? trim((string)$body['RRR']) : null;

        if ($statusCode !== '025' || empty($rrr)) {
            throw new RuntimeException($body['statusMessage'] ?? 'Error generating Remita RRR.');
        }

        $checkoutUrl = route('applicant.payments.remita.redirect', ['rrr' => $rrr]);

        return [
            'authorization_url' => $checkoutUrl,
            'gateway_reference' => $rrr,
            'raw' => $body,
        ];
    }

    public function verify(string $rrr): array
    {
        $rrr = trim($rrr);
        $apiHash = hash('sha512', $rrr . $this->apiKey . $this->merchantId);

        $response = Http::withHeaders([
            'Content-Type' => 'application/json',
            'Authorization' => "remitaConsumerKey={$this->merchantId},remitaConsumerToken={$apiHash}",
        ])->get("{$this->checkStatusUrl}/{$this->merchantId}/{$rrr}/{$apiHash}/status.reg");

        $body = $response->json() ?? [];
        $status = (string)($body['status'] ?? '');

        // '00' or '01' indicates successful transaction on Remita
        $verified = in_array($status, ['00', '01'], true);

        return [
            'verified' => $verified,
            'gateway_reference' => $rrr,
            'channel' => $body['paymentMode'] ?? 'remita',
            'raw' => $body,
        ];
    }
}
