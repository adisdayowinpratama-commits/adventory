<?php

use App\Enums\Role;
use App\Models\User;
use Illuminate\Support\Facades\Hash;

function validUserPayload(array $overrides = []): array
{
    return array_merge([
        'name' => 'Budi Santoso',
        'email' => 'budi@example.com',
        'role' => 'warehouse_staff',
        'is_active' => true,
        'password' => 'Rahasia-12345',
        'password_confirmation' => 'Rahasia-12345',
    ], $overrides);
}

beforeEach(function () {
    $this->admin = User::factory()->admin()->create(['name' => 'Admin Utama']);
});

/*
|--------------------------------------------------------------------------
| Akses
|--------------------------------------------------------------------------
*/

test('guests are redirected to login', function () {
    $this->get('/users')->assertRedirect(route('login'));
});

test('warehouse staff cannot manage users', function () {
    $target = User::factory()->create();
    $this->actingAs(User::factory()->create());

    $this->get('/users')->assertForbidden();
    $this->post('/users', validUserPayload())->assertForbidden();
    $this->put("/users/{$target->id}", validUserPayload())->assertForbidden();
    $this->delete("/users/{$target->id}")->assertForbidden();

    $this->assertDatabaseMissing('users', ['email' => 'budi@example.com']);
});

/*
|--------------------------------------------------------------------------
| Daftar & filter
|--------------------------------------------------------------------------
*/

test('admin sees the user list with stats', function () {
    User::factory()->count(2)->create();
    User::factory()->inactive()->create();

    $this->actingAs($this->admin)->get('/users')->assertInertia(fn ($page) => $page
        ->component('Users/Index')
        ->has('users.data', 4)
        ->where('stats.total', 4)
        ->where('stats.admins', 1)
        ->where('stats.active', 3)
        ->where('stats.inactive', 1)
        ->has('roles', 2)
    );
});

test('user list never exposes password data', function () {
    $this->actingAs($this->admin)->get('/users')->assertInertia(fn ($page) => $page
        ->missing('users.data.0.password')
        ->missing('users.data.0.remember_token')
    );
});

test('user list can be filtered', function () {
    User::factory()->create(['name' => 'Siti Aminah', 'email' => 'siti@example.com']);
    User::factory()->inactive()->create(['name' => 'Joko Nonaktif']);

    $this->actingAs($this->admin);

    $this->get('/users?search=siti')->assertInertia(fn ($page) => $page->has('users.data', 1)->where('users.data.0.email', 'siti@example.com'));
    $this->get('/users?role=admin')->assertInertia(fn ($page) => $page->has('users.data', 1));
    $this->get('/users?status=inactive')->assertInertia(fn ($page) => $page->has('users.data', 1)->where('users.data.0.name', 'Joko Nonaktif'));
    $this->get('/users?role=bukan-role')->assertInertia(fn ($page) => $page->has('users.data', 3));
});

/*
|--------------------------------------------------------------------------
| Tambah
|--------------------------------------------------------------------------
*/

test('admin can create a user', function () {
    $this->actingAs($this->admin)
        ->post('/users', validUserPayload(['email' => '  Budi@Example.COM ', 'role' => 'admin']))
        ->assertRedirect(route('users.index'))
        ->assertSessionHasNoErrors();

    $user = User::where('email', 'budi@example.com')->firstOrFail();

    expect($user->role)->toBe(Role::Admin)
        ->and($user->is_active)->toBeTrue()
        ->and($user->password)->not->toBe('Rahasia-12345')
        ->and(Hash::check('Rahasia-12345', $user->password))->toBeTrue();
});

test('a created user can log in', function () {
    $this->actingAs($this->admin)->post('/users', validUserPayload());
    auth()->logout();

    $this->post('/login', ['email' => 'budi@example.com', 'password' => 'Rahasia-12345'])
        ->assertRedirect('/dashboard');

    $this->assertAuthenticated();
});

test('creating a user is validated', function (array $overrides, string $field) {
    $this->actingAs($this->admin)
        ->post('/users', validUserPayload($overrides))
        ->assertSessionHasErrors($field);

    expect(User::count())->toBe(1);
})->with([
    'name required' => [['name' => ''], 'name'],
    'email invalid' => [['email' => 'bukan-email'], 'email'],
    'role invalid' => [['role' => 'superuser'], 'role'],
    'password too short' => [['password' => 'abc', 'password_confirmation' => 'abc'], 'password'],
    'password mismatch' => [['password_confirmation' => 'Beda-12345'], 'password'],
    'password required' => [['password' => '', 'password_confirmation' => ''], 'password'],
]);

