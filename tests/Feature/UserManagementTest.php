<?php

use App\Enums\Portal;
use App\Enums\Role;
use App\Models\Installer;
use App\Models\User;
use Illuminate\Support\Facades\Hash;
use Inertia\Testing\AssertableInertia as Assert;

function newUser(array $overrides = []): array
{
    return [
        'name' => 'Sam Newton',
        'email' => 'Sam.Newton@Example.com',
        'role' => 'staff',
        'password' => 'secret-password',
        ...$overrides,
    ];
}

describe('admin managers', function () {
    beforeEach(function () {
        $this->admin = User::factory()->manager()->admin()->create();
        $this->actingAs($this->admin);
    });

    it('list managers only', function () {
        User::factory()->manager()->staff()->create(['name' => 'Other Manager']);
        User::factory()->forInstaller()->create(['name' => 'Installer Person']);

        $this->get('/manage/users')->assertOk()->assertInertia(fn (Assert $page) => $page
            ->component('users/index')
            ->has('users', 2)
            ->where('users', fn ($users) => collect($users)->pluck('name')->doesntContain('Installer Person')));
    });

    it('add a manager, ignoring a forged portal and installer', function () {
        $installer = Installer::factory()->create();

        $this->post('/manage/users', newUser(['role' => 'admin', 'portal' => 'installer', 'installer_id' => $installer->id]))
            ->assertSessionHasNoErrors()
            ->assertRedirect('/manage/users');

        $user = User::where('email', 'sam.newton@example.com')->sole();
        expect($user->portal)->toBe(Portal::Management)
            ->and($user->role)->toBe(Role::Admin)
            ->and($user->installer_id)->toBeNull()
            ->and(Hash::check('secret-password', $user->password))->toBeTrue();
    });

    it('edit another manager\'s details and role, keeping the password when left blank', function () {
        $manager = User::factory()->manager()->staff()->create();
        $oldPassword = $manager->password;

        $this->put("/manage/users/{$manager->id}", newUser(['role' => 'admin', 'password' => '']))
            ->assertSessionHasNoErrors();

        $manager->refresh();
        expect($manager->name)->toBe('Sam Newton')
            ->and($manager->role)->toBe(Role::Admin)
            ->and($manager->password)->toBe($oldPassword);
    });

    it('remove another manager', function () {
        $manager = User::factory()->manager()->staff()->create();

        $this->delete("/manage/users/{$manager->id}")->assertRedirect('/manage/users');

        expect(User::find($manager->id))->toBeNull();
    });

    it('get 404 when opening an installer user as a manager account', function () {
        $installerUser = User::factory()->forInstaller()->create();

        $this->get("/manage/users/{$installerUser->id}/edit")->assertNotFound();
        $this->delete("/manage/users/{$installerUser->id}")->assertNotFound();

        expect(User::find($installerUser->id))->not->toBeNull();
    });

    it('add a user to an installer, which sets the portal and business from the page', function () {
        $installer = Installer::factory()->create();
        $otherInstaller = Installer::factory()->create();

        $this->post("/manage/installers/{$installer->id}/users", newUser(['portal' => 'management', 'installer_id' => $otherInstaller->id]))
            ->assertSessionHasNoErrors()
            ->assertRedirect("/manage/installers/{$installer->id}");

        $user = User::where('email', 'sam.newton@example.com')->sole();
        expect($user->portal)->toBe(Portal::Installer)
            ->and($user->installer_id)->toBe($installer->id)
            ->and($user->role)->toBe(Role::Staff);
    });

    it('edit and remove an installer\'s user', function () {
        $installer = Installer::factory()->create();
        $user = User::factory()->forInstaller($installer)->staff()->create();

        $this->put("/manage/installers/{$installer->id}/users/{$user->id}", newUser(['role' => 'admin']))->assertSessionHasNoErrors();
        expect($user->fresh()?->role)->toBe(Role::Admin);

        $this->delete("/manage/installers/{$installer->id}/users/{$user->id}")->assertRedirect("/manage/installers/{$installer->id}");
        expect(User::find($user->id))->toBeNull();
    });

    it('get 404 for a user under the wrong installer in the address', function () {
        $installer = Installer::factory()->create();
        $userOfAnother = User::factory()->forInstaller()->create();

        $this->get("/manage/installers/{$installer->id}/users/{$userOfAnother->id}/edit")->assertNotFound();
        $this->delete("/manage/installers/{$installer->id}/users/{$userOfAnother->id}")->assertNotFound();

        expect(User::find($userOfAnother->id))->not->toBeNull();
    });

    it('see the add, edit and remove controls on an installer profile', function () {
        $installer = Installer::factory()->create();
        User::factory()->forInstaller($installer)->create();

        $this->get("/manage/installers/{$installer->id}")->assertInertia(fn (Assert $page) => $page
            ->where('canManageUsers', true)
            ->has('users.0.editUrl'));
    });
});

