@extends('layout')
@section('content')
<h1 class="text-2xl font-bold">Edit: {{ $b->name }}</h1>
@if(!empty($site->warnings))
<div class="bg-amber-50 border border-amber-300 p-3 rounded text-sm"><b>Check these before publishing</b> (not backed by your facts):
  <ul class="list-disc ml-5">@foreach($site->warnings as $w)<li>{{ $w }}</li>@endforeach</ul></div>
@endif

<div class="bg-white p-4 rounded-xl shadow flex items-center gap-3">
  @if($site->published_at)
    <span>Live at <a class="text-indigo-600 underline" target="_blank" href="{{ route('public', $b->slug) }}">{{ route('public', $b->slug) }}</a></span>
    <form method="POST" action="{{ route('unpublish', $b) }}">@csrf<button class="border px-3 py-1 rounded">Unpublish</button></form>
    <form method="POST" action="{{ route('publish', $b) }}">@csrf<button class="bg-indigo-600 text-white px-3 py-1 rounded">Republish</button></form>
  @else
    <span>Not published yet.</span>
    <form method="POST" action="{{ route('publish', $b) }}">@csrf<button class="bg-green-600 text-white px-4 py-2 rounded">Publish to public URL</button></form>
  @endif
  <a class="ml-auto text-sm underline" href="{{ route('business', $b) }}">Back to facts</a>
</div>

@foreach($site->sections as $sec)
<div class="bg-white p-4 rounded-xl shadow space-y-2">
  <div class="font-semibold capitalize">{{ $sec->type }}</div>
  @if($sec->type === 'gallery')
    <div class="flex gap-2 flex-wrap">@foreach($sec->content['photos'] as $p)<img class="h-20 rounded" src="{{ asset('storage/'.$p['path']) }}" alt="{{ $p['alt'] }}">@endforeach</div>
  @else
  <form method="POST" action="{{ route('section.update', $sec) }}" class="space-y-2">@csrf
    @if($sec->type === 'hero')
      <input name="headline" value="{{ $sec->content['headline'] }}" class="border rounded p-2 w-full" placeholder="Headline">
      <input name="subheadline" value="{{ $sec->content['subheadline'] }}" class="border rounded p-2 w-full" placeholder="Subheadline">
      <input name="cta" value="{{ $sec->content['cta'] }}" class="border rounded p-2 w-full" placeholder="Button text">
    @elseif($sec->type === 'about')
      <textarea name="text" rows="5" class="border rounded p-2 w-full">{{ $sec->content['text'] }}</textarea>
    @elseif($sec->type === 'services')
      <textarea name="lines" rows="5" class="border rounded p-2 w-full font-mono text-sm">@foreach($sec->content['items'] as $i){{ $i['name'] }} | {{ $i['price'] }} | {{ $i['description'] }}
@endforeach</textarea><div class="text-xs text-slate-500">One per line: name | price | description</div>
    @elseif($sec->type === 'contact')
      @foreach(['phone','email','address','hours'] as $k)<input name="{{ $k }}" value="{{ $sec->content[$k] ?? '' }}" class="border rounded p-2 w-full" placeholder="{{ $k }}">@endforeach
    @endif
    <button class="bg-slate-700 text-white px-3 py-1 rounded">Save</button>
  </form>
  @endif

  @if(in_array($sec->type, ['hero','about']))
  <form method="POST" action="{{ route('section.regenerate', $sec) }}" class="flex gap-2">@csrf
    <input name="instruction" placeholder="Regenerate this section (optional: e.g. shorter, more formal)" class="border rounded p-2 flex-1">
    <button class="border px-3 rounded">Regenerate</button></form>
  @endif
  @if($sec->previous)<form method="POST" action="{{ route('section.undo', $sec) }}">@csrf<button class="text-sm underline">Undo last change</button></form>@endif
</div>
@endforeach
@endsection
