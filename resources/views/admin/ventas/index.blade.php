@extends('layouts.admin')
@section('title','Ventas')

@section('content')
<div class="listing-page">
<div class="flex items-center justify-between mb-6">
    <h2 class="text-xl font-bold text-slate-800">Registro de ventas</h2>
    <a href="{{ route('admin.ventas.create') }}" class="btn btn-primary">
        <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 4v16m8-8H4"/></svg>
        Nueva venta
    </a>
</div>

@include('listados.filtros', ['listado' => 'admin.ventas'])



<div class="mt-5">@include('ventas.partials.listado', ['panel' => 'admin'])</div>
</div>
@endsection
