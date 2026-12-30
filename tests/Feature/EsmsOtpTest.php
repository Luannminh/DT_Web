<?php

namespace Tests\Feature;

use App\Services\StoreCart;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Str;
use PHPUnit\Framework\Attributes\TestWith;
use Tests\Concerns\CreatesOrderTables;
use Tests\TestCase;

class EsmsOtpTest extends TestCase
{
    use CreatesOrderTables;

    private const ENDPOINT = 'https://rest.esms.vn/MainService.svc/json/SendMultipleMessage_V4_post_json/';

    private const LOGIN = '/api/cua-hang/dang-nhap';

    private const CHECKOUT = '/api/cua-hang/dat-hang';

    private const LOOKUP = '/api/cua-hang/tra-cuu-don-hang';

    private const PHONE = '0900000000';

    protected function setUp(): void
    {
        parent::setUp();
        Http::preventStrayRequests();
        config([
            'services.esms' => [
                'api_key' => 'test-api', 'secret_key' => 'test-secret', 'brandname' => 'Test',
                'otp_template' => '{OTP} la ma xac minh', 'sandbox' => false,
            ],
            'services.ghn.enabled' => false,
        ]);
        $this->freezeTime();
    }

    private function acceptSms(): void
    {
        Http::fake([self::ENDPOINT => Http::response(['CodeResult' => '100', 'SMSID' => 'test-id'])]);
    }

    private function sentCode(): string
    {
        $sms = Http::recorded()->last()[0];
        $this->assertSame(self::PHONE, $sms['Phone']);
        $this->assertMatchesRegularExpression('/^\d{6} la ma xac minh$/', $sms['Content']);

        return substr($sms['Content'], 0, 6);
    }

    public function test_sms_login_allows_adding_a_name_then_consumes_the_code(): void
    {
        $this->createOrderTables();
        DB::statement('CREATE TABLE khach_hang (id INTEGER PRIMARY KEY, ho_ten, email, so_dien_thoai, diem_tich_luy, dang_hoat_dong DEFAULT 1)');
        $this->acceptSms();
        $this->postJson(self::LOGIN.'/otp', ['phone' => self::PHONE])
            ->assertOk()->assertExactJson(['expires_in' => 300])->assertHeaderContains('Cache-Control', 'no-store');
        $sms = Http::recorded()->first()[0];
        $this->assertSame('POST', $sms->method());
        $this->assertTrue($sms->isJson());
        $this->assertTrue(Str::isUuid($sms['RequestId']));
        $this->assertSame('test-api', $sms['ApiKey']);
        $this->assertSame('test-secret', $sms['SecretKey']);
        $this->assertSame('Test', $sms['Brandname']);
        $this->assertSame('2', $sms['SmsType']);
        $this->assertSame('0', $sms['IsUnicode']);
        $this->assertSame('0', $sms['Sandbox']);
        $login = ['phone' => self::PHONE, 'otp' => $this->sentCode()];
        $this->postJson(self::LOGIN, ['phone' => '0900000001'] + $login)->assertJsonValidationErrors('otp');
        $this->postJson(self::LOGIN, $login)->assertJsonValidationErrors('name');
        $this->postJson(self::LOGIN, $login + ['name' => 'An'])->assertOk()->assertJsonPath('customer.ho_ten', 'An')
            ->assertSessionMissing('store.otp.login');
        $this->postJson(self::LOGIN, $login)->assertJsonValidationErrors('otp');
        Http::assertSentCount(1);
    }

    public function test_guest_checkout_uses_its_own_sms_and_consumes_it_after_success(): void
    {
        $this->createOrderTables();
        $this->acceptSms();
        $this->withSession(['store.cart' => ['1:LE' => ['quantity' => 1]]]);
        $this->partialMock(StoreCart::class)->shouldReceive('present')->andReturn(collect([[
            'variant_id' => 1, 'quantity' => 1, 'factor' => 1, 'stock' => 2, 'price' => 100000,
            'subtotal' => 100000, 'name' => 'A', 'variant' => 'B', 'sku' => 'C', 'label' => 'LE',
        ]]));
        $order = ['phone' => self::PHONE, 'name' => 'An', 'address' => 'Test', 'items' => ['1:LE'],
            'payment' => 'COD', 'shipping' => 'standard', 'expected_total' => 120000, 'request_id' => (string) Str::uuid()];
        $this->postJson(self::CHECKOUT.'/otp', $order)->assertOk()->assertExactJson(['expires_in' => 300]);
        $otp = ['otp' => $this->sentCode()];
        $this->postJson(self::LOGIN, $otp + $order)->assertJsonValidationErrors('otp');
        $this->postJson(self::CHECKOUT, $order + $otp)->assertCreated()->assertSessionMissing('store.otp.checkout');
        Http::assertSentCount(1);
    }

    public function test_lookup_only_sends_to_the_guest_order_phone_and_hides_non_matches(): void
    {
        $this->createOrderTables();
        $this->acceptSms();
        DB::table('don_hang')->insert(['ma_don_hang' => 'DH123', 'sdt_khach_hang' => self::PHONE]);
        $this->postJson(self::LOOKUP.'/otp', ['phone' => '0900000001'])->assertOk()->assertExactJson(['expires_in' => 300]);
        Http::assertNothingSent();
        $this->postJson(self::LOOKUP.'/xac-minh', ['otp' => '123456'])->assertJsonValidationErrors('otp');
        $this->travel(31)->seconds();
        $this->postJson(self::LOOKUP.'/otp', ['code' => 'DH123'])->assertOk()->assertExactJson(['expires_in' => 300]);
        $this->postJson(self::LOOKUP.'/xac-minh', ['otp' => $this->sentCode()])->assertOk()
            ->assertSessionHas('store.order_lookup.access.code', 'DH123')->assertSessionMissing('store.otp.order-lookup');
        Http::assertSentCount(1);
    }

