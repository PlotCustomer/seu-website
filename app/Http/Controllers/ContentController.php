<?php

namespace App\Http\Controllers;

use App\Http\Requests\StoreContentRequest;
use App\Http\Requests\UpdateContentRequest;
use App\Models\Content;
use App\Services\ContentManagementService;
use App\Support\ContentStatuses;
use App\Support\ContentTypes;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class ContentController extends Controller
{
    public function __construct(private readonly ContentManagementService $contents) {}

    public function index(Request $request): View
    {
        $query = Content::with('creator')->latest();

        if ($request->filled('type')) {
            $query->where('type', $request->string('type'));
        }

        if ($request->filled('status')) {
            $query->where('status', $request->string('status'));
        }

        if ($request->filled('q')) {
            $term = '%'.$request->string('q').'%';
            $query->where(function ($builder) use ($term) {
                $builder->where('title', 'like', $term)
                    ->orWhere('summary', 'like', $term);
            });
        }

        $contents = $query->paginate(10)->withQueryString();

        return view('content.index', [
            'contents' => $contents,
            'types' => ContentTypes::labels(),
            'statuses' => ContentStatuses::labels(),
        ]);
    }

    public function create(): View
    {
        $content = new Content(['type' => old('type', ContentTypes::PRESS_RELEASE)]);

        return view('content.create', [
            'content' => $content,
            'types' => ContentTypes::labels(),
        ]);
    }

    public function store(StoreContentRequest $request): RedirectResponse
    {
        $content = $this->contents->create($request->user(), $request->validated(), $request->ip());

        return redirect()
            ->route('content.show', $content)
            ->with('success', 'Content created as a draft.');
    }

    public function show(Content $content): View
    {
        $content->load([
            'creator',
            'updater',
            'markSheet',
            'pressRelease',
            'profile',
            'approvalSteps.actor',
            'auditLogs.actor',
        ]);

        $currentStep = $content->isSubmitted() ? $content->currentApprovalStep() : null;

        return view('content.show', [
            'content' => $content,
            'currentStep' => $currentStep,
            'canApprove' => $currentStep !== null && $currentStep->role_required === auth()->user()?->role,
        ]);
    }

    public function edit(Content $content): View
    {
        $this->authorize('update', $content);

        $content->load(['markSheet', 'pressRelease', 'profile']);

        return view('content.edit', [
            'content' => $content,
            'types' => ContentTypes::labels(),
        ]);
    }

    public function update(UpdateContentRequest $request, Content $content): RedirectResponse
    {
        $this->authorize('update', $content);

        $this->contents->update($content, $request->user(), $request->validated(), $request->ip());

        return redirect()
            ->route('content.show', $content)
            ->with('success', 'Content updated.');
    }

    public function destroy(Request $request, Content $content): RedirectResponse
    {
        $this->authorize('delete', $content);

        $this->contents->delete($content, $request->user(), $request->ip());

        return redirect()
            ->route('content.index')
            ->with('success', 'Content deleted.');
    }

    public function submit(Request $request, Content $content): RedirectResponse
    {
        $this->authorize('submit', $content);

        $this->contents->submit($content, $request->user(), $request->ip());

        return redirect()
            ->route('content.show', $content)
            ->with('success', 'Content submitted for multi-level approval.');
    }
}
