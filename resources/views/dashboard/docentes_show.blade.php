@extends('adminlte::page')

@section('title', 'Retroalimentación automática')

@section('content_header')
    <h1 class="mb-4">Estado de los estudiantes</h1>
@stop

@section('content')
    @if(session('success'))
        <div class="alert alert-success">{{ session('success') }}</div>
    @endif

    @forelse($students as $student)
        <div class="card mb-4 shadow-sm border-{{ $student['estado'] === 'Aprobado' ? 'success' : 'danger' }}">
            <div class="card-header bg-{{ $student['estado'] === 'Aprobado' ? 'success' : 'danger' }} text-white d-flex justify-content-between">
                <h3 class="card-title mb-0">{{ $student['fullname'] }}</h3>
                <div>
                    Promedio: <strong>{{ number_format($student['promedio'], 2) }}/10</strong> |
                    Estado: <strong>{{ $student['estado'] }}</strong>
                </div>
            </div>

            @if($student['estado'] === 'Debe ir a recuperación')
                <div class="card-body">
                    <form method="POST" action="{{ route('feedbacks.update', [$courseId, $student['user_id_local']]) }}">
                        @csrf
                        @method('PUT')

                        <div class="form-group">
                            <label for="feedback-textarea-{{ $student['user_id_local'] }}" class="font-weight-bold">
                                Retroalimentación generada por IA:
                            </label>
                            <textarea
                                name="contenido"
                                id="feedback-textarea-{{ $student['user_id_local'] }}"
                                rows="4"
                                class="form-control"
                            >{{ old('contenido', $feedbacks[$student['user_id_local']] ?? 'No se ha generado feedback.') }}</textarea>
                        </div>

                        <div class="form-group mt-3 d-flex gap-2">
                            <button type="submit" class="btn btn-success mr-2">
                                💾 Guardar Cambios
                            </button>

                            <button type="button"
                                onclick="regenerarFeedback({{ $student['user_id_local'] }})"
                                class="btn btn-primary"
                            >
                                🔁 Regenerar con IA
                            </button>
                        </div>
                    </form>
                </div>
            @endif
        </div>
    @empty
        <div class="alert alert-info">
            No se encontraron estudiantes en este curso.
        </div>
    @endforelse
@stop

@section('js')
<script>
function regenerarFeedback(userId) {
    const url = `/dashboard/{{ $courseId }}/feedback/${userId}`;
    const textarea = document.querySelector(`#feedback-textarea-${userId}`);
    if (textarea) {
        textarea.disabled = true;
        textarea.value = 'Generando retroalimentación...';

        fetch(url, {
            method: 'POST',
            headers: {
                'X-CSRF-TOKEN': '{{ csrf_token() }}'
            }
        })
        .then(res => res.json())
        .then(data => {
            textarea.value = data.feedback || 'No se obtuvo respuesta de la IA.';
            textarea.disabled = false;
        })
        .catch(err => {
            alert('Error al regenerar feedback con IA');
            console.error(err);
            textarea.disabled = false;
        });
    }
}
</script>
@stop
