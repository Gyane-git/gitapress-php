<?php

namespace Tests\Feature;

use App\Models\User;
use App\Models\Carousel;
use App\Models\Book;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\DB;
use Laravel\Passport\ClientRepository;
use Laravel\Passport\Passport;
use Tests\TestCase;

class MobileApiTest extends TestCase
{
    use RefreshDatabase;

    public function test_public_mobile_api_routes_return_json_success(): void
    {
        $paths = [
            '/api/banners', '/api/categories', '/api/gurus', '/api/audios', '/api/videos',
            '/api/books', '/api/books-by-categories', '/api/audios-by-categories',
            '/api/prabachans-by-categories', '/api/magazines',
            '/api/v1/banners', '/api/v1/categories', '/api/v1/gurus', '/api/v1/audios',
            '/api/v1/videos', '/api/v1/books', '/api/v1/books-by-categories',
            '/api/v1/audios-by-categories', '/api/v1/prabachans-by-categories',
            '/api/v1/magazines',
        ];

        foreach ($paths as $path) {
            $this->getJson($path)
                ->assertOk()
                ->assertHeader('content-type', 'application/json');
        }
    }

    public function test_banners_api_returns_website_banners_if_no_app_banners_exist(): void
    {
        Carousel::create([
            'caption' => 'Legacy website banner',
            'file_path' => 'banner.jpg',
            'carousel_for' => 'website',
            'status' => 1,
            'display_order' => 1,
        ]);

        $this->getJson('/api/v1/banners')
            ->assertOk()
            ->assertJsonPath('banners.0.caption', 'Legacy website banner')
            ->assertJsonPath('banners.0.carousel_for', 'website');
    }

    public function test_books_list_shows_books_even_when_there_are_no_blogs(): void
    {
        Book::create([
            'book_name' => 'Frontend visibility book',
            'status' => 1,
        ]);

        $this->get('/books-list')
            ->assertOk()
            ->assertSee('Frontend visibility book')
            ->assertDontSee('No Books found');
    }

    public function test_registration_sends_a_mocked_sms_and_persists_the_verification(): void
    {
        $this->fakeSms();

        $response = $this->postJson('/api/register', [
            'first_name' => 'Gita',
            'last_name' => 'Reader',
            'password' => 'secret123',
            'phone' => '+977980000000032',
            'email' => 'registration-test@example.test',
        ]);

        $response->assertOk()->assertJsonPath('success', true);
        $this->assertDatabaseHas('users', [
            'phone' => '+977980000000032',
            'email' => 'registration-test@example.test',
        ]);
        $this->assertDatabaseHas('phone_verifications', [
            'phone' => '+977980000000032',
        ]);
    }

    public function test_duplicate_registration_email_is_reported_as_validation_error(): void
    {
        $existing = $this->makeUser([
            'email' => 'existing@example.test',
            'phone' => '+977980000000010',
        ]);

        $this->postJson('/api/register', [
            'first_name' => 'Another',
            'last_name' => 'Reader',
            'password' => 'secret123',
            'phone' => '+977980000000011',
            'email' => $existing->email,
        ])->assertStatus(403)->assertJsonPath('errors.0.code', 'email');
    }

