<?php

namespace Tests\Feature;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

class HomeQueryCountTest extends TestCase
{
    use RefreshDatabase;

    public function test_home_does_not_run_extra_listing_queries(): void
    {
        DB::table('users')->insert([
            'id' => 32, 'name' => 'Roy', 'email' => 'roy@example.com', 'password' => 'x',
            'created_at' => now(), 'updated_at' => now(),
        ]);
        foreach (range(1, 12) as $id) {
            DB::table('articles')->insert([
                'id' => $id, 'user_id' => 32, 'title' => 'Post '.$id, 'slug' => 'post-'.$id,
                'content' => '<p>內文 '.$id.'</p>', 'status' => 1,
                'created_at' => now()->subDays(20 - $id), 'updated_at' => now(),
            ]);
        }

        DB::enableQueryLog();
        $html = $this->get('/')->assertOk()->getContent();
        $count = count(DB::getQueryLog());

        // 分頁 count/select/author 3 個 + 每篇留言 COUNT 10 個 + 分類列 1 個（只取 id、seo）
        $this->assertLessThanOrEqual(14, $count);

        // 側欄已移除：列表由新到舊 10 篇，每篇只出現一次
        $this->assertStringNotContainsString('<aside', $html);
        $this->assertSame(1, substr_count($html, 'class="latest"'));
        $this->assertSame(9, substr_count($html, 'class="article-item row"'));
        $this->assertSame(1, substr_count($html, '>Post 12</a>'));
        $this->assertLessThan(strpos($html, '>Post 11</a>'), strpos($html, '>Post 12</a>'));
    }
}
