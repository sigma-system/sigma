@extends('prueba.layout')

@section('title', 'SIGMA - Inicio Módulo Académico')

@section('content')
    <h2>Módulos Disponibles</h2>

    <table border="1">
        <thead>
            <tr>
                <th>Módulo</th>
                <th>Registros Activos</th>
                <th>Acceso</th>
            </tr>
        </thead>
        <tbody>
            @foreach ($modulos as $item)
                <tr>
                    <td>{{ $item['modulo'] }}</td>
                    <td>{{ $item['registros'] }}</td>
                    <td><a href="{{ $item['ruta'] }}">Abrir</a></td>
                </tr>
            @endforeach
        </tbody>
    </table>
@endsection
