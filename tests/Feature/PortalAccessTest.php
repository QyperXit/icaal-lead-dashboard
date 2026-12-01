<?php

use App\Models\Installer;
use App\Models\User;
use Inertia\Testing\AssertableInertia as Assert;

dataset('every user type', [
    'management admin' => fn () => User::factory()->manager()->admin()->create(),
    'management staff' => fn () => User::factory()->manager()->staff()->create(),
    'installer admin' => fn () => User::factory()->forInstaller()->admin()->create(),
    'installer staff' => fn () => User::factory()->forInstaller()->staff()->create(),
]);

it('sends each user to their own portal after logging in', function (User $user) {
    $portalHome = $user->isManager() ? '/manage' : '/installer';

    $this->post(route('login.store'), ['email' => $user->email, 'password' => 'password'])
        ->assertRedirect('/dashboard');

    $this->get('/dashboard')->assertRedirect($portalHome);

    $this->get($portalHome)->assertOk()->assertInertia(fn (Assert $page) => $page
        ->component($user->isManager() ? 'manage/home' : 'installer/home'));
})->with('every user type');

it('sends guests to the login page', function () {
    $this->get('/dashboard')->assertRedirect('/login');
    $this->get('/manage')->assertRedirect('/login');
    $this->get('/installer')->assertRedirect('/login');
});

it('refuses the other portal with a 403', function (User $user) {
    $otherPortal = $user->isManager() ? '/installer' : '/manage';

    $this->actingAs($user)->get($otherPortal)->assertForbidden();
})->with('every user type');

it('shows navigation links for the user\'s own portal only', function (User $user) {
    $portalHome = $user->isManager() ? '/manage' : '/installer';

    $this->actingAs($user)->get($portalHome)->assertInertia(fn (Assert $page) => $page
        ->where('navigation', fn ($items) => collect($items)->isNotEmpty()
            && collect($items)->every(fn ($item) => str_starts_with($item['href'], $portalHome))));
})->with('every user type');

it('shows installer users the name of their business', function () {
    $installer = Installer::factory()->create(['business_name' => 'Bright Windows Ltd']);
    $user = User::factory()->forInstaller($installer)->create();

    $this->actingAs($user)->get('/installer')->assertInertia(fn (Assert $page) => $page
        ->where('auth.businessName', 'Bright Windows Ltd'));
});

it('locks installer users out once their business is deleted', function () {
    $installer = Installer::factory()->create();
    $user = User::factory()->forInstaller($installer)->admin()->create();

    $installer->delete();

    $this->actingAs($user)->get('/installer')->assertForbidden();
});

it('refuses an installer user who has no business at all', function () {
    $user = User::factory()->forInstaller()->create();
    $user->installer_id = null;
    $user->save();

    $this->actingAs($user)->get('/installer')->assertForbidden();
});
