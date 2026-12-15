<?php

namespace Tests\Feature;

use App\Models\NumberDispute;
use App\Models\Role;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class DisputeHistoryTest extends TestCase
{
    use RefreshDatabase;

    private User $user;
    private User $otherUser;
    private User $verifier;
    private User $otherVerifier;
    private User $admin;

    protected function setUp(): void
    {
        parent::setUp();

        $roleUser = Role::firstOrCreate(['name' => 'User']);
        $roleVerifier = Role::firstOrCreate(['name' => 'Verifier']);
        $roleAdmin = Role::firstOrCreate(['name' => 'Admin']);

        $this->user = User::factory()->create(['role_id' => $roleUser->id, 'name' => 'Budi Pengaju']);
        $this->otherUser = User::factory()->create(['role_id' => $roleUser->id, 'name' => 'Siti Lainnya']);
        $this->verifier = User::factory()->create(['role_id' => $roleVerifier->id, 'name' => 'Verifier Satu']);
        $this->otherVerifier = User::factory()->create(['role_id' => $roleVerifier->id, 'name' => 'Verifier Dua']);
        $this->admin = User::factory()->create(['role_id' => $roleAdmin->id, 'name' => 'Admin Utama']);
    }

    private function makeDispute(array $overrides = []): NumberDispute
    {
        return NumberDispute::create(array_merge([
            'user_id'             => $this->user->id,
            'reported_value'      => '081234567890',
            'incident_start_date' => now()->subDays(5)->toDateString(),
            'incident_end_date'   => now()->subDays(2)->toDateString(),
            'chronology'          => 'Nomor sempat diretas lalu dipulihkan kembali oleh pemilik.',
            'evidence_file'       => 'disputes/bukti.jpg',
            'verification_code'   => 'CEK-1234',
            'code_expires_at'     => now()->addMinutes(30),
            'status'              => 'pending',
        ], $overrides));
    }

    public function test_user_sees_only_own_disputes_in_history_with_status_filter_and_pagination(): void
    {
        $this->makeDispute([
            'user_id'        => $this->otherUser->id,
            'reported_value' => '089999999999',
            'status'         => 'approved',
        ]);

        foreach (range(1, 12) as $i) {
            $this->makeDispute([
                'reported_value'       => sprintf('0812100%04d', $i),
                'status'               => $i === 1 ? 'approved' : 'pending',
                'public_clarification' => $i === 1 ? 'Pemilik sah telah memulihkan nomor.' : null,
            ]);
        }

        $this->actingAs($this->user)->get(route('reports.history'))
            ->assertOk()
            ->assertSee('Riwayat Sanggahan')
            ->assertSee('08121000012')
            ->assertDontSee('08121000001')
            ->assertDontSee('089999999999');

        $this->actingAs($this->user)->get(route('reports.history', ['dispute_page' => 2]))
            ->assertOk()
            ->assertSee('08121000001')
            ->assertDontSee('08121000012');

        $this->actingAs($this->user)->get(route('reports.history', ['dispute_status' => 'approved']))
            ->assertOk()
            ->assertSee('08121000001')
            ->assertSee('Pemilik sah telah memulihkan nomor.')
            ->assertDontSee('08121000012');
    }

    public function test_user_dashboard_shows_recent_disputes_when_present(): void
    {
        $dispute = $this->makeDispute([
            'reported_value' => '081277778888',
            'status'         => 'pending_admin_review',
        ]);

        $this->actingAs($this->user)->get(route('dashboard'))
            ->assertOk()
            ->assertSee('Sanggahan Terbaru')
            ->assertSee('Lihat Semua Sanggahan')
            ->assertSee('081277778888')
            ->assertSee(route('disputes.show', $dispute->id));
    }

    public function test_verifier_sees_active_disputes_in_queue_and_own_processed_disputes_in_history(): void
    {
        $this->makeDispute(['reported_value' => '081300000001', 'status' => 'waiting_ownership']);
        $this->makeDispute(['reported_value' => '081300000002', 'status' => 'pending']);

        $ownHistory = $this->makeDispute([
            'reported_value' => '081300000003',
            'status'         => 'pending_admin_review',
            'verifier_id'    => $this->verifier->id,
        ]);

        $otherHistory = $this->makeDispute([
            'reported_value' => '081300000004',
            'status'         => 'approved',
            'verifier_id'    => $this->otherVerifier->id,
        ]);

        $this->actingAs($this->verifier)->get(route('verifier.index'))
            ->assertOk()
            ->assertSee('Pemeriksaan Sanggahan')
            ->assertSee('Antrean Sanggahan')
            ->assertSee('Riwayat Sanggahan')
            ->assertSee('081300000001')
            ->assertSee('081300000002')
            ->assertSee('081300000003')
            ->assertDontSee('081300000004');

        $this->actingAs($this->verifier)->get(route('verifier.disputes.show', $ownHistory->id))
            ->assertOk()
            ->assertSee('081300000003')
            ->assertSee('Sanggahan sudah diteruskan ke Admin');

        $this->actingAs($this->verifier)->get(route('verifier.disputes.show', $otherHistory->id))
            ->assertForbidden();
    }

    public function test_verifier_dispute_queue_and_history_support_search_and_pagination(): void
    {
        foreach (range(1, 12) as $i) {
            $this->makeDispute([
                'reported_value' => sprintf('0814100%04d', $i),
                'status'         => 'pending',
            ]);

            $this->makeDispute([
                'reported_value' => sprintf('0814200%04d', $i),
                'status'         => 'need_revision',
                'verifier_id'    => $this->verifier->id,
                'revision_note'  => 'Bukti kurang jelas, mohon unggah ulang.',
            ]);
        }

        $this->actingAs($this->verifier)->get(route('verifier.index'))
            ->assertOk()
            ->assertSee('08141000001')
            ->assertDontSee('08141000012')
            ->assertSee('dispute_antrean_page=2')
            ->assertSee('dispute_riwayat_page=2');

        $this->actingAs($this->verifier)->get(route('verifier.index', ['dispute_antrean_page' => 2]))
            ->assertOk()
            ->assertSee('08141000012')
            ->assertDontSee('08141000001');

        $this->actingAs($this->verifier)->get(route('verifier.index', ['search' => '08142000005']))
            ->assertOk()
            ->assertSee('08142000005')
            ->assertDontSee('08142000001');
    }

    public function test_admin_sees_pending_disputes_in_queue_and_decided_disputes_in_history_with_pagination(): void
    {
        foreach (range(1, 12) as $i) {
            $this->makeDispute([
                'reported_value' => sprintf('0815100%04d', $i),
                'status'         => 'pending_admin_review',
                'verifier_id'    => $this->verifier->id,
            ]);

            $this->makeDispute([
                'reported_value'       => sprintf('0815200%04d', $i),
                'status'               => $i % 2 === 0 ? 'approved' : 'rejected',
                'verifier_id'          => $this->verifier->id,
                'admin_id'             => $this->admin->id,
                'public_clarification' => $i % 2 === 0 ? 'Klarifikasi disetujui admin.' : null,
                'revision_note'        => $i % 2 !== 0 ? 'Bukti tidak mencukupi untuk disetujui.' : null,
                'approved_at'          => $i % 2 === 0 ? now() : null,
            ]);
        }

        $this->actingAs($this->admin)->get(route('admin.index'))
            ->assertOk()
            ->assertSee('Moderasi Sanggahan')
            ->assertSee('08151000001')
            ->assertDontSee('08151000012')
            ->assertSee('dispute_queue_page=2')
            ->assertSee('dispute_history_page=2');

        $this->actingAs($this->admin)->get(route('admin.index', ['dispute_queue_page' => 2]))
            ->assertOk()
            ->assertSee('08151000012')
            ->assertDontSee('08151000001');

        $this->actingAs($this->admin)->get(route('admin.index', ['dispute_history_page' => 2]))
            ->assertOk()
            ->assertSee('08152000001');
    }

    public function test_admin_dispute_show_displays_final_decision_for_approved_and_rejected_disputes(): void
    {
        $approved = $this->makeDispute([
            'reported_value'       => '081611112222',
            'status'               => 'approved',
            'verifier_id'          => $this->verifier->id,
            'admin_id'             => $this->admin->id,
            'public_clarification' => 'Pemilik sah telah membuktikan peretasan dan nomor sudah aman.',
            'approved_at'          => now(),
        ]);

        $rejected = $this->makeDispute([
            'reported_value' => '081633334444',
            'status'         => 'rejected',
            'verifier_id'    => $this->verifier->id,
            'admin_id'       => $this->admin->id,
            'revision_note'  => 'Bukti kepemilikan tidak sesuai dengan kronologi.',
        ]);

        $this->actingAs($this->admin)->get(route('admin.disputes.show', $approved->id))
            ->assertOk()
            ->assertSee('Keputusan Akhir')
            ->assertSee('Admin Utama')
            ->assertSee('Pemilik sah telah membuktikan peretasan');

        $this->actingAs($this->admin)->get(route('admin.disputes.show', $rejected->id))
            ->assertOk()
            ->assertSee('Keputusan Akhir')
            ->assertSee('Bukti kepemilikan tidak sesuai dengan kronologi.');
    }

    public function test_dashboards_link_to_dispute_sections_without_extra_navbar_tabs(): void
    {
        $this->actingAs($this->verifier)->get(route('dashboard'))
            ->assertOk()
            ->assertSee(route('verifier.index') . '#sanggahan-antrean-pane')
            ->assertSee(route('verifier.index') . '#sanggahan-riwayat-pane');

        $this->actingAs($this->admin)->get(route('dashboard'))
            ->assertOk()
            ->assertSee(route('admin.index') . '#sanggahan-antrean-pane')
            ->assertSee(route('admin.index') . '#sanggahan-riwayat-pane');
    }
}
