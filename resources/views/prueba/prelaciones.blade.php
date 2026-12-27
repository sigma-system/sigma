@extends('prueba.layout')

@section('title', 'SIGMA - Prelaciones')

@section('content')
    <h2>Módulo de Prelaciones</h2>

    <form method="GET" action="{{ route('prueba.prelaciones') }}">
        @if ($verInhabilitadas)
            <input type="hidden" name="estado" value="inhabilitadas">
        @endif
        <fieldset>
            <legend>Seleccionar Carrera</legend>
            <p>
                <label for="carrera">Carrera:</label>
                <select id="carrera" name="carrera">
                    @foreach ($carrerasSelect as $c)
                        <option value="{{ $c->id }}" @selected($idCarrera === $c->id)>[{{ $c->codigo }}] {{ $c->nombre }}</option>
                    @endforeach
                </select>
                <button type="submit">Consultar</button>
            </p>
        </fieldset>
    </form>

    @if ($prelacionVer)
        <fieldset>
            <legend>Detalle de Prelación</legend>
            <table border="1">
                <thead>
                    <tr>
                        <th>Carrera</th>
                        <th>Preladora</th>
                        <th>Semestre Preladora</th>
                        <th>Prelada</th>
                        <th>Semestre Prelada</th>
                        <th>Estatus</th>
                    </tr>
                </thead>
                <tbody>
                    <tr>
                        <td>[{{ $prelacionVer['modelo']->carrera?->codigo }}] {{ $prelacionVer['modelo']->carrera?->nombre }}</td>
                        <td>{{ $prelacionVer['modelo']->materiaPreladora?->codigo }} - {{ $prelacionVer['modelo']->materiaPreladora?->nombre }}</td>
                        <td>{{ $prelacionVer['semestrePreladora'] }}</td>
                        <td>{{ $prelacionVer['modelo']->materiaPrelada?->codigo }} - {{ $prelacionVer['modelo']->materiaPrelada?->nombre }}</td>
                        <td>{{ $prelacionVer['semestrePrelada'] }}</td>
                        <td>{{ $prelacionVer['modelo']->estatus ? 'Habilitada' : 'Inhabilitada' }}</td>
                    </tr>
                </tbody>
            </table>
            <p>
                <a href="{{ route('prueba.prelaciones', array_filter(['carrera' => $idCarrera > 0 ? $idCarrera : null, 'estado' => $verInhabilitadas ? 'inhabilitadas' : null])) }}">Cerrar detalle</a>
            </p>
        </fieldset>
    @endif

    @if ($prelacionEditar)
        <form method="POST" action="{{ route('prueba.prelaciones.update', $prelacionEditar->id) }}">
            @csrf
            @method('PUT')
            <input type="hidden" name="id_carrera" value="{{ $prelacionEditar->id_carrera }}">
            <fieldset>
                <legend>Editar Prelación</legend>
                <p>
                    <strong>Carrera:</strong>
                    [{{ $prelacionEditar->carrera?->codigo }}] {{ $prelacionEditar->carrera?->nombre }}
                </p>
                <p>
                    <label for="editar_prel_prelada">Materia Prelada:</label>
                    <select id="editar_prel_prelada" name="id_materia_prelada" required>
                        @forelse ($materiasCarrera as $item)
                            <option value="{{ $item->materia->id }}" @selected((int) old('id_materia_prelada', $prelacionEditar->id_materia_prelada) === $item->materia->id)>
                                [{{ $item->semestre?->nombre }}] {{ $item->materia->codigo }} - {{ $item->materia->nombre }}
                            </option>
                        @empty
                            <option value="">Sin materias registradas en el pensum</option>
                        @endforelse
                    </select>
                </p>
                <p>
                    <label for="editar_prel_preladora">Materia Preladora:</label>
                    <select id="editar_prel_preladora" name="id_materia_preladora" required>
                        @forelse ($materiasCarrera as $item)
                            <option value="{{ $item->materia->id }}" @selected((int) old('id_materia_preladora', $prelacionEditar->id_materia_preladora) === $item->materia->id)>
                                [{{ $item->semestre?->nombre }}] {{ $item->materia->codigo }} - {{ $item->materia->nombre }}
                            </option>
                        @empty
                            <option value="">Sin materias registradas en el pensum</option>
                        @endforelse
                    </select>
                </p>
                <p>
                    <button type="submit">Guardar Cambios</button>
                    <a href="{{ route('prueba.prelaciones', array_filter(['carrera' => $idCarrera > 0 ? $idCarrera : null, 'estado' => $verInhabilitadas ? 'inhabilitadas' : null])) }}">Cancelar</a>
                </p>
            </fieldset>
        </form>
    @else
        <form method="POST" action="{{ route('prueba.prelaciones.store') }}">
            @csrf
            <input type="hidden" name="id_carrera" value="{{ $idCarrera }}">
            <fieldset>
                <legend>Registrar Prelación</legend>
                <p>
                    <strong>Carrera:</strong>
                    {{ $carreraActual ? "[{$carreraActual->codigo}] {$carreraActual->nombre}" : 'Sin carreras registradas' }}
                </p>
                <p>
                    <label for="prel_prelada">Materia Prelada:</label>
                    <select id="prel_prelada" name="id_materia_prelada" required>
                        @forelse ($materiasCarrera as $item)
                            <option value="{{ $item->materia->id }}" @selected((int) old('id_materia_prelada') === $item->materia->id)>
                                [{{ $item->semestre?->nombre }}] {{ $item->materia->codigo }} - {{ $item->materia->nombre }}
                            </option>
                        @empty
                            <option value="">Sin materias asignadas al pensum de esta carrera</option>
                        @endforelse
                    </select>
                </p>
                <p>
                    <label for="prel_preladora">Materia Preladora:</label>
                    <select id="prel_preladora" name="id_materia_preladora" required>
                        @forelse ($materiasCarrera as $item)
                            <option value="{{ $item->materia->id }}" @selected((int) old('id_materia_preladora') === $item->materia->id)>
                                [{{ $item->semestre?->nombre }}] {{ $item->materia->codigo }} - {{ $item->materia->nombre }}
                            </option>
                        @empty
                            <option value="">Sin materias asignadas al pensum de esta carrera</option>
                        @endforelse
                    </select>
                    <button type="submit">Guardar Prelación</button>
                </p>
            </fieldset>
        </form>

        <form method="GET" action="{{ route('prueba.prelaciones') }}">
            <input type="hidden" name="carrera" value="{{ $idCarrera }}">
            <input type="hidden" name="req_carrera" value="{{ $idCarrera }}">
            <fieldset>
                <legend>Verificar Requisitos de Estudiante</legend>
                <p>
                    <label for="req_usuario">Estudiante:</label>
                    <select id="req_usuario" name="req_usuario">
                        @foreach ($estudiantesSelect as $est)
                            <option value="{{ $est->id }}" @selected(request()->integer('req_usuario') === $est->id)>{{ $est->nombres }} {{ $est->apellidos }} ({{ $est->cedula }})</option>
                        @endforeach
                    </select>
                </p>
                <p>
                    <label for="req_materia">Materia:</label>
                    <select id="req_materia" name="req_materia">
                        @forelse ($materiasCarrera as $item)
                            <option value="{{ $item->materia->id }}" @selected(request()->integer('req_materia') === $item->materia->id)>
                                [{{ $item->semestre?->nombre }}] {{ $item->materia->codigo }} - {{ $item->materia->nombre }}
                            </option>
                        @empty
                            <option value="">Sin materias asignadas al pensum de esta carrera</option>
                        @endforelse
                    </select>
                    <button type="submit">Verificar</button>
                </p>
                @if ($resultadoRequisitos)
                    <table border="1">
                        <thead>
                            <tr>
                                <th>Cédula</th>
                                <th>Carrera</th>
                                <th>Materia</th>
                                <th>Resultado</th>
                            </tr>
                        </thead>
                        <tbody>
                            <tr>
                                <td>{{ $resultadoRequisitos['estudiante'] }}</td>
                                <td>{{ $resultadoRequisitos['carrera'] }}</td>
                                <td>{{ $resultadoRequisitos['materia'] }}</td>
                                <td>{{ $resultadoRequisitos['resultado'] }}</td>
                            </tr>
                        </tbody>
                    </table>
                @endif
            </fieldset>
        </form>
    @endif

    <h3>
        {{ $verInhabilitadas ? 'Prelaciones Inhabilitadas' : 'Prelaciones Activas' }}
        (<a href="{{ route('prueba.prelaciones', $idCarrera > 0 ? ['carrera' => $idCarrera] : []) }}">Activas</a> |
        <a href="{{ route('prueba.prelaciones', array_filter(['carrera' => $idCarrera > 0 ? $idCarrera : null, 'estado' => 'inhabilitadas'])) }}">Inhabilitadas</a>)
    </h3>

    @if (! $verInhabilitadas)
        @if ($prelaciones)
            <table border="1">
                <thead>
                    <tr>
                        <th>Preladora</th>
                        <th>Semestre Preladora</th>
                        <th>Prelada</th>
                        <th>Semestre Prelada</th>
                        <th colspan="3">Acciones</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse ($prelaciones['prelaciones'] as $p)
                        @php($idPrelacion = $prelacionIdsPorPar["{$p['materia_preladora']['codigo']}|{$p['materia_prelada']['codigo']}"] ?? null)
                        <tr>
                            <td>{{ $p['materia_preladora']['codigo'] }} - {{ $p['materia_preladora']['nombre'] }}</td>
                            <td>{{ $p['materia_preladora']['semestre'] }}</td>
                            <td>{{ $p['materia_prelada']['codigo'] }} - {{ $p['materia_prelada']['nombre'] }}</td>
                            <td>{{ $p['materia_prelada']['semestre'] }}</td>
                            @if ($idPrelacion)
                                @include('prueba.partials.acciones_fila', [
                                    'rutaModulo' => route('prueba.prelaciones'),
                                    'parametrosFiltro' => $idCarrera > 0 ? ['carrera' => $idCarrera] : [],
                                    'idRegistro' => $idPrelacion,
                                    'estaActivo' => true,
                                    'rutaInhabilitar' => route('prueba.prelaciones.destroy', $idPrelacion),
                                    'rutaHabilitar' => route('prueba.prelaciones.enable', $idPrelacion),
                                ])
                            @else
                                <td colspan="3">-</td>
                            @endif
                        </tr>
                    @empty
                        <tr>
                            <td colspan="7">Sin prelaciones registradas.</td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        @else
            <table border="1">
                <thead>
                    <tr>
                        <th>Preladora</th>
                        <th>Semestre Preladora</th>
                        <th>Prelada</th>
                        <th>Semestre Prelada</th>
                        <th colspan="3">Acciones</th>
                    </tr>
                </thead>
                <tbody>
                    <tr>
                        <td colspan="7">Sin prelaciones registradas.</td>
                    </tr>
                </tbody>
            </table>
        @endif
    @else
        <table border="1">
            <thead>
                <tr>
                    <th>Carrera</th>
                    <th>Preladora</th>
                    <th>Prelada</th>
                    <th>Estatus</th>
                    <th colspan="3">Acciones</th>
                </tr>
            </thead>
            <tbody>
                @forelse ($inhabilitadasLista as $item)
                    <tr>
                        <td>{{ $item->carrera?->codigo }}</td>
                        <td>{{ $item->materiaPreladora?->codigo }} - {{ $item->materiaPreladora?->nombre }}</td>
                        <td>{{ $item->materiaPrelada?->codigo }} - {{ $item->materiaPrelada?->nombre }}</td>
                        <td>Inhabilitada</td>
                        @include('prueba.partials.acciones_fila', [
                            'rutaModulo' => route('prueba.prelaciones'),
                            'parametrosFiltro' => array_filter([
                                'carrera' => $idCarrera > 0 ? $idCarrera : null,
                                'estado' => 'inhabilitadas',
                            ]),
                            'idRegistro' => $item->id,
                            'estaActivo' => false,
                            'rutaInhabilitar' => route('prueba.prelaciones.destroy', $item->id),
                            'rutaHabilitar' => route('prueba.prelaciones.enable', $item->id),
                        ])
                    </tr>
                @empty
                    <tr>
                        <td colspan="7">Sin prelaciones inhabilitadas.</td>
                    </tr>
                @endforelse
            </tbody>
        </table>
    @endif
@endsection
