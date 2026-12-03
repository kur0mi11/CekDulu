<?php

namespace Tests\Feature;

use App\Models\Category;
use App\Models\Report;
use App\Models\Role;
use App\Models\User;
use App\Support\Phone;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Database\QueryException;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class DataAndSecurityTest extends TestCase
{
    use RefreshDatabase;

    public function test_public_search_never_leaks_raw_chronology_when_public_summary_is_empty(): void
    {
        $roleUser = Role::firstOrCreate(['name' => 'User']);
        $reporter = User::factory()->create(['role_id' => $roleUser->id]);
        $category = Category::firstOrCreate(['name' => 'Penipuan Online']);

        $sensitiveChronology = 'Nama korban Budi Santoso alamat Jl. Merdeka No. 99 transfer ke BCA 1234567890.';

        Report::create([
            'user_id' => $reporter->id,
            'category_id' => $category->id,
            'reported_type' => 'phone',
            'reported_value' => Phone::normalize('081234567890'),
            'chronology' => $sensitiveChronology,
            'evidence_file' => 'evidences/bukti.jpg',
            'status' => 'verified',
            'public_summary' => null,
        ]);

        $response = $this->get('/?nomor=081234567890');

        $response->assertOk()
            ->assertSee('Ringkasan belum tersedia.')
            ->assertDontSee('Budi Santoso')
            ->assertDontSee('Jl. Merdeka');
    }

    public function test_seeders_are_idempotent_and_safe_to_run_twice(): void
    {
        $this->seed(DatabaseSeeder::class);

        $roleCount = Role::count();
        $categoryCount = Category::count();
        $userCount = User::count();

        $this->seed(DatabaseSeeder::class);

        $this->assertSame($roleCount, Role::count());
        $this->assertSame($categoryCount, Category::count());
        $this->assertSame($userCount, User::count());

        $admin = User::where('email', 'admin@cekdulu.com')->first();
        $verifier = User::where('email', 'verifier@cekdulu.com')->first();
        $user = User::where('email', 'user@cekdulu.com')->first();

        $this->assertSame('Admin', $admin?->role?->name);
        $this->assertSame('Verifier', $verifier?->role?->name);
        $this->assertSame('User', $user?->role?->name);
    }

    public function test_users_role_id_cannot_be_null(): void
    {
        $this->expectException(QueryException::class);

        DB::table('users')->insert([
            'name' => 'Tanpa Role',
            'email' => 'tanparole@cekdulu.com',
            'password' => Hash::make('password'),
            'role_id' => null,
            'created_at' => now(),
            'updated_at' => now(),
        ]);
    }

    public function test_validation_messages_are_in_indonesian(): void
    {
        $response = $this->from(route('register'))->post(route('register'), [
            'name' => '',
            'email' => 'bukan-email',
            'password' => '123',
            'password_confirmation' => '456',
        ]);

        $response->assertRedirect(route('register'));
        $response->assertSessionHasErrors(['name', 'email', 'password']);

        $errors = session('errors');
        $this->assertStringContainsString('wajib diisi', $errors->first('name'));
        $this->assertStringContainsString('alamat email yang valid', $errors->first('email'));
        $this->assertStringContainsString('minimal 8 karakter', $errors->first('password'));
    }

    public function test_report_submission_is_rate_limited(): void
    {
        Storage::fake('local');
        Notification::fake();

        $roleUser = Role::firstOrCreate(['name' => 'User']);
        $reporter = User::factory()->create(['role_id' => $roleUser->id]);
        $category = Category::firstOrCreate(['name' => 'Penipuan Online']);

        for ($i = 1; $i <= 10; $i++) {
            $response = $this->actingAs($reporter)->post(route('reports.store'), [
                'category_id' => $category->id,
                'reported_value' => sprintf('08123456%04d', $i),
                'chronology' => 'Kronologi penipuan yang cukup panjang untuk memenuhi validasi minimal.',
                'evidence_file' => UploadedFile::fake()->image("bukti-{$i}.jpg"),
            ]);

            $response->assertRedirect(route('dashboard'));
        }

        $throttled = $this->actingAs($reporter)->post(route('reports.store'), [
            'category_id' => $category->id,
            'reported_value' => '081234569999',
            'chronology' => 'Kronologi penipuan yang cukup panjang untuk memenuhi validasi minimal.',
            'evidence_file' => UploadedFile::fake()->image('bukti-11.jpg'),
        ]);

        $throttled->assertStatus(429);
    }

    public function test_admin_queue_and_history_are_paginated(): void
    {
        $roleUser = Role::firstOrCreate(['name' => 'User']);
        $roleAdmin = Role::firstOrCreate(['name' => 'Admin']);

        $reporter = User::factory()->create(['role_id' => $roleUser->id]);
        $admin = User::factory()->create(['role_id' => $roleAdmin->id]);
        $category = Category::firstOrCreate(['name' => 'Penipuan Online']);

        for ($i = 1; $i <= 12; $i++) {
            Report::create([
                'user_id' => $reporter->id,
                'category_id' => $category->id,
                'reported_type' => 'phone',
                'reported_value' => sprintf('+628110000%04d', $i),
                'chronology' => "Kronologi antrean admin ke-{$i}.",
                'evidence_file' => 'evidences/bukti.jpg',
                'status' => 'pending_admin_review',
            ]);

            Report::create([
                'user_id' => $reporter->id,
                'admin_id' => $admin->id,
                'category_id' => $category->id,
                'reported_type' => 'phone',
                'reported_value' => sprintf('+628220000%04d', $i),
                'chronology' => "Kronologi riwayat admin ke-{$i}.",
                'evidence_file' => 'evidences/bukti.jpg',
                'status' => 'verified',
                'public_summary' => "Ringkasan publik laporan ke-{$i}.",
            ]);
        }

        $this->actingAs($admin)->get(route('admin.index'))
            ->assertOk()
            ->assertSee('+6281100000001')
            ->assertDontSee('+6281100000012')
            ->assertSee('queue_page=2')
            ->assertSee('history_page=2');

        $this->actingAs($admin)->get(route('admin.index', ['queue_page' => 2]))
            ->assertOk()
            ->assertSee('+6281100000012')
            ->assertDontSee('+6281100000001');

        $this->actingAs($admin)->get(route('admin.index', ['history_page' => 2]))
            ->assertOk()
            ->assertSee('+6282200000001');
    }

    public function test_verifier_queue_and_history_are_paginated(): void
    {
        $roleUser = Role::firstOrCreate(['name' => 'User']);
        $roleVerifier = Role::firstOrCreate(['name' => 'Verifier']);

        $reporter = User::factory()->create(['role_id' => $roleUser->id]);
        $verifier = User::factory()->create(['role_id' => $roleVerifier->id]);
        $category = Category::firstOrCreate(['name' => 'Penipuan Online']);

        for ($i = 1; $i <= 12; $i++) {
            Report::create([
                'user_id' => $reporter->id,
                'category_id' => $category->id,
                'reported_type' => 'phone',
                'reported_value' => sprintf('+628330000%04d', $i),
                'chronology' => "Kronologi antrean verifier ke-{$i}.",
                'evidence_file' => 'evidences/bukti.jpg',
                'status' => 'pending',
            ]);

            Report::create([
                'user_id' => $reporter->id,
                'verifier_id' => $verifier->id,
                'category_id' => $category->id,
                'reported_type' => 'phone',
                'reported_value' => sprintf('+628440000%04d', $i),
                'chronology' => "Kronologi riwayat verifier ke-{$i}.",
                'evidence_file' => 'evidences/bukti.jpg',
                'status' => 'pending_admin_review',
            ]);
        }

        $this->actingAs($verifier)->get(route('verifier.index'))
            ->assertOk()
            ->assertSee('+6283300000001')
            ->assertDontSee('+6283300000012')
            ->assertSee('antrean_page=2')
            ->assertSee('riwayat_page=2');

        $this->actingAs($verifier)->get(route('verifier.index', ['antrean_page' => 2]))
            ->assertOk()
            ->assertSee('+6283300000012')
            ->assertDontSee('+6283300000001');

        $this->actingAs($verifier)->get(route('verifier.index', ['riwayat_page' => 2]))
            ->assertOk()
            ->assertSee('+6284400000001');
    }
}
