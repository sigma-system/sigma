<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>@yield('title', 'SIGMA - Módulo Académico')</title>
</head>
<body>

<header>
    <h1>SIGMA - Módulo Académico</h1>
    <nav aria-label="Módulos">
        <a href="{{ route('academico.prueba') }}">Inicio</a> |
        <a href="{{ route('prueba.carreras') }}">1. Carreras</a> |
        <a href="{{ route('prueba.materias') }}">2. Materias</a> |
        <a href="{{ route('prueba.pensum') }}">3. Pensum</a> |
        <a href="{{ route('prueba.prelaciones') }}">4. Prelaciones</a>
    </nav>

    @if (session('exito'))
        <p role="status"><strong>{{ session('exito') }}</strong></p>
    @endif

    @if (! empty($errorAmigable) || session('errorAmigable'))
        <p role="alert"><strong>{{ $errorAmigable ?: session('errorAmigable') }}</strong></p>
    @endif

    @if ($errors->any())
        <table border="1" role="alert">
            <thead>
                <tr>
                    <th>Errores de validación</th>
                </tr>
            </thead>
            <tbody>
                @foreach ($errors->all() as $error)
                    <tr>
                        <td>{{ $error }}</td>
                    </tr>
                @endforeach
            </tbody>
        </table>
    @endif
</header>

<hr>

<main>
    @yield('content')
</main>

</body>
</html>
