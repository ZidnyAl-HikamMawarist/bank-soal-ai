<?php

namespace App\Http\Controllers;

use App\Models\Question;
use App\Models\QuestionBank;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;
use App\Support\Page;
use Illuminate\Contracts\View\View;

class QuestionController extends Controller
{
    public function create(QuestionBank $bank): View
    {
        return Page::render('Questions/Form', [
            'bank' => $this->bankPayload($bank),
            'question' => null,
        ]);
    }

    public function store(Request $request, QuestionBank $bank): RedirectResponse
    {
        $data = $this->validated($request);

        DB::transaction(function () use ($data, $bank, $request) {
            $question = $bank->questions()->create([
                'prompt' => $data['prompt'],
                'explanation' => $data['explanation'] ?? null,
                'topic' => $data['topic'] ?? null,
                'difficulty' => $data['difficulty'],
                'status' => $data['status'],
                'source' => 'manual',
                'created_by' => $request->user()->id,
            ]);

            $this->syncOptions($question, $data['options']);
        });

        return redirect()
            ->route('banks.show', $bank)
            ->with('success', 'Soal berhasil ditambahkan.');
    }

    public function edit(QuestionBank $bank, Question $question): View
    {
        abort_unless($question->question_bank_id === $bank->id, 404);

        $question->load('options');

        return Page::render('Questions/Form', [
            'bank' => $this->bankPayload($bank),
            'question' => [
                'id' => $question->id,
                'prompt' => $question->prompt,
                'explanation' => $question->explanation,
                'topic' => $question->topic,
                'difficulty' => $question->difficulty,
                'status' => $question->status,
                'options' => $question->options->map(fn ($option) => [
                    'text' => $option->text,
                    'is_correct' => $option->is_correct,
                ])->values(),
            ],
        ]);
    }

    public function update(Request $request, QuestionBank $bank, Question $question): RedirectResponse
    {
        abort_unless($question->question_bank_id === $bank->id, 404);

        $data = $this->validated($request);

        DB::transaction(function () use ($data, $question) {
            $question->update([
                'prompt' => $data['prompt'],
                'explanation' => $data['explanation'] ?? null,
                'topic' => $data['topic'] ?? null,
                'difficulty' => $data['difficulty'],
                'status' => $data['status'],
            ]);

            $this->syncOptions($question, $data['options']);
        });

        return redirect()
            ->route('banks.show', $bank)
            ->with('success', 'Soal berhasil diperbarui.');
    }

    public function destroy(QuestionBank $bank, Question $question): RedirectResponse
    {
        abort_unless($question->question_bank_id === $bank->id, 404);

        $question->delete();

        return redirect()
            ->route('banks.show', $bank)
            ->with('success', 'Soal berhasil dihapus.');
    }

    private function syncOptions(Question $question, array $options): void
    {
        $question->options()->delete();

        foreach (array_values($options) as $index => $option) {
            $question->options()->create([
                'label' => chr(65 + $index),
                'text' => $option['text'],
                'is_correct' => (bool) $option['is_correct'],
                'position' => $index,
            ]);
        }
    }

    private function bankPayload(QuestionBank $bank): array
    {
        return [
            'id' => $bank->id,
            'title' => $bank->title,
            'subject' => $bank->subject,
            'grade_level' => $bank->grade_level,
        ];
    }

    private function validated(Request $request): array
    {
        $data = $request->validate([
            'prompt' => ['required', 'string', 'min:5', 'max:2000'],
            'explanation' => ['nullable', 'string', 'max:2000'],
            'topic' => ['nullable', 'string', 'max:120'],
            'difficulty' => ['required', 'in:mudah,sedang,sulit'],
            'status' => ['required', 'in:draft,published'],
            'options' => ['required', 'array', 'min:2', 'max:6'],
            'options.*.text' => ['required', 'string', 'max:500'],
            'options.*.is_correct' => ['nullable', 'boolean'],
            'correct' => ['required', 'integer', 'min:0'],
        ], [
            'prompt.required' => 'Pertanyaan wajib diisi.',
            'prompt.min' => 'Pertanyaan minimal 5 karakter.',
            'options.min' => 'Minimal dua pilihan jawaban.',
            'options.*.text.required' => 'Teks pilihan jawaban wajib diisi.',
            'correct.required' => 'Tandai satu pilihan sebagai kunci jawaban.',
        ]);

        $options = array_values($data['options']);
        $correct = (int) $data['correct'];

        if ($correct >= count($options)) {
            throw ValidationException::withMessages([
                'correct' => 'Kunci jawaban harus salah satu pilihan yang tersedia.',
            ]);
        }

        foreach ($options as $index => $option) {
            $options[$index]['is_correct'] = $index === $correct;
        }

        $data['options'] = $options;

        return $data;
    }
}
