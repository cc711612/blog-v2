<?php

namespace Tests\Feature;

use App\Livewire\CommentPanel;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Livewire\Livewire;
use Tests\TestCase;

class ArticlePageTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        foreach ([32 => 'Roy', 33 => 'Other'] as $id => $name) {
            DB::table('users')->insert([
                'id' => $id, 'name' => $name, 'email' => $name.'@example.com', 'password' => 'x',
                'created_at' => now(), 'updated_at' => now(),
            ]);
        }
    }

    private function insertArticle(int $id, array $attrs = []): void
    {
        DB::table('articles')->insert($attrs + [
            'id' => $id, 'user_id' => 32, 'title' => 'Post '.$id, 'slug' => 'post-'.$id, 'content' => '<p>內文</p>',
            'status' => 1, 'seo' => null, 'created_at' => '2026-01-02 03:04:05', 'updated_at' => '2026-02-03 04:05:06',
        ]);
    }

    private function insertComment(int $id, int $articleId, int $status = 1): void
    {
        DB::table('comments')->insert([
            'id' => $id, 'article_id' => $articleId, 'user_id' => 32, 'content' => 'comment '.$id,
            'status' => $status, 'created_at' => now(), 'updated_at' => now(),
        ]);
    }

    /**
     * @return array<int, int>
     */
    private function relatedIds(int $id): array
    {
        $html = $this->get("/article/{$id}/post-{$id}")->assertOk()->getContent();
        $section = preg_match('#<section class="related">(.*?)</section>#s', $html, $m) ? $m[1] : '';
        preg_match_all('#/article/(\d+)/#', $section, $m);

        return array_map('intval', $m[1]);
    }

    public function test_article_keeps_the_element_path_used_by_adsense_auto_ads(): void
    {
        $this->insertArticle(95);

        $this->assertMatchesRegularExpression(
            '#<div class="container">\s*<main class="panel">(?:(?!</main>).)*<article class="article-content">#s',
            $this->get('/article/95/post-95')->assertOk()->getContent(),
        );
    }

    public function test_related_uses_config_order_then_fills_unpublished_slots(): void
    {
        foreach ([95, 94, 93, 91, 87, 300] as $id) {
            $this->insertArticle($id);
        }
        $this->assertSame([93, 94, 87], $this->relatedIds(95));

        // 93 下架、94 軟刪除：剩下的指定文章在前，再補同分類編號最接近的，最後才是最新文章
        DB::table('articles')->where('id', 93)->update(['status' => 0]);
        DB::table('articles')->where('id', 94)->update(['deleted_at' => now()]);
        $this->assertSame([87, 91, 300], $this->relatedIds(95));
    }

    public function test_related_from_seo_wins_and_drops_self_duplicates_and_invalid_values(): void
    {
        foreach ([95, 94, 93, 87, 80, 81] as $id) {
            $this->insertArticle($id);
        }
        $this->insertArticle(82, ['user_id' => 33]);
        DB::table('articles')->where('id', 95)->update(['seo' => json_encode(['related' => [95, '80', 80, 'x', null, 82, 999, 81]])]);

        $this->assertSame([80, 81, 94], $this->relatedIds(95));
    }

    public function test_related_for_new_article_picks_nearest_in_category_then_latest(): void
    {
        foreach ([200, 203, 204, 210] as $id) {
            $this->insertArticle($id, ['seo' => json_encode(['category' => 'database'])]);
        }
        $this->insertArticle(220);
        $this->assertSame([204, 200, 210], $this->relatedIds(203));

        // 沒有分類：直接用最新文章
        $this->assertSame([210, 204, 203], $this->relatedIds(220));
    }

    public function test_related_section_is_omitted_when_there_is_no_other_article(): void
    {
        $this->insertArticle(95);

        $this->assertSame([], $this->relatedIds(95));
        $this->get('/article/95/post-95')->assertDontSee('接著看');
    }

    public function test_meta_row_shows_date_only_and_category_link(): void
    {
        $this->insertArticle(95);
        $this->insertArticle(60);

        $this->get('/article/95/post-95')->assertOk()
            ->assertSee('Roy・更新於 <time datetime="2026-02-03">2026-02-03</time>・<a href="'.route('categories.show', ['category' => 'ai']).'">AI</a></p>', false)
            ->assertSee('← 回文章列表');
        $this->get('/article/60/post-60')->assertOk()
            ->assertSee('<time datetime="2026-02-03">2026-02-03</time></p>', false);
    }

    public function test_toc_is_rendered_before_first_h2_and_not_leaked_into_description(): void
    {
        $this->insertArticle(95, ['content' => '<p>開頭</p><h2>一</h2><h2>二</h2><h2>三</h2><h2>四</h2>']);

        $html = $this->get('/article/95/post-95')->assertOk()->getContent();
        $this->assertStringContainsString('<summary>目錄（4 節）</summary>', $html);
        $this->assertLessThan(strpos($html, '<h2 id="s1">'), strpos($html, '<nav class="toc"'));
        $this->assertStringContainsString('<meta name="description" content="開頭一二三四">', $html);
    }

    public function test_without_published_comments_there_is_no_comment_section_nor_livewire(): void
    {
        $this->insertArticle(95);
        $this->insertComment(1, 95, 0);

        $html = $this->get('/article/95/post-95')->assertOk()->getContent();
        $this->assertStringNotContainsString('<section class="comment-panel"', $html);
        $this->assertStringNotContainsString('wire:snapshot', $html);
        $this->assertDoesNotMatchRegularExpression('#<script[^>]+livewire#i', $html);
        $this->assertStringNotContainsString('登入', $html);
    }

    public function test_with_comments_the_section_and_livewire_are_rendered_without_login_text(): void
    {
        $this->insertArticle(95);
        $this->insertComment(1, 95);

        $html = $this->get('/article/95/post-95')->assertOk()
            ->assertSee('<h2>留言</h2>', false)
            ->assertSee('aria-label="搜尋留言"', false)
            ->assertSee('aria-label="留言排序"', false)
            ->assertSee('comment 1')
            ->assertSee('wire:snapshot', false)
            ->assertDontSee('登入')
            ->getContent();
        $this->assertMatchesRegularExpression('#<script[^>]+livewire#i', $html);
    }

    public function test_comment_search_without_match_keeps_section_and_shows_message(): void
    {
        $this->insertArticle(95);
        $this->insertComment(1, 95);

        Livewire::test(CommentPanel::class, ['articleId' => 95])
            ->assertDontSee('找不到留言')
            ->set('search', 'no-such-comment')
            ->assertSee('找不到留言')
            ->assertSee('留言排序')
            ->assertDontSee('comment 1')
            ->set('search', '')
            ->assertSee('comment 1');
    }
}
