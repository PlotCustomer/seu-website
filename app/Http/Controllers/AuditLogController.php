<?php

namespace App\Http\Controllers;

use App\Models\AuditLog;
use App\Support\AuthorityService;
use Illuminate\Http\Request;
use Illuminate\View\View;

class AuditLogController extends Controller
{
    public function __construct(private AuthorityService $authority) {}

    public function index(Request $request): View
    {
        abort_unless($this->authority->canViewAudit($request->user()), 403);

        $query = AuditLog::with(['user', 'content'])->latest('id');

        if ($request->filled('action')) {
            $query->where('action', $request->input('action'));
        }

        if ($request->filled('q')) {
            $needle = '%'.mb_strtolower(trim((string) $request->input('q'))).'%';
            $query->where(function ($builder) use ($needle) {
                $builder->whereRaw('LOWER(action) LIKE ?', [$needle])
                    ->orWhereHas('user', fn ($userQuery) => $userQuery->whereRaw('LOWER(name) LIKE ?', [$needle]))
                    ->orWhereHas('content', fn ($contentQuery) => $contentQuery->whereRaw('LOWER(title) LIKE ?', [$needle]));
            });
        }

        return view('audit.index', [
            'logs' => $query->paginate(30)->withQueryString(),
            'actions' => AuditLog::query()->distinct()->orderBy('action')->pluck('action'),
        ]);
    }
}
