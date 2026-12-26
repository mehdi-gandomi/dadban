<?php
namespace App\Services;
use App\Jobs\IndexSource;
use App\Models\LegalSource;
use Illuminate\Support\Facades\Http;
use RuntimeException;

class KnowledgeSync
{
    /** Fetch a public HTTPS page/sitemap as text. Private/HTTP targets are refused. */
    public function fetch(string $url): string
    {
        return $this->fetchPage($url)['body'];
    }

    /** @return array{title: string, body: string} */
    public function fetchPage(string $url): array
    {
        $host = parse_url($url, PHP_URL_HOST);
        if (parse_url($url, PHP_URL_SCHEME) !== 'https' || ! $host
            || filter_var($host, FILTER_VALIDATE_IP) && ! filter_var($host, FILTER_VALIDATE_IP, FILTER_FLAG_NO_PRIV_RANGE | FILTER_FLAG_NO_RES_RANGE)) {
            throw new RuntimeException('فقط پیوند عمومی با https قابل گرفتن است؛ آدرس داخلی یا http پذیرفته نمی‌شود.');
        }
        $response = Http::timeout(15)->connectTimeout(5)->withOptions(['allow_redirects' => false])->get($url)->throw();
        $body = $response->body();
        if (str_contains($response->header('Content-Type'), 'xml') || str_ends_with($url, '.xml')) {
            preg_match_all('/<loc>(.*?)<\/loc>/s', $body, $m);

            return ['title' => $url, 'body' => implode("\n", array_map('trim', $m[1]))];
        }
        $title = '';
        if (preg_match('#<title[^>]*>(.*?)</title>#is', $body, $m)) {
            $title = trim(preg_replace('/\s+/u', ' ', html_entity_decode(strip_tags($m[1]), ENT_QUOTES, 'UTF-8')));
        }
        $main = $body;
        foreach (['#<main\b[^>]*>(.*?)</main>#is', '#<article\b[^>]*>(.*?)</article>#is'] as $pattern) {
            if (preg_match($pattern, $body, $m) && mb_strlen(strip_tags($m[1])) > 200) {
                $main = $m[1];
                break;
            }
        }
        $main = preg_replace('#<script.*?</script>|<style.*?</style>|<nav.*?</nav>|<header.*?</header>|<footer.*?</footer>#s', ' ', $main);
        $text = trim(preg_replace('/\s+/u', ' ', html_entity_decode(strip_tags($main), ENT_QUOTES, 'UTF-8')));
        if (mb_strlen($text) < 50) {
            throw new RuntimeException('متن قابل استفاده‌ای از این صفحه استخراج نشد؛ شاید صفحه با جاوااسکریپت ساخته می‌شود یا نیاز به ورود دارد.');
        }

        return ['title' => $title !== '' ? mb_substr($title, 0, 200) : $url, 'body' => $text];
    }

    /** Returns true when content changed and a new version was stored. */
    public function sync(LegalSource $source): bool
    {
        $body = $this->fetch($source->url);
        $hash = hash('sha256', $body);
        $source->synced_at = now();
        if ($hash === $source->content_hash) {
            $source->save();

            return false;
        }
        $source->versions()->create([
            'title' => $source->title, 'body' => $source->body,
            'content_hash' => hash('sha256', $source->body),
        ]);
        $source->update(['body' => $body, 'content_hash' => $hash, 'synced_at' => now()]);
        IndexSource::schedule($source->fresh());

        return true;
    }
}
