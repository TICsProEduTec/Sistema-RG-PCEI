<?php

namespace App\Http\Controllers;

use App\Models\Curso;
use App\Models\User;
use App\Models\Feedback;
use Illuminate\Http\Request;
use App\Services\MoodleAIService;
use App\Services\MoodleGradeService;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Http;

class DashboardController extends Controller
{
    protected MoodleGradeService $gradeService;
    protected MoodleAIService $aiService;

    public function __construct(MoodleGradeService $gradeService, MoodleAIService $aiService)
    {
        $this->gradeService = $gradeService;
        $this->aiService = $aiService;
    }

    public function index()
    {
        $courses = Curso::whereNotNull('id_curso_moodle')->get();
        return view('dashboard.docentes', compact('courses'));
    }

    public function show(int $courseId)
    {
        Log::info("▶️ Iniciando análisis de curso ID (Moodle): {$courseId}");

        $localCurso = Curso::where('id_curso_moodle', $courseId)->first();
        if (!$localCurso) {
            Log::error("❌ Curso local no encontrado con id_curso_moodle = {$courseId}");
            return view('dashboard.docentes_show', [
                'courseId' => $courseId,
                'students' => [],
                'feedbacks' => [],
            ]);
        }

        $response = Http::asForm()->post(config('services.moodle.endpoint'), [
            'wstoken' => config('services.moodle.token'),
            'wsfunction' => 'gradereport_user_get_grade_items',
            'moodlewsrestformat' => 'json',
            'courseid' => $courseId,
        ]);

        $data = $response->json();

        if (!isset($data['usergrades']) || !is_array($data['usergrades'])) {
            Log::warning("⚠️ No se encontraron calificaciones.");
            return view('dashboard.docentes_show', [
                'courseId' => $courseId,
                'students' => [],
                'feedbacks' => [],
            ]);
        }

        $resultados = [];
        $feedbacks = [];

        foreach ($data['usergrades'] as $user) {
            $notaFinal = null;
            if (!isset($user['gradeitems'])) continue;

            foreach ($user['gradeitems'] as $item) {
                if ($item['itemtype'] === 'course') {
                    $notaFinal = $item['graderaw'] ?? null;
                    break;
                }
            }

            if ($notaFinal === null) continue;

            $estado = $notaFinal < 7 ? 'Debe ir a recuperación' : 'Aprobado';

            $localUser = User::where('id_user_moodle', $user['userid'])->first();
            $user_id_local = $localUser?->id;

            $estudiante = [
                'userid' => $user['userid'],
                'fullname' => $user['userfullname'] ?? 'Sin nombre',
                'promedio' => floatval($notaFinal),
                'estado' => $estado,
                'user_id_local' => $user_id_local,
            ];

            $resultados[] = $estudiante;

            if ($estado === 'Debe ir a recuperación' && $localUser) {
                $prompt = sprintf(
                    "Eres tutor de una materia. El alumno %s obtuvo un promedio final de %.2f. " .
                    "Redacta una retroalimentación motivadora y sugiere una lección de recuperación personalizada.",
                    $estudiante['fullname'],
                    $estudiante['promedio']
                );

                try {
                    $resp = $this->aiService->generarTexto($prompt);
                    $content = $resp['output'] ?? 'No se obtuvo respuesta.';
                } catch (\Exception $e) {
                    Log::error("IA error: " . $e->getMessage());
                    $content = 'No se pudo generar retroalimentación automática.';
                }

                Feedback::updateOrCreate(
                    ['curso_id' => $localCurso->id, 'user_id' => $localUser->id],
                    ['contenido' => $content, 'generado_por' => 'IA', 'fecha_generado' => now()]
                );

                $feedbacks[$localUser->id] = $content;
            }
        }

        Log::info("📤 Se procesaron " . count($resultados) . " estudiantes.");

        return view('dashboard.docentes_show', [
            'courseId' => $courseId,
            'students' => $resultados,
            'feedbacks' => $feedbacks,
        ]);
    }



    public function regenerateFeedback(Request $request, int $courseId, int $userId)
    {
        $user = User::find($userId);
        $curso = Curso::where('id_curso_moodle', $courseId)->first();

        if (!$user || !$user->id_user_moodle || !$curso) {
            return response()->json(['feedback' => 'Usuario o curso no encontrado.'], 404);
        }

        $grades = $this->gradeService->getFinalGradesFromCourse($courseId);
        $student = collect($grades)->firstWhere('userid', $user->id_user_moodle);

        if (!$student) {
            return response()->json(['feedback' => 'Estudiante no encontrado.'], 404);
        }

        $nota = $student['promedio'];

        $prompt = sprintf(
            "Eres tutor de una materia. El alumno %s obtuvo un promedio final de %.2f. " .
            "Redacta una retroalimentación motivadora y sugiere una lección de recuperación personalizada.",
            $student['fullname'],
            $nota
        );

        try {
            $resp = $this->aiService->generarTexto($prompt);
            $feedback = $resp['output'] ?? 'No se obtuvo respuesta.';
        } catch (\Exception $e) {
            Log::error("IA error (regenerar): " . $e->getMessage());
            $feedback = 'No se pudo generar retroalimentación.';
        }

        Feedback::updateOrCreate(
            ['curso_id' => $curso->id, 'user_id' => $user->id],
            ['contenido' => $feedback, 'generado_por' => 'IA', 'fecha_generado' => now()]
        );

        return response()->json(['feedback' => $feedback]);
    }

    public function updateFeedback(Request $request, $courseId, $userId)
    {
        $request->validate(['contenido' => 'required|string']);

        $curso = Curso::where('id_curso_moodle', $courseId)->first();
        if (!$curso) {
            return redirect()->back()->with('error', 'Curso no encontrado.');
        }

        Feedback::updateOrCreate(
            ['curso_id' => $curso->id, 'user_id' => $userId],
            ['contenido' => $request->contenido, 'generado_por' => 'Docente', 'fecha_generado' => now()]
        );

        return redirect()->back()->with('success', 'Feedback actualizado correctamente.');
    }
}
