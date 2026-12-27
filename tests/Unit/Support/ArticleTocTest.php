<?php

namespace Tests\Unit\Support;

use App\Support\ArticleToc;
use PHPUnit\Framework\TestCase;

class ArticleTocTest extends TestCase
{
    public function test_three_headings_leave_html_untouched(): void
    {
        $html = '<p>a<br />b</p><h2>1</h2><h2>2</h2><h2>3</h2><h2> </h2><h3>x</h3>';

        $this->assertSame($html, ArticleToc::apply($html));
        $this->assertSame('', ArticleToc::apply(''));
    }

    public function test_four_headings_get_toc_before_first_h2(): void
    {
        $html = ArticleToc::apply('<p>前文</p><h2>甲</h2><h3>小節</h3><h2>乙 <code>x</code></h2><h2>丙</h2><h2>丁</h2><p>完</p>');

        $this->assertSame(
            '<p>前文</p><nav class="toc" aria-label="目錄"><details><summary>目錄（4 節）</summary><ol>'
            .'<li><a href="#s1">甲</a></li><li><a href="#s2">乙 x</a></li><li><a href="#s3">丙</a></li><li><a href="#s4">丁</a></li>'
            .'</ol></details></nav><h2 id="s1">甲</h2><h3>小節</h3><h2 id="s2">乙 <code>x</code></h2><h2 id="s3">丙</h2><h2 id="s4">丁</h2><p>完</p>',
            $html,
        );
    }

    public function test_repeated_titles_and_existing_ids_stay_unique(): void
    {
        $html = ArticleToc::apply(
            '<p id="s2">占用</p><h2 id="intro">重複</h2><h2>重複</h2><h2 id="intro">重複</h2><h2 id="中文 錨點">重複</h2>'
        );

        preg_match_all('/<h2 id="([^"]+)"/', $html, $ids);
        $this->assertSame(['intro', 's2-2', 's3', '中文 錨點'], $ids[1]);
        preg_match_all('/<a href="#([^"]+)">重複</', $html, $links);
        $this->assertSame($ids[1], array_map('rawurldecode', $links[1]));
    }

    public function test_titles_and_ids_are_escaped(): void
    {
        $html = ArticleToc::apply(
            '<h2 id="a&quot;onclick=&quot;x">&lt;script&gt;alert(1)&lt;/script&gt; &amp; B</h2><h2>2</h2><h2>3</h2><h2>4</h2>'
        );

        $this->assertStringNotContainsString('<script', $html);
        $this->assertStringContainsString('<a href="#a%22onclick%3D%22x">&lt;script&gt;alert(1)&lt;/script&gt; &amp; B</a>', $html);
        $this->assertStringNotContainsString('" onclick', $html);
        $this->assertStringContainsString('id=\'a"onclick="x\'', $html);
    }

    public function test_code_and_entities_survive(): void
    {
        $code = '<pre><code class="language-php">&lt;?php $a = 1 &amp;&amp; 2;'."\n\n".'    // 中文 &nbsp;</code></pre>';
        $html = ArticleToc::apply($code.str_repeat('<h2>t</h2>', 4));

        $this->assertStringContainsString('&lt;?php $a = 1 &amp;&amp; 2;'."\n\n"."    // 中文 \u{00A0}</code></pre>", $html);
    }
}
