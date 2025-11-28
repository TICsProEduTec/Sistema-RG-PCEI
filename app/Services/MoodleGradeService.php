<?php

namespace App\Services;

use App\Models\User;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;

class MoodleGradeService
{
    protected string $endpoint;
    protected string $token;

    public function __construct()
    {
        $this->endpoint = config('services.moodle.endpoint');
        $this->token    = config('services.moodle.token');
    }

    /**
     * Obtiene el promedio final calculado por Moodle (Total del curso).
     * También incluye el ID local del usuario si existe en la base de datos.
     */
    public function getFinalGradesFromCourse(int $courseId): array
    {
        $response = Http::asForm()->post(config('services.moodle.endpoint'), [
            'wstoken' => config('services.moodle.token'),
            'wsfunction' => 'gradereport_user_get_grade_items',
            'moodlewsrestformat' => 'json',
            'courseid' => $courseId,
        ]);

        $data = $response->json();

        Log::info("▶️ Iniciando análisis de curso ID: $courseId");

        if (!isset($data['usergrades']) || !is_array($data['usergrades']) || empty($data['usergrades'])) {
            Log::warning("⚠️ No se encontraron calificaciones para el curso ID $courseId.");
            return [];
        }

        $resultados = [];

        foreach ($data['usergrades'] as $user) {
            // Verifica si existen calificaciones para el usuario
            if (!isset($user['gradeitems']) || !is_array($user['gradeitems'])) {
                Log::warning("⚠️ Usuario sin gradeitems: " . json_encode($user));
                continue;
            }

            $notaFinal = null;

            foreach ($user['gradeitems'] as $item) {
                if ($item['itemtype'] === 'course') {
                    $notaFinal = $item['graderaw'] ?? null;
                    break;
                }
            }

            if ($notaFinal !== null) {
                $resultados[] = [
                    'userid' => $user['userid'],
                    'fullname' => $user['userfullname'],
                    'promedio' => floatval($notaFinal),
                ];
            }
        }

        Log::info("🔍 Estudiantes con nota < 7: " . collect($resultados)->filter(fn($s) => $s['promedio'] < 7)->count());

        return $resultados;
    }

}
