{{--
    Página legal (Términos y condiciones o Política de privacidad).
    El texto viene de legal/textos/{es|en|fr}/{terminos|privacidad}.blade.php, según el idioma.
--}}
@extends('layouts.app')

@section('titulo', $titulo.' — Explora RD')
@section('descripcion', __('Cómo funciona Explora RD y cómo cuidamos tus datos personales.'))

@section('contenido')

@include('partials.cabecera', [
    'etiqueta' => '<i class="bi '.$icono.'"></i> '.e(__('Documentos legales')),
    'titulo' => $titulo,
    'subtitulo' => __('Última actualización').': '.$actualizado,
    'migas' => [__('Inicio') => route('inicio'), $titulo => null],
])

<section class="seccion seccion-clara pt-5">
    <div class="container">
        <div class="row g-4 g-lg-5">
            <aside class="col-lg-3">
                <nav class="menu-panel" aria-label="{{ __('Documentos legales') }}">
                    <a href="{{ route('legal.terminos') }}" class="{{ $pagina === 'terminos' ? 'activo' : '' }}">
                        <i class="bi bi-file-earmark-text"></i> {{ __('Términos y condiciones') }}
                    </a>
                    <a href="{{ route('legal.privacidad') }}" class="{{ $pagina === 'privacidad' ? 'activo' : '' }}">
                        <i class="bi bi-shield-lock"></i> {{ __('Política de privacidad') }}
                    </a>
                </nav>
            </aside>
            <article class="col-lg-9">
                <div class="caja-panel texto-legal">
                    @include($texto, ['correo' => config('explora.correo')])
                </div>
            </article>
        </div>
    </div>
</section>

@endsection
