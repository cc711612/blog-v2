@extends('layouts.app')

@section('title', $seoMeta->title)
@section('meta')
    <meta name="description" content="{{ $seoMeta->description }}">
    <meta name="twitter:title" content="{{ $seoMeta->title }}">
    <meta name="twitter:description" content="{{ $seoMeta->description }}">
    <meta name="keyword" content="{{ $seoMeta->keywords }}">
    <meta property="og:title" content="{{ $seoMeta->title }}">
    <meta property="og:description" content="{{ $seoMeta->description }}">
    <meta property="og:url" content="{{ $seoMeta->canonical }}">
    <meta property="og:site_name" content="{{ $seoMeta->siteName }}">
    <meta property="og:type" content="website">
    <meta property="og:locale" content="zh_TW">
    <meta name="twitter:image" content="{{ $seoMeta->ogImage }}">
    <meta property="og:image" content="{{ $seoMeta->ogImage }}">
    @if($seoMeta->ogImageWidth && $seoMeta->ogImageHeight)
        <meta property="og:image:width" content="{{ $seoMeta->ogImageWidth }}">
        <meta property="og:image:height" content="{{ $seoMeta->ogImageHeight }}">
    @endif
    <meta property="og:image:alt" content="{{ $seoMeta->ogImageAlt ?? $seoMeta->title }}">
    <link rel="canonical" href="{{ $seoMeta->canonical }}">
    @include('layouts.json_ld', ['blocks' => $seoMeta->jsonLd])
    @if($seoMeta->robots)
        <meta name="robots" content="{{ $seoMeta->robots }}">
    @endif
@endsection

@section('content')
    <section class="hero">
        <h1>{{ $category['name'] ?? config('seo.site_name') }}</h1>
        <p>{{ $category['description'] ?? '後端、維運與 AI 開發工具的實戰筆記' }}</p>
    </section>

    <form class="search" action="{{ route('articles.index') }}" method="get">
        <input type="text" name="search" value="{{ $search }}" placeholder="搜尋文章，例如 Docker" aria-label="搜尋文章" />
        <button class="theme-btn" type="submit">搜尋</button>
    </form>

    <nav class="categories" aria-label="文章分類">
        <a href="{{ route('home') }}" @if($category === null && $search === '') aria-current="page" @endif>全部</a>
        @foreach($categories as $item)
            <a href="{{ route('categories.show', ['category' => $item['slug']]) }}" @if($item['slug'] === ($category['slug'] ?? null)) aria-current="page" @endif>{{ $item['name'] }}</a>
        @endforeach
    </nav>

    @forelse($articles as $article)
        <section class="article-item">
            <h2>
                <a href="{{ route('articles.show', ['id' => $article['id'], 'slug' => $article['slug']]) }}">{{ $article['title'] }}</a>
            </h2>
            {{-- 舊文開頭是「前言」小標，摘要不重複顯示；先解碼再由 Blade 跳脫，避免顯示成 &#43; --}}
            <p>{{ \Illuminate\Support\Str::limit(preg_replace('/^\s*前言\s*/u', '', html_entity_decode(strip_tags($article['content_html']), ENT_QUOTES | ENT_HTML5, 'UTF-8')), 150) }}</p>
            <div class="meta">
                <time datetime="{{ $article['created_at']->toDateString() }}">{{ $article['created_at']->format('Y-m-d') }}</time>@if($article['comments_count'] > 0)・{{ $article['comments_count'] }} 則留言@endif

            </div>
        </section>
    @empty
        <p>@if($search !== '')找不到和「{{ $search }}」有關的文章。換個關鍵字，或從上面的分類找。@else目前沒有文章。@endif</p>
    @endforelse

    @if($articles->lastPage() > 1)
        <nav class="pager" aria-label="文章分頁">
            @for($page = 1; $page <= $articles->lastPage(); $page++)
                <a
                    class="{{ $page === $articles->currentPage() ? 'active' : '' }}"
                    href="{{ $category !== null
                        ? route('categories.show', ['category' => $category['slug'], 'page' => $page])
                        : route('articles.index', array_filter(['page' => $page, 'search' => $search !== '' ? $search : null])) }}"
                >
                    {{ $page }}
                </a>
            @endfor
        </nav>
    @endif
@endsection
