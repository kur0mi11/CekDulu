<?php

namespace Tests\Feature;

use App\Models\Role;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class UserManagementTest extends TestCase
{
    use RefreshDatabase;

    private Role $roleUser;
    private Role $roleVerifier;
    private Role $roleAdmin;
    private User $admin;

    protected function setUp(): void
    {
        parent::setUp();

        $this->roleUser = Role::create(['name' => 'User']);
        $this->roleVerifier = Role::create(['name' => 'Verifier']);
        $this->roleAdmin = Role::create(['name' => 'Admin']);

        $this->admin = $this->account($this->roleAdmin);
    }

    private function account(Role $role, array $attributes = []): User
    {
        return User::factory()->create(['role_id' => $role->id] + $attributes);
    }

    public function test_admin_can_list_search_and_filter_accounts(): void
    {
        $this->account($this->roleVerifier, ['name' => 'Budi Verifier', 'email' => 'budi@example.com']);
        $this->account($this->roleUser, ['name' => 'Sari Pelapor', 'email' => 'sari@example.com']);

        $this->actingAs($this->admin)->get(route('admin.users.index'))
            ->assertOk()
            ->assertSee('Budi Verifier')
            ->assertSee('Sari Pelapor');

        $this->get(route('admin.users.index', ['search' => 'BUDI']))
            ->assertOk()
            ->assertSee('Budi Verifier')
            ->assertDontSee('Sari Pelapor');

        $this->get(route('admin.users.index', ['role' => $this->roleUser->id]))
            ->assertOk()
            ->assertSee('Sari Pelapor')
            ->assertDontSee('Budi Verifier');
    }

    public function test_admin_can_create_verifier_account_that_can_access_verifier_area(): void
    {
        $this->actingAs($this->admin)->get(route('admin.users.create'))
            ->assertOk()
            ->assertSee('Tambah Akun');

        $this->post(route('admin.users.store'), [
            'name' => 'Verifier Baru',
            'email' => 'verifier.baru@example.com',
            'role_id' => $this->roleVerifier->id,
            'password' => 'rahasia123',
            'password_confirmation' => 'rahasia123',
        ])->assertRedirect(route('admin.users.index'));

        $created = User::where('email', 'verifier.baru@example.com')->firstOrFail();

        $this->assertEquals($this->roleVerifier->id, $created->role_id);
        $this->assertTrue(Hash::check('rahasia123', $created->password));

        $this->actingAs($created)->get(route('verifier.index'))->assertOk();
    }

    public function test_new_accounts_can_only_be_verifier_or_admin(): void
    {
        $payload = [
            'name' => 'Akun Terlarang',
            'email' => 'terlarang@example.com',
            'password' => 'rahasia123',
            'password_confirmation' => 'rahasia123',
        ];

        $this->actingAs($this->admin)
            ->post(route('admin.users.store'), $payload + ['role_id' => $this->roleUser->id])
            ->assertSessionHasErrors('role_id');

        $this->post(route('admin.users.store'), $payload + ['role_id' => 999])
            ->assertSessionHasErrors('role_id');

        $this->assertDatabaseMissing('users', ['email' => 'terlarang@example.com']);
    }

    public function test_account_creation_validates_input(): void
    {
        $this->account($this->roleUser, ['email' => 'dipakai@example.com']);

        $this->actingAs($this->admin)->post(route('admin.users.store'), [
            'name' => '',
            'email' => 'dipakai@example.com',
            'role_id' => $this->roleVerifier->id,
            'password' => 'pendek',
            'password_confirmation' => 'beda',
        ])->assertSessionHasErrors(['name', 'email', 'password']);
    }

    public function test_admin_can_change_role_of_another_account(): void
    {
        $reporter = $this->account($this->roleUser);

        $this->actingAs($reporter)->get(route('verifier.index'))->assertForbidden();

        $this->actingAs($this->admin)->get(route('admin.users.edit', $reporter))
            ->assertOk()
            ->assertSee($reporter->email);

        $this->patch(route('admin.users.update', $reporter), [
            'name' => $reporter->name,
            'email' => $reporter->email,
            'role_id' => $this->roleVerifier->id,
        ])->assertRedirect(route('admin.users.index'));

        $this->assertEquals($this->roleVerifier->id, $reporter->fresh()->role_id);

        $this->actingAs($reporter->fresh())->get(route('verifier.index'))->assertOk();
    }

    public function test_admin_cannot_change_own_role_but_can_edit_own_profile(): void
    {
        $this->actingAs($this->admin)->patch(route('admin.users.update', $this->admin), [
            'name' => $this->admin->name,
            'email' => $this->admin->email,
            'role_id' => $this->roleUser->id,
        ])->assertSessionHasErrors('role_id');

        $this->assertEquals($this->roleAdmin->id, $this->admin->fresh()->role_id);

        $this->patch(route('admin.users.update', $this->admin), [
            'name' => 'Nama Admin Baru',
            'email' => $this->admin->email,
            'role_id' => $this->roleAdmin->id,
        ])->assertRedirect(route('admin.users.index'));

        $this->assertSame('Nama Admin Baru', $this->admin->fresh()->name);
        $this->get(route('admin.users.index'))->assertOk();
    }

    public function test_update_rejects_unknown_role_and_duplicate_email(): void
    {
        $first = $this->account($this->roleUser, ['email' => 'pertama@example.com']);
        $this->account($this->roleUser, ['email' => 'kedua@example.com']);

        $this->actingAs($this->admin)->patch(route('admin.users.update', $first), [
            'name' => $first->name,
            'email' => 'kedua@example.com',
            'role_id' => $this->roleUser->id,
        ])->assertSessionHasErrors('email');

        $this->patch(route('admin.users.update', $first), [
            'name' => $first->name,
            'email' => $first->email,
            'role_id' => 999,
        ])->assertSessionHasErrors('role_id');

        $this->assertEquals($this->roleUser->id, $first->fresh()->role_id);
    }

    public function test_password_is_only_changed_when_filled(): void
    {
        $target = $this->account($this->roleVerifier);
        $oldHash = $target->password;

        $base = [
            'name' => $target->name,
            'email' => $target->email,
            'role_id' => $this->roleVerifier->id,
        ];

        $this->actingAs($this->admin)->patch(route('admin.users.update', $target), $base + [
            'password' => '',
            'password_confirmation' => '',
        ])->assertRedirect(route('admin.users.index'));

        $this->assertSame($oldHash, $target->fresh()->password);

        $this->patch(route('admin.users.update', $target), $base + [
            'password' => 'passwordbaru1',
            'password_confirmation' => 'passwordbaru1',
        ])->assertRedirect(route('admin.users.index'));

        $this->assertTrue(Hash::check('passwordbaru1', $target->fresh()->password));
    }

    public function test_only_admin_can_manage_accounts(): void
    {
        $target = $this->account($this->roleUser);

        $this->get(route('admin.users.index'))->assertRedirect(route('login'));

        foreach ([$this->roleVerifier, $this->roleUser] as $role) {
            $this->actingAs($this->account($role));

            $this->get(route('admin.users.index'))->assertForbidden();
            $this->get(route('admin.users.create'))->assertForbidden();
            $this->get(route('admin.users.edit', $target))->assertForbidden();
            $this->post(route('admin.users.store'), [
                'name' => 'Penyusup',
                'email' => 'penyusup@example.com',
                'role_id' => $this->roleAdmin->id,
                'password' => 'rahasia123',
                'password_confirmation' => 'rahasia123',
            ])->assertForbidden();
            $this->patch(route('admin.users.update', $target), [
                'name' => $target->name,
                'email' => $target->email,
                'role_id' => $this->roleAdmin->id,
            ])->assertForbidden();
        }

        $this->assertEquals($this->roleUser->id, $target->fresh()->role_id);
        $this->assertDatabaseMissing('users', ['email' => 'penyusup@example.com']);
    }

    public function test_admin_dashboard_and_navbar_link_to_accounts_page(): void
    {
        $this->actingAs($this->admin)->get(route('dashboard'))
            ->assertOk()
            ->assertSee('Kelola Akun')
            ->assertSee('Kelola Kategori')
            ->assertSee(route('admin.users.index'));
    }
}