<?php

namespace App\Services\AI;

use Illuminate\Support\Facades\Http;
use RuntimeException;

/**
 * Downloads a public web page (e.g. the product page on the brand's website) and returns its readable text.
 * Only public http(s) addresses are allowed, so admins cannot make the server call internal services.
 */
class PageTextFetcher
{
    public const MAX_CHARS = 12000;

    /**
     * @throws RuntimeException
     */
    public function fetch(string $url): string
    {
        $this->assertPublicUrl($url);

        try {
            $response = Http::timeout(20)
                ->withOptions(['allow_redirects' => ['max' => 3, 'protocols' => ['http', 'https']]])
                ->withHeaders(['User-Agent' => 'Mozilla/5.0 (compatible; StoreSpecsBot/1.0)', 'Accept' => 'text/html'])
                ->get($url);
        } catch (\Throwable) {
            throw new RuntimeException('Could not open that page. Check the link and try again.');
        }

        if ($response->failed()) {
            throw new RuntimeException('The page answered with HTTP ' . $response->status() . '.');
        }

        $text = $this->toText($response->body());

        if (mb_strlen($text) < 50) {
            throw new RuntimeException('No readable text was found on that page.');
        }

        return mb_substr($text, 0, self::MAX_CHARS);
    }

    public function toText(string $html): string
    {
        $html = preg_replace('#<(script|style|noscript|svg|iframe|header|footer|nav)\b[^>]*>.*?</\1>#is', ' ', $html) ?? $html;
        $html = preg_replace('#<(br|/p|/div|/li|/tr|/h[1-6]|/td|/th|/dt|/dd)\b[^>]*>#i', "$0\n", $html) ?? $html;
        $text = html_entity_decode(strip_tags($html), ENT_QUOTES | ENT_HTML5, 'UTF-8');
        $text = preg_replace("/[ \t\x{00A0}]+/u", ' ', $text) ?? $text;
        $text = preg_replace("/\s*\n\s*/", "\n", $text) ?? $text;

        return trim($text);
    }

    /**
     * @throws RuntimeException
     */
    public function assertPublicUrl(string $url): void
    {
        $parts = parse_url($url);
        $scheme = strtolower($parts['scheme'] ?? '');
        $host = $parts['host'] ?? '';

        if (! in_array($scheme, ['http', 'https'], true) || $host === '' || isset($parts['user'])) {
            throw new RuntimeException('Please enter a full http:// or https:// link.');
        }

        $ips = filter_var($host, FILTER_VALIDATE_IP) ? [$host] : (gethostbynamel($host) ?: []);

        if ($ips === []) {
            throw new RuntimeException('That website address could not be found.');
        }

        foreach ($ips as $ip) {
            if (! filter_var($ip, FILTER_VALIDATE_IP, FILTER_FLAG_NO_PRIV_RANGE | FILTER_FLAG_NO_RES_RANGE)) {
                throw new RuntimeException('Only public websites can be used.');
            }
        }
    }
}
