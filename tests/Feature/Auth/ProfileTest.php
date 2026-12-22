<?php

use App\Models\User;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Storage;
use Inertia\Testing\AssertableInertia;

beforeEach(function (): void {
    Storage::fake(config('varatiya.uploads.disk'));
});

function profilePayload(array $overrides = []): array
{
    return ['name' => 'Karim Uddin', 'phone' => '01812345678', 'bio' => 'Landlord in Mirpur', 'locale' => 'en', ...$overrides];
}

it('shows only the own profile', function (): void {
    $user = User::factory()->seller()->create();
    User::factory()->create(['name' => 'Someone Else']);

    $this->actingAs($user)->get('/profile')->assertOk()
        ->assertInertia(fn (AssertableInertia $page) => $page
            ->component('dashboard/profile')
            ->where('profile.email', $user->email)
            ->where('profile.email_verified', true)
            ->missing('profile.password')
            ->missing('profile.status_reason'));
});

it('requires sign in', function (): void {
    $this->get('/profile')->assertRedirect('/login');
    $this->patch('/profile', profilePayload())->assertRedirect('/login');
    $this->put('/password', [])->assertRedirect('/login');
});

it('updates name, phone, bio and locale', function (): void {
    $user = User::factory()->create(['phone_verified_at' => now()]);

    $this->actingAs($user)->patch('/profile', profilePayload(['phone' => '+8801812345678']))
        ->assertRedirect(route('profile.edit'))
        ->assertSessionHas('success');

    $user->refresh();
    expect($user->name)->toBe('Karim Uddin')
        ->and($user->phone)->toBe('01812345678')
        ->and($user->bio)->toBe('Landlord in Mirpur')
        ->and($user->locale)->toBe('en')
        ->and($user->phone_verified_at)->toBeNull();
});

it('keeps phone verification when the phone does not change', function (): void {
    $user = User::factory()->create(['phone' => '01812345678', 'phone_verified_at' => now()]);

    $this->actingAs($user)->patch('/profile', profilePayload())->assertSessionHasNoErrors();

    expect($user->fresh()->phone_verified_at)->not->toBeNull();
});

it('cannot change email, status or roles through the profile form', function (): void {
    $user = User::factory()->buyer()->create(['email' => 'keep@example.com']);

    $this->actingAs($user)->patch('/profile', profilePayload([
        'email' => 'changed@example.com',
        'status' => 'blocked',
        'role' => 'admin',
        'roles' => ['admin'],
        'admin_verified_at' => now()->toDateTimeString(),
    ]))->assertSessionHasNoErrors();

    $user->refresh();
    expect($user->email)->toBe('keep@example.com')
        ->and($user->isApproved())->toBeTrue()
        ->and($user->isAdmin())->toBeFalse()
        ->and($user->admin_verified_at)->toBeNull();
});

it('validates the profile form', function (array $overrides, string $field): void {
    $this->actingAs(User::factory()->create())->patch('/profile', profilePayload($overrides))->assertSessionHasErrors($field);
})->with([
    'no name' => [['name' => ''], 'name'],
    'bad phone' => [['phone' => '12345'], 'phone'],
    'bad locale' => [['locale' => 'fr'], 'locale'],
    'long bio' => [['bio' => str_repeat('a', 1001)], 'bio'],
]);

it('rejects a phone number that belongs to someone else but allows keeping your own', function (): void {
    User::factory()->create(['phone' => '01912345678']);
    $user = User::factory()->create(['phone' => '01812345678']);

    $this->actingAs($user)->patch('/profile', profilePayload(['phone' => '01912345678']))->assertSessionHasErrors('phone');
    $this->actingAs($user)->patch('/profile', profilePayload(['phone' => '01812345678']))->assertSessionHasNoErrors();
});

it('stores a re-encoded avatar under a random name and replaces the old one', function (): void {
    $user = User::factory()->create();
    $disk = Storage::disk(config('varatiya.uploads.disk'));

    $this->actingAs($user)->patch('/profile', profilePayload(['avatar' => UploadedFile::fake()->image('../../evil.png', 400, 300)]))
        ->assertSessionHasNoErrors();

    $first = $user->fresh()->avatar_path;
    expect($first)->toStartWith('avatars/')->toEndWith('.jpg')->not->toContain('evil');
    $disk->assertExists($first);

    $this->patch('/profile', profilePayload(['avatar' => UploadedFile::fake()->image('b.jpg', 200, 200)]));

    $second = $user->fresh()->avatar_path;
    expect($second)->not->toBe($first);
    $disk->assertMissing($first);
    $disk->assertExists($second);
});

