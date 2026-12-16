@extends('errors.layout')
@section('codigo', '401')
@section('titulo', 'Inicie sesión')
@section('mensaje', 'Para ver esta página primero debe iniciar sesión en el sistema.')
@section('icono', 'fa-user-lock')
@section('color', '#d97706') @section('fondo', '#fef3c7')
@section('accion')<a href="{{ url('/') }}" class="btn btn-principal"><i class="fas fa-sign-in-alt"></i> Iniciar sesión</a>@endsection
