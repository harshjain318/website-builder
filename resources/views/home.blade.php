@extends('layout')
@section('content')
<form method="POST" action="{{ route('store') }}" enctype="multipart/form-data" class="bg-white p-5 rounded-xl shadow space-y-3">
  @csrf
  <h2 class="font-semibold text-lg">Tell us about the business (any mix)</h2>
  <div class="grid grid-cols-2 gap-3">
    <input name="name" value="{{ old('name') }}" placeholder="Business name *" class="border rounded p-2" required>
    <input name="city" value="{{ old('city') }}" placeholder="City *" class="border rounded p-2" required>
  </div>
  <textarea name="links" rows="3" placeholder="Website / Instagram / Facebook / Google Business links (one per line)" class="border rounded p-2 w-full">{{ old('links') }}</textarea>
  <textarea name="pasted" rows="3" placeholder="Optional: paste any text about the business (bio, about, menu)" class="border rounded p-2 w-full">{{ old('pasted') }}</textarea>
  <input type="file" name="files[]" multiple accept=".pdf,.jpg,.jpeg,.png,.webp" class="block text-sm">
  <button class="bg-indigo-600 text-white px-4 py-2 rounded">Read sources &amp; search the web</button>
  <p class="text-xs text-slate-500">This can take up to a minute. We only use what we find, and we'll ask you when anything is unclear.</p>
</form>
@if($businesses->count())
<div class="bg-white p-5 rounded-xl shadow"><h2 class="font-semibold mb-2">Your businesses</h2>
  @foreach($businesses as $x)
    <div class="flex justify-between border-t py-2"><a class="text-indigo-600" href="{{ route('business', $x) }}">{{ $x->name }}, {{ $x->city }}</a><span class="text-sm text-slate-500">{{ $x->status }}</span></div>
  @endforeach
</div>
@endif
@endsection
