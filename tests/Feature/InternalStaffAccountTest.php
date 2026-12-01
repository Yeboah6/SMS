<?php

use App\Models\InternalStaffAccount;
use App\Models\SchoolSetting;
use App\Models\Staff;
use App\Models\User;
use App\Notifications\StaffInternalAccountCreatedNotification;
use App\Notifications\StaffPasswordResetNotification;
use App\Services\InternalStaffAccounts\BulkStaffAccountService;
use App\Services\InternalStaffAccounts\InternalEmailGeneratorService;
use Database\Seeders\RolePermissionSeeder;
use Illuminate\Auth\Notifications\ResetPassword;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Notification;
use Inertia\Testing\AssertableInertia as Assert;

uses(RefreshDatabase::class);

beforeEach(function (): void {
    $this->seed(RolePermissionSeeder::class);
});

function internalStaffFixture(string $name, string $email, string $status = 'active'): Staff
{
    $user = User::factory()->create([
        'name' => $name,
        'email' => $email,
        'password' => 'InitialSchoolPassword!42',
    ]);
    $user->assignRole('Teacher');

    return Staff::query()->create([
        'user_id' => $user->id,
        'name' => $name,
        'email' => $email,
        'status' => $status,
        'phone' => '+233241234567',
        'is_teacher' => true,
    ]);
}

function internalStaffSchool(): SchoolSetting
{
    return SchoolSetting::query()->create([
        'singleton_key' => 'primary',
        'school_name' => 'Bright Future School',
        'internal_email_domain' => 'brightfuture.school',
    ]);
}

function internalStaffAdministrator(): User
{
    $administrator = User::factory()->create();
    $administrator->assignRole('Super Admin');

    return $administrator;
}

test('it generates normalized unique identities and returns the existing account on repeat requests', function () {
    internalStaffSchool();
    $firstStaff = internalStaffFixture('Jane Doe', 'jane.personal@example.test');
    $secondStaff = internalStaffFixture('Jane Doe', 'jane2.personal@example.test');
    Notification::fake([StaffInternalAccountCreatedNotification::class]);
    $generator = app(InternalEmailGeneratorService::class);

    $first = $generator->generate($firstStaff);
    $repeated = $generator->generate($firstStaff);
    $second = $generator->generate($secondStaff);

    expect($first->internal_email)->toBe('jane.doe@brightfuture.school')
        ->and($repeated->is($first))->toBeTrue()
        ->and($second->internal_email)->toBe('jane.doe2@brightfuture.school')
        ->and($first->user_id)->toBe($firstStaff->user_id);

    $this->assertDatabaseCount('internal_staff_accounts', 2);
    Notification::assertSentToTimes($firstStaff->user, StaffInternalAccountCreatedNotification::class, 1);
});

test('it normalizes spaces, hyphens, and special characters in staff names', function () {
    internalStaffSchool();
    $staff = internalStaffFixture("Élodie O'Connor-Smith", 'elodie.personal@example.test');

    $account = app(InternalEmailGeneratorService::class)->generate($staff);

    expect($account->internal_email)->toBe('elodie.oconnor.smith@brightfuture.school');
});

test('staff can authenticate with their internal address and must change the password on first login', function () {
    internalStaffSchool();
    $staff = internalStaffFixture('Jordan Mensah', 'jordan.personal@example.test');
    $account = app(InternalEmailGeneratorService::class)->generate($staff);

    $this->from('/login')->post('/login', [
        'login' => 'jordan.personal@example.test',
        'password' => 'InitialSchoolPassword!42',
    ])->assertRedirect('/login')->assertSessionHasErrors('login');

    $this->assertGuest();
    $staff->user->forceFill(['email' => null])->save();

    $this->post('/login', [
        'login' => $account->internal_email,
        'password' => 'InitialSchoolPassword!42',
    ])->assertRedirect('/dashboard');

    $this->assertAuthenticatedAs($staff->user);
    expect($account->fresh()->last_login_at)->not->toBeNull();

    $this->get('/dashboard')->assertRedirect(route('profile.password.edit'));
    $this->get(route('profile.password.edit'))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->component('Auth/FirstLogin')
            ->where('internalEmail', 'jordan.mensah@brightfuture.school'));

    $this->put(route('profile.password.update'), [
        'current_password' => 'InitialSchoolPassword!42',
        'password' => 'ChangedSchoolPassword!52',
        'password_confirmation' => 'ChangedSchoolPassword!52',
    ])->assertRedirect(route('dashboard'));

    expect($staff->user->fresh()->must_change_password)->toBeFalse()
        ->and($account->fresh()->must_change_password)->toBeFalse();
});

