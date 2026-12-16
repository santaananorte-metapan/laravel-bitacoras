@extends('adminlte::page')

@section('title', 'Error 404')

@section('content_header')
    <h1>Error 404</h1>
@stop
{{-- Activa plugins que necesitas --}}
@section('plugins.Datatables', true)
@section('plugins.DatatablesPlugins', true)
@section('plugins.Toastr', true)
@section('plugins.Sweetalert2', true)

@section('content_top_nav_right')

    <li class="nav-item">
        <span class="nav-link text-dark">
            <i class="fas fa-user-circle mr-1"></i>
            {{ Auth::guard('admin')->user()->nombre }}
        </span>
    </li>

@endsection

@section('content')

    <div id="divcontenedor">
        <section class="content-header">
            <div class="container-fluid">
                <section class="content">
                    <div class="error-page">
                        <h2 class="headline text-danger">404</h2>

                        <div class="error-content">
                            <h3><i class="fas fa-exclamation-triangle text-danger"></i> Página no encontrada</h3>
                        </div>
                    </div>
                </section>
            </div>
        </section>
    </div>

@stop

@section('js')


@endsection
