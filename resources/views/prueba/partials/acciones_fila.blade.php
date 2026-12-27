<td>
    <form method="GET" action="{{ $rutaModulo }}">
        @foreach ($parametrosFiltro ?? [] as $clave => $valor)
            @if ($valor !== null && $valor !== '')
                <input type="hidden" name="{{ $clave }}" value="{{ $valor }}">
            @endif
        @endforeach
        <input type="hidden" name="ver" value="{{ $idRegistro }}">
        <button type="submit">Ver</button>
    </form>
</td>
<td>
    <form method="GET" action="{{ $rutaModulo }}">
        @foreach ($parametrosFiltro ?? [] as $clave => $valor)
            @if ($valor !== null && $valor !== '')
                <input type="hidden" name="{{ $clave }}" value="{{ $valor }}">
            @endif
        @endforeach
        <input type="hidden" name="editar" value="{{ $idRegistro }}">
        <button type="submit">Editar</button>
    </form>
</td>
<td>
    @if ($estaActivo)
        <form method="POST" action="{{ $rutaInhabilitar }}">
            @csrf
            @method('DELETE')
            <button type="submit">Inhabilitar</button>
        </form>
    @else
        <form method="POST" action="{{ $rutaHabilitar }}">
            @csrf
            @method('PATCH')
            <button type="submit">Habilitar</button>
        </form>
    @endif
</td>