    public function test_cooldown_applies_across_sessions_and_resend_uses_a_new_request_id(): void
    {
        $this->acceptSms();
        $target = ['phone' => self::PHONE];
        $this->postJson(self::LOGIN.'/otp', $target)->assertOk();
        $this->postJson(self::LOGIN.'/otp', $target)->assertStatus(429)->assertHeader('Retry-After', '30');
        $this->flushSession();
        $this->postJson(self::LOGIN.'/otp', $target)->assertStatus(429);
        $this->travel(31)->seconds();
        $this->postJson(self::LOGIN.'/otp', $target)->assertOk();
        Http::assertSentCount(2);
        $this->assertNotSame(Http::recorded()->first()[0]['RequestId'], Http::recorded()->last()[0]['RequestId']);
    }

    public function test_failed_lookup_sms_does_not_disclose_a_match_or_grant_access(): void
    {
        $this->createOrderTables();
        DB::table('don_hang')->insert(['ma_don_hang' => 'DH123', 'sdt_khach_hang' => self::PHONE]);
        Http::fake([self::ENDPOINT => Http::response(['CodeResult' => '101'])]);
        $this->postJson(self::LOOKUP.'/otp', ['phone' => self::PHONE])->assertOk()->assertExactJson(['expires_in' => 300]);
        $this->postJson(self::LOOKUP.'/xac-minh', ['otp' => $this->sentCode()])
            ->assertJsonValidationErrors('otp')->assertSessionMissing('store.order_lookup.access');
    }

    public function test_failed_resend_keeps_the_previous_challenge(): void
    {
        Http::fake([self::ENDPOINT => Http::sequence()->push(['CodeResult' => 100])->push(['CodeResult' => 104])]);
        $this->postJson(self::LOGIN.'/otp', ['phone' => self::PHONE])->assertOk();
        $challenge = session('store.otp.login');
        $this->travel(31)->seconds();
        $this->postJson(self::LOGIN.'/otp', ['phone' => self::PHONE])->assertStatus(503)
            ->assertHeader('Retry-After', '30')->assertSessionHas('store.otp.login', $challenge);
        Http::assertSentCount(2);
    }

    public function test_an_old_demo_session_cannot_be_used_for_login(): void
    {
        $this->withSession(['store.otp.login' => [
            'phone' => self::PHONE, 'expires_at' => now()->timestamp + 300, 'attempts' => 0,
            'hash' => hash_hmac('sha256', 'login|'.self::PHONE.'|123456', config('app.key')),
        ]]);
        $this->postJson(self::LOGIN, ['phone' => self::PHONE, 'otp' => '123456'])->assertJsonValidationErrors('otp');
    }

    public function test_five_wrong_attempts_or_expiry_block_the_correct_code(): void
    {
        $this->acceptSms();
        $target = ['phone' => self::PHONE];
        $this->postJson(self::LOGIN.'/otp', $target)->assertOk();
        for ($i = 0; $i < 5; $i++) {
            $this->postJson(self::LOGIN, $target + ['otp' => '000000'])->assertJsonValidationErrors('otp');
        }
        $this->postJson(self::LOGIN, $target + ['otp' => $this->sentCode()])->assertJsonValidationErrors('otp');
        $this->travel(31)->seconds();
        $this->postJson(self::LOGIN.'/otp', $target)->assertOk()->assertSessionHas('store.otp.login.attempts', 0);
        $this->travel(300)->seconds();
        $this->postJson(self::LOGIN, $target + ['otp' => $this->sentCode()])->assertJsonValidationErrors('otp');
    }

    public function test_sandbox_checks_unicode_payload_without_creating_a_usable_code(): void
    {
        config(['services.esms.sandbox' => true, 'services.esms.otp_template' => 'Mã xác minh {OTP}']);
        $this->acceptSms();
        $this->postJson(self::LOGIN.'/otp', ['phone' => self::PHONE])->assertOk()
            ->assertExactJson(['sandbox' => true, 'expires_in' => 0])->assertSessionMissing('store.otp.login.hash');
        $sms = Http::recorded()->first()[0];
        $this->assertSame('1', $sms['Sandbox']);
        $this->assertSame('1', $sms['IsUnicode']);
        $this->assertMatchesRegularExpression('/^Mã xác minh \d{6}$/', $sms['Content']);
    }

    #[TestWith(['api_key', ''])]
    #[TestWith(['secret_key', null])]
    #[TestWith(['brandname', ''])]
    #[TestWith(['otp_template', 'No placeholder'])]
    #[TestWith(['sandbox', 'typo'])]
    public function test_invalid_configuration_never_sends(string $key, ?string $value): void
    {
        config(['services.esms.'.$key => $value]);
        Http::fake();
        $this->postJson(self::LOGIN.'/otp', ['phone' => self::PHONE])->assertStatus(503)->assertSessionMissing('store.otp.login');
        Http::assertNothingSent();
    }

    #[TestWith([200, ['CodeResult' => '146', 'ErrorMessage' => 'private-provider-message']])]
    #[TestWith([200, 'invalid json'])]
    #[TestWith([500, ['CodeResult' => '100']])]
    #[TestWith([0, null])]
    public function test_failure_does_not_create_a_code_or_expose_provider_details(int $status, mixed $body): void
    {
        Http::fake([self::ENDPOINT => $status ? Http::response($body, $status) : Http::failedConnection()]);
        $this->postJson(self::LOGIN.'/otp', ['phone' => self::PHONE])->assertStatus(503)
            ->assertDontSee('private-provider-message')->assertDontSee('test-secret')->assertSessionMissing('store.otp.login');
    }
}
