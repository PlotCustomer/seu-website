<?php

namespace App\Http\Controllers;

use App\Models\AuditLog;
use App\Models\Content;
use App\Models\ContentApproval;
use App\Support\AuthorityService;
use Illuminate\Http\Request;
use Illuminate\View\View;

class DashboardController extends Controller
{
    public function __invoke(Request $request, AuthorityService $authority): View
    {
        $user = $request->user();

        $visibleContents = Content::with(['author', 'approvals.role'])
            ->latest()
            ->get()
            ->filter(fn (Content $content) => $authority->canViewContent($user, $content));

        $pendingApprovals = ContentApproval::with(['content.author', 'role'])
            ->where('status', 'pending')
            ->whereHas('content', fn ($query) => $query->whereIn('status', ['submitted', 'in_review']))
            ->get()
            ->filter(fn (ContentApproval $approval) => $authority->canApprove($user, $approval->content, $approval))
            ->values();

        $myDrafts = $visibleContents->where('author_id', $user->id)->whereIn('status', ['draft', 'rejected']);
        $recentActivity = AuditLog::with(['user', 'content'])->latest('id')->limit(8)->get();

        return view('dashboard', [
            'user' => $user,
            'totalContents' => $visibleContents->count(),
            'counts' => [
                'draft' => $visibleContents->where('status', 'draft')->count(),
                'in_review' => $visibleContents->whereIn('status', ['submitted', 'in_review'])->count(),
                'approved' => $visibleContents->where('status', 'approved')->count(),
                'rejected' => $visibleContents->where('status', 'rejected')->count(),
            ],
            'pendingApprovals' => $pendingApprovals,
            'myDrafts' => $myDrafts->take(5),
            'recentActivity' => $recentActivity,
            'authorities' => $authority->authorities($user),
        ]);
    }
}
