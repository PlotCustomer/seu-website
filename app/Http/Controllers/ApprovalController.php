<?php

namespace App\Http\Controllers;

use App\Models\Content;
use App\Models\ContentApproval;
use App\Support\ApprovalService;
use App\Support\AuthorityService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;
use RuntimeException;

class ApprovalController extends Controller
{
    public function __construct(
        private AuthorityService $authority,
        private ApprovalService $approvalService,
    ) {}

    public function index(Request $request): View
    {
        $user = $request->user();

        $pending = ContentApproval::with(['content.author', 'role'])
            ->where('status', 'pending')
            ->whereHas('content', fn ($query) => $query->whereIn('status', ['submitted', 'in_review']))
            ->get()
            ->filter(fn (ContentApproval $approval) => $this->authority->canApprove($user, $approval->content, $approval))
            ->values();

        $history = ContentApproval::with(['content', 'role'])
            ->where('approver_id', $user->id)
            ->whereNotNull('decided_at')
            ->latest('decided_at')
            ->limit(15)
            ->get();

        return view('approvals.index', compact('pending', 'history'));
    }

    public function approve(Request $request, Content $content, ContentApproval $approval): RedirectResponse
    {
        $approval->load('role');
        abort_unless($this->authority->canApprove($request->user(), $content, $approval), 403);

        $validated = $request->validate([
            'comment' => ['nullable', 'string', 'max:2000'],
        ]);

        try {
            $result = $this->approvalService->approve($content, $approval, $validated['comment'] ?? '');
        } catch (RuntimeException $exception) {
            return back()->withErrors(['approval' => $exception->getMessage()]);
        }

        $message = $result->status === 'approved'
            ? 'Approval complete. The content is now approved.'
            : 'Approval recorded and passed to the next authority.';

        return redirect()->route('contents.show', $content)->with('status', $message);
    }

    public function reject(Request $request, Content $content, ContentApproval $approval): RedirectResponse
    {
        $approval->load('role');
        abort_unless($this->authority->canApprove($request->user(), $content, $approval), 403);

        $validated = $request->validate([
            'comment' => ['required', 'string', 'max:2000'],
        ], [
            'comment.required' => 'Please explain what needs to change before returning the content.',
        ]);

        try {
            $this->approvalService->reject($content, $approval, $validated['comment']);
        } catch (RuntimeException $exception) {
            return back()->withErrors(['approval' => $exception->getMessage()]);
        }

        return redirect()->route('contents.show', $content)
            ->with('status', 'Content returned to the author for changes.');
    }
}
