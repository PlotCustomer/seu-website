<?php

namespace Tests\Feature;

use App\Models\Content;
use App\Models\User;
use App\Services\ContentManagementService;
use App\Support\ContentStatuses;
use App\Support\ContentTypes;
use App\Support\Roles;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class MultiLevelApprovalTest extends TestCase
{
    use RefreshDatabase;

    private function makeDraft(User $author): Content
    {
        return app(ContentManagementService::class)->create($author, [
            'title' => 'Approval Test Release',
            'type' => ContentTypes::PRESS_RELEASE,
            'summary' => 'Testing multi-level approval',
            'headline' => 'Approval Test Headline',
            'body' => 'This release must pass through two approval levels.',
            'release_date' => '2026-10-01',
            'location' => 'SEU',
            'contact_name' => 'Registrar',
            'contact_email' => 'registrar@seu.edu',
        ]);
    }

    public function test_submission_creates_two_level_approval_chain(): void
    {
        $lecturer = User::factory()->role(Roles::LECTURER)->create();
        $content = $this->makeDraft($lecturer);

        $this->actingAs($lecturer)->post("/content/{$content->id}/submit")
            ->assertRedirect("/content/{$content->id}");

        $content->refresh();
        $this->assertSame(ContentStatuses::SUBMITTED, $content->status);
        $this->assertSame(1, $content->approval_cycle);
        $this->assertSame(1, $content->current_approval_sequence);

        $steps = $content->approvalSteps()->get();
        $this->assertCount(2, $steps);
        $this->assertSame(Roles::DEPARTMENT_HEAD, $steps[0]->role_required);
        $this->assertSame('pending', $steps[0]->status);
        $this->assertSame(Roles::DEAN, $steps[1]->role_required);
        $this->assertSame('pending', $steps[1]->status);

        $this->assertDatabaseHas('audit_logs', [
            'content_id' => $content->id,
            'action' => 'content.submitted',
        ]);
    }

    public function test_wrong_role_cannot_approve_and_content_remains_pending(): void
    {
        $lecturer = User::factory()->role(Roles::LECTURER)->create();
        $dean = User::factory()->role(Roles::DEAN)->create();
        $content = $this->makeDraft($lecturer);
        app(ContentManagementService::class)->submit($content, $lecturer);

        $this->actingAs($lecturer)->post("/approvals/{$content->id}/approve")
            ->assertForbidden();

        $this->actingAs($dean)->post("/approvals/{$content->id}/approve")
            ->assertForbidden();

        $content->refresh();
        $this->assertSame(ContentStatuses::SUBMITTED, $content->status);
        $this->assertSame(1, $content->current_approval_sequence);
        $this->assertSame(0, $content->approvalSteps()->where('status', 'approved')->count());
    }

    public function test_department_head_then_dean_approval_completes_content(): void
    {
        $lecturer = User::factory()->role(Roles::LECTURER)->create();
        $departmentHead = User::factory()->role(Roles::DEPARTMENT_HEAD)->create();
        $dean = User::factory()->role(Roles::DEAN)->create();
        $content = $this->makeDraft($lecturer);
        app(ContentManagementService::class)->submit($content, $lecturer);

        $this->actingAs($departmentHead)
            ->post("/approvals/{$content->id}/approve", ['comments' => 'Level 1 looks good'])
            ->assertRedirect('/approvals');

        $content->refresh();
        $this->assertSame(ContentStatuses::SUBMITTED, $content->status);
        $this->assertSame(2, $content->current_approval_sequence);
        $this->assertDatabaseHas('content_approval_steps', [
            'content_id' => $content->id,
            'sequence' => 1,
            'status' => 'approved',
            'acted_by' => $departmentHead->id,
        ]);

        // The Department Head cannot approve the Dean's level.
        $this->actingAs($departmentHead)
            ->post("/approvals/{$content->id}/approve")
            ->assertForbidden();

        $this->actingAs($dean)
            ->post("/approvals/{$content->id}/approve", ['comments' => 'Final approval'])
            ->assertRedirect('/approvals');

        $content->refresh();
        $this->assertSame(ContentStatuses::APPROVED, $content->status);
        $this->assertNotNull($content->approved_at);
        $this->assertNull($content->current_approval_sequence);
        $this->assertDatabaseHas('content_approval_steps', [
            'content_id' => $content->id,
            'sequence' => 2,
            'status' => 'approved',
            'acted_by' => $dean->id,
        ]);
        $this->assertDatabaseHas('audit_logs', [
            'content_id' => $content->id,
            'action' => 'content.approved',
        ]);

        $this->get("/website/{$content->id}")->assertOk()->assertSee('Approval Test Headline');
    }

    public function test_rejection_requires_reason_and_can_be_resubmitted_as_new_cycle(): void
    {
        $lecturer = User::factory()->role(Roles::LECTURER)->create();
        $departmentHead = User::factory()->role(Roles::DEPARTMENT_HEAD)->create();
        $dean = User::factory()->role(Roles::DEAN)->create();
        $content = $this->makeDraft($lecturer);
        app(ContentManagementService::class)->submit($content, $lecturer);

        $this->actingAs($departmentHead)
            ->post("/approvals/{$content->id}/reject", ['comments' => ''])
            ->assertSessionHasErrors('comments');

        $this->actingAs($departmentHead)
            ->post("/approvals/{$content->id}/reject", ['comments' => 'Please add a quote from the VC.'])
            ->assertRedirect('/approvals');

        $content->refresh();
        $this->assertSame(ContentStatuses::REJECTED, $content->status);
        $this->assertSame('Please add a quote from the VC.', $content->rejection_reason);
        $this->assertDatabaseHas('audit_logs', [
            'content_id' => $content->id,
            'action' => 'content.rejected',
        ]);

        // The author can edit the rejected content.
        $this->actingAs($lecturer)->put("/content/{$content->id}", [
            'title' => 'Approval Test Release Revised',
            'type' => ContentTypes::PRESS_RELEASE,
            'summary' => 'Revised',
            'headline' => 'Approval Test Headline Revised',
            'body' => 'Revised body with a quote from the Vice Chancellor.',
            'release_date' => '2026-10-01',
            'location' => 'SEU',
            'contact_name' => 'Registrar',
            'contact_email' => 'registrar@seu.edu',
        ])->assertRedirect("/content/{$content->id}");

        $this->actingAs($lecturer)->post("/content/{$content->id}/submit")
            ->assertRedirect("/content/{$content->id}");

        $content->refresh();
        $this->assertSame(2, $content->approval_cycle);
        $this->assertSame(ContentStatuses::SUBMITTED, $content->status);
        $this->assertNull($content->rejection_reason);
        $this->assertSame(4, $content->approvalSteps()->count());

        $this->actingAs($departmentHead)->post("/approvals/{$content->id}/approve");
        $this->actingAs($dean)->post("/approvals/{$content->id}/approve");

        $this->assertSame(ContentStatuses::APPROVED, $content->fresh()->status);
    }

    public function test_other_modeled_roles_cannot_approve_content(): void
    {
        $lecturer = User::factory()->role(Roles::LECTURER)->create();
        $content = $this->makeDraft($lecturer);
        app(ContentManagementService::class)->submit($content, $lecturer);

        foreach ([Roles::VICE_CHANCELLOR, Roles::HEAD_OF_DEPARTMENT, Roles::FACULTY_REGISTRAR, Roles::EXAMINATION_REGISTRAR, Roles::LECTURER_IN_CHARGE] as $role) {
            $user = User::factory()->role($role)->create();
            $this->actingAs($user)
                ->post("/approvals/{$content->id}/approve")
                ->assertForbidden();
        }

        $this->assertSame(ContentStatuses::SUBMITTED, $content->fresh()->status);
    }

    public function test_audit_trail_page_lists_recorded_actions(): void
    {
        $lecturer = User::factory()->role(Roles::LECTURER)->create();
        $content = $this->makeDraft($lecturer);
        app(ContentManagementService::class)->submit($content, $lecturer);

        $this->actingAs($lecturer)->get('/audit-trail')
            ->assertOk()
            ->assertSee('content.created')
            ->assertSee('content.submitted');
    }
}
