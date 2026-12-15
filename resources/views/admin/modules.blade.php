@extends('admin.layout')
@section('title', 'Módulos')
@section('head')
    .mods{display:grid;grid-template-columns:repeat(auto-fill,minmax(12.5rem,1fr));gap:.45rem .9rem;margin:.6rem 0 .8rem}
    .mods label{display:flex;gap:.5rem;align-items:flex-start;color:inherit;margin:0;font-weight:500}
    .mods label input{width:auto;margin-top:.2rem}
    .mods small{display:block;color:var(--muted);font-weight:400}
@endsection
@section('content')
@use('App\Support\Modules')
<h1>Módulos</h1>
<p class="muted">Qué tiene cada restaurante. Un módulo de la página que se activa aparece al final de su página y como sección propia en su admin; el dueño lo puede apagar u ordenar en Contenido. Al quitarlo desaparece de la página y del admin, pero lo capturado se conserva.</p>

@foreach ($restaurants as $r)
@php($has = Modules::granted($r))
<section>
    <h2>{{ $r->name }} <span class="muted" style="font-weight:400;font-size:.9rem">/{{ $r->slug }}</span></h2>
    <form method="post" action="{{ route('admin.modules.update', $r) }}">
        @csrf
        <div class="mods">
        @foreach (Modules::ALL as $key => [$label, $desc, $page])
            <label><input type="checkbox" name="modules[]" value="{{ $key }}" @checked(in_array($key, $has, true))>
                <span>{{ $label }} @unless ($page)<span class="pill">De pago</span>@endunless<small>{{ $desc }}</small></span></label>
        @endforeach
        </div>
        <button type="submit" class="small">Guardar {{ $r->name }}</button>
    </form>
</section>
@endforeach
@endsection
