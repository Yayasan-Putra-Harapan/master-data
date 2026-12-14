<?php

use App\Models\ActivityLog;
use App\Models\User;
use Firebase\JWT\JWT;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;
use Inertia\Testing\AssertableInertia as Assert;

function generateTestRsaKeypair(): array
{
    $options = [
        'private_key_bits' => 2048,
        'private_key_type' => OPENSSL_KEYTYPE_RSA,
    ];

    $resource = @openssl_pkey_new($options);
    $cnfPath = null;

    if ($resource === false) {
        $cnfPath = tempnam(sys_get_temp_dir(), 'openssl_cnf_');
        file_put_contents($cnfPath, "[req]\ndistinguished_name = req_distinguished_name\n[req_distinguished_name]\n");
        $resource = openssl_pkey_new($options + ['config' => $cnfPath]);
    }

    if ($resource === false) {
        if ($cnfPath && file_exists($cnfPath)) {
            @unlink($cnfPath);
        }

        throw new RuntimeException('Unable to generate RSA keypair for SSO tests.');
    }

    openssl_pkey_export($resource, $privateKey, null, $cnfPath ? ['config' => $cnfPath] : []);

    if ($cnfPath && file_exists($cnfPath)) {
        @unlink($cnfPath);
    }
    $details = openssl_pkey_get_details($resource);

    $encode = static fn (string $bin): string => rtrim(strtr(base64_encode($bin), '+/', '-_'), '=');

    return [
        'private' => $privateKey,
        'jwk' => [
            'kty' => 'RSA',
            'alg' => 'RS256',
            'use' => 'sig',
            'kid' => 'test-key-1',
            'n' => $encode($details['rsa']['n']),
            'e' => $encode($details['rsa']['e']),
        ],
    ];
}

function buildIdToken(array $keypair, array $overrides = [], bool $includeKid = false): string
{
    $now = time();
    $payload = array_merge([
        'iss' => 'https://sso.putraharapan.my.id',
        'aud' => 'mdm-client-id',
        'sub' => '1',
        'nonce' => 'test-nonce',
        'iat' => $now,
        'exp' => $now + 900,
        'email' => 'admin@yayasan.ac.id',
        'name' => 'Administrator Yayasan',
        'role' => 'superadmin',
        'is_aktif' => true,
    ], $overrides);

    return JWT::encode(
        $payload,
        $keypair['private'],
        'RS256',
        $includeKid ? $keypair['jwk']['kid'] : null,
    );
}

beforeEach(function () {
    Cache::forget('sso:jwks');

    config([
        'services.sso.enabled' => true,
        'services.sso.base_url' => 'https://sso.putraharapan.my.id',
        'services.sso.internal_url' => 'http://app_sso',
        'services.sso.client_id' => 'mdm-client-id',
        'services.sso.client_secret' => 'mdm-client-secret',
        'services.sso.redirect' => 'https://mdm.putraharapan.my.id/auth/callback',
    ]);
});

test('login page renders with ssoEnabled prop when SSO is enabled', function () {
    $this->get('/login')
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->component('Auth/Login')
            ->where('ssoEnabled', true)
            ->where('ssoLogoutUrl', 'https://sso.putraharapan.my.id/oauth/logout?client_id=mdm-client-id&post_logout_redirect_uri=https%3A%2F%2Fmdm.putraharapan.my.id%2Fauth%2Fcallback')
        );
});

test('local password login is blocked when SSO is enabled', function () {
    $user = User::factory()->create();

    $this->post('/login', [
        'email' => $user->email,
        'password' => 'password',
    ])->assertForbidden();

    $this->assertGuest();
});

test('auth redirect sends user to SSO authorize endpoint and stores state and nonce', function () {
    $response = $this->get('/auth/redirect');

    $response->assertRedirect();
    $location = (string) $response->headers->get('Location');

    expect($location)->toStartWith('https://sso.putraharapan.my.id/oauth/authorize?');

    parse_str((string) parse_url($location, PHP_URL_QUERY), $query);

    expect($query)->toMatchArray([
        'response_type' => 'code',
        'client_id' => 'mdm-client-id',
        'redirect_uri' => 'https://mdm.putraharapan.my.id/auth/callback',
        'scope' => 'openid profile email mdm',
    ]);
    expect(session('sso_state'))->toBe($query['state']);
    expect(session('sso_nonce'))->toBe($query['nonce']);
});

