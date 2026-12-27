@extends('layouts.app')

@push('head')
    @if($hasComments)
        @livewireStyles
    @endif
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/highlight.js/11.11.1/styles/github-dark.min.css">
@endpush

@push('page-styles')
    <style>
        /* sanitize 會移除 inline style，圖片與圖說樣式改由這裡提供 */
        .panel { container-type: inline-size; }
        .article-content img { max-width: 100%; height: auto; border: 1px solid #e5e7eb; border-radius: 8px; }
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
            border-radius: 6px;
            width: 100%;
        }
        .article-content pre code { color: inherit; white-space: pre; display: block; }
        .article-content .code-block {
            margin: 1.2em 0;
            border: 1px solid var(--code-border);
            border-radius: 6px;
            background: var(--code-bg);
            overflow: hidden;
        }
        .article-content .code-block pre { margin: 0; border: 0; border-radius: 0; }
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
            border-radius: 4px;
            padding: 2px 10px;
            font: inherit;
            cursor: pointer;
            opacity: 0.8;
        }
        .article-content .code-copy:hover,
        .article-content .code-copy:focus-visible { opacity: 1; border-color: var(--primary); }
        .article-content .hljs {
            background: var(--code-bg);
            color: var(--code-text);
            border-radius: 6px;
            padding: 0;
        }
        /* github-dark 的章節標題藍（兩種模式）與註解灰（淺色模式）在這裡的底色上對比不足 4.5 */
        .article-content .hljs-section { color: #79c0ff; }
        .article-content .hljs-comment, .article-content .hljs-code, .article-content .hljs-formula { color: #a3abb5; }
        .article-content :not(pre) > code {
            background: color-mix(in srgb, var(--primary) 14%, transparent);
            border: 1px solid color-mix(in srgb, var(--primary) 20%, var(--border));
            border-radius: 4px;
            padding: 0.1em 0.3em;
        }
        .article-content table {
            width: 100%;
            border-collapse: collapse;
            margin: 1.2em 0;
            font-size: 0.95em;
        }
        .article-content table th,
        .article-content table td {
            border: 1px solid var(--border);
            padding: 10px 14px;
            text-align: left;
            vertical-align: top;
        }
        .article-content table thead th {
            background: color-mix(in srgb, var(--primary) 12%, var(--surface));
            color: var(--text);
            font-weight: 600;
            white-space: nowrap;
        }
        .article-content table tbody tr:nth-child(even) {
            background: color-mix(in srgb, var(--surface) 60%, transparent);
        }
        .article-content table tbody tr:hover {
            background: color-mix(in srgb, var(--primary) 6%, transparent);
        }
        /* 手機：寬表格在自己的範圍內左右捲動，不撐寬整頁 */
        @media (max-width: 640px) {
            .article-content table { display: block; overflow-x: auto; }
        }
        /* 只放大文字時寬度不變，改用內容寬度與字級的比例判斷（35.3em 約等於上面的 640px） */
        @container (max-width: 35.3em) {
            .article-content table { display: block; overflow-x: auto; }
        }
        .article-content li { line-height: 1.8; }
        /* 行內連結的可點高度只有字高；上下補到至少 24px，不影響行距 */
        .article-content li a { padding-block: 2px; }
        .toc { margin: 1.2em 0; border: 1px solid var(--border); border-radius: 14px; padding: 4px 16px; }
        .toc summary { padding: 8px 0; font-weight: 700; line-height: 1.5; cursor: pointer; }
        .toc ol { margin: 0 0 8px; padding-left: 1.6em; }
        .toc li a { display: block; padding: 4px 0; line-height: 1.5; }
        .related { margin: 32px 0 40px; border-top: 1px solid var(--border); }
        .related ul { list-style: none; margin: 0; padding: 0; }
        .related li + li { margin-top: 12px; }
        .related a { display: block; border: 1px solid var(--border); border-radius: 14px; padding: 14px 16px; text-decoration: none; line-height: 1.5; font-weight: 700; }
        .related a:hover { border-color: var(--primary); }
        .related time { display: block; font-weight: 400; }
        .comment-panel { margin-top: 30px; }
        .comment-item { border-top: 1px solid var(--border); padding: 12px 0; }
        .comment-item p { margin: 0 0 6px; }
        .comment-item small { color: var(--muted); }
        .comment-form { margin-top: 12px; display: grid; gap: 8px; }
        .comment-form input, .comment-form textarea {
            width: 100%;
            border: 1px solid var(--border);
            border-radius: 8px;
            background: var(--surface);
            color: var(--text);
            padding: 10px;
        }
        .comment-form button {
            justify-self: start;
            border: 0;
            border-radius: 8px;
            background: var(--primary);
            color: #fff;
            padding: 10px 16px;
            cursor: pointer;
        }
        .comment-tools {
            display: grid;
            grid-template-columns: minmax(0, 1fr) 110px;
            gap: 8px;
            margin-bottom: 10px;
        }
        .comment-tools input, .comment-tools select {
            width: 100%;
            border: 1px solid var(--border);
            border-radius: 8px;
            background: var(--surface);
            color: var(--text);
            padding: 9px 10px;
        }
        @media (max-width: 768px) {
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
    <a href="{{ route('articles.index') }}">← 回文章列表</a>
    <h1>{{ $article->title }}</h1>
    <p class="meta">{{ $article->authorName }}・更新於 <time datetime="{{ $article->updatedAt->toDateString() }}">{{ $article->updatedAt->format('Y-m-d') }}</time>@if($category !== null)・<a href="{{ route('categories.show', ['category' => $category['slug']]) }}">{{ $category['name'] }}</a>@endif</p>

    <article class="article-content">
        {!! $safeContentHtml !!}
    </article>

    @if($related->isNotEmpty())
        <section class="related">
            <h2>接著看</h2>
            <ul>
                @foreach($related as $item)
                    <li>
                        <a href="{{ route('articles.show', ['id' => $item['id'], 'slug' => $item['slug']]) }}">
                            {{ $item['title'] }}
                            <time class="meta" datetime="{{ $item['created_at']->toDateString() }}">{{ $item['created_at']->format('Y-m-d') }}</time>
                        </a>
                    </li>
                @endforeach
            </ul>
        </section>
    @endif

    @if($hasComments)
        <livewire:comment-panel :article-id="$article->id" />
    @endif
@endsection
