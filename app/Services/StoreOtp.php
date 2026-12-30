<?php

namespace App\Services;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

use function Illuminate\Support\defer;

class StoreOtp
{
    public const LOOKUP = 'order-lookup';

    private const LIFETIME = 300;

    private const COOLDOWN = 30;

    public function __construct(private EsmsGateway $esms) {}

    public function issue(Request $request, string $purpose, ?string $phone): array
    {
        $this->esms->ensureConfigured();
        $key = 'store.otp.'.$purpose;
        $session = $request->session();
        $wait = $session->get($key.'.retry_at', 0) - now()->timestamp;
        $this->checkCooldown($wait);

        $sandbox = config('services.esms.sandbox');
        if ($purpose === self::LOOKUP) {
            $challenge = ['lookup_key' => $this->deferLookup($phone, $sandbox)];
        } else {
            abort_if($phone === null, 422, 'Thiếu số điện thoại nhận OTP.');
            if (! $this->reserveSend($purpose, $phone)) {
                $this->checkCooldown(self::COOLDOWN);
            }
            $hash = $this->sendCode($purpose, $phone);
            abort_if($hash === null, 503, 'Chưa thể gửi mã OTP. Vui lòng thử lại sau.', [
                'Retry-After' => self::COOLDOWN,
            ]);
            $challenge = ['hash' => $hash];
        }

        $now = now()->timestamp;
        if ($sandbox) {
            $session->put($key, ['retry_at' => $now + self::COOLDOWN]);

            return ['sandbox' => true, 'expires_in' => 0];
        }
        $session->put($key, $challenge + [
            'phone' => $phone,
            'expires_at' => $now + self::LIFETIME,
            'retry_at' => $now + self::COOLDOWN,
            'attempts' => 0,
        ]);

        return ['expires_in' => self::LIFETIME];
    }

    public function verify(Request $request, string $purpose, string $phone, ?string $code): void
    {
        $key = 'store.otp.'.$purpose;
        $session = $request->session();
        $challenge = $session->get($key);
        if (($challenge['phone'] ?? null) === $phone && $challenge['expires_at'] > now()->timestamp && $challenge['attempts'] < 5) {
            $hash = isset($challenge['lookup_key']) ? Cache::get($challenge['lookup_key']) : $challenge['hash'];
            if (is_string($hash) && hash_equals($hash, $this->hashCode($purpose, $phone, (string) $code))) {
                return;
            }

            $session->put($key.'.attempts', $challenge['attempts'] + 1);
        }

        throw ValidationException::withMessages(['otp' => 'Mã OTP không hợp lệ hoặc đã hết hạn.']);
    }

    public function forget(Request $request, string $purpose): void
    {
        $challenge = $request->session()->pull('store.otp.'.$purpose);
        if (isset($challenge['lookup_key'])) {
            Cache::forget($challenge['lookup_key']);
        }
    }

    private function sendCode(string $purpose, string $phone): ?string
    {
        $code = (string) random_int(100000, 999999);

        return $this->esms->send($phone, $code) ? $this->hashCode($purpose, $phone, $code) : null;
    }

    private function deferLookup(?string $phone, bool $sandbox): string
    {
        // Keep provider latency and errors out of the response, even for a missing order.
        $key = 'otp:lookup:'.Str::uuid();
        defer(function () use ($phone, $key, $sandbox) {
            if (! $phone || ! preg_match('/\A0[0-9]{9}\z/', $phone) || ! $this->reserveSend(self::LOOKUP, $phone)) {
                return;
            }

            $hash = $this->sendCode(self::LOOKUP, $phone);
            if ($hash !== null && ! $sandbox) {
                Cache::put($key, $hash, self::LIFETIME);
            }
        });

        return $key;
    }

    private function reserveSend(string $purpose, string $phone): bool
    {
        // Limit paid sends across sessions without storing the phone in a cache key.
        $recipient = hash_hmac('sha256', $purpose.'|'.$phone, config('app.key'));

        return Cache::add('otp:send:'.$recipient, true, self::COOLDOWN);
    }

    private function hashCode(string $purpose, string $phone, string $code): string
    {
        // Exclude codes previously exposed by the local simulator.
        return hash_hmac('sha256', 'esms|'.$purpose.'|'.$phone.'|'.$code, config('app.key'));
    }

    private function checkCooldown(int $seconds): void
    {
        abort_if($seconds > 0, 429, "Vui lòng đợi {$seconds} giây trước khi gửi lại mã.", ['Retry-After' => $seconds]);
    }
}