test('incorrect passwords and deactivated identities cannot authenticate', function () {
    internalStaffSchool();
    $staff = internalStaffFixture('Alex Owusu', 'alex.personal@example.test');
    $account = app(InternalEmailGeneratorService::class)->generate($staff);

    $this->from('/login')->post('/login', [
        'login' => $account->internal_email,
        'password' => 'incorrect',
    ])->assertRedirect('/login')->assertSessionHasErrors('login');

    $account->forceFill(['status' => 'inactive'])->save();

    $this->from('/login')->post('/login', [
        'login' => $account->internal_email,
        'password' => 'InitialSchoolPassword!42',
    ])->assertRedirect('/login')->assertSessionHasErrors('login');

    $this->assertGuest();
});

test('deactivating an identity ends its signed-in session', function () {
    internalStaffSchool();
    $staff = internalStaffFixture('Sam Boateng', 'sam.personal@example.test');
    $account = app(InternalEmailGeneratorService::class)->generate($staff);
    $staff->user->forceFill(['must_change_password' => false])->save();
    $account->forceFill(['must_change_password' => false, 'status' => 'inactive'])->save();

    $this->actingAs($staff->user)->get('/dashboard')->assertRedirect('/login');

    $this->assertGuest();
});

test('bulk generation creates only missing identities for eligible staff', function () {
    internalStaffSchool();
    $alreadyCreated = internalStaffFixture('Morgan Reed', 'morgan@example.test');
    $toGenerate = internalStaffFixture('Taylor Reed', 'taylor@example.test');
    $withoutAccount = internalStaffFixture('Casey Reed', 'casey@example.test');
    $generator = app(InternalEmailGeneratorService::class);
    $existingAccount = $generator->generate($alreadyCreated);

    $generated = app(BulkStaffAccountService::class)->generate([
        $alreadyCreated->id,
        $toGenerate->id,
        $withoutAccount->id,
    ]);

    expect(count($generated))->toBe(2)
        ->and(InternalStaffAccount::query()->count())->toBe(3)
        ->and(InternalStaffAccount::query()->where('user_id', $alreadyCreated->user_id)->first()->is($existingAccount))->toBeTrue();
});

test('staff without identity permissions cannot view account management', function () {
    internalStaffSchool();
    $student = User::factory()->create();
    $student->assignRole('Student');

    $this->actingAs($student)->get(route('internal-staff-accounts.index'))->assertForbidden();
});

test('administrators can update an address without changing its personal contact email', function () {
    internalStaffSchool();
    $staff = internalStaffFixture('Avery Mensah', 'avery.personal@example.test');
    $account = app(InternalEmailGeneratorService::class)->generate($staff);
    $administrator = internalStaffAdministrator();

    $this->actingAs($administrator)
        ->put(route('internal-staff-accounts.update', $account), [
            'internal_email' => 'avery.admin@brightfuture.school',
        ])
        ->assertRedirect(route('internal-staff-accounts.show', $account));

    expect($account->fresh()->internal_email)->toBe('avery.admin@brightfuture.school')
        ->and($staff->user->fresh()->email)->toBe('avery.personal@example.test');
});

