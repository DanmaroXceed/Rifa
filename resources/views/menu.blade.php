@extends('app')

@section('contenido')
<link href="{{ asset('css/menu.css') }}?v={{ filemtime(public_path('css/menu.css')) }}" rel="stylesheet">

@include('components.fondo')

<div class="menu-container menu-principal">
    <p class="menu-principal-evento">Posada Fiscalía {{ now()->year }}</p>
    <h1 class="menu-principal-titulo">Menú principal</h1>

    @if (session('status'))
        <div class="alert alert-success">
            {{ session('status') }}
        </div>
    @endif

    @if (session('error'))
        <div class="alert alert-danger">
            {{ session('error') }}
        </div>
    @endif

    <nav class="menu-principal-opciones" aria-label="Menú principal">
        <a href="{{ route('rifa') }}" class="admin-btn admin-btn-principal">
            <i class="bi bi-play-fill" aria-hidden="true"></i>
            {{ $isRaffleStarted ? 'Continuar rifa' : 'Iniciar rifa' }}
        </a>
        <a href="{{ route('admin') }}" class="admin-btn">
            <i class="bi bi-gear-fill" aria-hidden="true"></i> Administrar datos
        </a>
    </nav>
</div>
@endsection
