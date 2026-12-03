@extends('layout')
@section('content')
<h1 class="text-2xl font-bold">{{ $b->name }}, {{ $b->city }} <span class="text-sm font-normal text-slate-500">({{ $b->status }})</span></h1>

@if($question)
<div class="bg-amber-50 border border-amber-300 p-4 rounded-xl space-y-2">
  <div class="font-semibold">{{ $question->prompt }}</div>
  @foreach($question->options ?? [] as $opt)
    <form method="POST" action="{{ route('answer', $question) }}">@csrf<input type="hidden" name="answer" value="{{ $opt }}">
      <button class="text-left w-full border rounded p-2 bg-white hover:bg-amber-100">{{ $opt }}</button></form>
  @endforeach
  <form method="POST" action="{{ route('answer', $question) }}" class="flex gap-2">@csrf
    <input name="answer" placeholder="None of these: type your address or website" class="border rounded p-2 flex-1"><button class="bg-slate-700 text-white px-3 rounded">Use</button></form>
</div>
@endif

@foreach($conflicts as $key => $group)
<div class="bg-amber-50 border border-amber-300 p-4 rounded-xl space-y-2">
  <div class="font-semibold">Sources disagree on "{{ $key }}". Which is correct?</div>
  @foreach($group as $f)
    <form method="POST" action="{{ route('resolve', $f) }}">@csrf
      <button class="text-left w-full border rounded p-2 bg-white hover:bg-amber-100">{{ $f->value }} <span class="text-xs text-slate-500">({{ $f->source?->type }}: {{ \Illuminate\Support\Str::limit($f->source?->ref, 60) }})</span></button></form>
  @endforeach
  <form method="POST" action="{{ route('addFact', $b) }}" class="flex gap-2">@csrf<input type="hidden" name="key" value="{{ $key }}">
    <input name="value" placeholder="Neither: type the correct value" class="border rounded p-2 flex-1"><button class="bg-slate-700 text-white px-3 rounded">Use</button></form>
</div>
@endforeach

<div class="bg-white p-5 rounded-xl shadow">
  <h2 class="font-semibold mb-2">Sources</h2>
  @foreach($sources as $s)
    <div class="border-t py-2 text-sm">
      <span class="font-mono">{{ $s->type }}</span> {{ \Illuminate\Support\Str::limit($s->ref, 70) }}
      <span class="ml-2 px-2 rounded {{ $s->status==='ok' ? 'bg-green-100' : ($s->status==='pending' ? 'bg-slate-100' : 'bg-red-100') }}">{{ $s->status }}</span>
      @if($s->error)<div class="text-red-700">{{ $s->error }}</div>@endif
    </div>
  @endforeach
  <form method="POST" action="{{ route('addMore', $b) }}" enctype="multipart/form-data" class="mt-3 space-y-2">@csrf
    <textarea name="pasted" rows="2" placeholder="Paste text (e.g. an Instagram bio we couldn't read) or add more links below" class="border rounded p-2 w-full"></textarea>
    <input name="links" placeholder="More links (space separated)" class="border rounded p-2 w-full">
    <input type="file" name="files[]" multiple class="text-sm">
    <button class="bg-slate-700 text-white px-3 py-1 rounded">Add &amp; re-read</button>
  </form>
</div>

<div class="bg-white p-5 rounded-xl shadow">
  <h2 class="font-semibold mb-2">Confirmed facts (the only things the website may say)</h2>
  @forelse($facts as $f)
    <div class="border-t py-1 text-sm"><b>{{ $f->key }}</b>: {{ $f->value }}
      <span class="text-xs text-slate-400">{{ $f->by_user ? 'you' : ($f->source?->type ?? '') }}</span>
      <form method="POST" action="{{ route('fact.delete', $f) }}" class="inline">@csrf<button class="text-xs text-red-600 underline ml-2">remove</button></form></div>
  @empty <p class="text-sm text-slate-500">No facts yet.</p> @endforelse

  @if($missing->count())
  <div class="mt-3 p-3 bg-slate-50 rounded text-sm">We could not find: <b>{{ $missing->implode(', ') }}</b>. Add it, or leave it out and the website will simply not show it.
    <form method="POST" action="{{ route('addFact', $b) }}" class="flex gap-2 mt-2">@csrf
      <select name="key" class="border rounded p-2">@foreach($missing as $k)<option>{{ $k }}</option>@endforeach<option>service</option><option>description</option></select>
      <input name="value" class="border rounded p-2 flex-1" placeholder="Value (services: Name | price | description)"><button class="bg-slate-700 text-white px-3 rounded">Add</button></form></div>
  @endif
</div>

<div class="flex gap-3">
  <form method="POST" action="{{ route('generate', $b) }}">@csrf
    <button class="bg-indigo-600 text-white px-4 py-2 rounded disabled:opacity-40" @disabled($b->status !== 'ready')>{{ $b->site ? 'Regenerate whole website' : 'Generate website' }}</button></form>
  @if($b->site)<a class="px-4 py-2 border rounded bg-white" href="{{ route('editor', $b) }}">Open editor</a>@endif
  <form method="POST" action="{{ route('reingest', $b) }}">@csrf<button class="px-4 py-2 border rounded bg-white">Search again</button></form>
</div>
@if($b->status !== 'ready')<p class="text-sm text-amber-700">Answer the questions above to continue.</p>@endif
@endsection