test('account slips contain the school identity but no password', function () {
    internalStaffSchool();
    $staff = internalStaffFixture('Riley Asante', 'riley.personal@example.test');
    $account = app(InternalEmailGeneratorService::class)->generate($staff);

    $this->actingAs(internalStaffAdministrator())
        ->get(route('internal-staff-accounts.slip', $account))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->component('InternalStaffAccounts/AccountSlips/Show')
            ->where('slip.internalEmail', 'riley.asante@brightfuture.school')
            ->where('slip.staffName', 'Riley Asante')
            ->missing('slip.password'));
});

test('administrators reset staff passwords to the configured default and require a change', function () {
    internalStaffSchool();
    $staff = internalStaffFixture('Lee Owusu', 'lee.personal@example.test');
    $account = app(InternalEmailGeneratorService::class)->generate($staff);
    $staff->user->forceFill(['must_change_password' => false])->save();
    $account->forceFill(['must_change_password' => false])->save();
    config(['school.staff_default_password' => 'StaffDefaultTest!42']);
    Notification::fake();

    $this->actingAs(internalStaffAdministrator())
        ->from(route('internal-staff-accounts.show', $account))
        ->post(route('internal-staff-accounts.reset-password', $account))
        ->assertRedirect(route('internal-staff-accounts.show', $account))
        ->assertSessionHas('status', 'Password reset to the configured default. The staff member must choose a new password on next sign-in.');

    Notification::assertSentTo($staff->user, StaffPasswordResetNotification::class);
    Notification::assertNotSentTo($staff->user, ResetPassword::class);
    expect(Hash::check('StaffDefaultTest!42', $staff->user->fresh()->password))->toBeTrue()
        ->and($staff->user->fresh()->must_change_password)->toBeTrue()
        ->and($account->fresh()->must_change_password)->toBeTrue()
        ->and($staff->user->fresh()->email)->toBe('lee.personal@example.test');

    $this->post('/logout')->assertRedirect('/');
    $this->post('/login', [
        'login' => $account->internal_email,
        'password' => 'StaffDefaultTest!42',
    ])->assertRedirect('/dashboard');
    $this->get('/dashboard')->assertRedirect(route('profile.password.edit'));
});

test('users without staff account management permission cannot reset a staff password', function () {
    internalStaffSchool();
    $staff = internalStaffFixture('Lee Owusu', 'lee.personal@example.test');
    $account = app(InternalEmailGeneratorService::class)->generate($staff);
    $staff->user->forceFill(['must_change_password' => false])->save();
    $account->forceFill(['must_change_password' => false])->save();
    $previousPasswordHash = $staff->user->fresh()->password;
    $student = User::factory()->create();
    $student->assignRole('Student');

    $this->actingAs($student)
        ->from(route('internal-staff-accounts.show', $account))
        ->post(route('internal-staff-accounts.reset-password', $account))
        ->assertForbidden();

    expect($staff->user->fresh()->password)->toBe($previousPasswordHash)
        ->and($staff->user->fresh()->must_change_password)->toBeFalse()
        ->and($account->fresh()->must_change_password)->toBeFalse();
});

test('staff self-service reset-link routes are unavailable', function () {
    $this->get('/staff/password/request')->assertNotFound();
    $this->post('/staff/password/request', ['internal_email' => 'staff@brightfuture.school'])->assertNotFound();
    $this->get('/staff/password/reset/legacy-token')->assertNotFound();
    $this->post('/staff/password/reset/legacy-token', [
        'password' => 'ChangedStaffPassword!52',
        'password_confirmation' => 'ChangedStaffPassword!52',
    ])->assertNotFound();
});

test('staff password requests never send reset links to personal email', function () {
    internalStaffSchool();
    $staff = internalStaffFixture('Lee Owusu', 'lee.personal@example.test');
    app(InternalEmailGeneratorService::class)->generate($staff);
    Notification::fake();

    $this->post('/forgot-password', ['email' => $staff->user->email])
        ->assertRedirect()
        ->assertSessionHas('status');

    Notification::assertNotSentTo($staff->user, ResetPassword::class);
});
