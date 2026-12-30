<?php

namespace App\Services\Payments\Drivers;

use App\Models\PaymentTransaction  as Payment;
use App\Services\Payments\Contracts\PaymentGatewayInterface;
use Illuminate\Support\Facades\Http;
use RuntimeException;

class PaystackDriver implements PaymentGatewayInterface
{
    protected string $baseUrl;
    protected string $secretKey;

    public function __construct()
    {
        $this->baseUrl   = rtrim((string) config('services.paystack.payment_url'), '/');
        $this->secretKey = (string) config('services.paystack.secret_key');
    }

    public function initialize(Payment $payment, string $callbackUrl): array
    {
        $response = Http::withToken($this->secretKey)
            ->acceptJson()
            ->post("{$this->baseUrl}/transaction/initialize", [
                'email'        => $payment->user->email,
                'amount'       => (int) round($payment->amount * 100), // Kobo
                'reference'    => $payment->reference,
                'callback_url' => $callbackUrl,
                'metadata'     => [
                    'application_number' => $payment->application->application_number,
                    'payment_type'       => $payment->payment_type->value,
                    'payment_plan'       => $payment->payment_plan->value,
                ],
            ]);

        $body = $response->json();

        if (! $response->successful() || ! ($body['status'] ?? false)) {
            throw new RuntimeException($body['message'] ?? 'Unable to initialize Paystack transaction.');
        }

        return [
            'authorization_url' => $body['data']['authorization_url'],
            'gateway_reference' => $body['data']['reference'] ?? $payment->reference,
            'raw'               => $body,
        ];
    }

    public function verify(string $reference): array
    {
        $response = Http::withToken($this->secretKey)
            ->acceptJson()
            ->get("{$this->baseUrl}/transaction/verify/{$reference}");

        $body = $response->json();
        $data = $body['data'] ?? [];

        $verified = $response->successful()
            && ($body['status'] ?? false)
            && (($data['status'] ?? '') === 'success');

        return [
            'verified'          => $verified,
            'gateway_reference' => $data['reference'] ?? $reference,
            'channel'           => $data['channel'] ?? 'card/transfer',
            'raw'               => $body,
        ];
    }
}
