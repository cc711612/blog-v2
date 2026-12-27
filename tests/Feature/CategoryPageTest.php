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
        preg_match_all('#<h2>\s*<a class="cover" href="[^"]*/article/(\d+)/#', $html, $m);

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
            // 分類列一個；超過一頁時，分頁列的目前頁也有一個
            $this->assertSame($count > 10 ? 2 : 1, substr_count($html, 'aria-current="page"'));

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

    public function test_latest_hides_leading_foreword_and_rows_hide_zero_comments(): void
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
        $this->assertStringContainsString('<span class="row-replies">1 則留言</span>', $html);
        $this->assertStringNotContainsString('comments', $html);
    }

    public function test_latest_excerpt_is_escaped_exactly_once(): void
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

    /**
     * @return array<int, string> 年份與文章標題，依畫面順序
     */
    private function sequence(string $url): array
    {
        preg_match_all('#<p class="year">(\d+)</p>|<a class="cover"[^>]*>([^<]*)</a>#', $this->get($url)->assertOk()->getContent(), $m, PREG_SET_ORDER);

        return array_map(fn (array $row) => $row[2] ?? $row[1], $m);
    }

    public function test_year_is_inserted_when_it_changes_and_always_leads_except_on_home(): void
    {
        foreach ([95 => '2026-03-01', 94 => '2026-02-01', 93 => '2025-12-31', 91 => '2025-01-01', 87 => '2023-05-05'] as $id => $date) {
            $this->insertArticle($id, ['created_at' => $date.' 00:00:00']);
        }

        $this->assertSame(['Post 95', 'Post 94', '2025', 'Post 93', 'Post 91', '2023', 'Post 87'], $this->sequence('/'));
        $withYear = ['2026', 'Post 95', 'Post 94', '2025', 'Post 93', 'Post 91', '2023', 'Post 87'];
        $this->assertSame($withYear, $this->sequence('/category/ai'));
        $this->assertSame($withYear, $this->sequence('/article?search=Post'));
        // 年份不是標題標籤
        $this->assertDoesNotMatchRegularExpression('#<h\d[^>]*>\s*2025#', $this->get('/')->getContent());
    }

    public function test_year_leads_second_page_even_when_same_as_first_page(): void
    {
        foreach (range(101, 112) as $id) {
            $this->insertArticle($id);
        }

        $this->assertSame('2026', $this->sequence('/article?page=2')[0]);
        $this->assertNotContains('2026', $this->sequence('/'));
    }

    public function test_leading_bracket_is_removed_only_in_lists_and_only_with_category(): void
    {
        $this->insertArticle(95, ['title' => '【AI】第一篇【保留】', 'created_at' => '2026-01-04 00:00:00']);
        $this->insertArticle(94, ['title' => ' 【AI】 第二篇', 'created_at' => '2026-01-03 00:00:00']);
        $this->insertArticle(93, ['title' => '【只有括號】', 'created_at' => '2026-01-02 00:00:00']);
        $this->insertArticle(60, ['title' => '【API】無分類', 'created_at' => '2026-01-01 00:00:00']);

        $this->assertSame(['第一篇【保留】', '第二篇', '【只有括號】', '【API】無分類'], $this->sequence('/'));

        $this->get('/article/95/post-95')->assertOk()
            ->assertSee('<h1>【AI】第一篇【保留】</h1>', false)
            ->assertSee('<title>【AI】第一篇【保留】</title>', false)
            ->assertSee('"headline":"【AI】第一篇【保留】"', false);
        $this->assertSame(['【只有括號】', '第二篇', '【API】無分類'], $this->sequence('/article/95/post-95'));
        $this->get('/feed.xml')->assertOk()->assertSee('【AI】第一篇【保留】');
    }

    public function test_title_with_only_bracket_and_unicode_spaces_keeps_original_in_lists_and_related(): void
    {
        $this->insertArticle(95, ['title' => '主文', 'created_at' => '2026-01-05 00:00:00']);
        $this->insertArticle(94, ['title' => "【只有】\u{3000}", 'created_at' => '2026-01-04 00:00:00']);
        $this->insertArticle(93, ['title' => "【只有】\u{200B}\u{00A0}", 'created_at' => '2026-01-03 00:00:00']);
        $this->insertArticle(87, ['title' => "\u{3000}【AI】\u{3000}標題", 'created_at' => '2026-01-02 00:00:00']);

        $expected = ["【只有】\u{3000}", "【只有】\u{200B}\u{00A0}", '標題'];
        $this->assertSame(['主文', ...$expected], $this->sequence('/'));
        $this->assertSame(['2026', '主文', ...$expected], $this->sequence('/category/ai'));
        $this->assertEqualsCanonicalizing($expected, $this->sequence('/article/95/post-95'));
    }

    public function test_row_shows_category_text_and_omits_it_without_category(): void
    {
        $this->insertArticle(95);
        $this->insertArticle(94);
        $this->insertArticle(60);

        $html = $this->get('/')->assertOk()
            ->assertSee('最新 · <time datetime="2026-01-02">2026-01-02</time> · AI</div>', false)
            ->assertSee('<time datetime="2026-01-02">01-02</time>', false)
            ->getContent();
        $this->assertSame(2, substr_count($html, 'class="article-item row"'));
        $this->assertSame(1, substr_count($html, '<span class="row-category">AI</span>'));
    }

    public function test_only_first_page_of_home_uses_large_header_and_every_page_has_one_h1(): void
    {
        foreach ([...range(101, 111), 95] as $id) {
            $this->insertArticle($id);
        }
        $intro = '我是 Roy，寫後端，也自己顧主機。這裡記我踩過的坑，還有正在用的 AI 工具。';

        foreach (['/', '/article'] as $url) {
            $html = $this->get($url)->assertOk()->assertSee($intro)->assertSee('<h1>Roy 的技術筆記</h1>', false)->getContent();
            $this->assertStringContainsString('<header class="top top-home">', $html);
            $this->assertStringNotContainsString('class="brand"', $html);
            $this->assertSame(1, substr_count($html, 'class="latest"'));
            $this->assertSame(1, substr_count($html, '<h1'));
            $this->assertStringNotContainsString($intro, substr($html, 0, strpos($html, '<body')));
        }
        $small = [
            '/article?page=2' => '文章列表 第 2 頁', '/category/ai' => 'AI',
            '/article?search='.urlencode('<Post>') => '搜尋：&lt;Post&gt;', '/article/95/post-95' => 'Post 95',
        ];
        foreach ($small as $url => $h1) {
            $html = $this->get($url)->assertOk()->assertDontSee($intro)->assertSee('<h1>'.$h1.'</h1>', false)->getContent();
            $this->assertStringContainsString('<a class="brand" href="'.route('home').'">', $html);
            $this->assertStringNotContainsString('class="latest"', $html);
            $this->assertSame(1, substr_count($html, '<h1'));
            $this->assertSame(1, substr_count($html, 'id="themeToggle"'));
        }
    }

    public function test_pager_marks_current_page_and_search_keeps_keyword(): void
    {
        foreach (range(101, 112) as $id) {
            $this->insertArticle($id);
        }

        $html = $this->get('/article?search=Post&page=2')->assertOk()->assertSee('value="Post"', false)->getContent();
        preg_match_all('#<a\s+aria-current="page"\s+href="([^"]*)"\s*>(\d+)</a>#', $html, $m);
        $this->assertSame(['2'], $m[2]);
        $this->assertStringContainsString('search=Post', html_entity_decode($m[1][0]));
    }

    public function test_only_collapsed_empty_ad_slots_are_hidden(): void
    {
        $html = $this->get('/')->assertOk()->getContent();

        $this->assertStringContainsString('ins.adsbygoogle[data-ad-status="unfilled"][style*="width: 0px"] > div { display: none !important; }', $html);
        $this->assertSame(1, substr_count($html, 'adsbygoogle'));
    }
}
