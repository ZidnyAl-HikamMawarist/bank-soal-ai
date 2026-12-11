<?php

namespace App\Http\Controllers;

use App\Models\Exam;
use App\Models\QuestionBank;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use App\Support\Page;
use Illuminate\Contracts\View\View;

class ExamController extends Controller
{
    public function store(Request $request, QuestionBank $bank): RedirectResponse
    {
        $data = $request->validate([
            'title' => ['required', 'string', 'max:180'],
            'duration_minutes' => ['required', 'integer', 'min:5', 'max:180'],
            'question_count' => ['nullable', 'integer', 'min:1', 'max:50'],
        ], [
            'title.required' => 'Judul ujian wajib diisi.',
            'duration_minutes.required' => 'Durasi ujian wajib diisi.',
        ]);

        $questions = $bank->questions()
            ->where('status', 'published')
            ->inRandomOrder()
            ->take((int) ($data['question_count'] ?? 20))
            ->get();

        if ($questions->isEmpty()) {
            return back()->withErrors([
                'title' => 'Bank soal ini belum punya soal berstatus published. Publikasikan soal terlebih dahulu.',
            ]);
        }

        $exam = DB::transaction(function () use ($data, $bank, $request, $questions) {
            $exam = Exam::create([
                'title' => $data['title'],
                'question_bank_id' => $bank->id,
                'created_by' => $request->user()->id,
                'duration_minutes' => (int) $data['duration_minutes'],
                'token' => Exam::generateToken(),
                'status' => 'published',
                'published_at' => now(),
            ]);

            $position = 1;

            foreach ($questions as $question) {
                $snapshot = $exam->questions()->create([
                    'position' => $position++,
                    'prompt' => $question->prompt,
                    'explanation' => $question->explanation,
                ]);

                foreach ($question->options as $option) {
                    $snapshot->options()->create([
                        'label' => $option->label,
                        'text' => $option->text,
                        'is_correct' => $option->is_correct,
                        'position' => $option->position,
                    ]);
                }
            }

            return $exam;
        });

        return redirect()
            ->route('banks.show', $bank)
            ->with('success', 'Ujian "'.$exam->title.'" dibuat dengan token '.$exam->token.'.');
    }

    public function close(Exam $exam): RedirectResponse
    {
        $exam->update(['status' => 'closed', 'closed_at' => now()]);

        return back()->with('success', 'Ujian ditutup.');
    }

    public function results(Exam $exam): View
    {
        $exam->load('questions');

        return Page::render('Exams/Results', [
            'exam' => [
                'id' => $exam->id,
                'title' => $exam->title,
                'token' => $exam->token,
                'status' => $exam->status,
                'questions_count' => $exam->questions->count(),
            ],
            'attempts' => $exam->attempts()
                ->with('user')
                ->where('status', 'submitted')
                ->orderByDesc('score')
                ->get()
                ->map(fn ($attempt) => [
                    'id' => $attempt->id,
                    'student' => $attempt->user->name,
                    'class_name' => $attempt->user->class_name,
                    'score' => $attempt->score,
                    'max_score' => $attempt->max_score,
                    'submitted_at' => $attempt->submitted_at?->toDateTimeString(),
                ]),
        ]);
    }
}
