<?php

namespace App\Services\PayWay;

use App\Enums\PaymentState;
use App\Exceptions\PayWayException;
use App\Models\Payment;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Support\Facades\Http;

/**
 * Talks to ABA PayWay, the payment service of ABA Bank.
 *
 * @see https://developer.payway.com.kh/aba-qr-api/qr-api
 * @see https://developer.payway.com.kh/ecommerce-checkout/check-transaction
 */
class PayWay
{
    private const int NOT_FOUND = 6;

    public function __construct(
        private string $url,
        private string $merchantId,
        private string $apiKey,
        private ?string $callbackUrl = null,
    ) {}

    public function isConfigured(): bool
    {
        return $this->merchantId !== '' && $this->apiKey !== '';
    }

    /**
     * Ask for a KHQR code that ABA Mobile and other Cambodian bank apps can scan.
     *
     * @return array{qr: string, deeplink: string|null}
     */
    public function createQr(Payment $payment): array
    {
        // PayWay signs the fields in exactly this order.
        $answer = $this->post('generate-qr', [
            'tran_id' => $payment->tran_id,
            'amount' => number_format($payment->order->total / 100, 2, '.', ''),
            'purchase_type' => 'purchase',
            'payment_option' => 'abapay_khqr',
            'callback_url' => $this->callbackUrl ? base64_encode($this->callbackUrl) : '',
            'currency' => 'USD',
            'lifetime' => Payment::MINUTES,
            'qr_image_template' => 'template3_color',
        ]);

        $qr = $answer['qrString'] ?? null;
        $deeplink = $answer['abapay_deeplink'] ?? null;

        if (! $this->succeeded($answer) || ! is_string($qr) || $qr === '') {
            throw $this->failure('generate-qr', $answer);
        }

        return ['qr' => $qr, 'deeplink' => is_string($deeplink) ? $deeplink : null];
    }

    /**
     * Ask PayWay itself whether the money arrived. Nothing else counts as proof.
     *
     * @phpstan-impure the customer can pay between two calls
     */
    public function state(Payment $payment): PaymentState
    {
        $answer = $this->post('check-transaction-2', ['tran_id' => $payment->tran_id]);

        if ($this->code($answer) === (string) self::NOT_FOUND) {
            // PayWay forgets payments here after 7 days, so then "not found"
            // does not mean "not paid".
            if ($payment->created_at?->lt(now()->subDays(6))) {
                throw $this->failure('check-transaction-2', $answer);
            }

            return PaymentState::Dead;
        }

        $data = $answer['data'] ?? null;

        if (! $this->succeeded($answer) || ! is_array($data) || ! is_numeric($data['payment_status_code'] ?? null)) {
            throw $this->failure('check-transaction-2', $answer);
        }

        return match ((int) $data['payment_status_code']) {
            0 => $this->paid($payment, $data),
            7 => PaymentState::Dead,
            2, 3 => PaymentState::Open,
            default => throw $this->failure('check-transaction-2', $answer),
        };
    }

    /** Stop accepting money for this payment. Returns false if PayWay refused. */
    public function close(Payment $payment): bool
    {
        return $this->succeeded($this->post('close-transaction', ['tran_id' => $payment->tran_id]));
    }

    /** @param  array<mixed>  $data */
    private function paid(Payment $payment, array $data): PaymentState
    {
        $amount = $data['original_amount'] ?? null;

        if (! is_numeric($amount) || (int) round((float) $amount * 100) !== $payment->order->total) {
            throw new PayWayException("PayWay payment {$payment->tran_id} has a different amount than order {$payment->order_id}.");
        }

        return PaymentState::Paid;
    }

    /**
     * @param  array<string, string|int>  $fields  In the order PayWay signs them
     * @return array<mixed>
     */
    private function post(string $path, array $fields): array
    {
        $fields = ['req_time' => now('UTC')->format('YmdHis'), 'merchant_id' => $this->merchantId] + $fields;
        $fields['hash'] = base64_encode(hash_hmac('sha512', implode('', $fields), $this->apiKey, true));

        try {
            $response = Http::acceptJson()->connectTimeout(5)->timeout(10)
                ->post(rtrim($this->url, '/')."/api/payment-gateway/v1/payments/{$path}", array_filter($fields, fn ($value) => $value !== ''));
        } catch (ConnectionException $exception) {
            throw new PayWayException("PayWay {$path} could not be reached.", previous: $exception);
        }

        // Errors also come as JSON with a status code, next to an HTTP 4xx.
        $answer = $response->json();

        return is_array($answer) ? $answer : throw new PayWayException("PayWay {$path} answered HTTP {$response->status()} without JSON.");
    }

    /** @param  array<mixed>  $answer */
    private function succeeded(array $answer): bool
    {
        return in_array($this->code($answer), ['0', '00'], true);
    }

    /** @param  array<mixed>  $answer */
    private function code(array $answer): string
    {
        $code = data_get($answer, 'status.code');

        return is_scalar($code) ? (string) $code : '';
    }

    /** @param  array<mixed>  $answer */
    private function failure(string $path, array $answer): PayWayException
    {
        $message = data_get($answer, 'status.message');

        return new PayWayException("PayWay {$path} failed with code {$this->code($answer)}: ".(is_string($message) ? $message : 'no message'));
    }
}
