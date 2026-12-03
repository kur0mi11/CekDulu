<?php

namespace Tests\Feature;

use App\Models\Category;
use App\Models\Report;
use App\Models\Role;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ReportHistoryTest extends TestCase
{
    use RefreshDatabase;

    private User $reporter;
    private Category $category;

    protected function setUp(): void
    {
        parent::setUp();

        $roleUser = Role::create(['name' => 'User']);
        Role::create(['name' => 'Verifier']);
        Role::create(['name' => 'Admin']);

        $this->reporter = User::factory()->create(['role_id' => $roleUser->id]);
        $this->category = Category::create(['name' => 'Penipuan Online']);
    }

    private function makeReport(string $number, string $status = 'pending', ?User $owner = null, ?string $note = null): Report
    {
        return Report::create([
            'user_id' => ($owner ?? $this->reporter)->id,
            'category_id' => $this->category->id,
            'reported_type' => 'phone',
            'reported_value' => $number,
            'chronology' => 'Kronologi laporan penipuan.',
            'evidence_file' => 'evidences/bukti.jpg',
            'status' => $status,
            'revision_note' => $note,
        ]);
    }

    public function test_history_lists_only_own_reports(): void
    {
        $other = User::factory()->create(['role_id' => $this->reporter->role_id]);

        $this->makeReport('081111111111');
        $this->makeReport('082222222222', 'pending', $other);

        $this->actingAs($this->reporter)->get(route('reports.history'))
            ->assertOk()
            ->assertSee('081111111111')
            ->assertDontSee('082222222222');
    }

    public function test_history_is_paginated_by_ten_newest_first(): void
    {
        foreach (range(1, 12) as $i) {
            $this->makeReport(sprintf('0812000%04d', $i));
        }

        $this->actingAs($this->reporter)->get(route('reports.history'))
            ->assertOk()
            ->assertSee('08120000012')
            ->assertSee('08120000003')
            ->assertDontSee('08120000002')
            ->assertDontSee('08120000001');

        $this->get(route('reports.history', ['page' => 2]))
            ->assertOk()
            ->assertSee('08120000002')
            ->assertSee('08120000001')
            ->assertDontSee('08120000012');
    }

    public function test_history_can_be_filtered_by_status(): void
    {
        $this->makeReport('083333333333', 'need_revision', null, 'Tambahkan bukti transfer.');
        $this->makeReport('084444444444', 'verified');

        $this->actingAs($this->reporter)->get(route('reports.history', ['status' => 'need_revision']))
            ->assertOk()
            ->assertSee('083333333333')
            ->assertSee('Tambahkan bukti transfer.')
            ->assertDontSee('084444444444');

        // Status yang tidak dikenal diabaikan, semua laporan tampil.
        $this->get(route('reports.history', ['status' => 'ngawur']))
            ->assertOk()
            ->assertSee('083333333333')
            ->assertSee('084444444444');
    }

    public function test_revision_button_only_appears_for_reports_needing_revision(): void
    {
        $revisi = $this->makeReport('085555555555', 'need_revision', null, 'Perbaiki kronologi.');
        $pending = $this->makeReport('086666666666', 'pending');

        $this->actingAs($this->reporter)->get(route('reports.history'))
            ->assertOk()
            ->assertSee(route('reports.edit', $revisi->id))
            ->assertDontSee(route('reports.edit', $pending->id));
    }

    public function test_dashboard_shows_five_latest_reports_but_counts_all(): void
    {
        // Laporan paling lama berstatus need_revision dan jatuh di luar 5 terbaru.
        $this->makeReport(sprintf('08700000%04d', 1), 'need_revision', null, 'Lengkapi bukti.');
        foreach (range(2, 7) as $i) {
            $this->makeReport(sprintf('08700000%04d', $i));
        }

        $response = $this->actingAs($this->reporter)->get(route('dashboard'))
            ->assertOk()
            ->assertSee('Lihat Semua Riwayat')
            ->assertSee('Ada 1 laporan yang perlu Anda perbaiki.')
            ->assertSee('087000000007')
            ->assertDontSee('087000000001')
            ->assertDontSee('087000000002');

        $this->assertCount(5, $response->viewData('reports'));
        $this->assertSame(7, array_sum($response->viewData('stats')));
    }

    public function test_dashboard_shows_empty_state_without_reports(): void
    {
        $this->actingAs($this->reporter)->get(route('dashboard'))
            ->assertOk()
            ->assertSee('Belum ada laporan')
            ->assertDontSee('Lihat Semua Riwayat');
    }

    public function test_history_is_only_for_users(): void
    {
        $this->get(route('reports.history'))->assertRedirect(route('login'));

        foreach (['Verifier', 'Admin'] as $name) {
            $account = User::factory()->create(['role_id' => Role::where('name', $name)->value('id')]);

            $this->actingAs($account)->get(route('reports.history'))->assertForbidden();
        }
    }
}