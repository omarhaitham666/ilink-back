<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Domains\Accounts\AccountStatus;
use App\Domains\Accounts\Http\AuthLimits;
use App\Domains\Accounts\PasswordChanged;
use App\Domains\Accounts\User;
use App\Domains\Accounts\UserAgreement;
use Illuminate\Auth\Events\Login;
use Illuminate\Auth\Notifications\ResetPassword;
use Illuminate\Contracts\Http\Kernel;
use Illuminate\Http\Client\Factory;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Facades\Password;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Str;
use RuntimeException;
use Tests\TestCase;

final class AuthTest extends TestCase
{
    private const BASE = '/api/v1/auth/';

    private const PASS = '  Long test phrase Ἀ مرحبا  ';

    private const NEW_PASS = 'new long phrase for test 808';

    protected function setUp(): void
    {
        parent::setUp();
        if (app()->configurationIsCached() || DB::getDefaultConnection() !== 'sqlite' || DB::connection()->getDatabaseName() !== ':memory:') {
            throw new RuntimeException('Unsafe test database');
        }
        $this->artisan('migrate', ['--force' => true])->assertSuccessful();
        config(['hashing.argon.memory' => 8192, 'hashing.argon.time' => 1]);
        Http::preventStrayRequests();
        Http::fake(['api.pwnedpasswords.com/range/*' => Http::response(str_repeat('F', 35).':0')]);
        Notification::fake();
    }

    private function payload(array $values = []): array
    {
        return $values + ['first_name' => '  عُمَر  علي ', 'last_name' => "O'Neil", 'email' => 'OMAR+test@Example.com', 'username' => 'Omar.Test', 'password' => self::PASS, 'password_confirmation' => self::PASS, 'gender' => 'male', 'birth_date' => today('UTC')->subYearsNoOverflow(16)->toDateString(), 'terms_version' => 'test-v1', 'privacy_version' => 'test-v1', 'accept_terms' => true];
    }

    public function test_registration_and_logout(): void
    {
        $this->getJson(self::BASE.'me')->assertUnauthorized();
        $this->getJson(self::BASE.'csrf')->assertNoContent()->assertCookie('XSRF-TOKEN');
        $before = session()->getId();
        $r = $this->postJson(self::BASE.'register', $this->payload())->assertCreated()->assertHeader('X-Request-ID');
        $this->assertNotSame($before, session()->getId());
        $user = User::sole();
        $this->assertTrue(Str::isUlid($user->public_id));
        $this->assertSame('argon2id', Hash::info($user->password)['algoName']);
        $this->assertTrue(Hash::check(self::PASS, $user->password));
        $this->assertSame('omar+test@example.com', $user->email);
        $this->assertTrue($user->agreements()->sole()->user->is($user));
        $this->assertSame('test-v1', $user->agreements()->sole()->terms_version);
        $expected = ['success' => true, 'data' => ['user' => ['public_id' => $user->public_id, 'username' => 'omar.test', 'first_name' => 'عُمَر علي', 'last_name' => "O'Neil", 'email_verified' => false]]];
        $r->assertExactJson($expected);
        $this->getJson(self::BASE.'me')->assertExactJson($expected);
        $this->postJson(self::BASE.'register', $this->payload())->assertConflict();
        $this->postJson(self::BASE.'logout')->assertNoContent();
        $this->getJson(self::BASE.'me')->assertUnauthorized();
    }

    public function test_validation_and_version_conflicts(): void
    {
        // Keep the age boundary on the same UTC date while advancing the rate-limit clock.
        $this->travelTo(today('UTC')->setTime(12, 0));

        foreach (['id' => 1, 'status' => 'active', 'email_verified_at' => null, 'accepted_at' => 'now', 'public_id' => 'fake', 'birth_date' => today()->subYearsNoOverflow(16)->addDay()->toDateString(), 'first_name' => 'O1', 'last_name' => 'Ali😀', 'gender' => 'x', 'accept_terms' => false, 'password_confirmation' => 'x', 'password' => str_repeat('x', 129), 'email' => 'invalid'] as $field => $value) {
            $this->postJson(self::BASE.'register', $this->payload([$field => $value]))->assertUnprocessable()->assertJsonValidationErrors($field === 'password_confirmation' ? 'password' : $field);
            $this->travel(11)->minutes();
        }
        $this->postJson(self::BASE.'register', $this->payload(['terms_version' => 'old']))->assertConflict();
        config(['accounts.privacy_version' => null]);
        $this->postJson(self::BASE.'register', $this->payload())->assertStatus(503);
        $this->assertDatabaseCount('users', 0);
        Http::assertNothingSent();
    }

