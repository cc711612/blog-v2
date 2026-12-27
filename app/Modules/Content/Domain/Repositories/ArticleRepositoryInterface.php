<?php

namespace App\Modules\Content\Domain\Repositories;

use App\Modules\Content\Domain\Entities\ArticleEntity;
use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\Support\Collection;

/**
 * Contract for article persistence operations.
 */
interface ArticleRepositoryInterface
{
    /**
     * Paginate published articles for a specific user.
     *
     * @param int $userId
     * @param int $page
     * @param int $perPage
     * @param string $search
     * @param  array<int, int>|null  $ids  只列這些文章；null 表示不限制
     * @return LengthAwarePaginator
     */
    public function paginatePublishedByUser(int $userId, int $page, int $perPage, string $search = '', ?array $ids = null): LengthAwarePaginator;

    /**
     * Find one published article by id.
     *
     * @param int $id
     * @return ArticleEntity|null
     */
    public function findPublishedById(int $id): ?ArticleEntity;

    /**
     * Return all published articles for a specific user.
     *
     * @param int $userId
     * @return Collection<int, ArticleEntity>
     */
    public function allPublishedByUser(int $userId): Collection;

    /**
     * Return the latest published articles for a specific user, limited in the query.
     *
     * @param int $userId
     * @param int $limit
     * @return Collection<int, ArticleEntity>
     */
    public function latestPublishedByUser(int $userId, int $limit): Collection;

    /**
     * Return published articles by ids, in the given order. Unknown or unpublished ids are skipped.
     *
     * @param int $userId
     * @param  array<int, int>  $ids
     * @return Collection<int, ArticleEntity>
     */
    public function publishedByIds(int $userId, array $ids): Collection;

    /**
     * Return the seo array of every published article keyed by article id, newest first (no content loaded).
     *
     * @param int $userId
     * @return Collection<int, array<string, mixed>>
     */
    public function publishedSeoByUser(int $userId): Collection;
}
