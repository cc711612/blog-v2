<?php

namespace App\Support;

/**
 * 留言顯示用文字：部分舊留言存成 <p>…</p>，顯示時去掉這一層外框。
 *
 * 只認「整則剛好是一個 <p>…</p>」；其他像標籤的文字可能是在討論程式碼，一律保留。
 * 回傳值仍是未跳脫的純文字，輸出時要用 {{ }}。
 */
class CommentText
{
    public static function display(string $content): string
    {
        return preg_match('#^\s*<p>((?:(?!</?p\b).)+)</p>\s*$#isu', $content, $matches) === 1 ? $matches[1] : $content;
    }
}
