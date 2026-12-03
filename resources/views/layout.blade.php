<!doctype html>
<html lang="en"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1">
<title>@yield('title', 'AI Builds My Website')</title>
<script src="https://cdn.tailwindcss.com"></script></head>
<body class="bg-slate-50 text-slate-800">
<div class="max-w-4xl mx-auto p-6 space-y-5">
  <a href="{{ route('home') }}" class="font-bold text-xl">AI Builds My Website</a>
  @if(session('ok'))<div class="bg-green-100 border border-green-300 p-3 rounded">{{ session('ok') }}</div>@endif
  @if(session('err'))<div class="bg-red-100 border border-red-300 p-3 rounded">{{ session('err') }}</div>@endif
  @if($errors->any())<div class="bg-red-100 border border-red-300 p-3 rounded">@foreach($errors->all() as $e)<div>{{ $e }}</div>@endforeach</div>@endif
  @yield('content')
</div></body></html>
