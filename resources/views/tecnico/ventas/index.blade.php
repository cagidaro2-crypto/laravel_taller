@extends('layouts.tecnico')
@section('title', 'Registro de ventas')
@section('content')
<div class="listing-page">
<div class="page-header"><div class="page-header-inner">
    <div><h2 class="page-title">Registro de ventas</h2><p class="page-subtitle">Consulta las ventas de productos y servicios a tus clientes.</p></div>
    <a href="{{ route('tecnico.ventas.create') }}" class="btn btn-primary">+ Nueva venta</a>
</div></div>

@include('listados.filtros', ['listado' => 'tecnico.ventas'])

@include('ventas.partials.listado', ['panel' => 'tecnico'])
</div>
@endsection
