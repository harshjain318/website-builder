<?php
namespace App\Services;

use App\Models\Business;

/** Flags numbers and boldly worded claims in generated copy that are not backed by confirmed facts. */
class Verifier
{
    const CLAIMS = '/\b(best|#1|no\.? ?1|number one|award[- ]winning|leading|premier|top[- ]rated|world[- ]class|since \d{4}|\d+\+? years?)\b/i';

    public function check(array $sections, Business $b): array
    {
        $facts = $b->facts()->where('status', 'confirmed')->pluck('value')->push($b->name, $b->city)->implode(' ');
        $factDigits = preg_replace('/\D/', '', $facts);
        $factsLower = mb_strtolower($facts);
        $warnings = [];

        foreach ($sections as $sec) {
            if ($sec['type'] === 'gallery') continue;
            $strings = [];
            array_walk_recursive($sec['content'], function ($v) use (&$strings) { if (is_string($v)) $strings[] = $v; });
            $text = implode(' ', $strings);

            if ($sec['type'] !== 'contact' && $sec['type'] !== 'services') {
                preg_match_all('/\d[\d,.\-\s]*\d|\d/', $text, $m);
                foreach ($m[0] as $num) {
                    $d = preg_replace('/\D/', '', $num);
                    if ($d !== '' && !str_contains($factDigits, $d)) $warnings[] = "{$sec['type']}: number \"" . trim($num) . "\" is not in your confirmed facts";
                }
            }
            if (preg_match_all(self::CLAIMS, $text, $c)) {
                foreach (array_unique($c[0]) as $claim) {
                    if (!str_contains($factsLower, mb_strtolower($claim))) $warnings[] = "{$sec['type']}: claim \"$claim\" is not in your confirmed facts";
                }
            }
        }
        return array_values(array_unique($warnings));
    }
}
