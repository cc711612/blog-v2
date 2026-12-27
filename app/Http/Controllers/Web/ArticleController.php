<?php

namespace App\Http\Controllers\Web;

use App\Http\Controllers\Controller;
use App\Modules\Content\Application\Services\ArticleTaxonomy;
use App\Modules\Content\Application\Services\ListArticlesService;
use App\Modules\Content\Application\Services\ShowArticleService;
use App\Modules\Content\Domain\Entities\ArticleEntity;
use App\Modules\Content\Domain\Repositories\ArticleRepositoryInterface;
use App\Modules\Content\Domain\Repositories\CommentRepositoryInterface;
use App\Support\ArticleHtmlSanitizer;
use App\Support\ArticleSlug;
use App\Support\ArticleToc;
use App\ViewModels\SeoMetaData;
use Illuminate\Http\Request;
use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\Support\Str;

class ArticleController extends Controller
{
    public function __construct(
        private readonly ListArticlesService $listArticles,
        private readonly ShowArticleService $showArticle,
        private readonly ArticleRepositoryInterface $articles,
        private readonly CommentRepositoryInterface $comments,
        private readonly ArticleTaxonomy $taxonomy,
    ) {}

    /**
     * Render article listing page.
     */
    public function index(Request $request)
    {
        $page = max(1, (int) $request->integer('page', 1));
        $search = Str::limit(trim((string) $request->query('search', '')), 100, '');
        $articles = $this->listArticles->handle(32, $page, 10, $search);
        // 超出最後一頁不能回 200 空列表（soft 404）
        abort_if($page > 1 && $articles->isEmpty(), 404);

        return $this->renderIndex($articles, $this->buildIndexSeoMeta($search, $page), $search);
    }

    /**
     * Render category listing page.
     */
    public function category(Request $request, string $category)
    {
        $current = $this->taxonomy->find($category);
        abort_if($current === null, 404);

        $page = max(1, (int) $request->integer('page', 1));
        $ids = $this->taxonomy->publishedIdsByCategory(32)->get($category, []);
        $articles = $this->listArticles->handle(32, $page, 10, '', $ids);
        // 沒有文章的分類、超出最後一頁都不能回 200 空列表（soft 404）
        abort_if($articles->isEmpty(), 404);

        return $this->renderIndex($articles, $this->buildCategorySeoMeta($current, $page), '', $current);
    }

    /**
     * Render article detail page.
     */
    public function show(int $id, ?string $slug = null)
    {
        $article = $this->showArticle->handle($id);
        abort_if($article === null, 404);

        $canonicalSlug = ArticleSlug::from($article->slug, $article->title, $article->id);
        if ($slug !== $canonicalSlug) {
            return redirect()->route('articles.show', ['id' => $article->id, 'slug' => $canonicalSlug], 301);
        }

        // 內文輸出前先白名單 sanitize（ADR-001）；SEO 描述也由乾淨的 HTML 產生，避免 script 內容洩進 meta
        $safeContentHtml = ArticleHtmlSanitizer::clean($article->contentHtml);
        $category = $this->taxonomy->find($this->taxonomy->categoryOf($article->id, $article->seo) ?? '');
        $seoMeta = $this->buildShowSeoMeta($article, $safeContentHtml, $category);
        $related = $this->articles
            ->publishedByIds(32, $this->taxonomy->relatedIds(32, $article->id, $article->seo))
            ->map(fn (ArticleEntity $item) => [
                'id' => $item->id,
                'slug' => ArticleSlug::from($item->slug, $item->title, $item->id),
                ...$this->listLabels($item->id, $item->title, $item->seo),
                'created_at' => $item->createdAt ?? $item->updatedAt,
            ]);

        return view('articles.show', [
            'article' => $article,
            // 目錄在 SEO 描述算完後才加，避免目錄文字混進描述
            'safeContentHtml' => ArticleToc::apply($safeContentHtml),
            'category' => $category,
            'related' => $related,
            // 沒有留言就不顯示留言區，也不載入 Livewire
            'hasComments' => $this->comments->countPublishedByArticle($article->id) > 0,
            'seoMeta' => $seoMeta,
        ]);
    }