    public function test_username_policy_and_soft_deleted_identifiers(): void
    {
        foreach (['123', 'a.a.', 'a..b', '.abc', 'ab', 'a*b', 'عمر'] as $name) {
            $this->getJson(self::BASE.'username-availability?username='.urlencode($name))->assertUnprocessable();
        }
        $this->getJson(self::BASE.'username-availability?username=Admin')->assertJsonPath('data.available', false);
        $this->getJson(self::BASE.'username-availability?username=Omar.Test')->assertJsonPath('data.available', true);
        User::factory()->create(['username' => 'omar.test', 'email' => 'omar+test@example.com'])->delete();
        $this->getJson(self::BASE.'username-availability?username=OMAR.TEST')->assertJsonPath('data.available', false);
        $this->postJson(self::BASE.'register', $this->payload())->assertUnprocessable()->assertJsonPath('errors.username.0', 'Username unavailable.');
        $this->postJson(self::BASE.'register', $this->payload(['username' => 'another']))->assertJsonValidationErrors('email');
        Http::assertNothingSent();
    }

    public function test_agreement_failure_rolls_back(): void
    {
        UserAgreement::creating(fn () => throw new RuntimeException('failed'));
        $this->postJson(self::BASE.'register', $this->payload())->assertStatus(500);
        $this->assertDatabaseCount('users', 0);
    }

    public function test_session_failure_after_commit_preserves_account(): void
    {
        Event::listen(Login::class, fn () => throw new RuntimeException('failed'));
        $this->postJson(self::BASE.'register', $this->payload())->assertStatus(503)->assertJsonPath('message', 'Account created. Please sign in.');
        $this->assertDatabaseCount('users', 1);
    }

    public function test_csrf_enforced_and_cookie_flow(): void
    {
        $this->app['env'] = 'csrf-test';
        $this->postJson(self::BASE.'register', $this->payload(), ['Sec-Fetch-Site' => 'same-origin'])->assertStatus(419);
        $r = $this->getJson(self::BASE.'csrf')->assertNoContent();
        $this->assertTrue($r->getCookie(config('session.cookie'), false)->isHttpOnly());
        $this->withCredentials()->withUnencryptedCookie(config('session.cookie'), $r->getCookie(config('session.cookie'), false)->getValue())->postJson(self::BASE.'register', $this->payload(), ['X-XSRF-TOKEN' => $r->getCookie('XSRF-TOKEN', false)->getValue()])->assertCreated();
    }

    public function test_limits(): void
    {
        $r = $this->getJson(self::BASE.'csrf');
        $this->withCredentials()->withUnencryptedCookie(config('session.cookie'), $r->getCookie(config('session.cookie'), false)->getValue());
        for ($i = 0; $i < 30; $i++) {
            $this->getJson(self::BASE.'username-availability?username=omar')->assertOk();
        }
        $this->getJson(self::BASE.'username-availability?username=omar')->assertStatus(429)->assertHeader('Retry-After');
        for ($i = 0; $i < 5; $i++) {
            $this->postJson(self::BASE.'register')->assertUnprocessable();
        }
        $this->postJson(self::BASE.'register')->assertStatus(429)->assertHeader('Retry-After');
    }

    private function account(string $status = 'active'): User
    {
        return User::factory()->create(['email' => 'omar+test@example.com', 'username' => 'omar.test', 'password' => Hash::make(self::PASS), 'status' => $status]);
    }

    private function credentials(array $extra = []): array
    {
        return $extra + ['identifier' => '  OMAR.Test ', 'password' => self::PASS];
    }

    public function test_login_by_both_identifiers_and_boolean_only(): void
    {
        $user = $this->account();
        $this->postJson(self::BASE.'login', $this->credentials(['remember' => 'true']))->assertJsonValidationErrors('remember');
        $this->postJson(self::BASE.'login', $this->credentials(['identifier' => ' OMAR+test@Example.com ']))->assertOk()->assertJsonPath('data.user.public_id', $user->public_id)->assertCookieMissing(Auth::guard()->getRecallerName())->assertHeader('X-Request-ID');
        $this->postJson(self::BASE.'logout')->assertNoContent();
        $this->postJson(self::BASE.'login', $this->credentials(['remember' => false]))->assertOk()->assertCookieMissing(Auth::guard()->getRecallerName());
    }

