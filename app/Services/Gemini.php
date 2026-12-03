<?php
namespace App\Services;

use Illuminate\Support\Facades\Http;

/** Thin Gemini REST client. The key only ever comes from .env. */
class Gemini
{
    public array $lastSources = [];

    public function call(array $parts, bool $json = false, bool $ground = false, float $temp = 0.2): string
    {
        $key = config('builder.gemini_key');
        if (!$key) throw new \RuntimeException('GEMINI_API_KEY is not set in .env');

        $body = ['contents' => [['role' => 'user', 'parts' => $parts]], 'generationConfig' => ['temperature' => $temp]];
        if ($json) $body['generationConfig']['responseMimeType'] = 'application/json';
        if ($ground) $body['tools'] = [['google_search' => new \stdClass()]];

        $models = array_values(array_filter([config('builder.gemini_model'), config('builder.gemini_fallback')]));
        $res = null;
        foreach ($models as $m) {
            $url = 'https://generativelanguage.googleapis.com/v1beta/models/' . $m . ':generateContent';
            $res = Http::withHeaders(['x-goog-api-key' => $key])->timeout(90)->retry(3, 4000, null, false)->post($url, $body);
            if (!$res->failed()) break;
        }
        if ($res->failed()) throw new \RuntimeException('Gemini error ' . $res->status() . ': ' . substr($res->body(), 0, 300));

        $text = '';
        foreach ($res->json('candidates.0.content.parts') ?? [] as $p) $text .= $p['text'] ?? '';
        $this->lastSources = collect($res->json('candidates.0.groundingMetadata.groundingChunks') ?? [])
            ->map(fn($c) => $c['web']['uri'] ?? null)->filter()->unique()->values()->all();
        return $text;
    }

    public function json(string $prompt): array
    {
        $t = trim(preg_replace('/^```(?:json)?|```$/m', '', $this->call([['text' => $prompt]], true, false, 0.1)));
        $d = json_decode($t, true);
        if (!is_array($d)) throw new \RuntimeException('AI returned invalid JSON, please retry.');
        return $d;
    }

    public function file(string $prompt, string $path, string $mime): string
    {
        return $this->call([
            ['text' => $prompt],
            ['inline_data' => ['mime_type' => $mime, 'data' => base64_encode(file_get_contents($path))]],
        ], false, false, 0);
    }
}
