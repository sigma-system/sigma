@extends('prueba.layout')

@section('title', 'SIGMA - Pensum')

@section('content')
    <h2>Módulo de Pensum</h2>

    <form method="GET" action="{{ route('prueba.pensum') }}">
        @if ($verInhabilitados)
            <input type="hidden" name="estado" value="inhabilitados">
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

    @if ($pensumVer)
        <fieldset>
            <legend>Detalle de Registro en Pensum</legend>
            <table border="1">
                <thead>
                    <tr>
                        <th>Carrera</th>
                        <th>Semestre</th>
                        <th>Código</th>
                        <th>Materia</th>
                        <th>Tipo</th>
                        <th>UC</th>
                        <th>Prelaciones</th>
                        <th>Estatus</th>
                    </tr>
                </thead>
                <tbody>
                    <tr>
                        <td>[{{ $pensumVer['modelo']->carrera?->codigo }}] {{ $pensumVer['modelo']->carrera?->nombre }}</td>
                        <td>{{ $pensumVer['modelo']->semestre?->nombre }}</td>
                        <td>{{ $pensumVer['modelo']->materia?->codigo }}</td>
                        <td>{{ $pensumVer['modelo']->materia?->nombre }}</td>
                        <td>{{ $pensumVer['modelo']->materia?->tipo_materium?->nombre }}</td>
                        <td>{{ $pensumVer['modelo']->materia?->unidades_creditos }}</td>
                        <td>
                            {{ $pensumVer['prelaciones']->isNotEmpty()
                                ? $pensumVer['prelaciones']->map(fn ($pr) => "{$pr->materiaPreladora?->codigo} - {$pr->materiaPreladora?->nombre}")->implode(', ')
                                : 'Sin prelación' }}
                        </td>
                        <td>{{ $pensumVer['modelo']->estatus ? 'Habilitado' : 'Inhabilitado' }}</td>
                    </tr>
                </tbody>
            </table>
            <p>
                <a href="{{ route('prueba.pensum', array_filter(['carrera' => $idCarrera > 0 ? $idCarrera : null, 'estado' => $verInhabilitados ? 'inhabilitados' : null])) }}">Cerrar detalle</a>
            </p>
        </fieldset>
    @endif

    @if ($pensumEditar)
        <fieldset>
            <legend>Editar Registro de Pensum</legend>
            <form method="POST" action="{{ route('prueba.pensum.update', $pensumEditar->id) }}">
                @csrf
                @method('PUT')
                <p>
                    <label for="editar_pensum_carrera">Carrera:</label>
                    <select id="editar_pensum_carrera" name="id_carrera" required>
                        @foreach ($carrerasSelect as $c)
                            <option value="{{ $c->id }}" @selected((int) old('id_carrera', $pensumEditar->id_carrera) === $c->id)>[{{ $c->codigo }}] {{ $c->nombre }}</option>
                        @endforeach
                    </select>
                </p>
                <p>
                    <label for="editar_pensum_semestre">Semestre:</label>
                    <select id="editar_pensum_semestre" name="id_semestre" required>
                        @foreach ($semestresSelect as $sem)
                            <option value="{{ $sem->id }}" @selected((int) old('id_semestre', $pensumEditar->id_semestre) === $sem->id)>{{ $sem->nombre }}</option>
                        @endforeach
                    </select>
                </p>
                <p>
                    <label for="editar_pensum_materia">Materia:</label>
                    <select id="editar_pensum_materia" name="id_materia" required>
                        @foreach ($materiasSelect as $mat)
                            <option value="{{ $mat->id }}" @selected((int) old('id_materia', $pensumEditar->id_materia) === $mat->id)>{{ $mat->codigo }} - {{ $mat->nombre }} ({{ $mat->unidades_creditos }} UC)</option>
                        @endforeach
                    </select>
                </p>
                <p>
                    <button type="submit">Guardar Cambios</button>
                    <a href="{{ route('prueba.pensum', array_filter(['carrera' => $idCarrera > 0 ? $idCarrera : null, 'estado' => $verInhabilitados ? 'inhabilitados' : null])) }}">Cancelar</a>
                </p>
            </form>
            <form method="POST" action="{{ route('prueba.pensum.destroy', $pensumEditar->id) }}">
                @csrf
                @method('DELETE')
                <input type="hidden" name="desde_editar" value="1">
                <p>
                    <button type="submit">Desasignar Materia</button>
                </p>
            </form>
        </fieldset>
    @else
        <form method="POST" action="{{ route('prueba.pensum.lote') }}">
            @csrf
            <input type="hidden" name="id_carrera" value="{{ $idCarrera }}">
            <fieldset>
                <legend>Asignar Lote de Materias</legend>
                <p>
                    <strong>Carrera:</strong>
                    {{ $carreraActual ? "[{$carreraActual->codigo}] {$carreraActual->nombre}" : 'Sin carreras registradas' }}
                </p>
                <p>
                    <label for="lote_semestre">Semestre:</label>
                    <select id="lote_semestre" name="id_semestre" required>
                        @foreach ($semestresSelect as $sem)
                            <option value="{{ $sem->id }}" @selected((int) old('id_semestre') === $sem->id)>{{ $sem->nombre }}</option>
                        @endforeach
                    </select>
                </p>
                <p><strong>Selecciona una o más materias:</strong></p>
                <table border="1">
                    <thead>
                        <tr>
                            <th>Seleccionar</th>
                            <th>Código</th>
                            <th>Materia</th>
                            <th>Tipo</th>
                            <th>UC</th>
                            <th>Estado{{ $carreraActual ? " ({$carreraActual->codigo})" : '' }}</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse ($materiasSelect as $mat)
                            <tr>
                                <td>
                                    <input
                                        type="checkbox"
                                        id="lote_materia_{{ $mat->id }}"
                                        name="materias[]"
                                        value="{{ $mat->id }}"
                                        @checked(in_array($mat->id, array_map('intval', (array) old('materias', [])), true))
                                    >
                                </td>
                                <td><label for="lote_materia_{{ $mat->id }}">{{ $mat->codigo }}</label></td>
                                <td><label for="lote_materia_{{ $mat->id }}">{{ $mat->nombre }}</label></td>
                                <td>{{ $mat->tipo_materium?->nombre }}</td>
                                <td>{{ $mat->unidades_creditos }}</td>
                                <td>{{ isset($asignadasCarrera[$mat->id]) ? "Ya registrada ({$asignadasCarrera[$mat->id]})" : 'Disponible' }}</td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="6">No hay materias registradas todavía.</td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
                <p>
                    <button type="submit">Asignar Materias Seleccionadas</button>
                </p>
            </fieldset>
        </form>

        <form method="POST" action="{{ route('prueba.pensum.clonar') }}">
            @csrf
            <fieldset>
                <legend>Clonar Pensum</legend>
                <p>
                    <label for="clonar_origen">Origen:</label>
                    <select id="clonar_origen" name="id_carrera_origen" required>
                        @foreach ($carrerasSelect as $c)
                            <option value="{{ $c->id }}" @selected((int) old('id_carrera_origen', $idCarrera) === $c->id)>[{{ $c->codigo }}] {{ $c->nombre }}</option>
                        @endforeach
                    </select>
                </p>
                <p>
                    <label for="clonar_destino">Destino:</label>
                    <select id="clonar_destino" name="id_carrera_destino" required>
                        @foreach ($carrerasSelect as $c)
                            <option value="{{ $c->id }}" @selected((int) old('id_carrera_destino') === $c->id)>[{{ $c->codigo }}] {{ $c->nombre }}</option>
                        @endforeach
                    </select>
                </p>
                <p>
                    <label><input type="checkbox" name="clonar_prelaciones" value="1" checked> Clonar prelaciones compatibles</label>
                    <label><input type="checkbox" name="reemplazar" value="1"> Reemplazar destino</label>
                </p>
                <p>
                    <button type="submit">Clonar Pensum</button>
                </p>
            </fieldset>
        </form>
    @endif

    <h3>
        {{ $verInhabilitados ? 'Pensum Inhabilitados' : 'Malla Curricular' }}
        (<a href="{{ route('prueba.pensum', $idCarrera > 0 ? ['carrera' => $idCarrera] : []) }}">Activos</a> |
        <a href="{{ route('prueba.pensum', array_filter(['carrera' => $idCarrera > 0 ? $idCarrera : null, 'estado' => 'inhabilitados'])) }}">Inhabilitados</a>)
    </h3>

    @if (! $verInhabilitados)
        @if ($pensum)
            <table border="1">
                <thead>
                    <tr>
                        <th>Carrera</th>
                        <th>Total Materias</th>
                        <th>Total UC</th>
                    </tr>
                </thead>
                <tbody>
                    <tr>
                        <td>[{{ $pensum['carrera']['codigo'] }}] {{ $pensum['carrera']['nombre'] }}</td>
                        <td>{{ $pensum['total_materias'] }}</td>
                        <td>{{ $pensum['total_unidades_credito'] }}</td>
                    </tr>
                </tbody>
            </table>

            <br>

            <table border="1">
                <thead>
                    <tr>
                        <th>Semestre</th>
                        <th>Código</th>
                        <th>Materia</th>
                        <th>Tipo</th>
                        <th>Prelaciones</th>
                        <th>UC</th>
                        <th colspan="3">Acciones</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse ($pensum['semestres'] as $semestre)
                        @foreach ($semestre['materias'] as $mat)
                            @php($idPensum = $pensumIdsPorCodigo[$mat['codigo']] ?? null)
                            <tr>
                                <td>{{ $semestre['semestre'] }}</td>
                                <td>{{ $mat['codigo'] }}</td>
                                <td>{{ $mat['nombre'] }}</td>
                                <td>{{ $mat['tipo'] }}</td>
                                <td>{{ count($mat['prelaciones']) ? collect($mat['prelaciones'])->pluck('codigo')->implode(', ') : 'Sin prelación' }}</td>
                                <td>{{ $mat['unidades_creditos'] }}</td>
                                @if ($idPensum)
                                    @include('prueba.partials.acciones_fila', [
                                        'rutaModulo' => route('prueba.pensum'),
                                        'parametrosFiltro' => $idCarrera > 0 ? ['carrera' => $idCarrera] : [],
                                        'idRegistro' => $idPensum,
                                        'estaActivo' => true,
                                        'rutaInhabilitar' => route('prueba.pensum.destroy', $idPensum),
                                        'rutaHabilitar' => route('prueba.pensum.enable', $idPensum),
                                    ])
                                @else
                                    <td colspan="3">-</td>
                                @endif
                            </tr>
                        @endforeach
                        <tr>
                            <td colspan="5"><strong>Sumatoria UC {{ $semestre['semestre'] }}</strong></td>
                            <td><strong>{{ $semestre['total_unidades_credito'] }}</strong></td>
                            <td colspan="3"></td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="9">Sin materias en este pensum.</td>
                        </tr>
                    @endforelse
                </tbody>
                @if ($pensum['total_materias'] > 0)
                    <tfoot>
                        <tr>
                            <td colspan="5"><strong>Total UC del Pensum</strong></td>
                            <td><strong>{{ $pensum['total_unidades_credito'] }}</strong></td>
                            <td colspan="3"></td>
                        </tr>
                    </tfoot>
                @endif
            </table>
        @else
            <table border="1">
                <thead>
                    <tr>
                        <th>Semestre</th>
                        <th>Código</th>
                        <th>Materia</th>
                        <th>Tipo</th>
                        <th>Prelaciones</th>
                        <th>UC</th>
                        <th colspan="3">Acciones</th>
                    </tr>
                </thead>
                <tbody>
                    <tr>
                        <td colspan="9">Sin materias registradas en el pensum.</td>
                    </tr>
                </tbody>
            </table>
        @endif
    @else
        <table border="1">
            <thead>
                <tr>
                    <th>Carrera</th>
                    <th>Semestre</th>
                    <th>Código</th>
                    <th>Materia</th>
                    <th>Estatus</th>
                    <th colspan="3">Acciones</th>
                </tr>
            </thead>
            <tbody>
                @forelse ($inhabilitados as $item)
                    <tr>
                        <td>{{ $item->carrera?->codigo }}</td>
                        <td>{{ $item->semestre?->nombre }}</td>
                        <td>{{ $item->materia?->codigo }}</td>
                        <td>{{ $item->materia?->nombre }}</td>
                        <td>Inhabilitado</td>
                        @include('prueba.partials.acciones_fila', [
                            'rutaModulo' => route('prueba.pensum'),
                            'parametrosFiltro' => array_filter([
                                'carrera' => $idCarrera > 0 ? $idCarrera : null,
                                'estado' => 'inhabilitados',
                                'page' => request('page'),
                            ]),
                            'idRegistro' => $item->id,
                            'estaActivo' => false,
                            'rutaInhabilitar' => route('prueba.pensum.destroy', $item->id),
                            'rutaHabilitar' => route('prueba.pensum.enable', $item->id),
                        ])
                    </tr>
                @empty
                    <tr>
                        <td colspan="8">Sin registros inhabilitados.</td>
                    </tr>
                @endforelse
            </tbody>
        </table>

        <p>
            @if ($inhabilitados->previousPageUrl())
                <a href="{{ $inhabilitados->previousPageUrl() }}">Anterior</a>
            @endif
            @if ($inhabilitados->previousPageUrl() && $inhabilitados->nextPageUrl())
                |
            @endif
            @if ($inhabilitados->nextPageUrl())
                <a href="{{ $inhabilitados->nextPageUrl() }}">Siguiente</a>
            @endif
        </p>
    @endif
@endsection
