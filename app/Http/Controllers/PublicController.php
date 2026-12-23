<?php

namespace App\Http\Controllers;

use App\Models\Content;
use Illuminate\View\View;

class PublicController extends Controller
{
    public function index(): View
    {
        $releases = Content::query()
            ->where('type', 'press_release')
            ->where('status', 'approved')
            ->whereNotNull('published_at')
            ->latest('published_at')
            ->limit(6)
            ->get();

        $profiles = Content::query()
            ->where('type', 'profile')
            ->where('status', 'approved')
            ->whereNotNull('published_at')
            ->latest('published_at')
            ->limit(6)
            ->get();

        return view('public.home', compact('releases', 'profiles'));
    }

    public function show(Content $content): View
    {
        abort_unless($content->status === 'approved' && $content->published_at !== null, 404);

        return view('public.show', compact('content'));
    }
}
