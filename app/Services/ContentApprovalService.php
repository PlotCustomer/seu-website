<?php

namespace App\Services;

use App\Models\Content;
use App\Models\ContentApprovalStep;
use App\Models\User;
use App\Support\ContentStatuses;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class ContentApprovalService
{
    public function __construct(private readonly AuditLogger $audit) {}

    public function approve(Content $content, User $actor, ?string $comments = null, ?string $ip = null): Content
    {
        return DB::transaction(function () use ($content, $actor, $comments, $ip) {
            $content = Content::query()->whereKey($content->id)->lockForUpdate()->firstOrFail();
            $step = $this->currentStepForActor($content, $actor);

            $step->update([
                'status' => ContentApprovalStep::STATUS_APPROVED,
                'acted_by' => $actor->id,
                'comments' => $comments,
                'acted_at' => now(),
            ]);

            $nextStep = $content->approvalSteps()
                ->where('cycle', $content->approval_cycle)
                ->where('sequence', '>', $step->sequence)
                ->where('status', ContentApprovalStep::STATUS_PENDING)
                ->orderBy('sequence')
                ->first();

            if ($nextStep) {
                $content->update([
                    'current_approval_sequence' => $nextStep->sequence,
                    'updated_by' => $actor->id,
                ]);
            } else {
                $content->update([
                    'status' => ContentStatuses::APPROVED,
                    'current_approval_sequence' => null,
                    'approved_at' => now(),
                    'updated_by' => $actor->id,
                ]);
            }

            $this->audit->log($content, $actor, 'content.approval.approved', [
                'title' => $content->title,
                'cycle' => $content->approval_cycle,
                'sequence' => $step->sequence,
                'role_required' => $step->role_required,
                'comments' => $comments,
                'final' => $nextStep === null,
            ], $ip);

            if ($nextStep === null) {
                $this->audit->log($content, $actor, 'content.approved', [
                    'title' => $content->title,
                    'cycle' => $content->approval_cycle,
                ], $ip);
            }

            return $content->fresh(['markSheet', 'pressRelease', 'profile', 'creator']);
        });
    }

    public function reject(Content $content, User $actor, string $comments, ?string $ip = null): Content
    {
        if (trim($comments) === '') {
            throw ValidationException::withMessages([
                'comments' => 'A reason is required when rejecting content.',
            ]);
        }

        return DB::transaction(function () use ($content, $actor, $comments, $ip) {
            $content = Content::query()->whereKey($content->id)->lockForUpdate()->firstOrFail();
            $step = $this->currentStepForActor($content, $actor);

            $step->update([
                'status' => ContentApprovalStep::STATUS_REJECTED,
                'acted_by' => $actor->id,
                'comments' => $comments,
                'acted_at' => now(),
            ]);

            $content->update([
                'status' => ContentStatuses::REJECTED,
                'current_approval_sequence' => null,
                'rejected_at' => now(),
                'rejection_reason' => $comments,
                'updated_by' => $actor->id,
            ]);

            $this->audit->log($content, $actor, 'content.approval.rejected', [
                'title' => $content->title,
                'cycle' => $content->approval_cycle,
                'sequence' => $step->sequence,
                'role_required' => $step->role_required,
                'comments' => $comments,
            ], $ip);

            $this->audit->log($content, $actor, 'content.rejected', [
                'title' => $content->title,
                'cycle' => $content->approval_cycle,
                'reason' => $comments,
            ], $ip);

            return $content->fresh(['markSheet', 'pressRelease', 'profile', 'creator']);
        });
    }

    private function currentStepForActor(Content $content, User $actor): ContentApprovalStep
    {
        if (! $content->isSubmitted()) {
            throw ValidationException::withMessages([
                'content' => 'This content is not awaiting approval.',
            ]);
        }

        $step = $content->currentApprovalStep();

        if (! $step || $step->status !== ContentApprovalStep::STATUS_PENDING) {
            throw ValidationException::withMessages([
                'content' => 'There is no pending approval step for this content.',
            ]);
        }

        if ($actor->role !== $step->role_required) {
            throw new AuthorizationException(
                "This approval step requires the {$step->role_required} role."
            );
        }

        return $step;
    }
}
