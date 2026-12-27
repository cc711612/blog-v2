<?php

namespace App\Modules\Content\Application\Services;

use App\Models\Article;
use App\Support\ArticleSlug;

/**
 * 組出「文章異動後需要清 Cloudflare 快取」的絕對網址清單。
 */
class ArticleCacheUrls
{
    public function __construct(private readonly ArticleTaxonomy $taxonomy) {}

    /** 與 Web\ArticleController::index 的每頁筆數一致 */
    private const PER_PAGE = 10;

    /**
     * 與文章列表無關、但會列出文章的共用網址（首頁、列表、分類、sitemap、feed、API）。
     *
     * @return array<int, string>
     */
    public function shared(): array
    {
        $paths = ['/', '/article', '/sitemap.xml', '/feed.xml', '/api/articles'];

        // 分頁：與 articles/index.blade.php 的 route('articles.index', ['page' => N]) 逐字相同（含 page=1）；
        // 首頁 /?page=N 也是同一個 controller，Cloudflare 會各自快取。多清一頁（last+1）涵蓋刪除／下架後頁數變少。
        $last = $this->lastPage(Article::query()->webArticle()->where('status', 1)->count());
        for ($page = 1; $page <= $last + 1; $page++) {
            $paths[] = "/article?page={$page}";
            $paths[] = "/?page={$page}";
        }

        // 分類頁同樣多清一頁；沒有文章的分類也要清，否則剛移出最後一篇的分類頁會留著舊內容
        $idsByCategory = $this->taxonomy->publishedIdsByCategory((int) config('app.user_id', 32));
        foreach (array_keys(config('categories.categories')) as $slug) {
            $paths[] = "/category/{$slug}";
            $last = $this->lastPage(count($idsByCategory->get($slug, [])));
            for ($page = 1; $page <= $last + 1; $page++) {
                $paths[] = "/category/{$slug}?page={$page}";
            }
        }

        return array_map(fn (string $path) => $this->absolute($path), $paths);
    }

    private function lastPage(int $count): int
    {
        return max(1, (int) ceil($count / self::PER_PAGE));
    }

    /**
     * 單篇文章自己的網址：canonical、舊 slug（若有）、API 單篇。
     *
     * @return array<int, string>
     */
    public function forArticle(Article $article, ?string $previousSlug = null, ?string $previousTitle = null): array
    {
        $id = (int) $article->id;
        // 不帶 slug 的 /article/{id} 會 301 到 canonical，Cloudflare 也會快取這個轉址
        $urls = [$this->absolute("/article/{$id}"), $this->articleUrl($id, ArticleSlug::from($article->slug, (string) $article->title, $id))];

        if ($previousSlug !== null || $previousTitle !== null) {
            $urls[] = $this->articleUrl($id, ArticleSlug::from($previousSlug, (string) ($previousTitle ?? $article->title), $id));
        }

        $urls[] = $this->absolute("/api/articles/{$id}");

        return $urls;
    }

    /**
     * 文章專屬網址 + 共用網址，去重。
     *
     * @return array<int, string>
     */
    public function forArticleWithShared(Article $article, ?string $previousSlug = null, ?string $previousTitle = null): array
    {
        return $this->unique([...$this->forArticle($article, $previousSlug, $previousTitle), ...$this->shared()]);
    }

    /**
     * @param  array<int, string>  $urls
     * @return array<int, string>
     */
    public function unique(array $urls): array
    {
        return array_values(array_unique($urls));
    }

    private function articleUrl(int $id, string $slug): string
    {
        return $this->absolute("/article/{$id}/{$slug}");
    }

    private function absolute(string $path): string
    {
        return rtrim((string) config('app.url'), '/').$path;
    }
}
