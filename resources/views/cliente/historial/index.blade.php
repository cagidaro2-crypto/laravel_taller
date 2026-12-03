@extends('layouts.cliente')
@section('title', 'Historial de servicios')
@section('content')
<div class="listing-page">
<div class="page-header">
    <h2 class="page-title">Historial de servicios</h2>
    <p class="page-subtitle">Consulta los trabajos realizados y el detalle de cada servicio.</p>
</div>

@include('listados.filtros', ['listado' => 'cliente.historial'])

@include('historial.partials.listado', ['panel' => 'cliente'])
</div>
@endsection