    public function test_remember_lifetime_and_expired_cookie_rejection(): void
    {
        $this->account();
        $name = Auth::guard()->getRecallerName();
        $r = $this->postJson(self::BASE.'login', $this->credentials(['remember' => true]))->assertOk()->assertCookie($name);
        $cookie = $r->getCookie($name, false);
        $this->assertEqualsWithDelta(43200 * 60, $cookie->getExpiresTime() - time(), 5);
        $this->assertTrue($cookie->isHttpOnly());
        $this->assertSame('lax', $cookie->getSameSite());
        $this->travel(31)->days();
        Auth::forgetGuards();
        session()->invalidate();
        $this->withCredentials()->withUnencryptedCookie($name, $cookie->getValue())->getJson(self::BASE.'me')->assertUnauthorized();
    }

    public function test_inactive_and_missing_accounts_return_same_401(): void
    {
        $expected = $this->postJson(self::BASE.'login', $this->credentials())->assertUnauthorized()->json();
        $user = $this->account();
        $this->postJson(self::BASE.'login', $this->credentials(['password' => 'wrong']))->assertUnauthorized()->assertExactJson($expected);
        foreach (['suspended', 'deactivated', 'banned', 'deleted'] as $state) {
            if ($state === 'deleted') {
                $user->delete();
            } else {
                $user->status = AccountStatus::from($state);
                $user->save();
            }
            $this->travel(16)->minutes();
            $this->postJson(self::BASE.'login', $this->credentials())->assertUnauthorized()->assertExactJson($expected);
        }
    }

    public function test_suspended_account_cannot_restore_remember_or_session(): void
    {
        $user = $this->account();
        $name = Auth::guard()->getRecallerName();
        $r = $this->postJson(self::BASE.'login', $this->credentials(['remember' => true]))->assertOk();
        $user->status = AccountStatus::Suspended;
        $user->save();
        Auth::forgetGuards();
        $this->withCredentials()->withUnencryptedCookie(config('session.cookie'), $r->getCookie(config('session.cookie'), false)->getValue())->getJson(self::BASE.'me')->assertUnauthorized();
        Auth::forgetGuards();
        $this->withUnencryptedCookie($name, $r->getCookie($name, false)->getValue())->getJson(self::BASE.'me')->assertUnauthorized();
    }

    public function test_login_failure_limit_and_success_clears_counter(): void
    {
        $this->account();
        for ($i = 0; $i < 5; $i++) {
            $this->postJson(self::BASE.'login', $this->credentials(['password' => 'wrong']))->assertUnauthorized();
        }
        $this->postJson(self::BASE.'login', $this->credentials())->assertStatus(429)->assertHeader('Retry-After');
        $this->travel(16)->minutes();
        $this->postJson(self::BASE.'login', $this->credentials(['password' => 'bad']))->assertUnauthorized();
        $this->postJson(self::BASE.'login', $this->credentials())->assertOk();
        $this->assertSame(0, RateLimiter::attempts(AuthLimits::key('login.failure', 'omar.test|127.0.0.1')));
    }

    private function forgot(string $email): void
    {
        $this->postJson(self::BASE.'forgot-password', ['email' => $email])->assertAccepted()->assertExactJson(['success' => true, 'data' => ['message' => 'If eligible, a reset link will be sent.']]);
    }

    private function resetBody(string $email, string $token): array
    {
        return ['email' => $email, 'token' => $token, 'password' => self::NEW_PASS, 'password_confirmation' => self::NEW_PASS];
    }

    public function test_recovery_is_generic_throttled_and_uses_trusted_fragment(): void
    {
        $user = $this->account();
        $inactive = User::factory()->create(['status' => 'suspended']);
        $this->postJson(self::BASE.'forgot-password', ['email' => 'invalid'])->assertUnprocessable();
        $this->forgot('missing@example.test');
        $this->forgot($inactive->email);
        Notification::assertNothingSent();
        $this->forgot(strtoupper($user->email));
        $this->forgot($user->email);
        Notification::assertCount(1);
        $notice = Notification::sent($user, ResetPassword::class)->first();
        $url = $notice->toMail($user)->actionUrl;
        $this->assertSame('https://client.test/reset-password#token='.$notice->token.'&email=omar%2Btest%40example.com', $url);
        for ($i = 0; $i < 3; $i++) {
            $this->travel(61)->seconds();
            $this->forgot($user->email);
        }
        Notification::assertCount(3);
        $this->assertNull($user->refresh()->email_verified_at);
    }

