@extends(config('content-manager.layout', 'content-manager::layouts.app'))

@section('title', $post->meta_title ?: $post->title)
@section('description', (string) ($post->meta_description ?: $post->intro))

@push('head')
    @php
        $jsonLd = array_filter([
            '@context' => 'https://schema.org',
            '@type' => 'BlogPosting',
            'headline' => $post->title,
            'description' => $post->intro ?? $post->subtitle,
            'datePublished' => $post->published_at?->toIso8601String(),
            'dateModified' => $post->updated_at?->toIso8601String(),
            'image' => $post->getFirstMediaUrl('main', 'full_size') ?: null,
            'mainEntityOfPage' => url()->current(),
            'citation' => array_map(fn (array $source) => [
                '@type' => 'CreativeWork',
                'name' => $source['title'],
                'url' => $source['url'],
            ], $post->sources) ?: null,
        ]);
        // Only what the page shows: the same questions and answers, word for word.
        $faqJsonLd = $post->questions === [] ? null : [
            '@context' => 'https://schema.org',
            '@type' => 'FAQPage',
            'mainEntity' => array_map(fn (array $item) => [
                '@type' => 'Question',
                'name' => $item['question'],
                'acceptedAnswer' => ['@type' => 'Answer', 'text' => $item['answer']],
            ], $post->questions),
        ];
    @endphp
    <script type="application/ld+json">{!! json_encode($jsonLd, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE | JSON_HEX_TAG) !!}</script>
    @if ($faqJsonLd)
        <script type="application/ld+json">{!! json_encode($faqJsonLd, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE | JSON_HEX_TAG) !!}</script>
    @endif
@endpush

@section('content')
    <article class="cm-prose">
        <h1>{{ $post->title }}</h1>

        @if ($post->subtitle)
            <p class="cm-muted" style="font-size:1.125rem">{{ $post->subtitle }}</p>
        @endif

        <p class="cm-muted">
            <time datetime="{{ $post->published_at?->toDateString() }}">{{ $post->published_at?->format('j F Y') }}</time>
            · {{ $post->readingTime() }} min read
        </p>

        @if ($image = $post->getFirstMediaUrl('main', 'full_size'))
            <img src="{{ $image }}" alt="{{ $post->title }}" style="width:100%;border-radius:.75rem">
        @endif

        {!! $post->renderedContent() !!}

        @if ($post->questions !== [])
            <section class="cm-questions">
                <h2>Questions and answers</h2>
                @foreach ($post->questions as $item)
                    <h3>{{ $item['question'] }}</h3>
                    <p>{!! nl2br(e($item['answer'])) !!}</p>
                @endforeach
            </section>
        @endif

        @if ($post->sources !== [])
            <section class="cm-sources">
                <h2>Sources</h2>
                <ol>
                    @foreach ($post->sources as $source)
                        <li><a href="{{ $source['url'] }}" rel="noopener" target="_blank">{{ $source['title'] }}</a>@isset($source['note']), {{ $source['note'] }}@endisset</li>
                    @endforeach
                </ol>
            </section>
        @endif

        @if ($post->tags->isNotEmpty())
            <p>
                @foreach ($post->tags as $tag)
                    <a class="cm-pill" href="{{ route(config('content-manager.routes.names.tag'), $tag->slug) }}">{{ $tag->name }}</a>
                @endforeach
            </p>
        @endif
    </article>

    <nav style="margin-top:2rem;display:flex;gap:1rem;justify-content:space-between">
        @if ($previousPost)
            <a href="{{ route(config('content-manager.routes.names.show'), $previousPost->slug) }}">← {{ $previousPost->title }}</a>
        @endif

        @if ($nextPost)
            <a href="{{ route(config('content-manager.routes.names.show'), $nextPost->slug) }}" style="margin-left:auto;text-align:right">{{ $nextPost->title }} →</a>
        @endif
    </nav>

    @if ($related->isNotEmpty())
        <section style="margin-top:3rem">
            <h2 style="font-size:1.125rem">Read next</h2>
            @include('content-manager::blog.partials.post-grid', ['posts' => $related])
        </section>
    @endif
@endsection
