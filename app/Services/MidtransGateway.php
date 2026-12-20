<?php

namespace App\Services;

use Carbon\CarbonImmutable;
use Carbon\CarbonInterface;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Http\Client\Response;
use Illuminate\Support\Facades\Http;

class MidtransGateway
{
    private const SNAP_URL = 'https://app.sandbox.midtrans.com/snap/v1';

    private const CORE_URL = 'https://api.sandbox.midtrans.com/v2';

    /**
     * @return array{token: string, redirect_url: string}
     */
    public function create(string $orderId, int $amount, CarbonInterface $expiresAt, string $finishUrl): array
    {
        if ($amount < 1 || ! preg_match('/^[A-Za-z0-9_.~-]{1,50}$/D', $orderId)) {
            throw new MidtransException('Data tagihan Midtrans tidak valid.');
        }

        $remainingSeconds = $expiresAt->getTimestamp() - now()->getTimestamp();

        if ($remainingSeconds <= 0 || $remainingSeconds > 604800) {
            throw new MidtransException('Sisa waktu pembayaran tidak mencukupi untuk membuka sesi Midtrans.');
        }

        // An explicit start time and whole-minute duration preserve the original deadline.
        $durationMinutes = max(5, (int) ceil($remainingSeconds / 60));
        $startTime = CarbonImmutable::instance($expiresAt)
            ->subMinutes($durationMinutes)
            ->setTimezone('Asia/Jakarta');

        $response = $this->request('POST', self::SNAP_URL.'/transactions', [
            'transaction_details' => [
                'order_id' => $orderId,
                'gross_amount' => $amount,
            ],
            'enabled_payments' => ['bca_va', 'bni_va', 'bri_va', 'permata_va', 'echannel', 'gopay', 'other_qris'],
            'expiry' => [
                'start_time' => $startTime->format('Y-m-d H:i:s O'),
                'duration' => $durationMinutes,
                'unit' => 'minutes',
            ],
            'callbacks' => [
                'finish' => $finishUrl,
            ],
            'gopay' => [
                'enable_callback' => true,
                'callback_url' => $finishUrl,
            ],
        ]);

        $data = $response->json();

        if (! $response->successful() || ! is_array($data)
            || ! empty($data['error_messages'])
            || (isset($data['status_code']) && ! in_array((string) $data['status_code'], ['200', '201'], true))
            || ! is_string($data['token'] ?? null) || $data['token'] === ''
            || ! is_string($data['redirect_url'] ?? null)
            || ! $this->isSandboxCheckoutUrl($data['redirect_url'])) {
            throw new MidtransException('Midtrans tidak dapat membuat sesi pembayaran. Silakan coba lagi.');
        }

        return [
            'token' => $data['token'],
            'redirect_url' => $data['redirect_url'],
        ];
    }

    /**
     * @return array<string, mixed>|null
     */
    public function getStatus(string $orderId): ?array
    {
        $response = $this->request('GET', $this->transactionUrl($orderId, 'status'));
        $data = $response->json();

        if (is_array($data) && ($response->successful() || $response->notFound())
            && (string) ($data['status_code'] ?? '') === '404'
            && ! isset($data['transaction_status'])) {
            return null;
        }

        if (! $response->successful() || ! is_array($data)
            || ! in_array((string) ($data['status_code'] ?? ''), ['200', '201', '202', '406', '407'], true)
            || ! is_string($data['transaction_status'] ?? null)
            || ! $this->matchesTransaction($data, $orderId)) {
            throw new MidtransException('Status transaksi Midtrans belum dapat diverifikasi. Silakan coba lagi.');
        }

        return $data;
    }

    public function cancelSession(string $token): bool
    {
        if ($token === '') {
            return false;
        }

        $response = $this->request('POST', self::SNAP_URL.'/transactions/'.rawurlencode($token).'/cancel');
        $data = $response->json();

        if (! is_array($data)) {
            return false;
        }

        if ($response->successful() && is_string($data['canceled_at'] ?? null)
            && $data['canceled_at'] !== '' && empty($data['error_messages'])
            && (! isset($data['status_code']) || (string) $data['status_code'] === '200')) {
            return true;
        }

        $errors = $data['error_messages'] ?? [];

        if (($response->successful() || in_array($response->status(), [400, 404, 409, 422], true))
            && is_array($errors)
            && count($errors) === 1
            && in_array('token already canceled', $errors, true)) {
            return true;
        }

        return false;
    }

