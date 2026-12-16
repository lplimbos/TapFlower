@extends('admin.layout')
@section('title', 'Módulos')
@section('head')
    /* One table: a row per restaurant, a column per module, saved per row. */
    .scroll{overflow-x:auto;margin:0 calc(-1 * var(--s6));padding:0 var(--s6)}
    .mtable th{white-space:normal;vertical-align:bottom;line-height:1.3}
    .mtable th.m,.mtable td.m{text-align:center;width:1%;min-width:4rem;padding-left:var(--s3);padding-right:var(--s3)}
    .mtable th .paid{display:block;font-weight:400;color:var(--muted);font-size:var(--t-xs)}
    .mtable td.m input{margin:0}
    .mtable .name{white-space:nowrap}
    .mtable .name small{display:block;color:var(--muted);font-size:var(--t-sm)}
    .mtable td.save{text-align:right;white-space:nowrap}
    .mtable tbody tr.dirty td{background:var(--wash)}
    .legend{display:grid;grid-template-columns:repeat(auto-fill,minmax(18rem,1fr));gap:var(--s3) var(--s6);margin:0;font-size:var(--t-md)}
    .legend div{min-width:0}
    .legend dt{font-weight:500;color:var(--ink)}
    .legend dd{margin:2px 0 0;color:var(--muted)}
    @media (max-width:40rem){
        .scroll{margin:0;padding:0}
        .mtable td.m{text-align:left;width:auto}
        .mtable td.save{text-align:left;padding-top:var(--s2)}
    }
@endsection
@section('content')
@use('App\Support\Modules')
<div class="page-head">
    <div>
        <h1>Módulos</h1>
        <p class="lede">Qué tiene cada restaurante. Cada fila se guarda por separado.</p>
    </div>
</div>

<section>
    <div class="scroll">
    <table class="mtable">
        <thead><tr>
            <th data-label="">Restaurante</th>
            @foreach (Modules::ALL as $key => [$label, $desc, $page])
                <th class="m" data-label="{{ $label }}{{ $page ? '' : ' (de pago)' }}">{{ $label }}@unless ($page)<span class="paid">De pago</span>@endunless</th>
            @endforeach
            <th data-label=""><span class="sr-only">Guardar</span></th>
        </tr></thead>
        <tbody>
        @foreach ($restaurants as $r)
            @php($has = Modules::granted($r))
            <tr>
                <td class="name">{{ $r->name }}<small>/{{ $r->slug }}</small></td>
                @foreach (Modules::ALL as $key => [$label])
                    <td class="m"><input type="checkbox" form="m-{{ $r->slug }}" name="modules[]" value="{{ $key }}" aria-label="{{ $label }} en {{ $r->name }}" @checked(in_array($key, $has, true))></td>
                @endforeach
                <td class="save">
                    <form id="m-{{ $r->slug }}" method="post" action="{{ route('admin.modules.update', $r) }}">
                        @csrf
                        <button type="submit" class="secondary small" aria-label="Guardar {{ $r->name }}">Guardar</button>
                    </form>
                </td>
            </tr>
        @endforeach
        </tbody>
    </table>
    </div>
</section>

<section>
    <h2>Qué hace cada módulo</h2>
    <p class="muted">Un módulo de la página que se activa aparece al final de su página y como sección propia en su admin; el dueño lo puede apagar u ordenar en Contenido. Al quitarlo desaparece de la página y del admin, pero lo capturado se conserva.</p>
    <dl class="legend">
        @foreach (Modules::ALL as $key => [$label, $desc, $page])
            <div><dt>{{ $label }}{{ $page ? '' : ' · de pago' }}</dt><dd>{{ $desc }}</dd></div>
        @endforeach
    </dl>
</section>
<script>
// A row whose boxes changed since the page loaded is marked until it's saved.
document.querySelectorAll('.mtable tbody tr').forEach(tr => {
    const boxes = [...tr.querySelectorAll('input[type=checkbox]')];
    const start = boxes.map(b => b.checked).join();
    boxes.forEach(b => b.addEventListener('change', () => tr.classList.toggle('dirty', boxes.map(x => x.checked).join() !== start)));
});
</script>
@endsection
