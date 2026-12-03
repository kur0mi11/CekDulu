<?php

namespace Tests\Feature;

use App\Models\Category;
use App\Models\Report;
use App\Models\Role;
use App\Models\User;
use App\Notifications\ReportReadyForModerationNotification;
use App\Notifications\ReportStatusChanged;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Notification;
use Tests\TestCase;

class VerifierWorkflowTest extends TestCase
{
    use RefreshDatabase;

    private User $reporter;
    private User $verifier;
    private User $otherVerifier;
    private User $admin;
    private Category $category;

    protected function setUp(): void
    {
        parent::setUp();

        $roleUser = Role::create(['name' => 'User']);
        $roleVerifier = Role::create(['name' => 'Verifier']);
        $roleAdmin = Role::create(['name' => 'Admin']);

        $this->reporter = User::factory()->create(['role_id' => $roleUser->id]);
        $this->verifier = User::factory()->create(['role_id' => $roleVerifier->id]);
        $this->otherVerifier = User::factory()->create(['role_id' => $roleVerifier->id]);
        $this->admin = User::factory()->create(['role_id' => $roleAdmin->id]);
        $this->category = Category::create(['name' => 'Penipuan Online']);
    }

    private function makeReport(string $status, string $number = '081234567890', ?int $verifierId = null): Report
    {
        return Report::create([
            'user_id' => $this->reporter->id,
            'category_id' => $this->category->id,
            'reported_type' => 'phone',
            'reported_value' => $number,
            'chronology' => 'Kronologi laporan penipuan.',
            'evidence_file' => 'evidences/bukti.jpg',
            'status' => $status,
            'verifier_id' => $verifierId,
        ]);
    }

    public function test_queue_lists_only_pending_reports(): void
    {
        $this->makeReport('pending', '081111111111');
        $this->makeReport('need_revision', '082222222222');
        $this->makeReport('pending_admin_review', '083333333333');

        $this->actingAs($this->verifier)->get(route('verifier.index'))
            ->assertOk()
            ->assertSee('081111111111')
            ->assertDontSee('082222222222')
            ->assertDontSee('083333333333');
    }

    public function test_verifier_can_request_revision_with_note(): void
    {
        Notification::fake();
        $report = $this->makeReport('pending');

        $this->actingAs($this->verifier)->patch(route('verifier.reports.update', $report->id), [
            'status' => 'need_revision',
            'revision_note' => 'Tambahkan tanggal kejadian dan nominal kerugian.',
        ])->assertRedirect(route('verifier.index'));

        $this->assertDatabaseHas('reports', [
            'id' => $report->id,
            'status' => 'need_revision',
            'verifier_id' => $this->verifier->id,
            'revision_note' => 'Tambahkan tanggal kejadian dan nominal kerugian.',
        ]);

        Notification::assertSentTo($this->reporter, ReportStatusChanged::class);
    }

    public function test_revision_requires_a_note(): void
    {
        $report = $this->makeReport('pending');

        $this->actingAs($this->verifier)->patch(route('verifier.reports.update', $report->id), [
            'status' => 'need_revision',
        ])->assertSessionHasErrors('revision_note');

        $this->assertDatabaseHas('reports', ['id' => $report->id, 'status' => 'pending']);
    }

    public function test_verifier_can_forward_report_to_admin(): void
    {
        Notification::fake();
        $report = $this->makeReport('pending');

        $this->actingAs($this->verifier)->patch(route('verifier.reports.update', $report->id), [
            'status' => 'pending_admin_review',
        ])->assertRedirect(route('verifier.index'));

        $this->assertDatabaseHas('reports', [
            'id' => $report->id,
            'status' => 'pending_admin_review',
            'verifier_id' => $this->verifier->id,
        ]);

        Notification::assertSentTo($this->admin, ReportReadyForModerationNotification::class);
    }

    public function test_verifier_cannot_reject_or_verify_reports(): void
    {
        $report = $this->makeReport('pending');

        foreach (['rejected', 'verified'] as $status) {
            $this->actingAs($this->verifier)->patch(route('verifier.reports.update', $report->id), [
                'status' => $status,
            ])->assertSessionHasErrors('status');
        }

        $this->assertDatabaseHas('reports', ['id' => $report->id, 'status' => 'pending']);
    }

    public function test_verifier_cannot_change_reports_that_are_not_pending(): void
    {
        foreach (['need_revision', 'pending_admin_review', 'verified', 'rejected'] as $status) {
            $report = $this->makeReport($status, '08' . random_int(100000000, 999999999));

            $this->actingAs($this->verifier)->patch(route('verifier.reports.update', $report->id), [
                'status' => 'pending_admin_review',
            ])->assertNotFound();

            $this->assertDatabaseHas('reports', ['id' => $report->id, 'status' => $status]);
        }
    }

    public function test_verifier_cannot_open_reports_handled_by_another_verifier(): void
    {
        $report = $this->makeReport('verified', '084444444444', $this->otherVerifier->id);

        $this->actingAs($this->verifier)->get(route('verifier.reports.show', $report->id))->assertForbidden();
        $this->actingAs($this->verifier)->get(route('verifier.reports.evidence', $report->id))->assertForbidden();
    }

    public function test_verifier_can_open_own_history(): void
    {
        $report = $this->makeReport('pending_admin_review', '085555555555', $this->verifier->id);

        $this->actingAs($this->verifier)->get(route('verifier.reports.show', $report->id))
            ->assertOk()
            ->assertSee('085555555555');

        $this->actingAs($this->verifier)->get(route('verifier.index'))
            ->assertOk()
            ->assertSee('085555555555');
    }

    public function test_user_cannot_access_verifier_routes(): void
    {
        $report = $this->makeReport('pending');

        $this->actingAs($this->reporter)->get(route('verifier.index'))->assertForbidden();
        $this->actingAs($this->reporter)->patch(route('verifier.reports.update', $report->id), [
            'status' => 'pending_admin_review',
        ])->assertForbidden();
    }
}