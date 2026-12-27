<?php

namespace App\Modules\Content\Application\Services;

use App\Modules\Content\Domain\Repositories\ArticleRepositoryInterface;
use Illuminate\Support\Collection;

/**
 * 文章分類與「接著看」的規則：articles.seo 的 category、related 優先，沒有才用 config/categories.php。
 */
class ArticleTaxonomy
{
    private const RELATED_LIMIT = 3;

    public function __construct(private readonly ArticleRepositoryInterface $articles) {}

    /**
     * @return array{slug: string, name: string, description: string}|null
     */
    public function find(string $slug): ?array
    {
        $category = config('categories.categories')[$slug] ?? null;

        return $category === null ? null : [
            'slug' => $slug,
            'name' => $category['name'],
            'description' => $category['description'],
        ];
    }

    /**
     * 單篇文章的分類代號；seo.category 不是有效代號時視同沒填。
     *
     * @param  array<string, mixed>  $seo
     */
    public function categoryOf(int $id, array $seo): ?string
    {
        $categories = config('categories.categories');
        $custom = $seo['category'] ?? null;
        if (is_string($custom) && isset($categories[$custom])) {
            return $custom;
        }

        foreach ($categories as $slug => $category) {
            if (in_array($id, $category['articles'], true)) {
                return $slug;
            }
        }

        return null;
    }

    /**
     * 有已發布文章的分類與其文章 id（新到舊），依設定檔順序。
     *
     * @return Collection<string, array<int, int>>
     */
    public function publishedIdsByCategory(int $userId): Collection
    {
        return $this->groupByCategory($this->articles->publishedSeoByUser($userId));
    }

    /**
     * 「接著看」的文章 id：人工指定 → 同分類編號最接近的 → 最新文章；只含已發布、不含自己、不重複。
     *
     * @param  array<string, mixed>  $seo
     * @return array<int, int>
     */
    public function relatedIds(int $userId, int $id, array $seo): array
    {
        $published = $this->articles->publishedSeoByUser($userId);

        $custom = $seo['related'] ?? null;
        $assigned = is_array($custom) && $custom !== [] ? $custom : (config('categories.related')[$id] ?? []);

        $sameCategory = collect($this->groupByCategory($published)->get($this->categoryOf($id, $seo) ?? '', []))
            ->sortBy(fn (int $candidate) => abs($candidate - $id));

        return collect($assigned)
            ->filter(fn (mixed $candidate) => is_numeric($candidate))
            ->map(fn (mixed $candidate) => (int) $candidate)
            ->concat($sameCategory)
            ->concat($published->keys())
            ->unique()
            ->filter(fn (int $candidate) => $candidate !== $id && $published->has($candidate))
            ->take(self::RELATED_LIMIT)
            ->values()
            ->all();
    }

    /**
     * @param  Collection<int, array<string, mixed>>  $published
     * @return Collection<string, array<int, int>>
     */
    private function groupByCategory(Collection $published): Collection
    {
        $groups = array_fill_keys(array_keys(config('categories.categories')), []);
        foreach ($published as $id => $seo) {
            $slug = $this->categoryOf($id, $seo);
            if ($slug !== null) {
                $groups[$slug][] = $id;
            }
        }

        return collect($groups)->filter();
    }
}