it('removes the avatar on request', function (): void {
    $user = User::factory()->create();
    $this->actingAs($user)->patch('/profile', profilePayload(['avatar' => UploadedFile::fake()->image('a.jpg', 200, 200)]));
    $path = $user->fresh()->avatar_path;

    $this->patch('/profile', profilePayload(['remove_avatar' => '1']))->assertSessionHasNoErrors();

    expect($user->fresh()->avatar_path)->toBeNull();
    Storage::disk(config('varatiya.uploads.disk'))->assertMissing($path);
});

it('rejects non image, disguised and oversize avatars', function (UploadedFile $file): void {
    $this->actingAs(User::factory()->create())->patch('/profile', profilePayload(['avatar' => $file]))->assertSessionHasErrors('avatar');
})->with([
    'svg' => fn () => UploadedFile::fake()->createWithContent('a.svg', '<svg xmlns="http://www.w3.org/2000/svg"><script>alert(1)</script></svg>'),
    'php as png' => fn () => UploadedFile::fake()->createWithContent('shell.png', '<?php system($_GET["c"]);'),
    'pdf' => fn () => UploadedFile::fake()->create('a.pdf', 100, 'application/pdf'),
    'too big' => fn () => UploadedFile::fake()->image('big.jpg', 500, 500)->size(6000),
    'too small' => fn () => UploadedFile::fake()->image('tiny.jpg', 50, 50),
]);

it('changes the password only with the current password', function (): void {
    $user = User::factory()->create(['remember_token' => 'old']);

    $this->actingAs($user)->put('/password', [
        'current_password' => 'wrong-password',
        'password' => 'new-secret-pass-1',
        'password_confirmation' => 'new-secret-pass-1',
    ])->assertSessionHasErrors('current_password');
    expect(Hash::check('password', $user->fresh()->password))->toBeTrue();

    $this->put('/password', [
        'current_password' => 'password',
        'password' => 'new-secret-pass-1',
        'password_confirmation' => 'new-secret-pass-1',
    ])->assertSessionHasNoErrors()->assertSessionHas('success');

    $user->refresh();
    expect(Hash::check('new-secret-pass-1', $user->password))->toBeTrue()
        ->and($user->remember_token)->not->toBe('old');
});

it('validates the new password', function (array $overrides, string $field): void {
    $payload = ['current_password' => 'password', 'password' => 'new-secret-pass-1', 'password_confirmation' => 'new-secret-pass-1', ...$overrides];

    $this->actingAs(User::factory()->create())->put('/password', $payload)->assertSessionHasErrors($field);
})->with([
    'too short' => [['password' => 'short', 'password_confirmation' => 'short'], 'password'],
    'mismatch' => [['password_confirmation' => 'something-else-1'], 'password'],
    'same as current' => [['password' => 'password', 'password_confirmation' => 'password'], 'password'],
    'missing current' => [['current_password' => ''], 'current_password'],
]);

it('ends other sessions but keeps the current one after a password change', function (): void {
    config(['session.driver' => 'database']);
    $user = User::factory()->create();
    DB::table('sessions')->insert([
        ['id' => 'other-device', 'user_id' => $user->id, 'payload' => '', 'last_activity' => time()],
        ['id' => 'someone-else', 'user_id' => User::factory()->create()->id, 'payload' => '', 'last_activity' => time()],
    ]);

    $this->actingAs($user)->put('/password', [
        'current_password' => 'password',
        'password' => 'new-secret-pass-1',
        'password_confirmation' => 'new-secret-pass-1',
    ])->assertSessionHasNoErrors();

    expect(DB::table('sessions')->where('id', 'other-device')->exists())->toBeFalse()
        ->and(DB::table('sessions')->where('id', 'someone-else')->exists())->toBeTrue();
});

it('throttles password change attempts', function (): void {
    $this->actingAs(User::factory()->create());

    for ($i = 0; $i < 6; $i++) {
        $this->put('/password', ['current_password' => 'wrong', 'password' => 'x', 'password_confirmation' => 'y']);
    }

    $this->put('/password', ['current_password' => 'wrong', 'password' => 'x', 'password_confirmation' => 'y'])->assertStatus(429);
});
