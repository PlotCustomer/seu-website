@extends('layouts.app')

@section('title', $content->title)

@section('content')
<article class="article-hero">
    <div class="meta-row" style="margin-bottom: 14px;">
        <span class="badge {{ $content->type === 'press_release' ? 'badge-teal' : 'badge-gold' }}">{{ $content->typeLabel() }}</span>
        <span>Published {{ $content->published_at?->format('d F Y') }}</span>
    </div>
    <h1 style="margin-bottom: 12px;">{{ $content->title }}</h1>
    @if ($content->summary)
        <p class="muted" style="font-size: 18px; max-width: 780px;">{{ $content->summary }}</p>
    @endif

    <div class="divider"></div>

    @if ($content->fields)
        <dl class="kv" style="margin-bottom: 24px;">
            @foreach (config('cms.content_types.'.$content->type.'.fields', []) as $key => $definition)
                @if (filled($content->field($key)))
                    <dt>{{ $definition['label'] }}</dt>
                    <dd>{{ $content->field($key) }}</dd>
                @endif
            @endforeach
        </dl>
    @endif

    @if ($content->body)
        <div class="prose">{{ $content->body }}</div>
    @endif

    <div class="divider"></div>
    <a href="{{ route('home') }}" class="btn btn-outline">Back to SEU website</a>
</article>
@endsection
