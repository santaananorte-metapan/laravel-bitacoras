@extends('errors.layout')
@section('codigo', '419')
@section('titulo', 'La página expiró')
@section('mensaje', 'Pasó mucho tiempo sin actividad. Recargue la página e intente de nuevo.')
@section('icono', 'fa-hourglass-end')
@section('color', '#d97706') @section('fondo', '#fef3c7')
@section('accion')<a href="javascript:location.reload()" class="btn btn-principal"><i class="fas fa-redo"></i> Recargar</a>@endsection
