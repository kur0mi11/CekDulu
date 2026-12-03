<?php

namespace Tests\Feature;

use App\Models\Role;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

class ProfileTest extends TestCase
{
    use RefreshDatabase;

    #[DataProvider('profileRoles')]
    public function test_account_can_open_its_own_profile(string $roleName): void
    {
        $role = Role::create(['name' => $roleName]);
        $account = User::factory()->for($role)->create();
        $other = User::factory()->for($role)->create();

        $this->actingAs($account)->get(route('dashboard'))
            ->assertOk()->assertSee(route('profile.show'));

        $response = $this->get(route('profile.show', ['user' => $other->id]))
            ->assertOk()
            ->assertSee('Profil Saya')
            ->assertSeeInOrder(['Nama', $account->name, 'Email', $account->email, 'Terdaftar', $account->created_at->format('d M Y')])
            ->assertSee(route('profile.edit'))
            ->assertDontSee($other->email)
            ->assertDontSee($account->password);

        if ($roleName === 'User') {
            $response->assertDontSeeText('Role');
        } else {
            $response->assertSeeText('Role')->assertSeeText('Verifier');
        }
    }

    public static function profileRoles(): array
    {
        return [['User'], ['Verifier']];
    }

    public function test_profile_is_unavailable_to_guests_and_admins(): void
    {
        $profile = route('profile.show');
        $this->get($profile)->assertRedirect(route('login'));
        $this->get(route('profile.edit'))->assertRedirect(route('login'));
        $this->patch(route('profile.update'))->assertRedirect(route('login'));

        $admin = User::factory()->for(Role::create(['name' => 'Admin']))->create();

        $this->actingAs($admin)->get(route('dashboard'))
            ->assertOk()->assertDontSee($profile);
        $this->get($profile)->assertForbidden();
        $this->get(route('profile.edit'))->assertForbidden();
        $this->patch(route('profile.update'))->assertForbidden();
    }

    #[DataProvider('profileRoles')]
    public function test_account_can_edit_its_name_and_cannot_change_role(string $roleName): void
    {
        $role = Role::create(['name' => $roleName]);
        $adminRole = Role::create(['name' => 'Admin']);
        $account = User::factory()->for($role)->create();
        $other = User::factory()->for($role)->create();

        $response = $this->actingAs($account)->get(route('profile.edit'))
            ->assertOk()
            ->assertSee('Edit Profil')
            ->assertDontSee('name="role_id"', false);

        if ($roleName === 'User') {
            $response->assertDontSee('id="role_id"', false);
        } else {
            $response->assertSee('value="Verifier" readonly', false);
        }

        $this->patch(route('profile.update', ['user' => $other->id]), [
            'name' => 'Nama Baru',
            'email' => $account->email,
            'role_id' => $adminRole->id,
        ])->assertRedirect(route('profile.show'))->assertSessionHasNoErrors();

        $this->assertDatabaseHas('users', ['id' => $account->id, 'name' => 'Nama Baru', 'role_id' => $role->id]);
        $this->assertDatabaseHas('users', ['id' => $other->id, 'name' => $other->name, 'role_id' => $role->id]);
        $this->assertSame($account->password, $account->fresh()->password);
    }

    public function test_account_can_update_credentials_with_current_password(): void
    {
        $account = User::factory()->create();
        $payload = [
            'name' => 'Nama Baru',
            'email' => 'alamat.baru@example.com',
            'password' => 'password-baru-123',
            'password_confirmation' => 'password-baru-123',
        ];

        $this->actingAs($account)->from(route('profile.edit'))
            ->patch(route('profile.update'), $payload + ['current_password' => 'password-salah'])
            ->assertRedirect(route('profile.edit'))
            ->assertSessionHasErrors('current_password')
            ->assertSessionMissing('_old_input.current_password');

        $this->assertDatabaseHas('users', ['id' => $account->id, 'email' => $account->email]);

        $this->patch(route('profile.update'), $payload + ['current_password' => 'password'])
            ->assertRedirect(route('profile.show'));

        $this->assertAuthenticatedAs($account);
        $updated = $account->fresh();
        $this->assertSame($payload['email'], $updated->email);
        $this->assertTrue(Hash::check($payload['password'], $updated->password));
        $this->assertNull($updated->email_verified_at);
    }

    public function test_account_cannot_use_another_users_email(): void
    {
        $account = User::factory()->create();
        $other = User::factory()->create();

        $this->actingAs($account)->from(route('profile.edit'))
            ->patch(route('profile.update'), [
                'name' => $account->name,
                'email' => $other->email,
                'current_password' => 'password',
            ])
            ->assertRedirect(route('profile.edit'))
            ->assertSessionHasErrors('email');

        $this->assertDatabaseHas('users', ['id' => $account->id, 'email' => $account->email]);
    }
}