    public function test_reset_rejects_wrong_owner_replaced_expired_and_ineligible_tokens(): void
    {
        $user = $this->account();
        $broker = Password::broker();
        $old = $broker->createToken($user);
        $token = $broker->createToken($user);
        $wrong = User::factory()->create();
        foreach ([[$user->email, $old], [$wrong->email, $token], ['absent@example.test', $token]] as [$email,$value]) {
            $this->postJson(self::BASE.'reset-password', $this->resetBody($email, $value))->assertUnprocessable()->assertJsonPath('message', 'Validation failed.');
        }
        $user->status = AccountStatus::Banned;
        $user->save();
        $this->postJson(self::BASE.'reset-password', $this->resetBody($user->email, $token))->assertUnprocessable();
        $user->status = AccountStatus::Active;
        $user->save();
        $this->travel(31)->minutes();
        $this->postJson(self::BASE.'reset-password', $this->resetBody($user->email, $token))->assertUnprocessable();
        Http::assertNothingSent();
    }

    public function test_reset_is_single_use_and_does_not_authenticate(): void
    {
        $user = $this->account();
        $token = Password::broker()->createToken($user);
        $this->assertNotSame($token, DB::table('password_reset_tokens')->value('token'));
        $data = $this->resetBody($user->email, $token);
        $this->postJson(self::BASE.'reset-password', $data)->assertNoContent();
        $this->assertGuest();
        Notification::assertSentTo($user, PasswordChanged::class);
        $this->assertTrue(Hash::check(self::NEW_PASS, $user->refresh()->password));
        $this->assertNull($user->email_verified_at);
        $this->postJson(self::BASE.'reset-password', $data)->assertUnprocessable();
        $this->postJson(self::BASE.'login', $this->credentials())->assertUnauthorized();
        $this->postJson(self::BASE.'login', $this->credentials(['password' => self::NEW_PASS]))->assertOk();
    }

    public function test_replaying_consumed_token_after_login_and_logout_returns_422_and_keeps_password(): void
    {
        $user = User::factory()->create();
        $this->forgot($user->email);
        $notice = Notification::sent($user, ResetPassword::class)->sole();
        $this->assertDatabaseHas('password_reset_tokens', ['email' => $user->email]);

        $payload = $this->resetBody($user->email, $notice->token);
        $first = $this->postJson(self::BASE.'reset-password', $payload)->assertNoContent();
        $this->assertDatabaseMissing('password_reset_tokens', ['email' => $user->email]);
        $this->assertFalse(Password::broker('users')->tokenExists($user, $notice->token));
        $hash = $user->refresh()->password;
        $this->assertTrue(Hash::check(self::NEW_PASS, $hash));

        $credentials = ['identifier' => $user->email, 'password' => self::NEW_PASS];
        $this->postJson(self::BASE.'login', $credentials)->assertOk();
        $this->postJson(self::BASE.'logout')->assertNoContent();
        $this->assertGuest();

        $differentPassword = Str::random(32);
        $payload['password'] = $payload['password_confirmation'] = $differentPassword;
        $retry = $this->postJson(self::BASE.'reset-password', $payload);
        $retry->assertUnprocessable()->assertJsonPath('success', false)->assertJsonPath('errors', []);
        $this->assertNotSame($first->headers->get('X-Request-ID'), $retry->headers->get('X-Request-ID'));
        $this->assertDatabaseMissing('password_reset_tokens', ['email' => $user->email]);
        $this->assertTrue(hash_equals($hash, $user->refresh()->password));
        $this->assertFalse(Hash::check($differentPassword, $user->password));
        Notification::assertSentToTimes($user, PasswordChanged::class, 1);
        $this->postJson(self::BASE.'login', ['identifier' => $user->email, 'password' => $differentPassword])->assertUnauthorized();
        $this->postJson(self::BASE.'login', $credentials)->assertOk();
    }

