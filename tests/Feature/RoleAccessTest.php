<?php

use App\Enums\Role;
use App\Models\User;

/*
|--------------------------------------------------------------------------
| Matriks hak akses sesuai PRD
|--------------------------------------------------------------------------
*/

$sharedPages = [
    '/dashboard',
    '/products',
    '/categories',
    '/stock-ins',
    '/stock-outs',
    '/stock-opnames',
    '/transfers',
    '/inventory/report',
    '/inventory/movements',
];

$adminOnlyPages = [
    '/suppliers',
    '/warehouses',
];

test('guests are redirected to login on every protected page', function () use ($sharedPages, $adminOnlyPages) {
    foreach ([...$sharedPages, ...$adminOnlyPages] as $url) {
        $this->get($url)->assertRedirect(route('login'));
    }
});

test('warehouse staff can open operational pages', function () use ($sharedPages) {
    $this->actingAs(User::factory()->create());

    foreach ($sharedPages as $url) {
        $this->get($url)->assertOk();
    }
});

test('warehouse staff cannot open admin only pages', function () use ($adminOnlyPages) {
    $this->actingAs(User::factory()->create());

    foreach ($adminOnlyPages as $url) {
        $this->get($url)->assertForbidden();
    }
});

test('warehouse staff cannot modify master data', function () {
    $this->actingAs(User::factory()->create());

    $this->post('/products', [])->assertForbidden();
    $this->put('/products/1', [])->assertForbidden();
    $this->delete('/products/1')->assertForbidden();

    $this->post('/categories', [])->assertForbidden();
    $this->put('/categories/1', [])->assertForbidden();
    $this->delete('/categories/1')->assertForbidden();

    $this->post('/suppliers', [])->assertForbidden();
    $this->post('/warehouses', [])->assertForbidden();
});

test('administrator can open every page', function () use ($sharedPages, $adminOnlyPages) {
    $this->actingAs(User::factory()->admin()->create());

    foreach ([...$sharedPages, ...$adminOnlyPages] as $url) {
        $this->get($url)->assertOk();
    }
});

test('administrator can manage master data', function () {
    $this->actingAs(User::factory()->admin()->create());

    $this->post('/categories', ['name' => 'Elektronik', 'description' => 'Produk elektronik'])
        ->assertSessionHasNoErrors();

    $this->assertDatabaseHas('categories', ['name' => 'Elektronik']);
});

test('role and label are shared with the frontend', function () {
    $this->actingAs(User::factory()->admin()->create(['name' => 'Budi']));

    $this->get('/dashboard')->assertInertia(fn ($page) => $page
        ->where('auth.user.name', 'Budi')
        ->where('auth.user.role', 'admin')
        ->where('auth.user.role_label', 'Administrator')
    );

    $this->actingAs(User::factory()->create());

    $this->get('/dashboard')->assertInertia(fn ($page) => $page
        ->where('auth.user.role', 'warehouse_staff')
        ->where('auth.user.role_label', 'Petugas Gudang')
    );
});

test('forbidden pages render the error page with status 403', function () {
    $this->actingAs(User::factory()->create());

    $this->get('/suppliers')
        ->assertForbidden()
        ->assertInertia(fn ($page) => $page->component('Error')->where('status', 403));
});

test('deactivated accounts cannot log in', function () {
    User::factory()->inactive()->create(['email' => 'nonaktif@example.com']);

    $this->post('/login', ['email' => 'nonaktif@example.com', 'password' => 'password'])
        ->assertSessionHasErrors();

    $this->assertGuest();
});

test('active accounts can still log in', function () {
    User::factory()->create(['email' => 'aktif@example.com']);

    $this->post('/login', ['email' => 'aktif@example.com', 'password' => 'password'])
        ->assertRedirect('/dashboard');

    $this->assertAuthenticated();
});

test('an account deactivated during a session is logged out', function () {
    $user = User::factory()->create();
    $this->actingAs($user);

    $this->get('/dashboard')->assertOk();

    $user->update(['is_active' => false]);

    $this->get('/dashboard')->assertRedirect(route('login'));
    $this->assertGuest();
});

test('new users default to warehouse staff', function () {
    $user = User::create([
        'name' => 'Baru',
        'email' => 'baru@example.com',
        'password' => 'secret-password',
    ])->refresh();

    expect($user->role)->toBe(Role::WarehouseStaff)
        ->and($user->is_active)->toBeTrue();
});
