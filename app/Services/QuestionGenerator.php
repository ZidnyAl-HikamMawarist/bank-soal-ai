<?php

namespace App\Services;

use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;

class QuestionGenerator
{
    public function generate(string $subject, string $gradeLevel, string $topic, int $count, string $difficulty = 'sedang'): array
    {
        $count = max(1, min(10, $count));

        if ($this->hasRemoteProvider()) {
            try {
                $generated = $this->generateRemote($subject, $gradeLevel, $topic, $count, $difficulty);

                if ($generated !== []) {
                    return array_slice($generated, 0, $count);
                }
            } catch (\Throwable $exception) {
                Log::warning('Generator soal AI gagal, memakai fallback offline.', [
                    'message' => $exception->getMessage(),
                ]);
            }
        }

        return $this->generateOffline($subject, $gradeLevel, $topic, $count, $difficulty);
    }

    public function hasRemoteProvider(): bool
    {
        return filled(config('ai.endpoint')) && filled(config('ai.api_token'));
    }

    public function generateOffline(string $subject, string $gradeLevel, string $topic, int $count, string $difficulty = 'sedang'): array
    {
        $topic = $topic !== '' ? $topic : $subject;
        $questions = [];

        for ($index = 1; $index <= $count; $index++) {
            $numberA = 5 + (($index * 7) % 23);
            $numberB = 3 + (($index * 5) % 17);
            $correct = $numberA + $numberB;
            $wrong = [$correct + 1, $correct - 2, $correct + 3];

            $questions[] = [
                'prompt' => sprintf(
                    '[%s] Soal latihan %d kelas %s: hasil dari %d + %d adalah ...',
                    $topic,
                    $index,
                    $gradeLevel,
                    $numberA,
                    $numberB
                ),
                'explanation' => sprintf('Penjumlahan %d + %d menghasilkan %d.', $numberA, $numberB, $correct),
                'topic' => $topic,
                'difficulty' => $difficulty,
                'options' => [
                    ['text' => (string) $wrong[0], 'is_correct' => false],
                    ['text' => (string) $correct, 'is_correct' => true],
                    ['text' => (string) $wrong[1], 'is_correct' => false],
                    ['text' => (string) $wrong[2], 'is_correct' => false],
                ],
            ];
        }

        return $questions;
    }

    private function generateRemote(string $subject, string $gradeLevel, string $topic, int $count, string $difficulty): array
    {
        $response = Http::withToken((string) config('ai.api_token'))
            ->timeout((int) config('ai.timeout', 30))
            ->post((string) config('ai.endpoint'), [
                'model' => config('ai.model', 'default'),
                'messages' => [
                    [
                        'role' => 'system',
                        'content' => 'Anda guru SMK di Indonesia. Jawab HANYA dengan JSON array soal pilihan ganda, tanpa teks lain.',
                    ],
                    [
                        'role' => 'user',
                        'content' => sprintf(
                            'Buat %d soal pilihan ganda mata pelajaran %s kelas %s topik "%s" tingkat %s. '
                            .'Format tiap elemen: {"prompt":string,"explanation":string,"topic":string,"difficulty":string,'
                            .'"options":[{"text":string,"is_correct":boolean}]} dengan tepat 4 opsi dan satu kunci benar.',
                            $count,
                            $subject,
                            $gradeLevel,
                            $topic,
                            $difficulty
                        ),
                    ],
                ],
            ]);

        if (! $response->successful()) {
            throw new \RuntimeException('Provider AI menolak permintaan: HTTP '.$response->status());
        }

        $payload = $response->json();

        $content = $payload['choices'][0]['message']['content']
            ?? $payload['output_text']
            ?? $payload['content']
            ?? null;

        if (! is_string($content)) {
            throw new \RuntimeException('Bentuk respons AI tidak dikenali.');
        }

        $decoded = json_decode($content, true);

        if (! is_array($decoded)) {
            throw new \RuntimeException('Respons AI bukan JSON yang valid.');
        }

        if (isset($decoded['questions']) && is_array($decoded['questions'])) {
            $decoded = $decoded['questions'];
        }

        return array_values(array_map(fn (array $item) => $this->normalize($item, $topic, $difficulty), $decoded));
    }

    private function normalize(array $item, string $topic, string $difficulty): array
    {
        $options = [];

        foreach (array_slice($item['options'] ?? [], 0, 6) as $option) {
            $options[] = [
                'text' => (string) ($option['text'] ?? ''),
                'is_correct' => (bool) ($option['is_correct'] ?? false),
            ];
        }

        $hasCorrect = collect($options)->contains(fn (array $option) => $option['is_correct'] === true);
        $hasEmpty = collect($options)->contains(fn (array $option) => $option['text'] === '');

        if (count($options) < 2 || ! $hasCorrect || $hasEmpty) {
            throw new \RuntimeException('Soal dari AI tidak valid (opsi/kunci tidak lengkap).');
        }

        $normalizedDifficulty = $item['difficulty'] ?? $difficulty;

        return [
            'prompt' => (string) ($item['prompt'] ?? ''),
            'explanation' => $item['explanation'] ?? null,
            'topic' => $item['topic'] ?? $topic,
            'difficulty' => in_array($normalizedDifficulty, ['mudah', 'sedang', 'sulit'], true) ? $normalizedDifficulty : $difficulty,
            'options' => $options,
        ];
    }
}

