<?php

namespace Tests\Feature;

use App\Models\AuditLog;
use App\Models\Content;
use App\Models\Delegation;
use App\Models\Role;
use App\Models\User;
use App\Support\ApprovalService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class CmsWorkflowTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed();
    }

    public function test_public_website_shows_published_content_only(): void
    {
        $response = $this->get('/');

        $response->assertOk()
            ->assertSee('SEU launches 2026 Digital Research Commons')
            ->assertSee('Dr. Zanele Mthembu')
            ->assertDontSee('CS301 Semester 1 Mark Sheet 2026');
    }

    public function test_content_can_be_created_submitted_and_approved_through_multi_level_chain(): void
    {
        $lecturer = User::where('email', 'lecturer@seu.edu')->firstOrFail();
        $hod = User::where('email', 'hod@seu.edu')->firstOrFail();
        $exam = User::where('email', 'exam@seu.edu')->firstOrFail();
        $dean = User::where('email', 'dean@seu.edu')->firstOrFail();

        $this->actingAs($lecturer)->post(route('contents.store'), [
            'title' => 'CS201 Data Structures Mark Sheet',
            'type' => 'mark_sheet',
            'summary' => 'Final marks for moderation.',
            'body' => 'Submitted for examination verification.',
            'faculty' => 'Faculty of Science',
            'department' => 'Computer Science',
            'fields' => [
                'course_code' => 'CS201',
                'course_name' => 'Data Structures',
                'student_name' => 'Thando Nkosi',
                'student_id' => 'SEU20240001',
                'semester' => 'Semester 2, 2026',
                'score' => 84,
                'grade' => 'A',
            ],
        ])->assertRedirect();

        $content = Content::where('title', 'CS201 Data Structures Mark Sheet')->firstOrFail();
        $this->assertSame('draft', $content->status);
        $this->assertSame($lecturer->id, $content->author_id);

        $this->actingAs($lecturer)->post(route('contents.submit', $content))->assertRedirect();
        $content->refresh();
        $this->assertSame('submitted', $content->status);
        $this->assertSame(1, $content->current_level);
        $this->assertCount(3, $content->approvals);

        $approval1 = $content->approvals()->where('level', 1)->firstOrFail();
        $this->actingAs($hod)->post(route('approvals.approve', [$content, $approval1]), ['comment' => 'Department moderated.'])
            ->assertRedirect();
        $content->refresh();
        $this->assertSame('in_review', $content->status);
        $this->assertSame(2, $content->current_level);

        $approval2 = $content->approvals()->where('level', 2)->firstOrFail();
        $this->actingAs($exam)->post(route('approvals.approve', [$content, $approval2]), ['comment' => 'Exam verified.'])
            ->assertRedirect();
        $content->refresh();
        $this->assertSame('in_review', $content->status);
        $this->assertSame(3, $content->current_level);

        $approval3 = $content->approvals()->where('level', 3)->firstOrFail();
        $this->actingAs($dean)->post(route('approvals.approve', [$content, $approval3]), ['comment' => 'Faculty approved.'])
            ->assertRedirect();
        $content->refresh();
        $this->assertSame('approved', $content->status);
        $this->assertNotNull($content->approved_at);

        $this->assertDatabaseHas('audit_logs', ['action' => 'content.created', 'content_id' => $content->id]);
        $this->assertDatabaseHas('audit_logs', ['action' => 'content.submitted', 'content_id' => $content->id]);
        $this->assertSame(5, AuditLog::where('content_id', $content->id)->count());
    }

    public function test_rejection_returns_content_and_resubmission_starts_a_new_round(): void
    {
        $lecturer = User::where('email', 'lecturer@seu.edu')->firstOrFail();
        $deptHead = User::where('email', 'depthead@seu.edu')->firstOrFail();

        $this->actingAs($lecturer)->post(route('contents.store'), [
            'title' => 'SEU Welcomes New Students',
            'type' => 'press_release',
            'summary' => 'Welcome message for orientation week.',
            'body' => 'Full welcome message.',
            'faculty' => 'Faculty of Science',
            'department' => 'Computer Science',
            'fields' => [
                'department' => 'Computer Science',
                'publish_date' => now()->addWeek()->toDateString(),
                'contact_email' => 'media@seu.edu',
            ],
        ]);

        $content = Content::where('title', 'SEU Welcomes New Students')->firstOrFail();
        $this->actingAs($lecturer)->post(route('contents.submit', $content));

        $level1 = $content->approvals()->where('level', 1)->firstOrFail();

        $this->actingAs($deptHead)->post(route('approvals.reject', [$content, $level1]), [])
            ->assertSessionHasErrors('comment');

        $this->actingAs($deptHead)->post(route('approvals.reject', [$content, $level1]), [
            'comment' => 'Please add the venue and time.',
        ])->assertRedirect();

        $content->refresh();
        $this->assertSame('rejected', $content->status);
        $this->assertNotNull($content->rejected_at);

        $this->actingAs($lecturer)->put(route('contents.update', $content), [
            'title' => $content->title,
            'type' => 'press_release',
            'summary' => $content->summary,
            'body' => 'Full welcome message with venue and time.',
            'faculty' => $content->faculty,
            'department' => $content->department,
            'fields' => [
                'department' => 'Computer Science',
                'publish_date' => now()->addWeek()->toDateString(),
                'contact_email' => 'media@seu.edu',
            ],
        ])->assertRedirect();

        $this->actingAs($lecturer)->post(route('contents.submit', $content))->assertRedirect();
        $content->refresh();

        $this->assertSame('submitted', $content->status);
        $this->assertSame(2, $content->current_round);
        $this->assertSame(1, $content->current_level);
        $this->assertSame(3, $content->approvals()->where('round', 2)->count());
    }

    public function test_scoped_authority_blocks_approval_outside_department(): void
    {
        $lecturer = User::where('email', 'lecturer@seu.edu')->firstOrFail();
        $hodComputerScience = User::where('email', 'hod@seu.edu')->firstOrFail();

        $content = Content::create([
            'title' => 'Mathematics Mark Sheet',
            'type' => 'mark_sheet',
            'status' => 'draft',
            'fields' => ['course_code' => 'MATH101'],
            'faculty' => 'Faculty of Science',
            'department' => 'Mathematics',
            'author_id' => $lecturer->id,
            'current_level' => 0,
            'current_round' => 1,
        ]);

        app(ApprovalService::class)->submit($content);
        $approval = $content->approvals()->where('level', 1)->firstOrFail();

        $this->actingAs($hodComputerScience)
            ->post(route('approvals.approve', [$content, $approval]), ['comment' => 'Attempted approval'])
            ->assertForbidden();
    }

    public function test_delegated_authority_allows_approval_and_cannot_be_broadened(): void
    {
        $lecturer = User::where('email', 'lecturer@seu.edu')->firstOrFail();
        $hod = User::where('email', 'hod@seu.edu')->firstOrFail();
        $delegatee = User::where('email', 'delegatee@seu.edu')->firstOrFail();
        $hodRole = Role::where('name', 'Head Of Department')->firstOrFail();
        $vcRole = Role::where('name', 'Vice Chancellor')->firstOrFail();

        $this->actingAs($hod)->post(route('delegations.store'), [
            'delegatee_id' => $delegatee->id,
            'role_id' => $vcRole->id,
            'scope_type' => 'institution',
            'scope_value' => null,
            'starts_at' => now()->toDateString(),
            'reason' => 'Not allowed',
        ])->assertSessionHasErrors('role_id');

        $this->actingAs($hod)->post(route('delegations.store'), [
            'delegatee_id' => $delegatee->id,
            'role_id' => $hodRole->id,
            'scope_type' => 'department',
            'scope_value' => 'Computer Science',
            'starts_at' => now()->toDateString(),
            'ends_at' => now()->addWeek()->toDateString(),
            'reason' => 'Covering moderation period.',
        ])->assertRedirect();

        $this->assertDatabaseHas('delegations', [
            'delegator_id' => $hod->id,
            'delegatee_id' => $delegatee->id,
            'role_id' => $hodRole->id,
            'active' => true,
        ]);

        $content = Content::create([
            'title' => 'Delegated Approval Mark Sheet',
            'type' => 'mark_sheet',
            'status' => 'draft',
            'fields' => ['course_code' => 'CS305'],
            'faculty' => 'Faculty of Science',
            'department' => 'Computer Science',
            'author_id' => $lecturer->id,
            'current_level' => 0,
            'current_round' => 1,
        ]);

        app(ApprovalService::class)->submit($content);
        $approval = $content->approvals()->where('level', 1)->firstOrFail();

        $this->actingAs($delegatee)
            ->post(route('approvals.approve', [$content, $approval]), ['comment' => 'Approved under delegation.'])
            ->assertRedirect();

        $content->refresh();
        $this->assertSame('in_review', $content->status);
        $this->assertSame(2, $content->current_level);

        $delegation = Delegation::firstOrFail();
        $this->actingAs($hod)->post(route('delegations.revoke', $delegation))->assertRedirect();
        $this->assertFalse($delegation->fresh()->active);
        $this->assertDatabaseHas('audit_logs', ['action' => 'delegation.created']);
        $this->assertDatabaseHas('audit_logs', ['action' => 'delegation.revoked']);
    }

    public function test_management_pages_render_for_an_authorised_user(): void
    {
        $vc = User::where('email', 'vc@seu.edu')->firstOrFail();
        $content = Content::where('title', 'CS301 Semester 1 Mark Sheet 2026')->firstOrFail();

        $this->get(route('login'))->assertOk()->assertSee('Sign in to Content Management');
        $this->get(route('register'))->assertOk()->assertSee('Create a content team account');

        $this->actingAs($vc)->get(route('dashboard'))->assertOk()->assertSee('Your authority');
        $this->actingAs($vc)->get(route('contents.index'))->assertOk()->assertSee('CS301 Semester 1 Mark Sheet 2026');
        $this->actingAs($vc)->get(route('contents.create'))->assertOk()->assertSee('Content details');
        $this->actingAs($vc)->get(route('contents.show', $content))->assertOk()->assertSee('Approval workflow');
        $this->actingAs($vc)->get(route('contents.edit', $content))->assertOk()->assertSee('Type-specific fields');
        $this->actingAs($vc)->get(route('approvals.index'))->assertOk()->assertSee('Approval queue');
        $this->actingAs($vc)->get(route('delegations.index'))->assertOk()->assertSee('Create a delegation');
        $this->actingAs($vc)->get(route('audit.index'))->assertOk()->assertSee('Immutable activity record');
        $this->actingAs($vc)->get(route('team.index'))->assertOk()->assertSee('Team directory');
    }

    public function test_audit_trail_is_searchable_and_accessible_to_staff(): void
    {
        $vc = User::where('email', 'vc@seu.edu')->firstOrFail();

        $this->actingAs($vc)->get(route('audit.index', ['q' => 'launches']))
            ->assertOk()
            ->assertSee('Submitted for approval')
            ->assertSee('SEU launches 2026 Digital Research Commons');
    }
}