    public function test_token_deletion_failure_returns_500_and_rolls_back_password_change(): void
    {
        $user = User::factory()->create();
        $hash = $user->password;
        $token = Password::broker('users')->createToken($user);
        DB::statement("CREATE TEMP TRIGGER fail_reset_delete BEFORE DELETE ON password_reset_tokens
            BEGIN SELECT RAISE(ABORT, 'Simulated token deletion failure'); END");

        $this->postJson(self::BASE.'reset-password', $this->resetBody($user->email, $token))
            ->assertStatus(500)->assertJsonPath('success', false);
        $this->assertTrue(hash_equals($hash, $user->refresh()->password));
        $this->assertTrue(Password::broker('users')->tokenExists($user, $token));
        Notification::assertNotSentTo($user, PasswordChanged::class);
    }

    public function test_reset_token_and_forgot_ip_limits(): void
    {
        for ($i = 0; $i < 5; $i++) {
            $this->postJson(self::BASE.'reset-password', $this->resetBody('none@example.test', 'sample'))->assertUnprocessable();
        }
        $this->postJson(self::BASE.'reset-password', $this->resetBody('none@example.test', 'sample'))->assertStatus(429)->assertHeader('Retry-After');
        for ($i = 0; $i < 20; $i++) {
            $this->forgot('missing@example.test');
        }
        $this->postJson(self::BASE.'forgot-password', ['email' => 'missing@example.test'])->assertStatus(429)->assertHeader('Retry-After');
    }

    public function test_recovery_runs_at_termination_and_never_uses_log_mailer(): void
    {
        $user = $this->account();
        $kernel = app(Kernel::class);
        $request = Request::create('/api/v1/auth/forgot-password', 'POST', ['email' => $user->email]);
        $response = $kernel->handle($request);
        $this->assertSame(202, $response->getStatusCode());
        Notification::assertNothingSent();
        $this->assertDatabaseCount('password_reset_tokens', 0);
        $kernel->terminate($request, $response);
        Notification::assertCount(1);
        $this->travel(61)->seconds();
        config(['mail.default' => 'log']);
        $this->forgot($user->email);
        Notification::assertCount(1);
    }

    public function test_ip_limits_are_independent_of_identifiers_and_session(): void
    {
        foreach (['username' => [120, 60, 'username-availability?username=omar'], 'register' => [30, 600, 'register'], 'login' => [60, 900, 'login'], 'reset' => [30, 900, 'reset-password']] as $key => [$limit,$ttl,$endpoint]) {
            $counter = AuthLimits::key($key.'.ip', '127.0.0.1');
            RateLimiter::increment($counter, $ttl, $limit);
            $response = $key === 'username' ? $this->getJson(self::BASE.$endpoint) : $this->postJson(self::BASE.$endpoint);
            $response->assertStatus(429)->assertHeader('Retry-After');
        }
    }

    public function test_unknown_unique_constraint_does_not_become_username_conflict(): void
    {
        $existing = $this->account();
        User::creating(function (User $user) use ($existing): void {
            $user->public_id = $existing->public_id;
        });
        $this->postJson(self::BASE.'register', $this->payload(['username' => 'different', 'email' => 'second@example.com']))->assertStatus(500)->assertJsonPath('message', 'Internal Server Error');
        $this->assertDatabaseCount('users', 1);
    }

    public function test_deleted_account_is_not_restored(): void
    {
        $user = $this->account();
        $name = Auth::guard()->getRecallerName();
        $r = $this->postJson(self::BASE.'login', $this->credentials(['remember' => true]))->assertOk();
        $user->delete();
        Auth::forgetGuards();
        $this->withCredentials()->withUnencryptedCookie($name, $r->getCookie($name, false)->getValue())->getJson(self::BASE.'me')->assertUnauthorized();
    }

    public function test_sqlite_rollback(): void
    {
        $this->artisan('migrate:rollback', ['--force' => true])->assertSuccessful();
        foreach (['users', 'user_agreements', 'password_reset_tokens'] as $table) {
            $this->assertFalse(Schema::hasTable($table));
        }
    }

    public function test_password_screen_rejects_known_value_and_fails_closed(): void
    {
        $hash = strtoupper(sha1(self::PASS));
        Http::swap(new Factory);
        Http::fake(['api.pwnedpasswords.com/range/'.substr($hash, 0, 5) => Http::sequence()->push(substr($hash, 5).':1')->pushStatus(500)]);
        $this->postJson(self::BASE.'register', $this->payload())->assertJsonValidationErrors('password');
        $this->postJson(self::BASE.'register', $this->payload())->assertStatus(503);
        $this->assertDatabaseCount('users', 0);
    }
}
