<?php

namespace App\Http\Controllers;

use App\Models\AuditLog;
use App\Models\Content;
use App\Services\ContentApprovalService;
use App\Support\ContentStatuses;
use Illuminate\Http\Request;
use Illuminate\View\View;

class DashboardController extends Controller
{
    public function __invoke(Request $request, ContentApprovalService $approvalService): View
    {
        $user = $request->user();

        $counts = [
            'total' => Content::count(),
            'draft' => Content::where('status', ContentStatuses::DRAFT)->count(),
            'submitted' => Content::where('status', ContentStatuses::SUBMITTED)->count(),
            'approved' => Content::where('status', ContentStatuses::APPROVED)->count(),
            'rejected' => Content::where('status', ContentStatuses::REJECTED)->count(),
        ];

        $myDrafts = Content::with('creator')
            ->where('created_by', $user->id)
            ->whereIn('status', [ContentStatuses::DRAFT, ContentStatuses::REJECTED])
            ->latest()
            ->limit(5)
            ->get();

        $actionable = collect();
        if ($user->isApprover()) {
            $actionable = Content::with('creator')
                ->where('status', ContentStatuses::SUBMITTED)
                ->orderBy('submitted_at')
                ->get()
                ->filter(fn (Content $content) => $content->currentApprovalStep()?->role_required === $user->role)
                ->take(5);
        }

        $recentLogs = AuditLog::with(['actor', 'content'])->latest('id')->limit(8)->get();

        return view('dashboard', compact('user', 'counts', 'myDrafts', 'actionable', 'recentLogs'));
    }
}
