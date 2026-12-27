<?php

namespace App\Support;

use DOMDocument;
use DOMElement;
use DOMXPath;

/**
 * 替文章 HTML 加上目錄：H2 補上不重複的 id，並在第一個 H2 前插入可收合的目錄。
 *
 * 輸入必須是 ArticleHtmlSanitizer::clean() 之後的 HTML。用 DOM 建立節點，標題與錨點由序列化時跳脫。
 */
class ArticleToc
{
    private const MIN_HEADINGS = 4;

    public static function apply(string $html): string
    {
        if (trim($html) === '') {
            return $html;
        }

        $dom = new DOMDocument;
        $previous = libxml_use_internal_errors(true);
        // XML 宣告只用來告訴 libxml 內容是 UTF-8；section、figure 等 HTML5 標籤的警告可以忽略
        $dom->loadHTML('<?xml encoding="UTF-8"><html><body>'.$html.'</body></html>', LIBXML_COMPACT | LIBXML_PARSEHUGE);
        libxml_clear_errors();
        libxml_use_internal_errors($previous);

        $xpath = new DOMXPath($dom);
        /** @var array<int, DOMElement> $headings */
        $headings = array_values(array_filter(
            iterator_to_array($xpath->query('//h2')),
            fn (DOMElement $heading) => self::label($heading) !== '',
        ));
        if (count($headings) < self::MIN_HEADINGS) {
            return $html;
        }

        self::assignIds($headings, $xpath);
        $headings[0]->parentNode->insertBefore(self::buildToc($dom, $headings), $headings[0]);

        $output = '';
        foreach ($dom->getElementsByTagName('body')->item(0)->childNodes as $node) {
            $output .= $dom->saveHTML($node);
        }

        return $output;
    }

    /**
     * 既有 id 若是文件中第一個出現的就保留（舊錨點不失效），其餘補 s1、s2…，避開已使用的 id。
     *
     * @param  array<int, DOMElement>  $headings
     */
    private static function assignIds(array $headings, DOMXPath $xpath): void
    {
        $owners = [];
        foreach ($xpath->query('//*[@id]') as $element) {
            $owners[$element->getAttribute('id')] ??= $element;
        }

        foreach ($headings as $index => $heading) {
            $id = $heading->getAttribute('id');
            if ($id !== '' && $owners[$id]->isSameNode($heading)) {
                continue;
            }

            $base = $id = 's'.($index + 1);
            for ($suffix = 2; isset($owners[$id]); $suffix++) {
                $id = $base.'-'.$suffix;
            }
            $owners[$id] = $heading;
            $heading->setAttribute('id', $id);
        }
    }

    /**
     * @param  array<int, DOMElement>  $headings
     */
    private static function buildToc(DOMDocument $dom, array $headings): DOMElement
    {
        $list = $dom->createElement('ol');
        foreach ($headings as $heading) {
            $link = $dom->createElement('a');
            $link->setAttribute('href', '#'.rawurlencode($heading->getAttribute('id')));
            $link->appendChild($dom->createTextNode(self::label($heading)));
            $list->appendChild($dom->createElement('li'))->appendChild($link);
        }

        $details = $dom->createElement('details');
        $details->appendChild($dom->createElement('summary', '目錄（'.count($headings).' 節）'));
        $details->appendChild($list);

        $nav = $dom->createElement('nav');
        $nav->setAttribute('class', 'toc');
        $nav->setAttribute('aria-label', '目錄');
        $nav->appendChild($details);

        return $nav;
    }

    private static function label(DOMElement $heading): string
    {
        return trim((string) preg_replace('/\s+/u', ' ', $heading->textContent));
    }
}
