<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <title>Redirecting to Remita...</title>
</head>
<body onload="document.getElementById('remitaForm').submit()">
@php
    $merchantId  = (string) config('services.remita.merchant_id');
    $apiKey      = (string) config('services.remita.api_key');
    $paymentUrl  = (string) config('services.remita.payment_url');
    $hash        = hash('sha512', $merchantId . $rrr . $apiKey);
    $responseUrl = route('payments.callback', ['gateway' => 'remita']);
@endphp

<p style="font-family: sans-serif; text-align: center; margin-top: 20vh;">
    Connecting securely to Remita Payment Gateway (RRR: <strong>{{ $rrr }}</strong>)...
</p>

<form id="remitaForm" action="{{ $paymentUrl }}" method="POST">
    <input type="hidden" name="merchantId" value="{{ $merchantId }}">
    <input type="hidden" name="rrr" value="{{ $rrr }}">
    <input type="hidden" name="responseurl" value="{{ $responseUrl }}">
    <input type="hidden" name="hash" value="{{ $hash }}">
</form>
</body>
</html>
