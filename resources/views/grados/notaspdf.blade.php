<!DOCTYPE html>
<html>
<head>
    <meta charset="utf-8">
    <title>Notas de {{ $user->name }}</title>
    <style>
        body { font-family: DejaVu Sans, sans-serif; font-size: 12px; }
        h1 { text-align: center; margin-bottom: 1em; }
        table {
            width: 100%;
            border-collapse: collapse;
            margin-top: 1em;
        }
        th, td {
            border: 1px solid #333;
            padding: 0.5em;
            text-align: left;
        }
        th { background-color: #f0f0f0; }
    </style>
</head>
<body>
    <h1>Notas del grado “{{ $grado->name }}”</h1>
    <p>
        <strong>Estudiante:</strong> {{ $user->name }}
        @if(!empty($user->email))
            ({{ $user->email }})
        @endif
    </p>

    <table>
        <thead>
            <tr>
                <th>Área</th>
                <th>Nota</th>
            </tr>
        </thead>
        <tbody>
            @foreach($l_notas as $nota)
                <tr>
                    <td>{{ $nota['nombre'] }}</td>
                    <td>{{ $nota['nota'] !== null ? $nota['nota'] : 'Sin calificar' }}</td>
                </tr>
            @endforeach
        </tbody>
    </table>
</body>
</html>
