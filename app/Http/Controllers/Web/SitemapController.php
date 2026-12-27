<?php

namespace App\Http\Controllers\Web;

use App\Http\Controllers\Controller;
use App\Modules\Content\Application\Services\ArticleTaxonomy;
use App\Modules\Content\Domain\Repositories\ArticleRepositoryInterface;
use App\Support\ArticleSlug;
use Illuminate\Support\Collection;
use Illuminate\Http\Response;

class SitemapController extends Controller
{
    public function __construct(
        private readonly ArticleRepositoryInterface $articles,
        private readonly ArticleTaxonomy $taxonomy,
    ) {
    }

    public function index(): Response
    {
        $base = rtrim(config('app.url', 'http://localhost'), '/');
        $items = $this->articles->allPublishedByUser(32);

        $xml = $this->buildSitemapXml($base, $items);

        return response($xml, 200)->header('Content-Type', 'application/xml');
    }

    /**
     * Build sitemap XML without Blade template parsing.
     *
     * @param string $base
     * @param Collection<int, mixed> $items
     * @return string
     */
    private function buildSitemapXml(string $base, Collection $items): string
    {
        // 取所有文章中最新的 updated_at（不是 id 最大那篇），改舊文時首頁 lastmod 才會更新
        $lastmod = $items->max(fn ($article) => $article->updatedAt)?->toIso8601String() ?? now()->toIso8601String();

        $lines = [
            '<?xml version="1.0" encoding="UTF-8"?>',
            '<urlset xmlns="http://www.sitemaps.org/schemas/sitemap/0.9">',
            '  <url>',
            '    <loc>'.$this->xmlEscape($base.'/').'</loc>',
            '    <lastmod>'.$this->xmlEscape($lastmod).'</lastmod>',
            '    <priority>1.00</priority>',
            '  </url>',
        ];

        // 只列有文章的分類；lastmod 取該分類最新的 updated_at
        $byCategory = $items->groupBy(fn ($article) => $this->taxonomy->categoryOf($article->id, $article->seo) ?? '');
        foreach (array_keys(config('categories.categories')) as $category) {
            if (! $byCategory->has($category)) {
                continue;
            }
            $lines[] = '  <url>';
            $lines[] = '    <loc>'.$this->xmlEscape($base.'/category/'.$category).'</loc>';
            $lines[] = '    <lastmod>'.$this->xmlEscape($byCategory->get($category)->max(fn ($article) => $article->updatedAt)->toIso8601String()).'</lastmod>';
            $lines[] = '    <priority>0.60</priority>';
            $lines[] = '  </url>';
        }

        foreach ($items as $article) {
            $slug = ArticleSlug::from($article->slug, $article->title, $article->id);
            $lines[] = '  <url>';
            $lines[] = '    <loc>'.$this->xmlEscape($base.'/article/'.$article->id.'/'.$slug).'</loc>';
            $lines[] = '    <lastmod>'.$this->xmlEscape($article->updatedAt->toIso8601String()).'</lastmod>';
            $lines[] = '    <priority>0.80</priority>';
            $lines[] = '  </url>';
        }

        $lines[] = '</urlset>';

        return implode("\n", $lines);
    }

    /**
     * Escape XML special characters.
     *
     * @param string $value
     * @return string
     */
    private function xmlEscape(string $value): string
    {
        return htmlspecialchars($value, ENT_XML1 | ENT_QUOTES, 'UTF-8');
    }
}
