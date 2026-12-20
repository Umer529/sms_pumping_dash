@extends('layouts.zenix')

@section('title', 'CR API')

@section('content')
<div class="mx-auto max-w-4xl">
<h1 class="mb-6 text-3xl font-bold">CR API Configuration</h1>
<p class="text-slate-600">{{ count($connections) }} CR API endpoints configured.</p>
</div>
@endsection
