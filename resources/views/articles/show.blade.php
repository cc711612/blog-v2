@extends('layouts.app')

@push('head')
    @if($hasComments)
        @livewireStyles
    @endif
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/highlight.js/11.11.1/styles/github-dark.min.css">
@endpush

@push('page-styles')
    <style>
        {{-- sanitize 會移除 inline style，圖片與圖說樣式改由這裡提供 --}}
        .panel { container-type: inline-size; }
        .back { display: inline-block; margin-top: 12px; padding: 8px 0; color: var(--muted); font-size: 0.9375rem; text-decoration: none; }
        h1 { margin: 6px 0 8px; font-size: 2rem; line-height: 1.4; }
        h1 + .meta { margin: 0 0 24px; }
        .article-content { font-size: 1.0625rem; line-height: 1.85; }
        .article-content h2, .related h2, .comment-panel h2 { margin: 40px 0 12px; font-size: 1.4375rem; line-height: 1.4; }
        .article-content h3 { margin: 28px 0 8px; font-size: 1.1875rem; line-height: 1.5; }
        .article-content img { max-width: 100%; height: auto; border: 1px solid var(--line); }
        .article-content .article-caption { text-align: center; color: var(--muted); font-size: 14px; margin-top: -6px; }
        .article-content pre {
            box-sizing: border-box;
            background: var(--code-bg);
            color: var(--code-text);
            font-family: "JetBrains Mono", "Fira Code", monospace;
            line-height: 1.6;
            margin: 1.2em 0;
            overflow: auto;
            padding: 12px 15px;
            border: 1px solid var(--code-border);
            width: 100%;
        }
        .article-content pre code { color: inherit; white-space: pre; display: block; }
        .article-content .code-block {
            margin: 1.2em 0;
            border: 1px solid var(--code-border);
            background: var(--code-bg);
            overflow: hidden;
        }
        .article-content .code-block pre { margin: 0; border: 0; }
        .article-content .code-toolbar {
            display: flex;
            align-items: center;
            justify-content: space-between;
            gap: 8px;
            padding: 4px 8px 4px 15px;
            border-bottom: 1px solid var(--code-border);
            color: var(--code-text);
            font-family: "JetBrains Mono", "Fira Code", monospace;
            font-size: 0.75rem;
        }
        .article-content .code-lang { opacity: 0.7; text-transform: uppercase; letter-spacing: 0.04em; }
        .article-content .code-copy {
            background: transparent;
            color: var(--code-text);
            border: 1px solid var(--code-border);
            padding: 2px 10px;
            font: inherit;
            cursor: pointer;
            opacity: 0.8;
        }
        .article-content .code-copy:hover,
        .article-content .code-copy:focus-visible { opacity: 1; border-color: currentColor; }
        .article-content .code-block :focus-visible { outline-color: #ffffff; outline-offset: -2px; }
        .article-content .hljs {
            background: var(--code-bg);
            color: var(--code-text);
            padding: 0;
        }
        {{-- github-dark 的章節標題藍（兩種模式）與註解灰（淺色模式）在這裡的底色上對比不足 4.5 --}}
        .article-content .hljs-section { color: #79c0ff; }
        .article-content .hljs-comment, .article-content .hljs-code, .article-content .hljs-formula { color: #a3abb5; }
        .article-content :not(pre) > code { background: var(--inline-code); border-radius: 3px; padding: 2px 5px; font: 0.88em ui-monospace, Menlo, monospace; }
        .article-content table { width: 100%; margin: 1.2em 0; border-collapse: collapse; font-size: 0.9375rem; line-height: 1.6; }
        .article-content :is(th, td) { min-width: 6.5rem; border-bottom: 1px solid var(--line); padding: 9px 12px 9px 0; text-align: left; vertical-align: top; }
        .article-content thead th { border-bottom: 2px solid var(--rule); }
        {{-- 手機：寬表格在自己的範圍內左右捲動，不撐寬整頁 --}}
        @media (max-width: 640px) {
            .article-content table { display: block; overflow-x: auto; }
        }
        {{-- 只放大文字時寬度不變，改用內容寬度與字級的比例判斷（35.3em 約等於上面的 640px） --}}
        @container (max-width: 35.3em) {
            .article-content table { display: block; overflow-x: auto; }
        }
        {{-- 行內連結的可點高度只有字高；上下補到至少 24px，不影響行距 --}}
        .article-content li a { padding-block: 2px; }
        .toc { margin: 24px 0; border-top: 2px solid var(--rule); border-bottom: 1px solid var(--line); font-size: 1rem; line-height: 1.5; }
        .toc summary { padding: 10px 0; font-weight: 700; cursor: pointer; }
        .toc ol { margin: 0 0 8px; padding-left: 1.6em; }
        .toc li a { display: block; padding: 4px 0; }
        .related, .comment-panel { margin-top: 40px; border-top: 2px solid var(--rule); }
        .related h2, .comment-panel h2 { margin: 16px 0 4px; }
        .related .row { grid-template-columns: 5.6rem minmax(0, 1fr) 6rem; }
        .comment-item { border-top: 1px solid var(--line); padding: 12px 0; }
        .comment-item p { margin: 0 0 6px; }
        .comment-item small { color: var(--muted); }
        .comment-form { margin-top: 12px; display: grid; gap: 8px; }
        .comment-panel :is(input, select, textarea, button) { width: 100%; min-height: 44px; border: 1px solid var(--field); border-radius: 4px; padding: 8px 10px; background: var(--bg); color: var(--text); font: inherit; }
        .comment-panel ::placeholder { color: var(--muted); opacity: 1; }
        .comment-form button { justify-self: start; width: auto; padding-inline: 16px; font-weight: 700; cursor: pointer; }
        .comment-tools { display: grid; grid-template-columns: minmax(0, 1fr) 7rem; gap: 8px; margin: 10px 0; }
        @media (max-width: 600px) {
            h1 { font-size: 1.5625rem; }
            .article-content h2, .related h2, .comment-panel h2 { font-size: 1.3125rem; }
            .related .row { grid-template-columns: auto minmax(0, 1fr) auto; }
            .comment-tools { grid-template-columns: minmax(0, 1fr); }
        }
    </style>
@endpush

@push('scripts')
    @if($hasComments)
        @livewireScripts
    @endif
    <script src="https://cdnjs.cloudflare.com/ajax/libs/highlight.js/11.11.1/highlight.min.js" defer></script>
    {{-- common bundle 不含 nginx / dockerfile，文章裡有用到 --}}
    <script src="https://cdnjs.cloudflare.com/ajax/libs/highlight.js/11.11.1/languages/nginx.min.js" defer></script>
    <script src="https://cdnjs.cloudflare.com/ajax/libs/highlight.js/11.11.1/languages/dockerfile.min.js" defer></script>
    <script>
        (() => {
            const LANG_RULES = [
                { lang: 'php', test: /<\?php|\$\w+|->|::|\b(public|private|protected|function|namespace|use)\b/ },
                { lang: 'javascript', test: /\b(const|let|var|=>|import\s|export\s|function\s*\()/ },
                { lang: 'typescript', test: /\b(interface|type\s+\w+\s*=|implements|readonly)\b/ },
                { lang: 'python', test: /\bdef\s+\w+\(|\bimport\s+\w+|\bprint\(/ },
                { lang: 'bash', test: /^\s*\$\s+|\b(curl|grep|sed|awk|chmod|chown|systemctl|apt|yum)\b/m },
                { lang: 'sql', test: /\b(SELECT|INSERT|UPDATE|DELETE|FROM|WHERE|JOIN|GROUP BY|ORDER BY)\b/i },
                { lang: 'json', test: /^\s*[\[{](?:.|\n)*[\]}]\s*$/ },
                { lang: 'html', test: /<\/?[a-z][\s\S]*>/i },
                { lang: 'css', test: /[.#]?[a-zA-Z0-9_-]+\s*\{[^}]*:[^}]*\}/ },
                { lang: 'yaml', test: /^\s*[\w-]+:\s.+/m },
            ];

            const hasExplicitLanguage = (codeEl) =>
                [...codeEl.classList].some((name) => name.startsWith('language-') || name.startsWith('lang-'));

            const normalizeLanguage = (raw) => {
                if (!raw) {
                    return null;
                }

                const key = raw.toLowerCase();
                const aliases = {
                    js: 'javascript',
                    node: 'javascript',
                    ts: 'typescript',
                    py: 'python',
                    sh: 'bash',
                    shell: 'bash',
                    zsh: 'bash',
                    yml: 'yaml',
                    mysql: 'sql',
                };

                return aliases[key] || key;
            };

            const pickLegacyLanguage = (codeEl) => {
                const preEl = codeEl.closest('pre');
                const rawClasses = [
                    ...codeEl.classList,
                    ...(preEl ? [...preEl.classList] : []),
                ];

                const direct = rawClasses.find((name) => /^(php|js|javascript|ts|typescript|python|bash|shell|sql|json|html|css|yaml|yml)$/i.test(name));
                if (direct) {
                    return normalizeLanguage(direct);
                }

                const patterns = [
                    /language-([a-z0-9+#-]+)/i,
                    /lang(?:uage)?[:_-]([a-z0-9+#-]+)/i,
                    /brush[:_-]\s*([a-z0-9+#-]+)/i,
                    /highlight[:_-]([a-z0-9+#-]+)/i,
                ];

                for (const name of rawClasses) {
                    for (const pattern of patterns) {
                        const match = name.match(pattern);
                        if (match && match[1]) {
                            return normalizeLanguage(match[1]);
                        }
                    }
                }

                const attrCandidates = [
                    codeEl.getAttribute('data-language'),
                    codeEl.getAttribute('data-lang'),
                    preEl ? preEl.getAttribute('data-language') : null,
                    preEl ? preEl.getAttribute('data-lang') : null,
                ];

                for (const raw of attrCandidates) {
                    const normalized = normalizeLanguage(raw);
                    if (normalized) {
                        return normalized;
                    }
                }

                return null;
            };

            const detectLanguage = (content) => {
                for (const rule of LANG_RULES) {
                    if (rule.test.test(content)) {
                        return rule.lang;
                    }
                }

                return null;
            };

            const highlightCodeBlocks = () => {
                if (typeof window.hljs === 'undefined') {
                    return;
                }

                document.querySelectorAll('pre').forEach((preEl) => {
                    if (preEl.querySelector('code')) {
                        return;
                    }

                    const codeEl = document.createElement('code');
                    codeEl.textContent = preEl.textContent || '';
                    preEl.textContent = '';
                    preEl.appendChild(codeEl);
                });

                document.querySelectorAll('pre code').forEach((codeEl) => {
                    if (codeEl.dataset.highlighted === '1') {
                        return;
                    }

                    const legacyLang = pickLegacyLanguage(codeEl);
                    if (legacyLang && !hasExplicitLanguage(codeEl)) {
                        codeEl.classList.add(`language-${legacyLang}`);
                    }

                    const text = codeEl.textContent || '';
                    if (!hasExplicitLanguage(codeEl)) {
                        const detected = detectLanguage(text);
                        if (detected) {
                            codeEl.classList.add(`language-${detected}`);
                        }
                    }

                    window.hljs.highlightElement(codeEl);
                    codeEl.dataset.highlighted = '1';
                });

                addCodeToolbars();
            };

            const LANG_LABELS = {
                php: 'PHP', javascript: 'JavaScript', typescript: 'TypeScript', bash: 'Bash', shell: 'Shell',
                sql: 'SQL', json: 'JSON', yaml: 'YAML', nginx: 'Nginx', ini: 'INI', dockerfile: 'Dockerfile',
                html: 'HTML', xml: 'HTML', css: 'CSS', python: 'Python', plaintext: 'Text',
            };

            const copyText = async (text) => {
                if (navigator.clipboard && window.isSecureContext) {
                    await navigator.clipboard.writeText(text);
                    return;
                }
                const ta = document.createElement('textarea');
                ta.value = text;
                ta.setAttribute('readonly', '');
                ta.style.position = 'fixed';
                ta.style.opacity = '0';
                document.body.appendChild(ta);
                ta.select();
                document.execCommand('copy');
                ta.remove();
            };

            const addCodeToolbars = () => {
                document.querySelectorAll('.article-content pre').forEach((preEl) => {
                    if (preEl.parentElement && preEl.parentElement.classList.contains('code-block')) {
                        return;
                    }
                    const codeEl = preEl.querySelector('code');
                    const match = codeEl ? /\blanguage-([\w-]+)/.exec(codeEl.className) : null;
                    const lang = match ? match[1] : 'plaintext';

                    const wrapper = document.createElement('div');
                    wrapper.className = 'code-block';
                    const toolbar = document.createElement('div');
                    toolbar.className = 'code-toolbar';
                    const label = document.createElement('span');
                    label.className = 'code-lang';
                    label.textContent = LANG_LABELS[lang] || lang;
                    const button = document.createElement('button');
                    button.type = 'button';
                    button.className = 'code-copy';
                    button.textContent = '複製';
                    button.setAttribute('aria-label', '複製程式碼');
                    button.addEventListener('click', async () => {
                        try {
                            await copyText((codeEl || preEl).textContent || '');
                            button.textContent = '已複製';
                        } catch (e) {
                            button.textContent = '複製失敗';
                        }
                        clearTimeout(button._resetTimer);
                        button._resetTimer = setTimeout(() => { button.textContent = '複製'; }, 2000);
                    });
                    toolbar.append(label, button);
                    preEl.parentNode.insertBefore(wrapper, preEl);
                    wrapper.append(toolbar, preEl);
                });
                // 會左右捲的程式碼與表格要能用鍵盤聚焦才捲得動
                document.querySelectorAll('.article-content :is(pre, pre code, table)').forEach((el) => {
                    if (el.scrollWidth > el.clientWidth) {
                        el.tabIndex = 0;
                    }
                });
            };

            document.addEventListener('DOMContentLoaded', highlightCodeBlocks);
            window.addEventListener('load', highlightCodeBlocks);
            document.addEventListener('livewire:navigated', highlightCodeBlocks);
        })();
    </script>
@endpush

@section('title', $seoMeta->title)
@section('meta')
    <meta name="description" content="{{ $seoMeta->description }}">
    <meta name="keywords" content="{{ $seoMeta->keywords }}">
    <meta name="keyword" content="{{ $seoMeta->keywords }}">
    <meta name="twitter:title" content="{{ $seoMeta->title }}">
    <meta name="twitter:description" content="{{ $seoMeta->description }}">
    <meta name="twitter:card" content="summary_large_image">
    <meta property="og:title" content="{{ $seoMeta->title }}">
    <meta property="og:description" content="{{ $seoMeta->description }}">
    <meta property="og:url" content="{{ $seoMeta->canonical }}">
    <meta property="og:site_name" content="{{ $seoMeta->siteName }}">
    <meta property="og:type" content="article">
    <meta property="og:locale" content="zh_TW">
    <meta name="twitter:image" content="{{ $seoMeta->ogImage }}">
    <meta property="og:image" content="{{ $seoMeta->ogImage }}">
    @if($seoMeta->ogImageWidth && $seoMeta->ogImageHeight)
        <meta property="og:image:width" content="{{ $seoMeta->ogImageWidth }}">
        <meta property="og:image:height" content="{{ $seoMeta->ogImageHeight }}">
    @endif
    <meta property="og:image:alt" content="{{ $seoMeta->ogImageAlt ?? $seoMeta->title }}">
    <meta property="article:author" content="{{ $seoMeta->articleAuthor }}">
    <meta property="article:published_time" content="{{ $seoMeta->articlePublishedTime }}">
    <meta property="article:modified_time" content="{{ $seoMeta->articleModifiedTime }}">
    <link rel="canonical" href="{{ $seoMeta->canonical }}">
    @include('layouts.json_ld', ['blocks' => $seoMeta->jsonLd])
@endsection

@section('content')
    <a class="back" href="{{ route('articles.index') }}">← 回文章列表</a>
    <h1>{{ $article->title }}</h1>
    <p class="meta">{{ $article->authorName }}・更新於 <time datetime="{{ $article->updatedAt->toDateString() }}">{{ $article->updatedAt->format('Y-m-d') }}</time>@if($category !== null)・<a href="{{ route('categories.show', ['category' => $category['slug']]) }}">{{ $category['name'] }}</a>@endif</p>

    <article class="article-content">
        {!! $safeContentHtml !!}
    </article>

    @if($related->isNotEmpty())
        <section class="related">
            <h2>接著看</h2>
            @foreach($related as $item)
                <div class="row">
                    <h3><a class="cover" href="{{ route('articles.show', ['id' => $item['id'], 'slug' => $item['slug']]) }}">{{ $item['display_title'] }}</a></h3>
                    <time datetime="{{ $item['created_at']->toDateString() }}">{{ $item['created_at']->format('Y-m-d') }}</time>
                    @if($item['category'] !== null)<span class="row-category">{{ $item['category'] }}</span>@endif

                </div>
            @endforeach
        </section>
    @endif

    @if($hasComments)
        <livewire:comment-panel :article-id="$article->id" />
    @endif
@endsection
