<?php

namespace App\Http\Controllers;

use App\Models\Content;
use App\Support\ApprovalService;
use App\Support\AuditService;
use App\Support\AuthorityService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Illuminate\View\View;
use RuntimeException;

class ContentController extends Controller
{
    public function __construct(
        private AuthorityService $authority,
        private AuditService $audit,
        private ApprovalService $approvalService,
    ) {}

    public function index(Request $request): View
    {
        $user = $request->user();

        $contents = Content::with(['author', 'approvals.role'])
            ->latest()
            ->get()
            ->filter(fn (Content $content) => $this->authority->canViewContent($user, $content));

        if ($request->filled('q')) {
            $needle = mb_strtolower(trim((string) $request->input('q')));
            $contents = $contents->filter(function (Content $content) use ($needle) {
                return str_contains(mb_strtolower($content->title), $needle)
                    || str_contains(mb_strtolower((string) $content->summary), $needle)
                    || str_contains(mb_strtolower($content->author->name), $needle);
            });
        }

        if ($request->filled('type')) {
            $contents = $contents->where('type', $request->input('type'));
        }

        if ($request->filled('status')) {
            $contents = $contents->where('status', $request->input('status'));
        }

        return view('contents.index', [
            'contents' => $contents->values(),
            'types' => config('cms.content_types'),
        ]);
    }

    public function create(Request $request): View
    {
        abort_unless($this->authority->canCreateContent($request->user()), 403);

        $defaultType = $request->query('type', array_key_first(config('cms.content_types')));
        if (! config('cms.content_types.'.$defaultType)) {
            $defaultType = array_key_first(config('cms.content_types'));
        }

        return view('contents.create', [
            'content' => new Content(['type' => $defaultType, 'fields' => []]),
            'types' => config('cms.content_types'),
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        abort_unless($this->authority->canCreateContent($request->user()), 403);

        $type = (string) $request->input('type');
        $data = $this->validateContent($request, $type);

        $content = DB::transaction(function () use ($data, $request, $type) {
            $content = Content::create([
                'title' => $data['title'],
                'type' => $type,
                'status' => 'draft',
                'summary' => $data['summary'] ?? null,
                'body' => $data['body'] ?? null,
                'fields' => $this->cleanFields($data['fields'] ?? [], $type),
                'faculty' => $data['faculty'] ?? null,
                'department' => $data['department'] ?? null,
                'author_id' => $request->user()->id,
                'current_level' => 0,
                'current_round' => 1,
            ]);

            $this->audit->log('content.created', $content, [
                'title' => $content->title,
                'type' => $content->type,
            ], $content);

            return $content;
        });

        return redirect()->route('contents.show', $content)
            ->with('status', 'Content saved as a draft.');
    }

    public function show(Request $request, Content $content): View
    {
        abort_unless($this->authority->canViewContent($request->user(), $content), 403);

        $content->load(['author', 'approvals.role', 'approvals.approver', 'auditLogs.user']);

        $currentApproval = $content->currentApproval();
        $canApprove = $currentApproval
            && $this->authority->canApprove($request->user(), $content, $currentApproval);

        return view('contents.show', [
            'content' => $content,
            'currentApproval' => $currentApproval,
            'canApprove' => $canApprove,
            'canEdit' => $this->authority->canEditContent($request->user(), $content),
            'canSubmit' => in_array($content->status, ['draft', 'rejected'], true)
                && ($content->author_id === $request->user()->id || $this->authority->canEditContent($request->user(), $content)),
        ]);
    }

    public function edit(Request $request, Content $content): View
    {
        abort_unless($this->authority->canEditContent($request->user(), $content), 403);

        return view('contents.edit', [
            'content' => $content,
            'types' => config('cms.content_types'),
        ]);
    }

    public function update(Request $request, Content $content): RedirectResponse
    {
        abort_unless($this->authority->canEditContent($request->user(), $content), 403);

        $data = $this->validateContent($request, $content->type);

        $content->fill([
            'title' => $data['title'],
            'summary' => $data['summary'] ?? null,
            'body' => $data['body'] ?? null,
            'fields' => $this->cleanFields($data['fields'] ?? [], $content->type),
            'faculty' => $data['faculty'] ?? null,
            'department' => $data['department'] ?? null,
        ]);

        $changes = array_keys($content->getDirty());
        $content->save();

        $this->audit->log('content.updated', $content, [
            'changes' => $changes,
        ], $content);

        return redirect()->route('contents.show', $content)
            ->with('status', 'Content changes saved.');
    }

    public function destroy(Request $request, Content $content): RedirectResponse
    {
        abort_unless($this->authority->canEditContent($request->user(), $content), 403);

        if (! in_array($content->status, ['draft', 'rejected'], true)) {
            return back()->withErrors(['content' => 'Only draft or returned content can be deleted.']);
        }

        DB::transaction(function () use ($content) {
            $this->audit->log('content.deleted', $content, [
                'title' => $content->title,
                'type' => $content->type,
            ]);
            $content->delete();
        });

        return redirect()->route('contents.index')
            ->with('status', 'Content deleted.');
    }

    public function submit(Request $request, Content $content): RedirectResponse
    {
        abort_unless($this->authority->canEditContent($request->user(), $content)
            || $content->author_id === $request->user()->id, 403);

        try {
            $this->approvalService->submit($content);
        } catch (RuntimeException $exception) {
            return back()->withErrors(['content' => $exception->getMessage()]);
        }

        return redirect()->route('contents.show', $content)
            ->with('status', 'Content submitted to the multi-level approval workflow.');
    }

    private function validateContent(Request $request, string $type): array
    {
        $typeConfig = config('cms.content_types.'.$type);

        $rules = [
            'title' => ['required', 'string', 'max:255'],
            'type' => ['required', Rule::in(array_keys(config('cms.content_types')))],
            'summary' => ['nullable', 'string', 'max:2000'],
            'body' => ['nullable', 'string'],
            'faculty' => ['nullable', 'string', 'max:160'],
            'department' => ['nullable', 'string', 'max:160'],
            'fields' => ['nullable', 'array'],
        ];

        if ($typeConfig) {
            foreach ($typeConfig['fields'] as $key => $definition) {
                $rules['fields.'.$key] = $definition['rules'];
            }
        }

        return $request->validate($rules);
    }

    private function cleanFields(array $fields, string $type): array
    {
        $config = config('cms.content_types.'.$type.'.fields', []);
        $cleaned = [];

        foreach (array_keys($config) as $key) {
            $value = $fields[$key] ?? null;
            $cleaned[$key] = is_string($value) && trim($value) === '' ? null : $value;
        }

        return $cleaned;
    }
}