    public function expire(string $orderId): void
    {
        $this->transition($orderId, 'expire', [], ['200', '407'], ['expire']);
    }

    public function cancel(string $orderId): void
    {
        $this->transition($orderId, 'cancel', [], ['200'], ['cancel']);
    }

    public function refund(string $orderId, int $amount, string $refundKey): void
    {
        if ($amount < 1 || $refundKey === '') {
            throw new MidtransException('Data pengembalian dana Midtrans tidak valid.');
        }

        $this->transition($orderId, 'refund', [
            'refund_key' => $refundKey,
            'amount' => $amount,
            'reason' => 'Pembatalan reservasi villa',
        ], ['200'], ['refund', 'partial_refund']);
    }

    /** @param array<string, mixed> $payload */
    public function verifyNotification(array $payload): bool
    {
        $secret = config('services.midtrans.signature_secret_key');

        if (! is_string($secret) || trim($secret) === '') {
            return false;
        }

        foreach (['order_id', 'status_code', 'gross_amount', 'signature_key'] as $field) {
            if (! is_string($payload[$field] ?? null) || $payload[$field] === '') {
                return false;
            }
        }

        $expected = hash('sha512', $payload['order_id'].$payload['status_code'].$payload['gross_amount'].$secret);

        return hash_equals($expected, $payload['signature_key']);
    }

    private function isSandboxCheckoutUrl(string $url): bool
    {
        $parts = parse_url($url);

        return is_array($parts)
            && ($parts['scheme'] ?? null) === 'https'
            && ($parts['host'] ?? null) === 'app.sandbox.midtrans.com'
            && ! isset($parts['user'], $parts['pass'])
            && ! isset($parts['user']) && ! isset($parts['pass'])
            && (! isset($parts['port']) || $parts['port'] === 443)
            && str_starts_with($parts['path'] ?? '', '/snap/');
    }

    /** @param array<string, mixed> $data */
    private function matchesTransaction(array $data, string $identifier): bool
    {
        return ($data['order_id'] ?? null) === $identifier
            || ($data['transaction_id'] ?? null) === $identifier;
    }

    private function transactionUrl(string $orderId, string $operation): string
    {
        return self::CORE_URL.'/'.rawurlencode($orderId).'/'.$operation;
    }

    /**
     * @param  array<string, mixed>  $body
     * @param  list<string>  $acceptedCodes
     * @param  list<string>  $acceptedStatuses
     */
    private function transition(string $orderId, string $operation, array $body, array $acceptedCodes, array $acceptedStatuses): void
    {
        $response = $this->request('POST', $this->transactionUrl($orderId, $operation), $body);
        $data = $response->json();

        if (! $response->successful() || ! is_array($data)
            || ! in_array((string) ($data['status_code'] ?? ''), $acceptedCodes, true)
            || ! in_array($data['transaction_status'] ?? null, $acceptedStatuses, true)
            || ! $this->matchesTransaction($data, $orderId)) {
            throw new MidtransException('Perubahan transaksi Midtrans belum dikonfirmasi. Periksa status kembali.');
        }
    }

    /** @param array<string, mixed> $body */
    private function request(string $method, string $url, array $body = []): Response
    {
        $serverKey = config('services.midtrans.server_key');

        if (! is_string($serverKey) || trim($serverKey) === '') {
            throw new MidtransException('Server Key Midtrans Sandbox belum dikonfigurasi.');
        }

        try {
            $client = Http::withBasicAuth($serverKey, '')
                ->acceptJson()
                ->asJson()
                ->withoutRedirecting()
                ->connectTimeout(2)
                ->timeout(5);

            $response = $method === 'GET' ? $client->get($url) : $client->post($url, $body);

            if (in_array($response->status(), [401, 403], true)) {
                throw new MidtransException('Server Key Midtrans Sandbox tidak valid atau tidak memiliki izin yang dibutuhkan.');
            }

            return $response;
        } catch (ConnectionException) {
            // Do not retain the HTTP exception because it may contain sensitive request details.
            throw new MidtransException('Midtrans belum dapat dihubungi. Periksa status kembali sebelum mencoba lagi.');
        }
    }
}
