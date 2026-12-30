@foreach ($m['paras'] as $t)
{!! $t !!}

@endforeach
@foreach ($m['rows'] as $k => $v)
{!! $k !!}: {!! $v !!}
@endforeach
@if ($m['button'])

{!! $m['button'][0] !!}:
{!! $m['button'][1] !!}

@endif
@foreach ($m['after'] as $t)
{!! $t !!}

@endforeach
@if ($m['sign'])
Kind regards,
Prosper
ShiftTech Global Solutions
@endif
