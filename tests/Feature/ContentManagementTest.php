<?php

namespace Tests\Feature;

use App\Models\Content;
use App\Models\User;
use App\Services\ContentApprovalService;
use App\Services\ContentManagementService;
use App\Support\ContentStatuses;
use App\Support\ContentTypes;
use App\Support\Roles;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ContentManagementTest extends TestCase
{
    use RefreshDatabase;

    private function pressReleasePayload(array $overrides = []): array
    {
        return array_merge([
            'title' => 'SEU Research Announcement',
            'type' => ContentTypes::PRESS_RELEASE,
            'summary' => 'Announcement summary',
            'headline' => 'SEU Launches Research Fund',
            'body' => 'SEU has launched a new research fund for staff and students.',
            'release_date' => '2026-09-01',
            'location' => 'Main Campus',
            'contact_name' => 'Media Office',
            'contact_email' => 'media@seu.edu',
        ], $overrides);
    }

    public function test_lecturer_can_create_each_content_specialisation_as_draft(): void
    {
        $lecturer = User::factory()->role(Roles::LECTURER)->create();

        $this->actingAs($lecturer)->post('/content', $this->pressReleasePayload())
            ->assertRedirect();

        $pressRelease = Content::where('type', ContentTypes::PRESS_RELEASE)->firstOrFail();
        $this->assertSame(ContentStatuses::DRAFT, $pressRelease->status);
        $this->assertSame('SEU Launches Research Fund', $pressRelease->pressRelease->headline);
        $this->assertDatabaseHas('audit_logs', [
            'content_id' => $pressRelease->id,
            'actor_id' => $lecturer->id,
            'action' => 'content.created',
        ]);

        $this->actingAs($lecturer)->post('/content', [
            'title' => 'Profile: Dr. Jane Doe',
            'type' => ContentTypes::PROFILE,
            'summary' => 'Staff profile',
            'full_name' => 'Dr. Jane Doe',
            'position' => 'Lecturer',
            'department' => 'School of Law',
            'biography' => 'Dr. Jane Doe is a lecturer at SEU.',
            'email' => 'jane.doe@seu.edu',
            'phone' => '+254700000001',
        ])->assertRedirect();

        $profile = Content::where('type', ContentTypes::PROFILE)->firstOrFail();
        $this->assertSame('Dr. Jane Doe', $profile->profile->full_name);

        $this->actingAs($lecturer)->post('/content', [
            'title' => 'CS101 Mark Sheet',
            'type' => ContentTypes::MARK_SHEET,
            'summary' => 'Provisional marks',
            'student_name' => 'Sam Njoroge',
            'student_number' => 'SEU/CS/2025/0001',
            'programme' => 'BSc Computer Science',
            'course' => 'Introduction to Programming',
            'unit_code' => 'CS101',
            'unit_title' => 'Introduction to Programming',
            'marks' => 65,
            'grade' => 'B',
            'semester' => 'Semester 1',
            'academic_year' => '2026/2027',
            'remarks' => '',
        ])->assertRedirect();

        $markSheet = Content::where('type', ContentTypes::MARK_SHEET)->firstOrFail();
        $this->assertSame('CS101', $markSheet->markSheet->unit_code);
        $this->assertSame(65.0, $markSheet->markSheet->marks);
        $this->assertDatabaseCount('audit_logs', 3);
    }

    public function test_content_validation_requires_specialisation_fields(): void
    {
        $lecturer = User::factory()->role(Roles::LECTURER)->create();

        $this->actingAs($lecturer)->post('/content', [
            'title' => 'Missing details',
            'type' => ContentTypes::MARK_SHEET,
        ])->assertSessionHasErrors([
            'student_name',
            'student_number',
            'programme',
            'course',
            'unit_code',
            'marks',
            'grade',
            'semester',
            'academic_year',
        ]);

        $this->assertDatabaseCount('contents', 0);
    }

    public function test_author_can_update_and_delete_own_draft(): void
    {
        $lecturer = User::factory()->role(Roles::LECTURER)->create();
        $content = app(ContentManagementService::class)->create($lecturer, $this->pressReleasePayload());

        $this->actingAs($lecturer)->put("/content/{$content->id}", $this->pressReleasePayload([
            'title' => 'Updated title',
            'headline' => 'Updated headline',
        ]))->assertRedirect("/content/{$content->id}");

        $content->refresh();
        $this->assertSame('Updated title', $content->title);
        $this->assertSame('Updated headline', $content->pressRelease->headline);
        $this->assertDatabaseHas('audit_logs', [
            'content_id' => $content->id,
            'action' => 'content.updated',
        ]);

        $this->actingAs($lecturer)->delete("/content/{$content->id}")
            ->assertRedirect('/content');

        $this->assertDatabaseMissing('contents', ['id' => $content->id]);
        $this->assertDatabaseMissing('press_releases', ['content_id' => $content->id]);
        $this->assertDatabaseHas('audit_logs', [
            'action' => 'content.deleted',
            'actor_id' => $lecturer->id,
        ]);
    }

    public function test_non_author_cannot_update_or_delete_content(): void
    {
        $author = User::factory()->role(Roles::LECTURER)->create();
        $other = User::factory()->role(Roles::LECTURER)->create();
        $content = app(ContentManagementService::class)->create($author, $this->pressReleasePayload());

        $this->actingAs($other)->put("/content/{$content->id}", $this->pressReleasePayload([
            'title' => 'Hijacked title',
        ]))->assertForbidden();

        $this->actingAs($other)->delete("/content/{$content->id}")->assertForbidden();

        $this->assertDatabaseHas('contents', [
            'id' => $content->id,
            'title' => 'SEU Research Announcement',
        ]);
    }

    public function test_only_approved_press_releases_and_profiles_are_public(): void
    {
        $lecturer = User::factory()->role(Roles::LECTURER)->create();
        $departmentHead = User::factory()->role(Roles::DEPARTMENT_HEAD)->create();
        $dean = User::factory()->role(Roles::DEAN)->create();

        $management = app(ContentManagementService::class);
        $approvals = app(ContentApprovalService::class);

        $approved = $management->create($lecturer, $this->pressReleasePayload([
            'title' => 'Approved release',
            'headline' => 'Visible Release Headline',
        ]));
        $management->submit($approved, $lecturer);
        $approvals->approve($approved, $departmentHead);
        $approvals->approve($approved, $dean);

        $draft = $management->create($lecturer, $this->pressReleasePayload([
            'title' => 'Draft release',
            'headline' => 'Hidden Draft Headline',
        ]));

        $markSheet = $management->create($lecturer, [
            'title' => 'Approved mark sheet',
            'type' => ContentTypes::MARK_SHEET,
            'student_name' => 'Student One',
            'student_number' => 'SEU/1',
            'programme' => 'BSc CS',
            'course' => 'Algorithms',
            'unit_code' => 'CS201',
            'marks' => 80,
            'grade' => 'A',
            'semester' => 'Semester 1',
            'academic_year' => '2026/2027',
        ]);
        $management->submit($markSheet, $lecturer);
        $approvals->approve($markSheet, $departmentHead);
        $approvals->approve($markSheet, $dean);

        $this->get('/')
            ->assertOk()
            ->assertSee('Visible Release Headline')
            ->assertDontSee('Hidden Draft Headline');

        $this->get("/website/{$approved->id}")->assertOk()->assertSee('Visible Release Headline');
        $this->get("/website/{$draft->id}")->assertNotFound();
        $this->get("/website/{$markSheet->id}")->assertNotFound();
    }
}