    /**
     * 首頁、文章列表、搜尋與分類頁共用的版型。
     *
     * @param  array{slug: string, name: string, description: string}|null  $category
     */
    private function renderIndex(LengthAwarePaginator $articles, SeoMetaData $seoMeta, string $search, ?array $category = null)
    {
        return view('articles.index', [
            'articles' => $articles->through(fn (array $article) => [
                ...$article,
                ...$this->listLabels($article['id'], $article['title'], $article['seo']),
            ]),
            // 首頁與 /article 第 1 頁：大頁首、第一篇放大
            'isHome' => $category === null && $search === '' && $articles->currentPage() === 1,
            'search' => $search,
            'category' => $category,
            'categories' => $this->taxonomy->publishedIdsByCategory(32)->keys()
                ->map(fn (string $slug) => $this->taxonomy->find($slug)),
            'seoMeta' => $seoMeta,
        ]);
    }

    /**
     * 列表與「接著看」一行上的標題和分類名稱；已有分類可看時，標題開頭的【】不重複顯示。
     *
     * @param  array<string, mixed>  $seo
     * @return array{display_title: string, category: string|null}
     */
    private function listLabels(int $id, string $title, array $seo): array
    {
        $category = $this->taxonomy->find($this->taxonomy->categoryOf($id, $seo) ?? '');
        $stripped = $category === null ? $title : Str::trim((string) preg_replace('/^\s*【[^】]*】/u', '', $title));

        return [
            'display_title' => $stripped !== '' ? $stripped : $title,
            'category' => $category['name'] ?? null,
        ];
    }

    /**
     * Build SEO metadata for listing page.
     */
    private function buildIndexSeoMeta(string $search, int $page): SeoMetaData
    {
        $siteName = (string) config('seo.site_name');
        $keywords = 'blog,部落格,個人文章,個人部落格,工程師,Laravel,laravel,php,後端工程師,backend';
        $isPaged = $page > 1;
        $isHome = $search === '' && ! $isPaged;
        $base = $this->siteBase();

        $title = (string) config('seo.home_title');
        $description = (string) config('seo.home_description');
        if ($search !== '') {
            $title = '搜尋：'.$search.'｜'.$siteName;
            $description = '搜尋結果: '.$search;
        } elseif ($isPaged) {
            $title = '文章列表 第 '.$page.' 頁｜'.$siteName;
            $description = '文章列表 第 '.$page.' 頁';
        }

        $jsonLd = [];
        if ($isHome) {
            $jsonLd[] = [
                '@context' => 'https://schema.org',
                '@type' => 'WebSite',
                'name' => $siteName,
                'url' => $base.'/',
                'inLanguage' => (string) config('seo.locale'),
                'publisher' => $this->authorPerson($base),
            ];
        }

        return new SeoMetaData(
            title: $title,
            description: $description,
            keywords: $keywords,
            // 首頁與 /article 第 1 頁內容相同，canonical 統一指向首頁 /
            canonical: $isHome ? rtrim(route('home'), '/').'/' : route('articles.index', array_filter([
                'page' => $isPaged ? $page : null,
                'search' => $search !== '' ? $search : null,
            ])),
            siteName: $siteName,
            ogImage: $this->defaultOgImage($base),
            robots: $search !== '' ? 'noindex,follow' : null,
            ogImageAlt: $title,
            ogImageWidth: (int) config('seo.og_image.width'),
            ogImageHeight: (int) config('seo.og_image.height'),
            jsonLd: $jsonLd,
        );
    }

    /**
     * Build SEO metadata for category listing page.
     *
     * @param  array{slug: string, name: string, description: string}  $category
     */
    private function buildCategorySeoMeta(array $category, int $page): SeoMetaData
    {
        $siteName = (string) config('seo.site_name');
        $pageLabel = $page > 1 ? ' 第 '.$page.' 頁' : '';
        $title = $category['name'].'文章'.$pageLabel.'｜'.$siteName;

        return new SeoMetaData(
            title: $title,
            description: $category['description'].$pageLabel,
            keywords: $category['name'].',blog,部落格,後端工程師',
            canonical: route('categories.show', array_filter([
                'category' => $category['slug'],
                'page' => $page > 1 ? $page : null,
            ])),
            siteName: $siteName,
            ogImage: $this->defaultOgImage($this->siteBase()),
            ogImageAlt: $title,
            ogImageWidth: (int) config('seo.og_image.width'),
            ogImageHeight: (int) config('seo.og_image.height'),
        );
    }

