<?php

use App\Models\Staff;
use App\Models\User;
use App\Notifications\Channels\SmsChannel;
use App\Notifications\StaffAccountCreatedSmsNotification;
use App\Services\InternalStaffAccounts\InternalEmailGeneratorService;
use App\Services\StaffDirectoryService;
use Database\Seeders\RolePermissionSeeder;
use Illuminate\Auth\Notifications\ResetPassword;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\Client\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Notification;

uses(RefreshDatabase::class);

beforeEach(function (): void {
    $this->seed(RolePermissionSeeder::class);
    config([
        'school.staff_default_password' => 'StaffDefaultTest!42',
        'services.twilio.account_sid' => null,
        'services.twilio.auth_token' => null,
        'services.twilio.from_number' => null,
        'services.twilio.messaging_service_sid' => null,
    ]);
});

function staffOnboardingAdministrator(): User
{
    $administrator = User::factory()->create();
    $administrator->assignRole('Super Admin');

    return $administrator;
}

/**
 * @return array{name: string, email: string, role: string, phone: string, status: string}
 */
function staffOnboardingPayload(): array
{
    return [
        'name' => 'Morgan Staff',
        'email' => 'morgan.staff@example.test',
        'role' => 'Teacher',
        'phone' => '+233241234567',
        'status' => 'active',
    ];
}

test('staff without personal email use the configured default and receive only their internal email by SMS', function () {
    config([
        'services.twilio.account_sid' => 'ACaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaa',
        'services.twilio.auth_token' => 'test-auth-token',
        'services.twilio.from_number' => '+15005550006',
        'services.twilio.messaging_service_sid' => null,
    ]);
    $administrator = staffOnboardingAdministrator();
    Notification::fake();
    $payload = staffOnboardingPayload();
    $payload['email'] = '';

    $response = $this->actingAs($administrator)
        ->post(route('staff.store'), $payload);

    $account = User::query()->where('name', 'Morgan Staff')->whereNull('email')->firstOrFail();
    $internalEmail = $account->internalStaffAccount->internal_email;

    $response->assertRedirect(route('staff.show', $account->staff))
        ->assertSessionHas('status', "Staff profile {$account->staff->staff_number} created. Internal school email queued for SMS delivery.")
        ->assertSessionMissing('generated_credentials');

    expect($account->staff->email)->toBeNull()
        ->and($internalEmail)->toBe('morgan.staff@school-management-system.school')
        ->and($account->must_change_password)->toBeTrue()
        ->and(Hash::check('StaffDefaultTest!42', $account->password))->toBeTrue();

    Notification::assertSentTo(
        $account,
        StaffAccountCreatedSmsNotification::class,
        fn (StaffAccountCreatedSmsNotification $notification, array $channels): bool => $channels === [SmsChannel::class]
            && $notification->toSms($account) === $internalEmail,
    );
    Notification::assertNotSentTo($account, ResetPassword::class);

    $this->post('/logout')->assertRedirect('/');
    $this->post('/login', [
        'login' => $internalEmail,
        'password' => 'StaffDefaultTest!42',
    ])->assertRedirect('/dashboard');
    $this->get('/dashboard')->assertRedirect(route('profile.password.edit'));
    $this->put(route('profile.password.update'), [
        'current_password' => 'StaffDefaultTest!42',
        'password' => 'StaffChangedPassword!52',
        'password_confirmation' => 'StaffChangedPassword!52',
    ])->assertRedirect(route('dashboard'));
    $this->assertAuthenticatedAs($account);

    expect($account->fresh()->must_change_password)->toBeFalse()
        ->and(Hash::check('StaffChangedPassword!52', $account->fresh()->password))->toBeTrue();
});

test('staff with a personal email do not receive password setup links by email', function () {
    config([
        'app.name' => 'School Management System',
        'services.twilio.account_sid' => 'ACaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaa',
        'services.twilio.auth_token' => 'test-auth-token',
        'services.twilio.from_number' => '+15005550006',
    ]);
    $administrator = staffOnboardingAdministrator();
    Notification::fake();

    $response = $this->actingAs($administrator)
        ->post(route('staff.store'), staffOnboardingPayload());

    $staff = Staff::query()->where('email', 'morgan.staff@example.test')->firstOrFail();
    $account = User::query()->where('email', 'morgan.staff@example.test')->firstOrFail();
    $internalAccount = $account->internalStaffAccount;

    $response->assertRedirect(route('staff.show', $staff))
        ->assertSessionHas('status', "Staff profile {$staff->staff_number} created. Internal school email queued for SMS delivery.")
        ->assertSessionMissing('generated_credentials');

    expect($staff->user_id)->toBe($account->id)
        ->and($internalAccount->internal_email)->toBe('morgan.staff@school-management-system.school')
        ->and($account->hasRole('Teacher'))->toBeTrue()
        ->and($account->must_change_password)->toBeTrue()
        ->and(Hash::check('StaffDefaultTest!42', $account->password))->toBeTrue();

    Notification::assertNotSentTo($account, ResetPassword::class);
    Notification::assertSentTo(
        $account,
        StaffAccountCreatedSmsNotification::class,
        fn (StaffAccountCreatedSmsNotification $notification): bool => $notification->toSms($account) === $internalAccount->internal_email,
    );
});

