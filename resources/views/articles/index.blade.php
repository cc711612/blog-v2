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

@push('page-styles')
    <style>
        .filters { display: flex; flex-wrap: wrap; align-items: center; justify-content: space-between; column-gap: 18px; border-bottom: 1px solid var(--line); font-size: 0.9375rem; }
        .categories { display: flex; flex-wrap: wrap; column-gap: 18px; }
        .categories a { display: inline-flex; align-items: center; min-height: 44px; color: var(--muted); text-decoration: none; }
        .categories a[aria-current], .pager a[aria-current] { color: var(--text); font-weight: 700; box-shadow: inset 0 -3px #f97316; }
        .search { display: flex; margin: 4px 0; border: 1px solid var(--field); border-radius: 4px; }
        .search input, .search button { min-height: 36px; border: 0; padding: 0 12px; background: none; color: var(--text); font: inherit; font-size: 0.875rem; }
        .search input { flex: 1; width: 10.5em; min-width: 0; border-radius: 3px; }
        .search input::placeholder { color: var(--muted); opacity: 1; }
        .search button { border-left: 1px solid var(--field); font-weight: 700; cursor: pointer; }
        .list-head h1 { margin: 24px 0 4px; font-size: 1.75rem; line-height: 1.4; }
        .list-head p { margin: 0 0 12px; color: var(--muted); }
        .latest { position: relative; border-bottom: 1px solid var(--line); padding: 24px 0 20px; }
        .latest h2 { margin: 4px 0 8px; font-size: 1.75rem; line-height: 1.4; }
        .latest p { margin: 0; color: var(--muted); }
        .year { margin: 28px 0 0; border-bottom: 2px solid var(--rule); padding-bottom: 6px; font-weight: 700; }
        .pager { display: flex; flex-wrap: wrap; gap: 8px; margin-top: 20px; }
        .pager a { display: inline-flex; align-items: center; justify-content: center; min-width: 40px; min-height: 40px; color: var(--muted); text-decoration: none; }
        @media (max-width: 600px) {
            .search { width: 100%; margin: 4px 0 12px; }
            .search input, .search button { min-height: 42px; }
            .list-head h1, .latest h2 { font-size: 1.375rem; }
            .latest { padding: 16px 0; }
        }
    </style>
@endpush

@if($isHome)
    @section('top-class', 'top-home')
    @section('intro')
        <span class="mark" aria-hidden="true">R<i></i></span>
        <div class="intro">
            <div class="intro-head">
                <h1>{{ config('seo.site_name') }}</h1>
                @include('layouts.theme_button')
            </div>
            <p>{{ config('seo.home_intro') }}</p>
            @include('layouts.profile_links')
        </div>
    @endsection
@endif

@section('content')
    <div class="filters">
        <nav class="categories" aria-label="文章分類">
            <a href="{{ route('home') }}" @if($category === null && $search === '') aria-current="page" @endif>全部</a>
            @foreach($categories as $item)
                <a href="{{ route('categories.show', ['category' => $item['slug']]) }}" @if($item['slug'] === ($category['slug'] ?? null)) aria-current="page" @endif>{{ $item['name'] }}</a>
            @endforeach
        </nav>
        <form class="search" action="{{ route('articles.index') }}" method="get">
            <input type="text" name="search" value="{{ $search }}" placeholder="搜尋文章" aria-label="搜尋文章" />
            <button type="submit">搜尋</button>
        </form>
    </div>

    @unless($isHome)
        <div class="list-head">
            @if($category !== null)
                <h1>{{ $category['name'] }}</h1>
                <p>{{ $category['description'] }}</p>
            @elseif($search !== '')
                <h1>搜尋：{{ $search }}</h1>
            @else
                <h1>文章列表 第 {{ $articles->currentPage() }} 頁</h1>
            @endif
        </div>
    @endunless

    @php($year = null)
    @forelse($articles as $article)
        @if($isHome && $loop->first)
            @php($year = $article['created_at']->year)
            <section class="latest">
                <div class="meta">最新 · <time datetime="{{ $article['created_at']->toDateString() }}">{{ $article['created_at']->format('Y-m-d') }}</time>{{ $article['comments_count'] > 0 ? ' · '.$article['comments_count'].' 則留言' : '' }}{{ $article['category'] !== null ? ' · '.$article['category'] : '' }}</div>
                <h2><a class="cover" href="{{ route('articles.show', ['id' => $article['id'], 'slug' => $article['slug']]) }}">{{ $article['display_title'] }}</a></h2>
                {{-- 舊文開頭是「前言」小標，摘要不重複顯示；先解碼再由 Blade 跳脫，避免顯示成 &#43; --}}
                <p>{{ \Illuminate\Support\Str::limit(preg_replace('/^\s*前言\s*/u', '', html_entity_decode(strip_tags($article['content_html']), ENT_QUOTES | ENT_HTML5, 'UTF-8')), 150) }}</p>
            </section>
            @continue
        @endif
        @if($article['created_at']->year !== $year)
            @php($year = $article['created_at']->year)
            <p class="year">{{ $year }}</p>
        @endif
        <section class="article-item row">
            <h2><a class="cover" href="{{ route('articles.show', ['id' => $article['id'], 'slug' => $article['slug']]) }}">{{ $article['display_title'] }}</a></h2>
            <time datetime="{{ $article['created_at']->toDateString() }}">{{ $article['created_at']->format('m-d') }}</time>
            @if($article['comments_count'] > 0)<span class="row-replies">{{ $article['comments_count'] }} 則留言</span>@endif

            @if($article['category'] !== null)<span class="row-category">{{ $article['category'] }}</span>@endif

        </section>
    @empty
        <p>@if($search !== '')找不到和「{{ $search }}」有關的文章。換個關鍵字，或從上面的分類找。@else目前沒有文章。@endif</p>
    @endforelse

    @if($articles->lastPage() > 1)
        <nav class="pager" aria-label="文章分頁">
            @for($page = 1; $page <= $articles->lastPage(); $page++)
                <a
                    @if($page === $articles->currentPage()) aria-current="page" @endif
                    href="{{ $category !== null
                        ? route('categories.show', ['category' => $category['slug'], 'page' => $page])
                        : route('articles.index', array_filter(['page' => $page, 'search' => $search !== '' ? $search : null])) }}"
                >{{ $page }}</a>
            @endfor
        </nav>
    @endif
@endsection