test('sso callback authenticates superadmin with RS256 token missing kid header and logs activity', function () {
    $keypair = generateTestRsaKeypair();
    $user = User::factory()->unverified()->create([
        'role' => 'superadmin',
        'is_aktif' => true,
    ]);

    $idToken = buildIdToken($keypair, [
        'sub' => (string) $user->id,
        'email' => $user->email,
        'role' => 'superadmin',
    ], includeKid: false);

    Http::fake([
        'http://app_sso/oauth/token' => Http::response([
            'token_type' => 'Bearer',
            'expires_in' => 900,
            'access_token' => 'access-token-123',
            'id_token' => $idToken,
        ], 200),
        'http://app_sso/.well-known/jwks.json' => Http::response([
            'keys' => [$keypair['jwk']],
        ], 200),
    ]);

    $response = $this->withSession([
        'sso_state' => 'valid-state',
        'sso_nonce' => 'test-nonce',
    ])->get('/auth/callback?code=auth-code-1&state=valid-state');

    $response->assertRedirect(route('dashboard', absolute: false));
    $this->assertAuthenticatedAs($user);
    expect(session('sso_id_token'))->toBe($idToken);
    expect($user->fresh()->email_verified_at)->not->toBeNull();
    expect(ActivityLog::where('action', 'login')->where('user_id', $user->id)->exists())->toBeTrue();
});

test('sso callback redirects ketua_yayasan to bi overview', function () {
    $keypair = generateTestRsaKeypair();
    $user = User::factory()->create([
        'role' => 'ketua_yayasan',
        'is_aktif' => true,
    ]);

    $idToken = buildIdToken($keypair, [
        'sub' => (string) $user->id,
        'role' => 'ketua_yayasan',
    ]);

    Http::fake([
        'http://app_sso/oauth/token' => Http::response(['id_token' => $idToken], 200),
        'http://app_sso/.well-known/jwks.json' => Http::response(['keys' => [$keypair['jwk']]], 200),
    ]);

    $this->withSession([
        'sso_state' => 'valid-state',
        'sso_nonce' => 'test-nonce',
    ])->get('/auth/callback?code=auth-code-2&state=valid-state')
        ->assertRedirect(route('bi.overview', absolute: false));

    $this->assertAuthenticatedAs($user);
});

test('sso callback rejects non-portal roles cleanly without authenticating', function () {
    $keypair = generateTestRsaKeypair();
    $user = User::factory()->create([
        'role' => 'guru',
        'is_aktif' => true,
    ]);

    $idToken = buildIdToken($keypair, [
        'sub' => (string) $user->id,
        'role' => 'guru',
    ]);

    Http::fake([
        'http://app_sso/oauth/token' => Http::response(['id_token' => $idToken], 200),
        'http://app_sso/.well-known/jwks.json' => Http::response(['keys' => [$keypair['jwk']]], 200),
    ]);

    $this->withSession([
        'sso_state' => 'valid-state',
        'sso_nonce' => 'test-nonce',
    ])->get('/auth/callback?code=auth-code-3&state=valid-state')
        ->assertRedirect(route('login'))
        ->assertSessionHasErrors([
            'sso' => 'Maaf, akun Anda tidak memiliki izin untuk membuka halaman Master Data. Halaman ini khusus untuk Admin, Operator Sekolah, Kepala Sekolah, dan Ketua Yayasan. Silakan buka layanan lain yang sesuai (seperti LMS, Portal Alumni, atau Portal Wali Murid).',
        ]);

    $this->assertGuest();
});

test('sso callback rejects inactive user', function () {
    $keypair = generateTestRsaKeypair();
    $user = User::factory()->create([
        'role' => 'superadmin',
        'is_aktif' => false,
    ]);

    $idToken = buildIdToken($keypair, [
        'sub' => (string) $user->id,
        'is_aktif' => false,
    ]);

    Http::fake([
        'http://app_sso/oauth/token' => Http::response(['id_token' => $idToken], 200),
        'http://app_sso/.well-known/jwks.json' => Http::response(['keys' => [$keypair['jwk']]], 200),
    ]);

    $this->withSession([
        'sso_state' => 'valid-state',
        'sso_nonce' => 'test-nonce',
    ])->get('/auth/callback?code=auth-code-4&state=valid-state')
        ->assertRedirect(route('login'))
        ->assertSessionHasErrors('sso');

    $this->assertGuest();
});

