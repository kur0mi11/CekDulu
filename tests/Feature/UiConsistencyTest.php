<?php

namespace Tests\Feature;

use App\Models\Category;
use App\Models\Report;
use App\Models\Role;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Route;
use Tests\TestCase;

class UiConsistencyTest extends TestCase
{
    use RefreshDatabase;

    public function test_custom_404_error_page_is_rendered(): void
    {
        $response = $this->get('/halaman-tidak-ada-cekdulu');

        $response->assertNotFound()
            ->assertSee('404')
            ->assertSee('Halaman Tidak Ditemukan')
            ->assertSee('Kembali ke Cek Nomor');
    }

    public function test_custom_403_error_page_is_rendered(): void
    {
        $roleUser = Role::firstOrCreate(['name' => 'User']);
        $user = User::factory()->create(['role_id' => $roleUser->id]);

        $response = $this->actingAs($user)->get(route('admin.index'));

        $response->assertForbidden()
            ->assertSee('403')
            ->assertSee('Akses Ditolak')
            ->assertSee('Kembali ke Cek Nomor');
    }

    public function test_custom_500_error_page_is_rendered_when_debug_is_disabled(): void
    {
        config(['app.debug' => false]);

        Route::get('/_test-server-error', function () {
            abort(500);
        });

        $response = $this->get('/_test-server-error');

        $response->assertStatus(500)
            ->assertSee('500')
            ->assertSee('Terjadi Kesalahan pada Server')
            ->assertSee('Kembali ke Cek Nomor');
    }

    public function test_views_have_consistent_icons_and_no_stray_placeholders(): void
    {
        $roleUser = Role::firstOrCreate(['name' => 'User']);
        $roleVerifier = Role::firstOrCreate(['name' => 'Verifier']);
        $roleAdmin = Role::firstOrCreate(['name' => 'Admin']);

        $user = User::factory()->create(['role_id' => $roleUser->id]);
        $verifier = User::factory()->create(['role_id' => $roleVerifier->id]);
        $admin = User::factory()->create(['role_id' => $roleAdmin->id]);
        $category = Category::firstOrCreate(['name' => 'Penipuan Online']);

        $report = Report::create([
            'user_id' => $user->id,
            'category_id' => $category->id,
            'reported_type' => 'phone',
            'reported_value' => '081234567890',
            'chronology' => 'Kronologi penipuan untuk uji tampilan halaman detail.',
            'evidence_file' => 'evidences/bukti.jpg',
            'status' => 'pending',
        ]);

        $this->actingAs($admin)->get(route('dashboard'))
            ->assertOk()
            ->assertSee('bi-inbox')
            ->assertSee('bi-file-earmark-text')
            ->assertDontSee('tidak diubah');

        $this->actingAs($verifier)->get(route('dashboard'))
            ->assertOk()
            ->assertSee('bi-inbox')
            ->assertSee('bi-clock')
            ->assertSee('bi-check-circle');

        $this->get(route('verifier.index'))
            ->assertOk()
            ->assertSee('Pemeriksaan Laporan - CekDulu')
            ->assertDontSee('tidak diubah');

        $this->actingAs($verifier)->get(route('verifier.reports.show', $report->id))
            ->assertOk()
            ->assertSee('Detail Pemeriksaan - CekDulu')
            ->assertSee('bi-lock');

        $this->actingAs($user)->get(route('dashboard'))
            ->assertOk()
            ->assertSee('bi-file-earmark-text')
            ->assertSee('bi-clock')
            ->assertSee('bi-pencil-square')
            ->assertSee('bi-check-circle');

        $this->get(route('notifications.index'))
            ->assertOk()
            ->assertSee('Notifikasi - CekDulu')
            ->assertSee('Kembali ke Dashboard');

        $this->assertFileDoesNotExist(resource_path('views/partials/icon.blade.php'));
    }
}
