<?php

namespace App\Services\Discovery;

/**
 * First, cheap pass over a page's links before any AI sees them. Pure PHP: no AI,
 * no network. It keeps links on the same site that could plausibly lead to a
 * scholarship page and drops the obvious noise (news, alumni stories, files,
 * the same page in other languages, login pages...).
 */
class LinkFilter
{
    /** Most links handed on per page, so the AI prompt stays small. */
    public const MAX_LINKS = 80;

    /** Path words that almost never lead to a scholarship's rules. */
    private const NOISE = '#/(news|berita|artikel|articles?|blog|press|media|events?|agenda|kegiatan|gallery|galeri|foto|photos?|videos?|alumni|stories|story|kisah|testimoni\w*|grantee-stories|awardee|tag|tags|author|search|cari|login|signin|sign-in|register|daftar-akun|logout|cart|privacy|cookie\w*|sitemap|accessibility|careers?|karir|lowongan|tender|pengadaan|ppid|wp-admin|wp-login|feed|rss)(/|$|[-_?])#i';

    /** Files we cannot read as web pages. PDFs are reported separately by the caller. */
    private const FILE = '#\.(jpe?g|png|gif|webp|svg|ico|zip|rar|7z|docx?|xlsx?|pptx?|mp4|mp3|avi|mov|css|js|xml|json)$#i';

    /** A path that starts with a language code, e.g. /de/, /pt-br/. */
    private const LANGUAGE = '#^/([a-z]{2}(?:-[a-z]{2})?)(/|$)#i';

    /**
     * @return list<array{url: string, text: string}>
     */
    public function candidates(string $pageUrl, string $html): array
    {
        $page = parse_url($pageUrl);
        $host = $this->bareHost($page['host'] ?? '');
        $pageLanguage = $this->language($page['path'] ?? '/');
        $self = $this->normalize($pageUrl);

        preg_match_all('#<a\b[^>]*?\bhref\s*=\s*(["\'])(.*?)\1[^>]*>(.*?)</a>#is', $html, $matches, PREG_SET_ORDER);

        $links = [];
        foreach ($matches as [, , $href, $inner]) {
            $url = $this->resolve($pageUrl, html_entity_decode(trim($href), ENT_QUOTES | ENT_HTML5, 'UTF-8'));
            if ($url === null) {
                continue;
            }

            $parts = parse_url($url);
            $path = $parts['path'] ?? '/';

            if ($this->bareHost($parts['host'] ?? '') !== $host
                || preg_match(self::NOISE, $path)
                || preg_match(self::FILE, $path)) {
                continue;
            }

            if ($this->otherLanguage($this->language($path), $pageLanguage)) {
                continue;
            }

            $key = $this->normalize($url);
            if ($key === $self || isset($links[$key])) {
                continue;
            }

            $text = trim(preg_replace('/\s+/u', ' ', html_entity_decode(strip_tags($inner), ENT_QUOTES | ENT_HTML5, 'UTF-8')) ?? '');
            $links[$key] = ['url' => $url, 'text' => mb_substr($text, 0, 80)];

            if (count($links) >= self::MAX_LINKS) {
                break;
            }
        }

        return array_values($links);
    }

    /** Absolute http(s) URL without the #fragment, or null for mailto:, javascript:, etc. */
    public function resolve(string $base, string $href): ?string
    {
        if ($href === '' || str_starts_with($href, '#') || preg_match('#^(mailto|tel|javascript|data|whatsapp|sms):#i', $href)) {
            return null;
        }

        $href = preg_replace('/#.*$/', '', $href) ?? $href;
        $b = parse_url($base);
        if (! isset($b['scheme'], $b['host'])) {
            return null;
        }
        $origin = $b['scheme'].'://'.$b['host'].(isset($b['port']) ? ':'.$b['port'] : '');

        if (preg_match('#^[a-z][a-z0-9+.-]*:#i', $href)) {
            $url = $href;
        } elseif (str_starts_with($href, '//')) {
            $url = $b['scheme'].':'.$href;
        } elseif (str_starts_with($href, '/')) {
            $url = $origin.$href;
        } elseif (str_starts_with($href, '?')) {
            $url = $origin.($b['path'] ?? '/').$href;
        } else {
            $dir = preg_replace('#/[^/]*$#', '/', $b['path'] ?? '/') ?: '/';
            $url = $origin.$dir.$href;
        }

        $parts = parse_url($url);
        if ($parts === false || ! in_array(strtolower($parts['scheme'] ?? ''), ['http', 'https'], true) || empty($parts['host'])) {
            return null;
        }

        // Clean "/a/./b/../c" into "/a/c".
        $segments = [];
        foreach (explode('/', $parts['path'] ?? '/') as $segment) {
            if ($segment === '..') {
                array_pop($segments);
            } elseif ($segment !== '.') {
                $segments[] = $segment;
            }
        }
        $path = '/'.ltrim(implode('/', $segments), '/');

        return strtolower($parts['scheme']).'://'.$parts['host'].(isset($parts['port']) ? ':'.$parts['port'] : '')
            .$path.(isset($parts['query']) ? '?'.$parts['query'] : '');
    }

    /** "www.daad.de" and "daad.de" count as the same site. */
    private function bareHost(string $host): string
    {
        return preg_replace('/^www\./', '', strtolower($host)) ?? '';
    }

    /**
     * True for the same content in another language. When the start page has no
     * language in its path, English and Indonesian versions are still kept.
     */
    private function otherLanguage(?string $link, ?string $page): bool
    {
        if ($link === null) {
            return false;
        }

        return $page === null ? ! in_array($link, ['en', 'id'], true) : $link !== $page;
    }

    private function language(string $path): ?string
    {
        return preg_match(self::LANGUAGE, $path, $m) ? strtolower($m[1]) : null;
    }

    /** Same page with or without "www.", a trailing slash or a ?lang= switch. */
    private function normalize(string $url): string
    {
        $p = parse_url($url);
        parse_str($p['query'] ?? '', $query);
        unset($query['lang'], $query['language'], $query['hl'], $query['locale']);
        ksort($query);

        return $this->bareHost($p['host'] ?? '').rtrim($p['path'] ?? '/', '/').($query !== [] ? '?'.http_build_query($query) : '');
    }
}
