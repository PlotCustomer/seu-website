<?php

namespace App\Services;

use App\Models\Content;
use App\Models\User;
use App\Support\ContentStatuses;
use App\Support\ContentTypes;
use App\Support\Roles;
use Illuminate\Support\Facades\DB;
use RuntimeException;

class ContentManagementService
{
    public function __construct(private readonly AuditLogger $audit) {}

    /**
     * @param  array<string, mixed>  $data
     */
    public function create(User $actor, array $data, ?string $ip = null): Content
    {
        return DB::transaction(function () use ($actor, $data, $ip) {
            $content = Content::create([
                'title' => $data['title'],
                'type' => $data['type'],
                'summary' => $data['summary'] ?? null,
                'status' => ContentStatuses::DRAFT,
                'created_by' => $actor->id,
                'updated_by' => $actor->id,
            ]);

            $this->persistDetails($content, $data);

            $this->audit->log($content, $actor, 'content.created', [
                'title' => $content->title,
                'type' => $content->type,
            ], $ip);

            return $content->fresh(['markSheet', 'pressRelease', 'profile', 'creator']);
        });
    }

    /**
     * @param  array<string, mixed>  $data
     */
    public function update(Content $content, User $actor, array $data, ?string $ip = null): Content
    {
        if (! $content->isEditable()) {
            throw new RuntimeException('Only draft or rejected content can be edited.');
        }

        return DB::transaction(function () use ($content, $actor, $data, $ip) {
            $content->update([
                'title' => $data['title'],
                'summary' => $data['summary'] ?? null,
                'updated_by' => $actor->id,
            ]);

            $this->persistDetails($content, $data);

            $this->audit->log($content, $actor, 'content.updated', [
                'title' => $content->title,
                'type' => $content->type,
            ], $ip);

            return $content->fresh(['markSheet', 'pressRelease', 'profile', 'creator']);
        });
    }

    public function delete(Content $content, User $actor, ?string $ip = null): void
    {
        if (! $content->isEditable()) {
            throw new RuntimeException('Only draft or rejected content can be deleted.');
        }

        DB::transaction(function () use ($content, $actor, $ip) {
            $this->audit->log($content, $actor, 'content.deleted', [
                'title' => $content->title,
                'type' => $content->type,
            ], $ip);

            $content->delete();
        });
    }

    public function submit(Content $content, User $actor, ?string $ip = null): Content
    {
        if (! $content->isEditable()) {
            throw new RuntimeException('Only draft or rejected content can be submitted for approval.');
        }

        return DB::transaction(function () use ($content, $actor, $ip) {
            $cycle = $content->approval_cycle + 1;

            foreach (Roles::approvalChain() as $level) {
                $content->approvalSteps()->create([
                    'cycle' => $cycle,
                    'sequence' => $level['sequence'],
                    'label' => $level['label'],
                    'role_required' => $level['role'],
                    'status' => 'pending',
                ]);
            }

            $content->update([
                'status' => ContentStatuses::SUBMITTED,
                'approval_cycle' => $cycle,
                'current_approval_sequence' => 1,
                'submitted_at' => now(),
                'approved_at' => null,
                'rejected_at' => null,
                'rejection_reason' => null,
                'updated_by' => $actor->id,
            ]);

            $this->audit->log($content, $actor, 'content.submitted', [
                'title' => $content->title,
                'cycle' => $cycle,
                'approval_chain' => array_column(Roles::approvalChain(), 'role'),
            ], $ip);

            return $content->fresh();
        });
    }

    /**
     * @param  array<string, mixed>  $data
     */
    private function persistDetails(Content $content, array $data): void
    {
        match ($content->type) {
            ContentTypes::MARK_SHEET => $content->markSheet()->updateOrCreate([], $this->markSheetAttributes($data)),
            ContentTypes::PRESS_RELEASE => $content->pressRelease()->updateOrCreate([], $this->pressReleaseAttributes($data)),
            ContentTypes::PROFILE => $content->profile()->updateOrCreate([], $this->profileAttributes($data)),
            default => throw new \InvalidArgumentException("Unsupported content type [{$content->type}]."),
        };
    }

    /**
     * @param  array<string, mixed>  $data
     * @return array<string, mixed>
     */
    private function markSheetAttributes(array $data): array
    {
        return [
            'student_name' => $data['student_name'],
            'student_number' => $data['student_number'],
            'programme' => $data['programme'],
            'course' => $data['course'],
            'unit_code' => $data['unit_code'],
            'unit_title' => $data['unit_title'] ?? null,
            'marks' => $data['marks'],
            'grade' => $data['grade'],
            'semester' => $data['semester'],
            'academic_year' => $data['academic_year'],
            'remarks' => $data['remarks'] ?? null,
        ];
    }

    /**
     * @param  array<string, mixed>  $data
     * @return array<string, mixed>
     */
    private function pressReleaseAttributes(array $data): array
    {
        return [
            'headline' => $data['headline'],
            'body' => $data['body'],
            'release_date' => $data['release_date'] ?? null,
            'location' => $data['location'] ?? null,
            'contact_name' => $data['contact_name'] ?? null,
            'contact_email' => $data['contact_email'] ?? null,
        ];
    }

    /**
     * @param  array<string, mixed>  $data
     * @return array<string, mixed>
     */
    private function profileAttributes(array $data): array
    {
        return [
            'full_name' => $data['full_name'],
            'position' => $data['position'],
            'department' => $data['department'] ?? null,
            'biography' => $data['biography'],
            'email' => $data['email'] ?? null,
            'phone' => $data['phone'] ?? null,
        ];
    }
}
