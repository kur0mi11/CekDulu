<?php

namespace Tests\Feature;

use App\Models\Category;
use App\Models\NumberDispute;
use App\Models\Report;
use App\Models\Role;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class DisputeWorkflowTest extends TestCase
{
    use RefreshDatabase;

    public function test_full_dispute_flow_and_auto_override(): void
    {
        Storage::fake('local');

        $userRole     = Role::create(['name' => 'User']);
        $verifierRole = Role::create(['name' => 'Verifier']);
        $adminRole    = Role::create(['name' => 'Admin']);

        $user     = User::factory()->create(['role_id' => $userRole->id]);
        $verifier = User::factory()->create(['role_id' => $verifierRole->id]);
        $admin    = User::factory()->create(['role_id' => $adminRole->id]);
        $category = Category::create(['name' => 'Penipuan', 'is_active' => true]);

        // 1. Ada laporan verified untuk 081234567890
        Report::create([
            'user_id'        => $user->id,
            'category_id'    => $category->id,
            'reported_type'  => 'phone',
            'reported_value' => '081234567890',
            'chronology'     => 'Kronologi penipuan awal.',
            'evidence_file'  => 'evidences/dummy.jpg',
            'status'         => 'verified',
            'public_summary' => 'Modus pinjam uang via WhatsApp.',
        ]);

        // 2. User mengajukan sanggahan
        $this->actingAs($user)->post(route('disputes.store'), [
            'reported_value'      => '+6281234567890',
            'incident_start_date' => now()->subDays(5)->toDateString(),
            'incident_end_date'   => now()->subDays(3)->toDateString(),
            'chronology'          => 'Akun WhatsApp saya diretas pada tanggal tersebut dan sudah dipulihkan.',
            'evidence_file'       => UploadedFile::fake()->image('bukti.jpg'),
        ])->assertRedirect();

        $dispute = NumberDispute::firstOrFail();
        $this->assertEquals('waiting_ownership', $dispute->status);

        // 3. Verifier konfirmasi kode kepemilikan & teruskan ke Admin
        $this->withHeader('X-Webhook-Secret', config('services.whatsapp.webhook_secret'))
            ->postJson(route('webhooks.whatsapp'), [
                'sender'  => '6281234567890',
                'message' => "Halo CekDulu, saya pemilik sah nomor 081234567890 ingin mengonfirmasi pengajuan klarifikasi dengan kode verifikasi: {$dispute->verification_code}",
        ])
        ->assertOk()
        ->assertJson(['status' => 'verified']);

        $this->assertEquals('pending', $dispute->fresh()->status);

        $this->actingAs($verifier)
            ->patch(route('verifier.disputes.updateStatus', $dispute->id), [
                'status' => 'pending_admin_review',
            ])->assertRedirect();

        // 4. Admin menyetujui dengan klarifikasi publik
        $this->actingAs($admin)
            ->patch(route('admin.disputes.approve', $dispute->id), [
                'public_clarification' => 'Pemilik sah telah membuktikan peretasan dan nomor telah dipulihkan.',
            ])->assertRedirect();

        // 5. Cek halaman publik: klarifikasi tampil
        $this->get('/?nomor=081234567890')
            ->assertOk()
            ->assertSee('Pemilik sah telah membuktikan peretasan');
    }
}