test('email must be unique regardless of case', function () {
    User::factory()->create(['email' => 'budi@example.com']);

    $this->actingAs($this->admin)
        ->post('/users', validUserPayload(['email' => 'BUDI@example.com']))
        ->assertSessionHasErrors('email');
});

/*
|--------------------------------------------------------------------------
| Ubah
|--------------------------------------------------------------------------
*/

test('admin can update a user and leave the password blank', function () {
    $user = User::factory()->create(['password' => 'Password-Lama-1']);

    $this->actingAs($this->admin)
        ->put("/users/{$user->id}", validUserPayload([
            'name' => 'Nama Baru',
            'email' => $user->email,
            'role' => 'admin',
            'password' => '',
            'password_confirmation' => '',
        ]))
        ->assertSessionHasNoErrors();

    $user->refresh();

    expect($user->name)->toBe('Nama Baru')
        ->and($user->role)->toBe(Role::Admin)
        ->and(Hash::check('Password-Lama-1', $user->password))->toBeTrue();
});

test('admin can reset a user password', function () {
    $user = User::factory()->create(['password' => 'Password-Lama-1']);

    $this->actingAs($this->admin)
        ->put("/users/{$user->id}", validUserPayload([
            'email' => $user->email,
            'password' => 'Password-Baru-9',
            'password_confirmation' => 'Password-Baru-9',
        ]))
        ->assertSessionHasNoErrors();

    expect(Hash::check('Password-Baru-9', $user->refresh()->password))->toBeTrue();
});

test('admin can deactivate another user', function () {
    $user = User::factory()->create();

    $this->actingAs($this->admin)
        ->put("/users/{$user->id}", validUserPayload(['email' => $user->email, 'is_active' => false]))
        ->assertSessionHasNoErrors();

    expect($user->refresh()->is_active)->toBeFalse();
});

test('admin keeps their own email when updating themselves', function () {
    $this->actingAs($this->admin)
        ->put("/users/{$this->admin->id}", validUserPayload([
            'name' => 'Admin Baru',
            'email' => $this->admin->email,
            'role' => 'admin',
        ]))
        ->assertSessionHasNoErrors();

    expect($this->admin->refresh()->name)->toBe('Admin Baru');
});

test('admin cannot demote themselves', function () {
    $this->actingAs($this->admin)
        ->put("/users/{$this->admin->id}", validUserPayload(['email' => $this->admin->email, 'role' => 'warehouse_staff']))
        ->assertSessionHasErrors('role');

    expect($this->admin->refresh()->role)->toBe(Role::Admin);
});

test('admin cannot deactivate themselves', function () {
    $this->actingAs($this->admin)
        ->put("/users/{$this->admin->id}", validUserPayload(['email' => $this->admin->email, 'role' => 'admin', 'is_active' => false]))
        ->assertSessionHasErrors('is_active');

    expect($this->admin->refresh()->is_active)->toBeTrue();
});

/*
|--------------------------------------------------------------------------
| Hapus
|--------------------------------------------------------------------------
*/

test('admin can delete another user', function () {
    $user = User::factory()->create();

    $this->actingAs($this->admin)->delete("/users/{$user->id}")->assertRedirect(route('users.index'));

    $this->assertDatabaseMissing('users', ['id' => $user->id]);
});

test('admin cannot delete themselves', function () {
    $this->actingAs($this->admin)
        ->delete("/users/{$this->admin->id}")
        ->assertSessionHasErrors('user');

    $this->assertDatabaseHas('users', ['id' => $this->admin->id]);
});

/*
|--------------------------------------------------------------------------
| Keamanan: role tidak boleh bisa diubah lewat form profil
|--------------------------------------------------------------------------
*/

test('staff cannot escalate their role through the profile form', function () {
    $staff = User::factory()->create(['email' => 'petugas@example.com']);

    $this->actingAs($staff)->patch('/settings/profile', [
        'name' => 'Petugas',
        'email' => 'petugas@example.com',
        'role' => 'admin',
        'is_active' => false,
    ]);

    expect($staff->refresh()->role)->toBe(Role::WarehouseStaff)
        ->and($staff->is_active)->toBeTrue();
});
