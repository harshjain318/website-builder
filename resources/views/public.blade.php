<!doctype html>
<html lang="en"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1">
<title>{{ $b->name }} | {{ $b->city }}</title>
<script src="https://cdn.tailwindcss.com"></script></head>
<body class="text-slate-800">
@foreach($sections as $s)
  @php($c = $s->content)
  @switch($s->type)
    @case('hero')
      <header class="bg-gradient-to-br from-indigo-700 to-indigo-500 text-white text-center py-24 px-6">
        <p class="uppercase tracking-widest text-indigo-200 text-sm">{{ $c['name'] ?? $b->name }} · {{ $b->city }}</p>
        <h1 class="text-4xl md:text-5xl font-bold mt-3">{{ $c['headline'] }}</h1>
        <p class="mt-4 text-lg max-w-2xl mx-auto">{{ $c['subheadline'] }}</p>
        <a href="#contact" class="inline-block mt-8 bg-white text-indigo-700 font-semibold px-6 py-3 rounded-full">{{ $c['cta'] ?: 'Get in touch' }}</a>
      </header>@break
    @case('about')
      <section class="max-w-3xl mx-auto py-16 px-6"><h2 class="text-2xl font-bold mb-4">About us</h2>
        <p class="leading-relaxed whitespace-pre-line">{{ $c['text'] }}</p></section>@break
    @case('services')
      <section class="bg-slate-50 py-16 px-6"><div class="max-w-4xl mx-auto"><h2 class="text-2xl font-bold mb-6">Services</h2>
        <div class="grid md:grid-cols-2 gap-4">@foreach($c['items'] as $i)
          <div class="bg-white rounded-xl shadow p-5"><div class="flex justify-between font-semibold"><span>{{ $i['name'] }}</span><span>{{ $i['price'] }}</span></div>
            @if($i['description'])<p class="text-sm text-slate-600 mt-1">{{ $i['description'] }}</p>@endif</div>
        @endforeach</div></div></section>@break
    @case('gallery')
      <section class="max-w-5xl mx-auto py-16 px-6"><h2 class="text-2xl font-bold mb-6">Gallery</h2>
        <div class="grid grid-cols-2 md:grid-cols-3 gap-3">@foreach($c['photos'] as $p)<img class="rounded-lg w-full h-48 object-cover" src="{{ asset('storage/'.$p['path']) }}" alt="{{ $p['alt'] }}">@endforeach</div></section>@break
    @case('contact')
      <section id="contact" class="bg-slate-900 text-white py-16 px-6"><div class="max-w-3xl mx-auto space-y-2"><h2 class="text-2xl font-bold mb-4">Contact</h2>
        @foreach(['phone'=>'Phone','email'=>'Email','address'=>'Address','hours'=>'Hours'] as $k=>$l)
          @if(!empty($c[$k]))<p><span class="text-slate-400">{{ $l }}:</span> {{ $c[$k] }}</p>@endif @endforeach
        @foreach($c['social'] ?? [] as $u)<p>@if(preg_match('#^https?://#i', $u))<a class="underline" href="{{ $u }}" rel="noopener nofollow">{{ $u }}</a>@else{{ $u }}@endif</p>@endforeach
      </div></section>@break
  @endswitch
@endforeach
<footer class="text-center text-xs text-slate-400 py-4">© {{ date('Y') }} {{ $b->name }}</footer>
</body></html>
