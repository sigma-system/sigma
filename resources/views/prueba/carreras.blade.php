@extends('prueba.layout')

@section('title', 'SIGMA - Carreras')

@section('content')
    <h2>Módulo de Carreras</h2>

    @if ($carreraVer)
        <fieldset>
            <legend>Detalle de Carrera</legend>
            <table border="1">
                <thead>
                    <tr>
                        <th>Código</th>
                        <th>Nombre</th>
                        <th>Estatus</th>
                        <th>Semestres</th>
                        <th>Materias</th>
                        <th>Total UC</th>
                        <th>Prelaciones</th>
                    </tr>
                </thead>
                <tbody>
                    <tr>
                        <td>{{ $carreraVer['modelo']->codigo }}</td>
                        <td>{{ $carreraVer['modelo']->nombre }}</td>
                        <td>{{ $carreraVer['modelo']->estatus ? 'Habilitada' : 'Inhabilitada' }}</td>
                        <td>{{ $carreraVer['resumen']['total_semestres'] }}</td>
                        <td>{{ $carreraVer['resumen']['cantidad_materias'] }}</td>
                        <td>{{ $carreraVer['resumen']['total_unidades_credito'] }}</td>
                        <td>{{ $carreraVer['resumen']['total_prelaciones'] }}</td>
                    </tr>
                </tbody>
            </table>
            <p>
                <a href="{{ route('prueba.carreras', $verInhabilitadas ? ['estado' => 'inhabilitadas'] : []) }}">Cerrar detalle</a>
            </p>
        </fieldset>
    @endif

    @if ($carreraEditar)
        <form method="POST" action="{{ route('prueba.carreras.update', $carreraEditar->id) }}">
            @csrf
            @method('PUT')
            <fieldset>
                <legend>Editar Carrera</legend>
                <p>
                    <label for="editar_carrera_codigo">Código:</label>
                    <input type="text" id="editar_carrera_codigo" name="codigo" value="{{ old('codigo', $carreraEditar->codigo) }}" required>
                </p>
                <p>
                    <label for="editar_carrera_nombre">Nombre:</label>
                    <input type="text" id="editar_carrera_nombre" name="nombre" value="{{ old('nombre', $carreraEditar->nombre) }}" required>
                </p>
                <p>
                    <button type="submit">Guardar Cambios</button>
                    <a href="{{ route('prueba.carreras', $verInhabilitadas ? ['estado' => 'inhabilitadas'] : []) }}">Cancelar</a>
                </p>
            </fieldset>
        </form>
    @else
        <form method="POST" action="{{ route('prueba.carreras.store') }}">
            @csrf
            <fieldset>
                <legend>Registrar Carrera</legend>
                <p>
                    <label for="carrera_codigo">Código:</label>
                    <input type="text" id="carrera_codigo" name="codigo" value="{{ old('codigo') }}" required>
                </p>
                <p>
                    <label for="carrera_nombre">Nombre:</label>
                    <input type="text" id="carrera_nombre" name="nombre" value="{{ old('nombre') }}" required>
                </p>
                <p>
                    <button type="submit">Guardar Carrera</button>
                </p>
            </fieldset>
        </form>
    @endif

    <form method="GET" action="{{ route('prueba.carreras') }}">
        <fieldset>
            <legend>Resumen Académico</legend>
            <p>
                <label for="resumen_carrera">Carrera:</label>
                <select id="resumen_carrera" name="resumen_carrera">
                    @foreach ($carrerasSelect as $c)
                        <option value="{{ $c->id }}" @selected($idResumen === $c->id)>[{{ $c->codigo }}] {{ $c->nombre }}</option>
                    @endforeach
                </select>
                <button type="submit">Consultar</button>
            </p>
            @if ($resumen)
                <table border="1">
                    <thead>
                        <tr>
                            <th>Código</th>
                            <th>Carrera</th>
                            <th>Semestres</th>
                            <th>Materias</th>
                            <th>Total UC</th>
                            <th>Prelaciones</th>
                        </tr>
                    </thead>
                    <tbody>
                        <tr>
                            <td>{{ $resumen['carrera']['codigo'] }}</td>
                            <td>{{ $resumen['carrera']['nombre'] }}</td>
                            <td>{{ $resumen['total_semestres'] }}</td>
                            <td>{{ $resumen['cantidad_materias'] }}</td>
                            <td>{{ $resumen['total_unidades_credito'] }}</td>
                            <td>{{ $resumen['total_prelaciones'] }}</td>
                        </tr>
                    </tbody>
                </table>
            @endif
        </fieldset>
    </form>

    <h3>
        {{ $verInhabilitadas ? 'Carreras Inhabilitadas' : 'Carreras Activas' }}
        (<a href="{{ route('prueba.carreras') }}">Activas</a> |
        <a href="{{ route('prueba.carreras', ['estado' => 'inhabilitadas']) }}">Inhabilitadas</a>)
    </h3>

    <table border="1">
        <thead>
            <tr>
                <th>Código</th>
                <th>Nombre</th>
                <th>Estatus</th>
                <th colspan="3">Acciones</th>
            </tr>
        </thead>
        <tbody>
            @forelse ($carrerasLista as $carrera)
                <tr>
                    <td>{{ $carrera->codigo }}</td>
                    <td>{{ $carrera->nombre }}</td>
                    <td>{{ $carrera->estatus ? 'Habilitada' : 'Inhabilitada' }}</td>
                    @include('prueba.partials.acciones_fila', [
                        'rutaModulo' => route('prueba.carreras'),
                        'parametrosFiltro' => $verInhabilitadas ? ['estado' => 'inhabilitadas'] : [],
                        'idRegistro' => $carrera->id,
                        'estaActivo' => (bool) $carrera->estatus,
                        'rutaInhabilitar' => route('prueba.carreras.destroy', $carrera->id),
                        'rutaHabilitar' => route('prueba.carreras.enable', $carrera->id),
                    ])
                </tr>
            @empty
                <tr>
                    <td colspan="6">Sin registros.</td>
                </tr>
            @endforelse
        </tbody>
    </table>
@endsection
