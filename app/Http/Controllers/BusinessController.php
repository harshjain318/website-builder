<?php
namespace App\Http\Controllers;

use App\Models\Business;
use App\Models\Fact;
use App\Models\Question;
use App\Services\Pipeline;
use Illuminate\Http\Request;

class BusinessController extends Controller
{
    public function __construct(private Pipeline $pipeline) {}

    public function index()
    {
        return view('home', ['businesses' => Business::latest()->get()]);
    }

    public function store(Request $r)
    {
        $d = $r->validate([
            'name' => 'required|string|max:150', 'city' => 'required|string|max:100',
            'links' => 'nullable|string|max:3000', 'pasted' => 'nullable|string|max:20000',
            'files.*' => 'file|max:10240|mimes:pdf,jpg,jpeg,png,webp',
        ]);
        $b = Business::create(['name' => $d['name'], 'city' => $d['city']]);
        $this->addSources($b, $r);
        return $this->run($b);
    }

    public function addMore(Request $r, Business $business)
    {
        $r->validate(['links' => 'nullable|string|max:3000', 'pasted' => 'nullable|string|max:20000', 'files.*' => 'file|max:10240|mimes:pdf,jpg,jpeg,png,webp']);
        $this->addSources($business, $r);
        return $this->run($business);
    }

    public function reingest(Business $business)
    {
        $business->sources()->where('type', 'search')->update(['status' => 'pending']);
        return $this->run($business);
    }

    public function show(Business $business)
    {
        $facts = $business->facts()->with('source')->orderBy('key')->get();
        $have = $facts->where('status', 'confirmed')->pluck('key')->all();
        return view('business', [
            'b' => $business->load('site'),
            'sources' => $business->sources()->get(),
            'facts' => $facts->where('status', 'confirmed'),
            'conflicts' => $facts->where('status', 'conflict')->groupBy('key'),
            'question' => $business->questions()->whereNull('answer')->first(),
            'missing' => collect(['phone', 'address', 'hours', 'email'])->reject(fn($k) => in_array($k, $have))->values(),
        ]);
    }

    public function answer(Request $r, Question $question)
    {
        $a = $r->validate(['answer' => 'required|string|max:500'])['answer'];
        try { $this->pipeline->answerCandidate($question, $a); } catch (\Throwable $e) { return back()->with('err', $e->getMessage()); }
        return back()->with('ok', 'Thanks, using that business.');
    }

    public function resolve(Fact $fact)
    {
        $this->pipeline->resolveConflict($fact);
        return back()->with('ok', 'Saved your choice.');
    }

    public function addFact(Request $r, Business $business)
    {
        $d = $r->validate(['key' => 'required|in:phone,email,address,hours,tagline,description,owner,established,service,social', 'value' => 'required|string|max:2000']);
        $business->facts()->where('key', $d['key'])->whereIn('status', ['conflict', 'rejected'])->delete();
        $business->facts()->where('key', $d['key'])->whereIn('key', Pipeline::SINGLE)->update(['status' => 'rejected']);
        $business->facts()->create($d + ['status' => 'confirmed', 'by_user' => true]);
        $this->pipeline->refreshStatus($business);
        return back()->with('ok', 'Added.');
    }

    public function deleteFact(Fact $fact)
    {
        $b = $fact->business;
        $fact->delete();
        $this->pipeline->refreshStatus($b);
        return back()->with('ok', 'Fact removed.');
    }

    private function run(Business $b)
    {
        set_time_limit(180);
        try { $this->pipeline->ingest($b); }
        catch (\Throwable $e) { return redirect()->route('business', $b)->with('err', $e->getMessage()); }
        return redirect()->route('business', $b);
    }

    private function addSources(Business $b, Request $r): void
    {
        foreach (preg_split('/\s+/', trim((string) $r->input('links'))) as $u) {
            if (!$u) continue;
            if (!preg_match('#^https?://#i', $u)) $u = 'https://' . $u;
            if (!filter_var($u, FILTER_VALIDATE_URL)) continue;
            $b->sources()->firstOrCreate(['ref' => $u], ['type' => $this->kind($u)]);
        }
        if (trim((string) $r->input('pasted'))) {
            $b->sources()->create(['type' => 'manual', 'ref' => 'pasted by user', 'content' => $r->input('pasted'), 'status' => 'ok']);
        }
        foreach ($r->file('files', []) as $f) {
            $b->sources()->create(['type' => str_starts_with($f->getMimeType(), 'image/') ? 'image' : 'pdf', 'ref' => $f->store('uploads', 'public')]);
        }
    }

    private function kind(string $u): string
    {
        $h = strtolower((string) parse_url($u, PHP_URL_HOST));
        foreach (['instagram.com', 'facebook.com', 'fb.com', 'x.com', 'twitter.com', 'linkedin.com', 'tiktok.com', 'youtube.com'] as $d) {
            if ($h === $d || str_ends_with($h, '.' . $d)) return 'social';
        }
        if ((str_contains($h, 'google.') && str_contains($u, 'maps')) || str_contains($h, 'g.page') || str_contains($h, 'goo.gl')) return 'google';
        return 'url';
    }
}
