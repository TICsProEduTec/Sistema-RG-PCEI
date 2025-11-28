<?php

namespace App\Services;

use Illuminate\Support\Facades\Http;

class MoodleAIService
{
    public function generarTexto(string $prompt): array
    {
        $response = Http::withHeaders([
            'Authorization' => 'Bearer ' . config('services.openai.key'),
        ])->post('https://api.openai.com/v1/chat/completions', [
            'model' => 'gpt-4',
            'messages' => [
                ['role' => 'user', 'content' => $prompt],
            ],
            'temperature' => 0.7,
        ]);

        $json = $response->json();

        return [
            'output' => $json['choices'][0]['message']['content'] ?? null,
        ];
    }
}