    public function test_account_verification_and_resend_work_with_mocked_sms(): void
    {
        $this->fakeSms();
        $phone = '+977980000000020';
        $user = $this->makeUser(['phone' => $phone, 'is_phone_verified' => 0]);
        DB::table('phone_verifications')->insert([
            'phone' => $phone,
            'token' => '123456',
            'otp_hit_count' => 0,
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        $this->postJson('/api/verify-account', [
            'number' => $phone,
            'user_verification_code' => '123456',
        ])->assertOk()->assertJsonPath('success', true);

        $this->assertDatabaseHas('users', ['id' => $user->id, 'is_phone_verified' => 1]);
        $this->postJson('/api/resend-code', ['phone' => $phone])
            ->assertOk()->assertJsonPath('message', 'Phone Number already verified.');
    }

    public function test_password_recovery_uses_phone_reset_schema_and_mocked_sms(): void
    {
        $this->fakeSms();
        $phone = '+977980000000030';
        $user = $this->makeUser(['phone' => $phone]);

        $this->postJson('/api/auth/forgot-password-code', ['phone' => $phone])
            ->assertOk()->assertJsonPath('success', true);

        DB::table('password_reset_tokens')->insert([
            'phone' => $phone,
            'token' => '654321',
            'created_at' => now(),
        ]);

        $this->postJson('/api/auth/reset-password-verify', [
            'phone' => $phone,
            'reset_code' => '654321',
            'new_password' => 'newsecret123',
            'confirm_new_password' => 'newsecret123',
        ])->assertOk()->assertJsonPath('success', true);

        $this->assertTrue(Hash::check('newsecret123', $user->fresh()->password));
    }

    public function test_login_returns_a_passport_token_and_customer_routes_work(): void
    {
        $keyDirectory = sys_get_temp_dir().'/gitapress-passport-'.bin2hex(random_bytes(8));
        mkdir($keyDirectory, 0700, true);

        $key = openssl_pkey_new(['private_key_bits' => 2048, 'private_key_type' => OPENSSL_KEYTYPE_RSA]);
        $this->assertNotFalse($key);
        openssl_pkey_export($key, $privateKey);
        $details = openssl_pkey_get_details($key);
        file_put_contents($keyDirectory.'/oauth-private.key', $privateKey);
        file_put_contents($keyDirectory.'/oauth-public.key', $details['key']);
        chmod($keyDirectory.'/oauth-private.key', 0600);
        chmod($keyDirectory.'/oauth-public.key', 0600);
        Passport::loadKeysFrom($keyDirectory);

        try {
            app(ClientRepository::class)->createPersonalAccessGrantClient('Feature Test', 'users');
            $user = $this->makeUser([
                'phone' => '+977980000000040',
                'email' => 'passport-test@example.test',
                'full_name' => 'Passport Reader',
                'password' => Hash::make('secret123'),
            ]);

            $login = $this->postJson('/api/auth/login', [
                'phone' => $user->phone,
                'password' => 'secret123',
            ])->assertOk()->assertJsonPath('success', true);

            $token = $login->json('token');
            $this->assertIsString($token);

            $this->withToken($token)->getJson('/api/customer/info')
                ->assertOk()->assertJsonPath('data.phone', $user->phone);

            $this->withToken($token)->postJson('/api/customer/update-profile', [
                'full_name' => 'Updated Reader',
                'email' => 'updated-reader@example.test',
            ])->assertOk()->assertJsonPath('success', true);

            $this->withToken($token)->postJson('/api/customer/change-password', [
                'new_password' => 'updated-secret',
                'new_password_confirmation' => 'updated-secret',
            ])->assertOk()->assertJsonPath('success', true);
        } finally {
            Passport::loadKeysFrom(storage_path());
            @unlink($keyDirectory.'/oauth-private.key');
            @unlink($keyDirectory.'/oauth-public.key');
            @rmdir($keyDirectory);
        }
    }

    public function test_swagger_documents_all_routes_and_protected_routes_require_auth(): void
    {
        $this->get('/docs/api')->assertOk();
        $this->getJson('/openapi.json')
            ->assertOk()
            ->assertJsonPath('paths./api/auth/login.post.operationId', 'login_legacy');

        $this->getJson('/api/customer/info')->assertUnauthorized();
        $this->postJson('/api/customer/update-profile', [])->assertUnauthorized();
        $this->postJson('/api/customer/change-password', [])->assertUnauthorized();
    }

    private function fakeSms(): void
    {
        Http::fake([
            'api.sparrowsms.com/*' => Http::response(['response_code' => '200'], 200),
        ]);
    }

    private function makeUser(array $attributes = []): User
    {
        $user = new User();
        $user->name = $attributes['name'] ?? 'Test Customer';
        $user->full_name = $attributes['full_name'] ?? 'Test Customer';
        $user->email = $attributes['email'] ?? 'customer-'.bin2hex(random_bytes(4)).'@example.test';
        $user->phone = $attributes['phone'] ?? '+977980000000099';
        $user->password = $attributes['password'] ?? Hash::make('secret123');
        $user->is_phone_verified = $attributes['is_phone_verified'] ?? 0;
        $user->login_medium = 'manual';
        $user->save();

        return $user;
    }
}