test('existing staff profiles use the configured default when their sign-in account is added', function () {
    $staff = Staff::query()->create([
        'name' => 'Morgan Staff',
        'email' => null,
        'phone' => '+233241234567',
        'status' => 'active',
    ]);

    [$staff, $accountCreated] = app(StaffDirectoryService::class)->update($staff, [
        'role' => 'Teacher',
        'name' => 'Morgan Staff',
        'email' => null,
        'phone' => '+233241234567',
        'status' => 'active',
    ]);

    expect($accountCreated)->toBeTrue()
        ->and($staff->user->must_change_password)->toBeTrue()
        ->and(Hash::check('StaffDefaultTest!42', $staff->user->password))->toBeTrue()
        ->and($staff->internalStaffAccount->internal_email)->toBe('morgan.staff@school-management-system.school');

    $this->assertDatabaseMissing('users', [
        'id' => $staff->user_id,
        'password' => 'StaffDefaultTest!42',
    ]);
});

test('staff creation SMS contains only the generated internal email', function () {
    config([
        'services.twilio.account_sid' => 'ACaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaa',
        'services.twilio.auth_token' => 'test-auth-token',
        'services.twilio.from_number' => '+15005550006',
        'services.twilio.messaging_service_sid' => null,
    ]);
    $administrator = staffOnboardingAdministrator();
    Notification::fake();

    $response = $this->actingAs($administrator)
        ->post(route('staff.store'), staffOnboardingPayload());

    $account = User::query()->where('email', 'morgan.staff@example.test')->firstOrFail();
    $internalEmail = $account->internalStaffAccount->internal_email;

    $response->assertRedirect(route('staff.show', $account->staff))
        ->assertSessionHas('status', "Staff profile {$account->staff->staff_number} created. Internal school email queued for SMS delivery.");

    Notification::assertSentTo(
        $account,
        StaffAccountCreatedSmsNotification::class,
        fn (StaffAccountCreatedSmsNotification $notification, array $channels): bool => $channels === [SmsChannel::class]
            && $notification->toSms($account) === $internalEmail,
    );
    Notification::assertNotSentTo($account, ResetPassword::class);
});

test('staff creation requires a mobile number for account details SMS', function () {
    $administrator = staffOnboardingAdministrator();
    $payload = staffOnboardingPayload();
    unset($payload['phone']);

    $response = $this->actingAs($administrator)
        ->from(route('staff.create'))
        ->post(route('staff.store'), $payload);

    $response->assertRedirect(route('staff.create'))
        ->assertSessionHasErrors('phone');

    expect(Staff::query()->count())->toBe(0);
});

test('staff creation reports when SMS delivery is not configured', function () {
    $administrator = staffOnboardingAdministrator();
    Notification::fake();

    $response = $this->actingAs($administrator)
        ->post(route('staff.store'), staffOnboardingPayload());

    $account = User::query()->where('email', 'morgan.staff@example.test')->firstOrFail();

    $response->assertRedirect(route('staff.show', $account->staff))
        ->assertSessionHasErrors('sms_delivery');

    expect($account->internalStaffAccount)->not->toBeNull();
    Notification::assertNotSentTo($account, StaffAccountCreatedSmsNotification::class);
});

test('staff account SMS is delivered to the linked mobile with only the internal email', function () {
    config([
        'services.twilio.account_sid' => 'ACaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaa',
        'services.twilio.auth_token' => 'test-auth-token',
        'services.twilio.from_number' => '+15005550006',
        'services.twilio.messaging_service_sid' => null,
    ]);
    $user = User::factory()->create([
        'name' => 'Morgan Staff',
        'email' => 'morgan.staff@example.test',
        'password' => 'PrivateInitialPassword!42',
    ]);
    $user->assignRole('Teacher');
    $staff = Staff::query()->create([
        'user_id' => $user->id,
        'name' => $user->name,
        'email' => $user->email,
        'phone' => '+233241234567',
        'status' => 'active',
    ]);
    $internalEmail = app(InternalEmailGeneratorService::class)
        ->generate($staff)
        ->internal_email;

    Http::preventStrayRequests();
    Http::fake([
        'api.twilio.com/2010-04-01/Accounts/ACaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaa/Messages.json' => Http::response(['sid' => 'SMaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaa'], 201),
    ]);

    Notification::sendNow($user, new StaffAccountCreatedSmsNotification($internalEmail));

    Http::assertSent(fn (Request $request): bool => $request->method() === 'POST'
        && $request->data()['To'] === '+233241234567'
        && $request->data()['Body'] === $internalEmail);
});
