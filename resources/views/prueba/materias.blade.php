@extends('prueba.layout')

@section('title', 'SIGMA - Materias')

@section('content')
    <h2>Módulo de Materias</h2>

    @if ($materiaVer)
        <fieldset>
            <legend>Detalle de Materia</legend>
            <table border="1">
                <thead>
                    <tr>
                        <th>Código</th>
                        <th>Nombre</th>
                        <th>UC</th>
                        <th>Tipo</th>
                        <th>Estatus</th>
                        <th>Pensum Activos</th>
                    </tr>
                </thead>
                <tbody>
                    <tr>
                        <td>{{ $materiaVer->codigo }}</td>
                        <td>{{ $materiaVer->nombre }}</td>
                        <td>{{ $materiaVer->unidades_creditos }}</td>
                        <td>{{ $materiaVer->tipo_materium?->nombre }}</td>
                        <td>{{ $materiaVer->estatus ? 'Habilitada' : 'Inhabilitada' }}</td>
                        <td>
                            {{ $materiaVer->pensums->isNotEmpty()
                                ? $materiaVer->pensums->map(fn ($p) => "{$p->carrera?->codigo} ({$p->semestre?->nombre})")->implode(', ')
                                : 'Sin asignar' }}
                        </td>
                    </tr>
                </tbody>
            </table>
            <p>
                <a href="{{ route('prueba.materias', $verInhabilitadas ? ['estado' => 'inhabilitadas'] : []) }}">Cerrar detalle</a>
            </p>
        </fieldset>
    @endif

    @if ($materiaEditar)
        <form method="POST" action="{{ route('prueba.materias.update', $materiaEditar->id) }}">
            @csrf
            @method('PUT')
            <fieldset>
                <legend>Editar Materia</legend>
                <p>
                    <label for="editar_materia_codigo">Código:</label>
                    <input type="text" id="editar_materia_codigo" name="codigo" value="{{ old('codigo', $materiaEditar->codigo) }}" required>
                </p>
                <p>
                    <label for="editar_materia_nombre">Nombre:</label>
                    <input type="text" id="editar_materia_nombre" name="nombre" value="{{ old('nombre', $materiaEditar->nombre) }}" required>
                </p>
                <p>
                    <label for="editar_materia_uc">Unidades de Crédito:</label>
                    <input type="number" id="editar_materia_uc" name="unidades_creditos" value="{{ old('unidades_creditos', $materiaEditar->unidades_creditos) }}" min="1" max="20" required>
                </p>
                <p>
                    <label for="editar_materia_tipo">Tipo:</label>
                    <select id="editar_materia_tipo" name="id_tipo_materia" required>
                        @foreach ($tiposSelect as $tipo)
                            <option value="{{ $tipo->id }}" @selected((int) old('id_tipo_materia', $materiaEditar->id_tipo_materia) === $tipo->id)>{{ $tipo->nombre }}</option>
                        @endforeach
                    </select>
                </p>
                <p>
                    <button type="submit">Guardar Cambios</button>
                    <a href="{{ route('prueba.materias', $verInhabilitadas ? ['estado' => 'inhabilitadas'] : []) }}">Cancelar</a>
                </p>
            </fieldset>
        </form>
    @else
        <form method="GET" action="{{ route('prueba.materias') }}">
            <fieldset>
                <legend>Buscar Materia por Código</legend>
                <p>
                    <label for="codigo_buscar">Código:</label>
                    <input type="text" id="codigo_buscar" name="codigo_buscar" value="{{ request('codigo_buscar') }}">
                    <button type="submit">Buscar</button>
                </p>
                @if ($busquedaMateria)
                    <table border="1">
                        <thead>
                            <tr>
                                <th>Código</th>
                                <th>Nombre</th>
                                <th>UC</th>
                                <th>Tipo</th>
                                <th>Estatus</th>
                                <th colspan="3">Acciones</th>
                            </tr>
                        </thead>
                        <tbody>
                            <tr>
                                <td>{{ $busquedaMateria->codigo }}</td>
                                <td>{{ $busquedaMateria->nombre }}</td>
                                <td>{{ $busquedaMateria->unidades_creditos }}</td>
                                <td>{{ $busquedaMateria->tipo_materium?->nombre }}</td>
                                <td>{{ $busquedaMateria->estatus ? 'Habilitada' : 'Inhabilitada' }}</td>
                                @include('prueba.partials.acciones_fila', [
                                    'rutaModulo' => route('prueba.materias'),
                                    'parametrosFiltro' => $verInhabilitadas ? ['estado' => 'inhabilitadas'] : [],
                                    'idRegistro' => $busquedaMateria->id,
                                    'estaActivo' => (bool) $busquedaMateria->estatus,
                                    'rutaInhabilitar' => route('prueba.materias.destroy', $busquedaMateria->id),
                                    'rutaHabilitar' => route('prueba.materias.enable', $busquedaMateria->id),
                                ])
                            </tr>
                        </tbody>
                    </table>
                @endif
            </fieldset>
        </form>

        <form method="POST" action="{{ route('prueba.materias.store') }}">
            @csrf
            <fieldset>
                <legend>Registrar Materia</legend>
                <p>
                    <label for="materia_codigo">Código:</label>
                    <input type="text" id="materia_codigo" name="codigo" value="{{ old('codigo') }}" required>
                </p>
                <p>
                    <label for="materia_nombre">Nombre:</label>
                    <input type="text" id="materia_nombre" name="nombre" value="{{ old('nombre') }}" required>
                </p>
                <p>
                    <label for="materia_uc">Unidades de Crédito:</label>
                    <input type="number" id="materia_uc" name="unidades_creditos" value="{{ old('unidades_creditos', 4) }}" min="1" max="20" required>
                </p>
                <p>
                    <label for="materia_tipo">Tipo:</label>
                    <select id="materia_tipo" name="id_tipo_materia" required>
                        @foreach ($tiposSelect as $tipo)
                            <option value="{{ $tipo->id }}" @selected((int) old('id_tipo_materia') === $tipo->id)>{{ $tipo->nombre }}</option>
                        @endforeach
                    </select>
                </p>
                <p>
                    <button type="submit">Guardar Materia</button>
                </p>
            </fieldset>
        </form>
    @endif

    <h3>Tipos de Materia</h3>
    <table border="1">
        <thead>
            <tr>
                <th>Nombre</th>
                <th>Estatus</th>
            </tr>
        </thead>
        <tbody>
            @foreach ($tiposLista as $tipo)
                <tr>
                    <td>{{ $tipo->nombre }}</td>
                    <td>{{ $tipo->estatus ? 'Habilitado' : 'Inhabilitado' }}</td>
                </tr>
            @endforeach
        </tbody>
    </table>

    <h3>
        {{ $verInhabilitadas ? 'Materias Inhabilitadas' : 'Materias Activas' }}
        (<a href="{{ route('prueba.materias') }}">Activas</a> |
        <a href="{{ route('prueba.materias', ['estado' => 'inhabilitadas']) }}">Inhabilitadas</a>)
    </h3>

    <table border="1">
        <thead>
            <tr>
                <th>Código</th>
                <th>Nombre</th>
                <th>UC</th>
                <th>Tipo</th>
                <th>Estatus</th>
                <th colspan="3">Acciones</th>
            </tr>
        </thead>
        <tbody>
            @forelse ($materiasLista as $materia)
                <tr>
                    <td>{{ $materia->codigo }}</td>
                    <td>{{ $materia->nombre }}</td>
                    <td>{{ $materia->unidades_creditos }}</td>
                    <td>{{ $materia->tipo_materium?->nombre }}</td>
                    <td>{{ $materia->estatus ? 'Habilitada' : 'Inhabilitada' }}</td>
                    @include('prueba.partials.acciones_fila', [
                        'rutaModulo' => route('prueba.materias'),
                        'parametrosFiltro' => array_filter([
                            'estado' => $verInhabilitadas ? 'inhabilitadas' : null,
                            'page' => request('page'),
                        ]),
                        'idRegistro' => $materia->id,
                        'estaActivo' => (bool) $materia->estatus,
                        'rutaInhabilitar' => route('prueba.materias.destroy', $materia->id),
                        'rutaHabilitar' => route('prueba.materias.enable', $materia->id),
                    ])
                </tr>
            @empty
                <tr>
                    <td colspan="8">Sin registros.</td>
                </tr>
            @endforelse
        </tbody>
    </table>

    <p>
        @if ($materiasLista->previousPageUrl())
            <a href="{{ $materiasLista->previousPageUrl() }}">Anterior</a>
        @endif
        @if ($materiasLista->previousPageUrl() && $materiasLista->nextPageUrl())
            |
        @endif
        @if ($materiasLista->nextPageUrl())
            <a href="{{ $materiasLista->nextPageUrl() }}">Siguiente</a>
        @endif
    </p>
@endsection
