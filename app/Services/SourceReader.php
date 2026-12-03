<?php
namespace App\Services;

use App\Models\Source;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

/** Turns one Source into plain text. Never throws: failures are stored on the source. */
class SourceReader
{
    public function __construct(private Gemini $ai) {}

    public function read(Source $s): void
    {
        try {
            match ($s->type) {
                'url', 'social', 'google' => $this->url($s),
                'pdf' => $this->pdf($s),
                'image' => $this->image($s),
                'search' => $this->search($s),
                default => null,
            };
        } catch (\Throwable $e) {
            $s->update(['status' => 'failed', 'error' => Str::limit($e->getMessage(), 300)]);
        }
    }

    private function safeUrl(string $url): bool
    {
        $host = parse_url($url, PHP_URL_HOST);
        if (!$host) return false;
        $ip = gethostbyname($host);
        return (bool) filter_var($ip, FILTER_VALIDATE_IP, FILTER_FLAG_NO_PRIV_RANGE | FILTER_FLAG_NO_RES_RANGE);
    }

    private function url(Source $s): void
    {
        if (!$this->safeUrl($s->ref)) {
            $s->update(['status' => 'failed', 'error' => 'URL is not reachable or not allowed.']);
            return;
        }
        $res = Http::withHeaders(['User-Agent' => 'Mozilla/5.0 (compatible; SiteBuilderBot/1.0)'])
            ->timeout(15)->get($s->ref);
        $text = $this->clean($res->body());

        $blocked = $res->status() >= 400
            || strlen($text) < 250
            || (preg_match('/log\s?in to|sign up to see|login to continue|enable javascript/i', $text) && strlen($text) < 1500);

        if ($blocked) {
            $s->update(['status' => 'blocked',
                'error' => 'This site blocks automated reading (common for Instagram/Facebook/Google Maps). Paste its bio/about text below instead.']);
            return;
        }
        $s->update(['content' => $text, 'status' => 'ok', 'error' => null]);
    }

    private function clean(string $html): string
    {
        preg_match_all('#<script[^>]+application/ld\+json[^>]*>(.*?)</script>#is', $html, $m);
        preg_match('#<title[^>]*>(.*?)</title>#is', $html, $t);
        preg_match_all('#<meta[^>]+(?:name|property)=["\'](?:description|og:description)["\'][^>]+content=["\']([^"\']*)#i', $html, $d);
        $body = preg_replace('#<(script|style|noscript|svg)[^>]*>.*?</\1>#is', ' ', $html);
        $body = trim(preg_replace('/\s+/', ' ', html_entity_decode(strip_tags($body))));
        $all = trim(($t[1][0] ?? '') . "\n" . implode("\n", $d[1] ?? []) . "\n" . implode("\n", $m[1] ?? []) . "\n" . $body);
        return Str::limit($all, 9000, '');
    }

    private function pdf(Source $s): void
    {
        $path = Storage::disk('public')->path($s->ref);
        $text = trim((new \Smalot\PdfParser\Parser())->parseFile($path)->getText());
        if (strlen($text) < 50) { // scanned PDF: let Gemini read it visually
            $text = $this->ai->file('Transcribe all text in this document exactly as written. Do not summarize or add anything.', $path, 'application/pdf');
        }
        $s->update(['content' => Str::limit($text, 12000, ''), 'status' => 'ok', 'error' => null]);
    }

    private function image(Source $s): void
    {
        $disk = Storage::disk('public');
        $desc = $this->ai->file(
            'Describe this photo in one short factual sentence usable as alt text. Then list any text visible in it (signs, menus, prices) exactly as written. Do not guess names, places or claims.',
            $disk->path($s->ref), $disk->mimeType($s->ref)
        );
        $s->update(['content' => Str::limit($desc, 800, ''), 'status' => 'ok', 'error' => null]);
    }

    private function search(Source $s): void
    {
        $b = $s->business;
        $q = trim($b->name . ' ' . $b->city . ($b->focus ? ' ' . $b->focus : ''));

        if (config('builder.serper_key')) {
            $h = ['X-API-KEY' => config('builder.serper_key')];
            $web = Http::withHeaders($h)->timeout(20)->post('https://google.serper.dev/search', ['q' => $q, 'gl' => 'in', 'num' => 10]);
            if ($web->failed()) throw new \RuntimeException('Search API error ' . $web->status());
            $out = "Web search results for \"$q\":\n";
            if ($kg = $web->json('knowledgeGraph')) $out .= 'Knowledge panel: ' . json_encode($kg, JSON_UNESCAPED_UNICODE) . "\n";
            foreach ($web->json('organic') ?? [] as $r) {
                $out .= '- ' . ($r['title'] ?? '') . ' | ' . ($r['snippet'] ?? '') . ' | ' . ($r['link'] ?? '') . "\n";
            }
            $pl = Http::withHeaders($h)->timeout(20)->post('https://google.serper.dev/places', ['q' => $q, 'gl' => 'in']);
            foreach ($pl->json('places') ?? [] as $p) {
                $out .= 'Google listing: ' . json_encode(array_intersect_key($p, array_flip(['title', 'address', 'phoneNumber', 'website', 'category'])), JSON_UNESCAPED_UNICODE) . "\n";
            }
            $s->update(['content' => Str::limit($out, 9000, ''), 'status' => 'ok', 'error' => null]);
            return;
        }

        $g = "Find public information about the business \"{$b->name}\" in {$b->city}"
            . ($b->focus ? " (specifically: {$b->focus})" : '')
            . ". If several distinct businesses match, list each separately with address, phone, hours, website, category and what it offers. "
            . "Report only what you actually find; write 'not found' for anything missing. Mention the website each detail came from.";
        $text = $this->ai->call([['text' => $g]], false, true);
        $src = $this->ai->lastSources ? "\nSources: " . implode(', ', $this->ai->lastSources) : '';
        $s->update(['content' => Str::limit($text . $src, 9000, ''), 'status' => 'ok', 'error' => null]);
    }
}
