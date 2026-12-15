<?php

namespace App\Support;

use Symfony\Component\HtmlSanitizer\HtmlSanitizer;
use Symfony\Component\HtmlSanitizer\HtmlSanitizerConfig;

/** Cleans rich text from the editor before it is saved and shown. */
class Html
{
    /** Hosts whose video players may be embedded. */
    public const EMBED_HOSTS = ['www.youtube.com', 'youtube.com', 'www.youtube-nocookie.com', 'youtube-nocookie.com', 'player.vimeo.com'];

    public static function clean(?string $html): string
    {
        if ($html === null || trim($html) === '') {
            return '';
        }

        $config = (new HtmlSanitizerConfig)
            ->allowSafeElements()
            ->allowElement('a', ['href', 'title', 'target'])
            ->allowElement('img', ['src', 'alt', 'title', 'width', 'height'])
            ->allowElement('iframe', ['src', 'width', 'height', 'allowfullscreen'])
            ->allowElement('div', ['data-youtube-video'])
            ->allowLinkSchemes(['https', 'http', 'mailto', 'tel'])
            ->allowMediaSchemes(['https', 'http'])
            ->allowRelativeLinks()
            ->allowRelativeMedias()
            ->forceAttribute('a', 'rel', 'noopener noreferrer nofollow')
            ->withMaxInputLength(500_000);

        $clean = (new HtmlSanitizer($config))->sanitize($html);

        // Only embed players from known video sites.
        return preg_replace_callback('#<iframe\b[^>]*>.*?</iframe>#is', function ($m) {
            if (preg_match('#\ssrc="([^"]+)"#i', $m[0], $src)) {
                $host = strtolower((string) parse_url(html_entity_decode($src[1]), PHP_URL_HOST));
                if (in_array($host, self::EMBED_HOSTS, true)) {
                    return $m[0];
                }
            }

            return '';
        }, $clean) ?? '';
    }

    /** Plain text of some HTML, for excerpts and reading time. */
    public static function text(?string $html): string
    {
        $text = html_entity_decode(strip_tags(preg_replace('#<(br|/p|/h\d|/li|/blockquote)[^>]*>#i', "$0\n", (string) $html)), ENT_QUOTES | ENT_HTML5);

        return trim(preg_replace("/[ \t]+/", ' ', $text));
    }
}
