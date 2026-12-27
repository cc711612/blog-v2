<?php

namespace Tests\Feature;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

class CategoryPageTest extends TestCase
{
    use RefreshDatabase;

    /** 規格第 4 節各分類篇數；另有 60 不歸類，共 42 篇 */
    private const COUNTS = ['ai' => 6, 'laravel' => 12, 'ops' => 8, 'deploy' => 7, 'database' => 4, 'network' => 4];

    protected function setUp(): void
    {
        parent::setUp();
        config(['app.url' => 'https://blog.test']);

        DB::table('users')->insert([
            'id' => 32, 'name' => 'Roy', 'email' => 'roy@example.com', 'password' => 'x',
            'created_at' => now(), 'updated_at' => now(),
        ]);
    }

    private function insertArticle(int $id, array $attrs = []): void
    {
        DB::table('articles')->insert($attrs + [
            'id' => $id, 'user_id' => 32, 'title' => 'Post '.$id, 'slug' => 'post-'.$id, 'content' => '<p>內文</p>',
            'status' => 1, 'seo' => null, 'created_at' => '2026-01-02 03:04:05', 'updated_at' => '2026-02-03 04:05:06',
        ]);
    }

    private function insertAllConfiguredArticles(): void
    {
        foreach ([...array_merge(...array_column(config('categories.categories'), 'articles')), 60] as $id) {
            $this->insertArticle($id);
        }
    }

    /**
     * @return array<int, int> 列表上的文章 id
     */
    private function listedIds(string $html): array
    {
        preg_match_all('#<h2>\s*<a href="[^"]*/article/(\d+)/#', $html, $m);

        return array_map('intval', $m[1]);
    }

    public function test_config_covers_42_articles_without_overlap_and_related_lists_are_valid(): void
    {
        $ids = array_merge(...array_values(array_column(config('categories.categories'), 'articles')));
        $this->assertSame(self::COUNTS, array_map(fn (array $c) => count($c['articles']), config('categories.categories')));
        $this->assertCount(41, array_unique($ids));

        $all = [...$ids, 60];
        $this->assertEqualsCanonicalizing($all, array_keys(config('categories.related')));
        foreach (config('categories.related') as $id => $related) {
            $this->assertCount(3, array_unique($related));
            $this->assertNotContains($id, $related);
            $this->assertSame([], array_diff($related, $all));
        }
    }

    public function test_each_category_lists_its_articles_across_pages(): void
    {
        $this->insertAllConfiguredArticles();

        foreach (self::COUNTS as $slug => $count) {
            $category = config("categories.categories.{$slug}");
            $html = $this->get("/category/{$slug}")->assertOk()
                ->assertSee('<h1>'.$category['name'].'</h1>', false)
                ->assertSee('<title>'.$category['name'].'文章｜Roy 的技術筆記</title>', false)
                ->assertSee('<meta name="description" content="'.$category['description'].'">', false)
                ->assertSee('<link rel="canonical" href="'.route('categories.show', ['category' => $slug]).'">', false)
                ->assertDontSee('noindex')
                ->getContent();
            $this->assertMatchesRegularExpression('#<a href="[^"]*/category/'.$slug.'"\s+aria-current="page"\s*>#', $html);
            $this->assertSame(1, substr_count($html, 'aria-current="page"'));

            $ids = $this->listedIds($html);
            if ($count > 10) {
                $second = $this->get("/category/{$slug}?page=2")->assertOk()
                    ->assertSee('<title>'.$category['name'].'文章 第 2 頁｜Roy 的技術筆記</title>', false)
                    ->assertSee('<link rel="canonical" href="'.route('categories.show', ['category' => $slug, 'page' => 2]).'">', false)
                    ->getContent();
                $this->assertStringContainsString('/category/'.$slug.'?page=2"', $html);
                $ids = [...$ids, ...$this->listedIds($second)];
            }
            $this->assertSame($category['articles'], $ids);
        }
    }

    public function test_unknown_empty_and_out_of_range_category_pages_return_404(): void
    {
        $this->insertArticle(95);

        $this->get('/category/ai')->assertOk();
        $this->get('/category/ai?page=2')->assertNotFound();
        $this->get('/category/nope')->assertNotFound();
        $this->get('/category/network')->assertNotFound();
        $this->get('/category/ai/extra')->assertNotFound();
    }

