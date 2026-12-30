<?php

namespace App\Services;

use Illuminate\Http\Client\ConnectionException;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Str;

class EsmsGateway
{
    private const URL = 'https://rest.esms.vn/MainService.svc/json/SendMultipleMessage_V4_post_json/';

    public function ensureConfigured(): void
    {
        $config = config('services.esms');
        abort_unless(
            filled($config['api_key']) && filled($config['secret_key']) && filled($config['brandname'])
            && substr_count((string) $config['otp_template'], '{OTP}') === 1
            && is_bool($config['sandbox']),
            503, 'Dịch vụ gửi OTP chưa được cấu hình đầy đủ.'
        );
    }

    public function send(string $phone, string $code): bool
    {
        $config = config('services.esms');
        $content = str_replace('{OTP}', $code, $config['otp_template']);
        $requestId = (string) Str::uuid();

        try {
            $response = Http::acceptJson()->withoutRedirecting()->connectTimeout(3)->timeout(8)
                ->post(self::URL, [
                    'ApiKey' => $config['api_key'],
                    'SecretKey' => $config['secret_key'],
                    'Brandname' => $config['brandname'],
                    'Phone' => $phone,
                    'Content' => $content,
                    'SmsType' => '2',
                    'IsUnicode' => preg_match('/[^\x00-\x7F]/', $content) ? '1' : '0',
                    'Sandbox' => $config['sandbox'] ? '1' : '0',
                    'RequestId' => $requestId,
                ]);
        } catch (ConnectionException) {
            Log::warning('Không thể kết nối eSMS.', ['request_id' => $requestId]);

            return false;
        }

        $result = $response->json('CodeResult');
        if ($response->successful() && in_array($result, ['100', 100], true)) {
            return true;
        }

        // Provider messages may echo private data. Keep only diagnostic identifiers.
        Log::warning('eSMS từ chối yêu cầu OTP.', [
            'request_id' => $requestId,
            'status' => $response->status(),
            'code_result' => is_numeric($result) ? (int) $result : null,
        ]);

        return false;
    }
}