it('shows staff managers an installer\'s users without the controls', function () {
    $installer = Installer::factory()->create();
    User::factory()->forInstaller($installer)->create();

    $this->actingAs(User::factory()->manager()->staff()->create())
        ->get("/manage/installers/{$installer->id}")
        ->assertInertia(fn (Assert $page) => $page->where('canManageUsers', false)->has('users', 1));
});

it('refuses staff before validating, so empty or junk data gets 403 and no error messages', function (string $url, string $staffType) {
    $staff = $staffType === 'manager'
        ? User::factory()->manager()->staff()->create()
        : User::factory()->forInstaller()->staff()->create();
    $installer = Installer::factory()->create();

    $this->actingAs($staff)
        ->post(str_replace('{installer}', (string) $installer->id, $url), ['email' => 'not-an-email'])
        ->assertForbidden();
})->with([
    'managers page' => ['/manage/users', 'manager'],
    'installer users page' => ['/manage/installers/{installer}/users', 'manager'],
    'team page' => ['/installer/users', 'installer'],
]);

describe('installer admins', function () {
    beforeEach(function () {
        $this->business = Installer::factory()->create();
        $this->admin = User::factory()->forInstaller($this->business)->admin()->create();
        $this->actingAs($this->admin);
    });

    it('list their own team only', function () {
        User::factory()->forInstaller($this->business)->staff()->create(['name' => 'Colleague']);
        User::factory()->forInstaller()->create(['name' => 'Someone Else']);

        $this->get('/installer/users')->assertOk()->assertInertia(fn (Assert $page) => $page
            ->has('users', 2)
            ->where('users', fn ($users) => collect($users)->pluck('name')->doesntContain('Someone Else')));
    });

    it('add a team member to their own business, ignoring a forged business and portal', function () {
        $otherBusiness = Installer::factory()->create();

        $this->post('/installer/users', newUser(['installer_id' => $otherBusiness->id, 'portal' => 'management']))
            ->assertSessionHasNoErrors()
            ->assertRedirect('/installer/users');

        $user = User::where('email', 'sam.newton@example.com')->sole();
        expect($user->installer_id)->toBe($this->business->id)->and($user->portal)->toBe(Portal::Installer);
    });

    it('edit and remove a team member', function () {
        $member = User::factory()->forInstaller($this->business)->staff()->create();

        $this->put("/installer/users/{$member->id}", newUser(['role' => 'admin']))->assertSessionHasNoErrors();
        expect($member->fresh()?->role)->toBe(Role::Admin);

        $this->delete("/installer/users/{$member->id}")->assertRedirect('/installer/users');
        expect(User::find($member->id))->toBeNull();
    });

    it('get 404 for another business\'s user or a manager', function (string $whose) {
        $target = $whose === 'another business'
            ? User::factory()->forInstaller()->create()
            : User::factory()->manager()->create();

        $this->get("/installer/users/{$target->id}/edit")->assertNotFound();
        $this->put("/installer/users/{$target->id}", newUser())->assertNotFound();
        $this->delete("/installer/users/{$target->id}")->assertNotFound();

        expect(User::find($target->id)?->name)->toBe($target->name);
    })->with(['another business', 'a manager']);
});

