<?php

namespace App\Http\Controllers;

use App\Models\Content;
use App\Support\ContentStatuses;
use App\Support\ContentTypes;
use Illuminate\View\View;

class PublicWebsiteController extends Controller
{
    public function index(): View
    {
        $pressReleases = Content::with(['pressRelease', 'creator'])
            ->where('status', ContentStatuses::APPROVED)
            ->where('type', ContentTypes::PRESS_RELEASE)
            ->latest('approved_at')
            ->get();

        $profiles = Content::with(['profile', 'creator'])
            ->where('status', ContentStatuses::APPROVED)
            ->where('type', ContentTypes::PROFILE)
            ->latest('approved_at')
            ->get();

        return view('website.index', compact('pressReleases', 'profiles'));
    }

    public function show(Content $content): View
    {
        abort_unless($content->isPubliclyVisible(), 404);

        $content->load(['pressRelease', 'profile', 'creator']);

        return view('website.show', compact('content'));
    }
}