    /**
     * Build SEO metadata for article detail page.
     *
     * @param  array{slug: string, name: string, description: string}|null  $category
     */
    private function buildShowSeoMeta(ArticleEntity $article, string $safeContentHtml, ?array $category): SeoMetaData
    {
        $defaultKeywords = 'blog,部落格,個人文章,個人部落格,工程師,Laravel,laravel,php,後端工程師,backend';
        $fallbackDescription = Str::limit(strip_tags($safeContentHtml), 150);
        $description = (string) (data_get($article->seo, 'description') ?: $fallbackDescription);
        $keywords = (string) (data_get($article->seo, 'keyword')
            ?: data_get($article->seo, 'keywords')
            ?: $defaultKeywords);
        $base = $this->siteBase();
        $customImage = data_get($article->seo, 'image');
        $hasCustomImage = is_string($customImage) && $customImage !== '';
        $ogImage = $hasCustomImage ? $customImage : $this->defaultOgImage($base);
        $title = (string) $article->title;
        $siteName = (string) config('seo.site_name');
        $canonical = route('articles.show', [
            'id' => $article->id,
            'slug' => ArticleSlug::from($article->slug, $article->title, $article->id),
        ]);
        $publishedTime = ($article->createdAt ?? $article->updatedAt)->toIso8601String();
        $modifiedTime = $article->updatedAt->toIso8601String();
        $person = $this->authorPerson($base);

        // 首頁 › 分類 › 文章；沒有分類的文章只有兩層
        $breadcrumbs = [['name' => '首頁', 'item' => $base.'/']];
        if ($category !== null) {
            $breadcrumbs[] = ['name' => $category['name'], 'item' => route('categories.show', ['category' => $category['slug']])];
        }
        $breadcrumbs[] = ['name' => $title, 'item' => $canonical];

        $jsonLd = [
            [
                '@context' => 'https://schema.org',
                '@type' => 'BlogPosting',
                'headline' => $title,
                'description' => $description,
                'datePublished' => $publishedTime,
                'dateModified' => $modifiedTime,
                'author' => $person,
                'publisher' => $person,
                'mainEntityOfPage' => $canonical,
                'image' => $ogImage,
                'inLanguage' => (string) config('seo.locale'),
                'keywords' => $keywords,
            ],
            [
                '@context' => 'https://schema.org',
                '@type' => 'BreadcrumbList',
                'itemListElement' => array_map(
                    fn (array $crumb, int $index) => ['@type' => 'ListItem', 'position' => $index + 1, ...$crumb],
                    $breadcrumbs,
                    array_keys($breadcrumbs),
                ),
            ],
        ];

        return new SeoMetaData(
            title: $title,
            description: $description,
            keywords: $keywords,
            canonical: $canonical,
            siteName: $siteName,
            ogImage: $ogImage,
            articleAuthor: (string) $article->authorName,
            articleModifiedTime: $modifiedTime,
            articlePublishedTime: $publishedTime,
            ogImageAlt: $title,
            // 自訂圖若在 seo 帶了 image_width/image_height 就輸出，否則省略（尺寸未知）
            ogImageWidth: $hasCustomImage ? ((int) data_get($article->seo, 'image_width') ?: null) : (int) config('seo.og_image.width'),
            ogImageHeight: $hasCustomImage ? ((int) data_get($article->seo, 'image_height') ?: null) : (int) config('seo.og_image.height'),
            jsonLd: $jsonLd,
        );
    }

    private function siteBase(): string
    {
        return rtrim((string) config('app.url', 'http://localhost'), '/');
    }

    private function defaultOgImage(string $base): string
    {
        return $base.config('seo.og_image.path');
    }

    /**
     * @return array<string, string>
     */
    private function authorPerson(string $base): array
    {
        return [
            '@type' => 'Person',
            'name' => (string) config('seo.author_name'),
            'url' => $base.'/',
        ];
    }
}
