<?php
namespace App\Http\Controllers;

use App\Models\Business;
use App\Models\SiteSection;
use App\Services\SiteBuilder;
use Illuminate\Http\Request;
use Illuminate\Support\Str;

class SiteController extends Controller
{
    public function __construct(private SiteBuilder $builder) {}

    public function generate(Business $business)
    {
        abort_if($business->status !== 'ready', 422, 'Resolve open questions and conflicts first.');
        set_time_limit(180);
        try { $this->builder->generate($business); }
        catch (\Throwable $e) { return back()->with('err', $e->getMessage()); }
        return redirect()->route('editor', $business);
    }

    public function editor(Business $business)
    {
        abort_unless($business->site, 404);
        return view('editor', ['b' => $business, 'site' => $business->site->load('sections')]);
    }

    public function update(Request $r, SiteSection $section)
    {
        $c = match ($section->type) {
            'hero' => ['headline' => $r->input('headline', ''), 'subheadline' => $r->input('subheadline', ''), 'cta' => $r->input('cta', ''), 'name' => $section->content['name'] ?? ''],
            'about' => ['text' => $r->input('text', '')],
            'contact' => ['phone' => $r->input('phone', ''), 'email' => $r->input('email', ''), 'address' => $r->input('address', ''), 'hours' => $r->input('hours', ''),
                'social' => $section->content['social'] ?? []],
            'services' => ['items' => collect(preg_split('/\R/', (string) $r->input('lines')))->filter(fn($l) => trim($l) !== '')->map(function ($l) {
                [$n, $p, $d] = array_pad(array_map('trim', explode('|', $l)), 3, '');
                return ['name' => $n, 'price' => $p, 'description' => $d];
            })->values()->all()],
            default => $section->content,
        };
        $section->update(['previous' => $section->content, 'content' => $c]);
        $this->builder->reverify($section->site);
        return back()->with('ok', 'Saved.');
    }

    public function regenerate(Request $r, SiteSection $section)
    {
        abort_unless(in_array($section->type, ['hero', 'about']), 422, 'Only AI-written sections can be regenerated.');
        try { $this->builder->regenerate($section, (string) $r->input('instruction')); }
        catch (\Throwable $e) { return back()->with('err', $e->getMessage()); }
        return back()->with('ok', 'Section regenerated. You can undo it.');
    }

    public function undo(SiteSection $section)
    {
        if ($section->previous) {
            $section->update(['content' => $section->previous, 'previous' => null]);
            $this->builder->reverify($section->site);
        }
        return back();
    }

    public function publish(Business $business)
    {
        abort_unless($business->site, 404);
        if (!$business->slug) $business->update(['slug' => Str::slug($business->name . ' ' . $business->city) . '-' . Str::lower(Str::random(4))]);
        $business->site->update(['published_at' => now()]);
        return back()->with('ok', 'Published.');
    }

    public function unpublish(Business $business)
    {
        $business->site?->update(['published_at' => null]);
        return back()->with('ok', 'Unpublished.');
    }

    public function show(string $slug)
    {
        $b = Business::where('slug', $slug)->firstOrFail();
        abort_unless($b->site && $b->site->published_at, 404);
        return view('public', ['b' => $b, 'sections' => $b->site->sections]);
    }
}