test('sso callback rejects invalid state, invalid nonce, and mismatched issuer', function () {
    $keypair = generateTestRsaKeypair();

    $this->withSession([
        'sso_state' => 'expected-state',
        'sso_nonce' => 'test-nonce',
    ])->get('/auth/callback?code=abc&state=wrong-state')
        ->assertRedirect(route('login'))
        ->assertSessionHasErrors('sso');

    $user = User::factory()->create(['role' => 'superadmin', 'is_aktif' => true]);

    $badNonceToken = buildIdToken($keypair, [
        'sub' => (string) $user->id,
        'nonce' => 'wrong-nonce',
    ]);

    Http::fake([
        'http://app_sso/oauth/token' => Http::response(['id_token' => $badNonceToken], 200),
        'http://app_sso/.well-known/jwks.json' => Http::response(['keys' => [$keypair['jwk']]], 200),
    ]);

    $this->withSession([
        'sso_state' => 'expected-state',
        'sso_nonce' => 'test-nonce',
    ])->get('/auth/callback?code=abc&state=expected-state')
        ->assertRedirect(route('login'))
        ->assertSessionHasErrors('sso');

    $this->assertGuest();

    $badIssuerToken = buildIdToken($keypair, [
        'sub' => (string) $user->id,
        'iss' => 'https://evil.example.com',
    ]);

    Http::fake([
        'http://app_sso/oauth/token' => Http::response(['id_token' => $badIssuerToken], 200),
        'http://app_sso/.well-known/jwks.json' => Http::response(['keys' => [$keypair['jwk']]], 200),
    ]);

    $this->withSession([
        'sso_state' => 'expected-state',
        'sso_nonce' => 'test-nonce',
    ])->get('/auth/callback?code=abc&state=expected-state')
        ->assertRedirect(route('login'))
        ->assertSessionHasErrors('sso');

    $this->assertGuest();
});

test('sso callback refreshes cached JWKS once when signing key rotates', function () {
    $oldKeys = generateTestRsaKeypair();
    $newKeys = generateTestRsaKeypair();
    $user = User::factory()->create(['role' => 'superadmin', 'is_aktif' => true]);

    Cache::put('sso:jwks', ['keys' => [$oldKeys['jwk']]], 3600);

    $idToken = buildIdToken($newKeys, [
        'sub' => (string) $user->id,
    ]);

    Http::fake([
        'http://app_sso/oauth/token' => Http::response(['id_token' => $idToken], 200),
        'http://app_sso/.well-known/jwks.json' => Http::response(['keys' => [$newKeys['jwk']]], 200),
    ]);

    $this->withSession([
        'sso_state' => 'valid-state',
        'sso_nonce' => 'test-nonce',
    ])->get('/auth/callback?code=rotated&state=valid-state')
        ->assertRedirect(route('dashboard', absolute: false));

    $this->assertAuthenticatedAs($user);
});

test('sso callback handles post-logout return without code or error', function () {
    $this->get('/auth/callback')
        ->assertRedirect(route('login'))
        ->assertSessionHas('status', 'Anda telah keluar dari sistem.');
});

test('logout destroys local session and sends Inertia location to SSO logout endpoint', function () {
    $user = User::factory()->create(['role' => 'superadmin', 'is_aktif' => true]);

    $response = $this->actingAs($user)
        ->withSession(['sso_id_token' => 'sample-id-token'])
        ->withHeader('X-Inertia', 'true')
        ->post('/logout');

    $this->assertGuest();
    $response->assertStatus(409);
    $response->assertHeader(
        'X-Inertia-Location',
        'https://sso.putraharapan.my.id/oauth/logout?id_token_hint=sample-id-token&client_id=mdm-client-id&post_logout_redirect_uri=https%3A%2F%2Fmdm.putraharapan.my.id%2Fauth%2Fcallback'
    );
});
