<?php

namespace Tests\Feature;

use App\Livewire\CommentPanel;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\RateLimiter;
use Livewire\Features\SupportLockedProperties\CannotUpdateLockedPropertyException;
use Livewire\Livewire;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

class CommentPanelTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        DB::table('users')->insert([
            'id' => 32, 'name' => 'Roy', 'email' => 'roy@example.com', 'password' => 'x',
            'created_at' => now(), 'updated_at' => now(),
        ]);
        foreach ([1 => 1, 2 => 0] as $id => $status) {
            DB::table('articles')->insert([
                'id' => $id, 'user_id' => 32, 'title' => 't'.$id, 'slug' => 't'.$id, 'content' => '<p>c</p>',
                'status' => $status, 'created_at' => now(), 'updated_at' => now(),
            ]);
        }
        DB::table('comments')->insert([
            'id' => 1, 'article_id' => 2, 'user_id' => 32, 'content' => 'secret comment on unpublished article',
            'status' => 1, 'created_at' => now(), 'updated_at' => now(),
        ]);
    }

    public function test_article_id_cannot_be_tampered_with_from_client(): void
    {
        $this->expectException(CannotUpdateLockedPropertyException::class);

        Livewire::test(CommentPanel::class, ['articleId' => 1])->set('articleId', 2);
    }

    public function test_panel_only_lists_comments_of_its_own_article(): void
    {
        Livewire::test(CommentPanel::class, ['articleId' => 1])->assertDontSee('secret comment');
    }

    public function test_invalid_sort_value_falls_back_to_latest(): void
    {
        Livewire::test(CommentPanel::class, ['articleId' => 1])
            ->set('sort', 'DROP TABLE comments')
            ->assertSet('sort', 'latest');
    }

    public function test_submit_is_rate_limited_per_user(): void
    {
        $user = User::query()->findOrFail(32);
        RateLimiter::clear('comment-submit:32');

        $component = Livewire::actingAs($user)->test(CommentPanel::class, ['articleId' => 1]);

        foreach (range(1, 5) as $i) {
            $component->set('content', 'comment number '.$i)->call('submit')->assertHasNoErrors();
        }

        $component->set('content', 'one too many')->call('submit')->assertHasErrors('content');
        $this->assertSame(5, DB::table('comments')->where('article_id', 1)->count());
    }

    /**
     * @return array<string, array{string, string}>
     */
    public static function commentTexts(): array
    {
        return [
            'outer paragraph is removed' => ['<p>謝謝大大分享！！</p>', '<p>謝謝大大分享！！</p>'],
            'plain text' => ['感謝分享', '<p>感謝分享</p>'],
            'code inside paragraph is kept' => ['<p>用 <div> 包，a < b && c</p>', '<p>用 &lt;div&gt; 包，a &lt; b &amp;&amp; c</p>'],
            'code without paragraph is kept' => ['<div> 或 a < b', '<p>&lt;div&gt; 或 a &lt; b</p>'],
            'paragraph in the middle is kept' => ['要用 <p>段落</p> 才對', '<p>要用 &lt;p&gt;段落&lt;/p&gt; 才對</p>'],
            'two paragraphs are kept' => ['<p>一</p><p>二</p>', '<p>&lt;p&gt;一&lt;/p&gt;&lt;p&gt;二&lt;/p&gt;</p>'],
            'pre is not a paragraph' => ['<pre>x</pre>', '<p>&lt;pre&gt;x&lt;/pre&gt;</p>'],
            'script is escaped' => ['<p><script>alert(1)</script></p>', '<p>&lt;script&gt;alert(1)&lt;/script&gt;</p>'],
        ];
    }

    #[DataProvider('commentTexts')]
    public function test_comment_shows_text_without_outer_paragraph_and_stays_escaped(string $stored, string $html): void
    {
        DB::table('comments')->insert([
            'id' => 2, 'article_id' => 1, 'user_id' => 32, 'content' => $stored,
            'status' => 1, 'created_at' => now(), 'updated_at' => now(),
        ]);

        $rendered = Livewire::test(CommentPanel::class, ['articleId' => 1])->assertSeeHtml($html)->html();

        $this->assertStringNotContainsString('<script>alert', $rendered);
        $this->assertSame($stored, DB::table('comments')->where('id', 2)->value('content'));
    }
}
