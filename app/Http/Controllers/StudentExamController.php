<?php

namespace App\Http\Controllers;

use App\Models\Attempt;
use App\Models\Exam;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use App\Support\Page;
use Illuminate\Contracts\View\View;

class StudentExamController extends Controller
{
    public function index(Request $request): View
    {
        $attempts = Attempt::with('exam')
            ->where('user_id', $request->user()->id)
            ->latest()
            ->get();

        return Page::render('Student/Exams', [
            'attempts' => $attempts->map(fn (Attempt $attempt) => [
                'id' => $attempt->id,
                'exam_id' => $attempt->exam_id,
                'exam' => $attempt->exam->title,
                'token' => $attempt->exam->token,
                'status' => $attempt->status,
                'score' => $attempt->score,
                'max_score' => $attempt->max_score,
                'submitted_at' => $attempt->submitted_at?->toDateTimeString(),
            ]),
        ]);
    }

    public function join(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'token' => ['required', 'string', 'max:12'],
        ], [
            'token.required' => 'Token ujian wajib diisi.',
        ]);

        $exam = Exam::where('token', strtoupper(trim($data['token'])))->first();

        if ($exam === null || ! $exam->isOpen()) {
            return back()->withErrors(['token' => 'Token tidak ditemukan atau ujian sudah ditutup.']);
        }

        return redirect()->route('student.exams.take', $exam);
    }

    public function take(Request $request, Exam $exam): View|RedirectResponse
    {
        abort_unless($exam->isOpen(), 403, 'Ujian sudah ditutup.');

        $attempt = Attempt::firstOrCreate(
            ['exam_id' => $exam->id, 'user_id' => $request->user()->id],
            ['status' => 'in_progress', 'started_at' => now()]
        );

        if ($attempt->status === 'submitted') {
            return redirect()->route('student.exams.result', $exam);
        }

        $exam->load('questions.options');

        return Page::render('Student/Take', [
            'exam' => [
                'id' => $exam->id,
                'title' => $exam->title,
                'duration_minutes' => $exam->duration_minutes,
            ],
            'attempt' => [
                'id' => $attempt->id,
                'started_at' => $attempt->started_at?->toIso8601String(),
            ],
            'questions' => $exam->questions->map(fn ($question) => [
                'id' => $question->id,
                'position' => $question->position,
                'prompt' => $question->prompt,
                'options' => $question->options->map(fn ($option) => [
                    'id' => $option->id,
                    'label' => $option->label,
                    'text' => $option->text,
                ])->values(),
            ])->values(),
        ]);
    }

    public function submit(Request $request, Exam $exam): RedirectResponse
    {
        $attempt = Attempt::where('exam_id', $exam->id)
            ->where('user_id', $request->user()->id)
            ->firstOrFail();

        if ($attempt->status === 'submitted') {
            return redirect()->route('student.exams.result', $exam);
        }

        $data = $request->validate([
            'answers' => ['array'],
            'answers.*' => ['nullable', 'integer'],
        ]);

        $exam->load('questions.options');
        $answers = $data['answers'] ?? [];
        $score = 0;

        DB::transaction(function () use ($exam, $attempt, $answers, &$score) {
            $attempt->answers()->delete();

            foreach ($exam->questions as $question) {
                $selectedId = $answers[$question->id] ?? null;

                if ($selectedId === null) {
                    continue;
                }

                $attempt->answers()->create([
                    'exam_question_id' => $question->id,
                    'exam_question_option_id' => $selectedId,
                ]);

                $selected = $question->options->firstWhere('id', (int) $selectedId);

                if ($selected !== null && $selected->is_correct) {
                    $score++;
                }
            }

            $attempt->update([
                'status' => 'submitted',
                'score' => $score,
                'max_score' => $exam->questions->count(),
                'submitted_at' => now(),
            ]);
        });

        return redirect()
            ->route('student.exams.result', $exam)
            ->with('success', 'Jawaban terkirim. Nilai Anda: '.$score.' / '.$exam->questions->count());
    }

    public function result(Request $request, Exam $exam): View
    {
        $attempt = Attempt::where('exam_id', $exam->id)
            ->where('user_id', $request->user()->id)
            ->firstOrFail();

        abort_unless($attempt->status === 'submitted', 404);

        $exam->load('questions.options');

        $answers = $attempt->answers()->get()->keyBy('exam_question_id');

        return Page::render('Student/Result', [
            'exam' => [
                'id' => $exam->id,
                'title' => $exam->title,
                'duration_minutes' => $exam->duration_minutes,
            ],
            'attempt' => [
                'id' => $attempt->id,
                'score' => $attempt->score,
                'max_score' => $attempt->max_score,
                'submitted_at' => $attempt->submitted_at?->toDateTimeString(),
            ],
            'review' => $exam->questions->map(function ($question) use ($answers) {
                $answer = $answers->get($question->id);
                $correct = $question->options->firstWhere('is_correct', true);
                $selected = $answer?->exam_question_option_id;

                return [
                    'id' => $question->id,
                    'position' => $question->position,
                    'prompt' => $question->prompt,
                    'explanation' => $question->explanation,
                    'selected_option_id' => $selected,
                    'correct_option_id' => $correct?->id,
                    'is_correct' => $selected !== null && (int) $selected === (int) $correct?->id,
                    'options' => $question->options->map(fn ($option) => [
                        'id' => $option->id,
                        'label' => $option->label,
                        'text' => $option->text,
                    ])->values(),
                ];
            })->values(),
        ]);
    }
}
