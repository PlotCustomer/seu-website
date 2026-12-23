<?php

namespace App\Support;

use App\Models\Content;
use App\Models\ContentApproval;
use App\Models\Role;
use Illuminate\Support\Facades\DB;
use RuntimeException;

class ApprovalService
{
    public function __construct(private AuditService $audit) {}

    public function submit(Content $content): Content
    {
        if (! in_array($content->status, ['draft', 'rejected'], true)) {
            throw new RuntimeException('Only draft or returned content can be submitted for approval.');
        }

        $chain = config('cms.content_types.'.$content->type.'.approval_chain', []);

        if ($chain === []) {
            throw new RuntimeException('No approval chain is configured for this content type.');
        }

        DB::transaction(function () use ($content, $chain) {
            if ($content->status === 'rejected') {
                $content->current_round = $content->current_round + 1;
            }

            $content->status = 'submitted';
            $content->current_level = 1;
            $content->submitted_at = now();
            $content->approved_at = null;
            $content->rejected_at = null;
            $content->published_at = null;
            $content->save();

            foreach ($chain as $index => $roleName) {
                $role = Role::firstOrCreate(['name' => $roleName]);

                ContentApproval::create([
                    'content_id' => $content->id,
                    'round' => $content->current_round,
                    'level' => $index + 1,
                    'role_id' => $role->id,
                    'status' => $index === 0 ? 'pending' : 'waiting',
                ]);
            }

            $this->audit->log('content.submitted', $content, [
                'level' => 1,
                'round' => $content->current_round,
                'approval_chain' => $chain,
            ], $content);
        });

        return $content->refresh();
    }

    public function approve(Content $content, ContentApproval $approval, string $comment = ''): Content
    {
        if ($approval->content_id !== $content->id) {
            throw new RuntimeException('This approval step does not belong to the content.');
        }

        DB::transaction(function () use ($content, $approval, $comment) {
            $approval->status = 'approved';
            $approval->approver_id = auth()->id();
            $approval->comment = $comment ?: null;
            $approval->decided_at = now();
            $approval->save();

            $next = ContentApproval::query()
                ->where('content_id', $content->id)
                ->where('round', $content->current_round)
                ->where('level', $content->current_level + 1)
                ->first();

            if ($next) {
                $next->status = 'pending';
                $next->save();
                $content->status = 'in_review';
                $content->current_level = $next->level;
                $content->save();
            } else {
                $content->status = 'approved';
                $content->approved_at = now();
                if (in_array($content->type, ['press_release', 'profile'], true)) {
                    $content->published_at = now();
                }
                $content->save();
            }

            $this->audit->log('content.approved', $content, [
                'level' => $approval->level,
                'role' => $approval->role->name,
                'comment' => $approval->comment,
                'final' => $content->status === 'approved',
            ], $content);
        });

        return $content->refresh();
    }

    public function reject(Content $content, ContentApproval $approval, string $comment = ''): Content
    {
        if ($approval->content_id !== $content->id) {
            throw new RuntimeException('This approval step does not belong to the content.');
        }

        DB::transaction(function () use ($content, $approval, $comment) {
            $approval->status = 'rejected';
            $approval->approver_id = auth()->id();
            $approval->comment = $comment ?: null;
            $approval->decided_at = now();
            $approval->save();

            ContentApproval::query()
                ->where('content_id', $content->id)
                ->where('round', $content->current_round)
                ->where('status', 'waiting')
                ->update(['status' => 'cancelled']);

            $content->status = 'rejected';
            $content->rejected_at = now();
            $content->published_at = null;
            $content->save();

            $this->audit->log('content.rejected', $content, [
                'level' => $approval->level,
                'role' => $approval->role->name,
                'comment' => $approval->comment,
            ], $content);
        });

        return $content->refresh();
    }
}
