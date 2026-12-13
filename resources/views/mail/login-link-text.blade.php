@php($where = $restaurants ? ' ('.implode(', ', $restaurants).')' : '')
Hola {!! $name !!}:

@if ($reset)
Recibimos una solicitud para cambiar su contraseña de TapFlower. Para elegir una nueva, abra este enlace:

{!! $link !!}

Funciona una sola vez durante {!! $valid !!}. Si usted no lo pidió, ignore este correo: su contraseña sigue igual.
@else
Le damos acceso a TapFlower{!! $where !!}, donde verá los reportes semanales, los mensajes de sus clientes y su equipo.

1. Abra este enlace y elija su contraseña (funciona una sola vez durante {!! $valid !!}):

{!! $link !!}

2. Después entre siempre en {!! $login !!} con su correo ({!! $email !!}) y su contraseña. La primera vez en cada teléfono o computadora le enviaremos un código por correo.
@endif

No comparta este enlace ni su contraseña. Nadie de Marketing Sunflower se los pedirá.

Marketing Sunflower