describe('nobody can remove themselves or change their own role', function () {
    dataset('admins', [
        'admin manager' => [fn () => User::factory()->manager()->admin()->create(), '/manage/users'],
        'installer admin' => [fn () => User::factory()->forInstaller()->admin()->create(), '/installer/users'],
    ]);

    it('refuses removing your own account', function (User $admin, string $base) {
        $this->actingAs($admin)
            ->delete("{$base}/{$admin->id}")
            ->assertForbidden();

        expect(User::find($admin->id))->not->toBeNull();
    })->with('admins');

    it('refuses changing your own role', function (User $admin, string $base) {
        $this->actingAs($admin)
            ->put("{$base}/{$admin->id}", newUser(['role' => 'staff', 'email' => $admin->email]))
            ->assertSessionHasErrors(['role' => "You can't change your own role."]);

        expect($admin->fresh()?->role)->toBe(Role::Admin);
    })->with('admins');

    it('still lets you edit your own name', function (User $admin, string $base) {
        $this->actingAs($admin)
            ->put("{$base}/{$admin->id}", newUser(['role' => 'admin', 'email' => $admin->email, 'name' => 'New Name']))
            ->assertSessionHasNoErrors();

        expect($admin->fresh()?->name)->toBe('New Name');
    })->with('admins');

    it('ignores role and portal sent to the profile settings form', function () {
        $staff = User::factory()->forInstaller()->staff()->create();

        $this->actingAs($staff)->patch('/settings/profile', [
            'name' => 'Same Person',
            'email' => $staff->email,
            'role' => 'admin',
            'portal' => 'management',
            'installer_id' => null,
        ])->assertSessionHasNoErrors();

        $staff->refresh();
        expect($staff->role)->toBe(Role::Staff)
            ->and($staff->portal)->toBe(Portal::Installer)
            ->and($staff->installer_id)->not->toBeNull();
    });
});

it('refuses an email another user already has', function () {
    User::factory()->forInstaller()->create(['email' => 'taken@example.com']);

    $this->actingAs(User::factory()->manager()->admin()->create())
        ->post('/manage/users', newUser(['email' => 'Taken@Example.com']))
        ->assertSessionHasErrors('email');
});

it('requires a password for a new user', function () {
    $this->actingAs(User::factory()->manager()->admin()->create())
        ->post('/manage/users', newUser(['password' => '']))
        ->assertSessionHasErrors('password');
});

it('lets a newly added user log in with the password the admin set', function () {
    $this->actingAs(User::factory()->manager()->admin()->create())
        ->post('/manage/users', newUser());
    auth()->logout();

    $this->post(route('login.store'), ['email' => 'sam.newton@example.com', 'password' => 'secret-password']);

    $this->assertAuthenticatedAs(User::where('email', 'sam.newton@example.com')->sole());
});

it('opens every add and edit user page', function (string $actorType) {
    $installer = Installer::factory()->create();
    $actor = $actorType === 'admin manager'
        ? User::factory()->manager()->admin()->create()
        : User::factory()->forInstaller($installer)->admin()->create();
    $colleague = $actorType === 'admin manager'
        ? User::factory()->manager()->staff()->create()
        : User::factory()->forInstaller($installer)->staff()->create();
    $installerUser = User::factory()->forInstaller($installer)->create();
    $this->actingAs($actor);

    $pages = $actorType === 'admin manager'
        ? ['/manage/users/create', "/manage/users/{$colleague->id}/edit", "/manage/users/{$actor->id}/edit",
            "/manage/installers/{$installer->id}/users/create", "/manage/installers/{$installer->id}/users/{$installerUser->id}/edit"]
        : ['/installer/users/create', "/installer/users/{$colleague->id}/edit", "/installer/users/{$actor->id}/edit"];

    foreach ($pages as $page) {
        $this->get($page)->assertOk()->assertInertia(fn (Assert $inertia) => $inertia->component('users/form'));
    }
})->with(['admin manager', 'installer admin']);
