@extends('layouts.zenix')

@section('title', 'HTTP Send')

@section('content')
<div class="mx-auto max-w-4xl">
<h1 class="mb-6 text-3xl font-bold">HTTP Send Configuration</h1>
<p class="text-slate-600">{{ count($connections) }} HTTP send endpoints configured.</p>
</div>
@endsection
