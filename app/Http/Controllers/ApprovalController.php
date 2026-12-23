<?php

namespace App\Http\Controllers;

use App\Models\Content;
use App\Services\ContentApprovalService;
use App\Support\ContentStatuses;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class ApprovalController extends Controller
{
    public function __construct(private readonly ContentApprovalService $approvals) {}

    public function index(Request $request): View
    {
        $user = $request->user();

        $contents = Content::with(['creator', 'approvalSteps.actor'])
            ->where('status', ContentStatuses::SUBMITTED)
            ->orderBy('submitted_at')
            ->get();

        $actionable = $contents->filter(
            fn (Content $content) => $content->currentApprovalStep()?->role_required === $user->role
        );

        return view('approvals.index', compact('contents', 'actionable', 'user'));
    }

    public function approve(Request $request, Content $content): RedirectResponse
    {
        $validated = $request->validate([
            'comments' => ['nullable', 'string', 'max:2000'],
        ]);

        $this->approvals->approve(
            $content,
            $request->user(),
            $validated['comments'] ?? null,
            $request->ip(),
        );

        return redirect()
            ->route('approvals.index')
            ->with('success', 'Approval recorded.');
    }

    public function reject(Request $request, Content $content): RedirectResponse
    {
        $validated = $request->validate([
            'comments' => ['required', 'string', 'max:2000'],
        ]);

        $this->approvals->reject(
            $content,
            $request->user(),
            $validated['comments'],
            $request->ip(),
        );

        return redirect()
            ->route('approvals.index')
            ->with('success', 'Content returned to the author with a rejection reason.');
    }
}