    public function test_navigation_hides_empty_categories_and_marks_all_as_current_on_home(): void
    {
        $this->insertArticle(95);
        $this->insertArticle(92, ['status' => 0]);

        $html = $this->get('/')->assertOk()->getContent();
        $this->assertStringContainsString('/category/ai"', $html);
        $this->assertStringNotContainsString('/category/network"', $html);
        $this->assertMatchesRegularExpression('#aria-current="page"\s*>全部</a>#', $html);

        // 搜尋結果不屬於任何一個分類
        $this->assertStringNotContainsString('aria-current="page"', $this->get('/article?search=Post')->assertOk()->getContent());
    }

    public function test_seo_category_overrides_config_and_invalid_value_falls_back(): void
    {
        $this->insertArticle(95, ['seo' => json_encode(['category' => 'network'])]);
        $this->insertArticle(94, ['seo' => json_encode(['category' => '<script>'])]);
        $this->insertArticle(200, ['seo' => json_encode(['category' => 'network'])]);

        $this->assertSame([200, 95], $this->listedIds($this->get('/category/network')->getContent()));
        $this->assertSame([94], $this->listedIds($this->get('/category/ai')->getContent()));
        $this->get('/article/94/post-94')->assertOk()->assertDontSee('<script>"', false)->assertSee('/category/ai">AI</a>', false);
    }

    public function test_sitemap_lists_home_categories_and_articles(): void
    {
        $this->insertAllConfiguredArticles();
        DB::table('articles')->where('id', 81)->update(['updated_at' => '2026-05-05 00:00:00']);

        $xml = simplexml_load_string($this->get('/sitemap.xml')->assertOk()->getContent());
        $locs = [];
        foreach ($xml->url as $url) {
            $locs[(string) $url->loc] = (string) $url->lastmod;
        }

        $this->assertCount(49, $locs);
        foreach (array_keys(self::COUNTS) as $slug) {
            $this->assertArrayHasKey('https://blog.test/category/'.$slug, $locs);
        }
        $this->assertSame('2026-05-05T00:00:00+08:00', $locs['https://blog.test/category/network']);
        $this->assertSame('2026-02-03T04:05:06+08:00', $locs['https://blog.test/category/ai']);
    }

    public function test_sitemap_skips_categories_without_articles(): void
    {
        $this->insertArticle(95);

        $this->assertSame(1, substr_count($this->get('/sitemap.xml')->getContent(), '/category/'));
    }

    public function test_card_hides_zero_comments_and_leading_foreword(): void
    {
        $this->insertArticle(95, ['content' => '<h2>前言</h2><p>第一句提到前言兩字。</p>']);
        $this->insertArticle(94);
        DB::table('comments')->insert([
            ['id' => 1, 'article_id' => 94, 'user_id' => 32, 'content' => 'a', 'status' => 1, 'created_at' => now(), 'updated_at' => now()],
            ['id' => 2, 'article_id' => 94, 'user_id' => 32, 'content' => 'b', 'status' => 0, 'created_at' => now(), 'updated_at' => now()],
        ]);

        $html = $this->get('/')->assertOk()->getContent();
        $this->assertStringContainsString('<p>第一句提到前言兩字。</p>', $html);
        $this->assertSame(1, substr_count($html, '則留言'));
        $this->assertStringContainsString('</time>・1 則留言', $html);
        $this->assertStringNotContainsString('comments', $html);
    }

    public function test_card_excerpt_is_escaped_exactly_once(): void
    {
        $this->insertArticle(95, ['content' => '<p>N+1 &lt;script&gt;alert(1)&lt;/script&gt; &amp; B</p>']);

        $this->get('/')->assertOk()->assertSee('<p>N+1 &lt;script&gt;alert(1)&lt;/script&gt; &amp; B</p>', false);
    }

    public function test_empty_search_message_escapes_keyword(): void
    {
        $this->get('/article?search='.urlencode('<b>x</b>'))->assertOk()
            ->assertSee('找不到和「&lt;b&gt;x&lt;/b&gt;」有關的文章。換個關鍵字，或從上面的分類找。', false)
            ->assertDontSee('<b>x</b>', false);
    }
}
