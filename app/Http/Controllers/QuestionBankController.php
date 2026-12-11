<?php

namespace App\Http\Controllers;

use App\Models\QuestionBank;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use App\Support\Page;
use Illuminate\Contracts\View\View;

class QuestionBankController extends Controller
{
    public function index(): View
    {
        $banks = QuestionBank::query()
            ->withCount('questions')
            ->orderBy('title')
            ->get()
            ->map(fn (QuestionBank $bank) => [
                'id' => $bank->id,
                'title' => $bank->title,
                'subject' => $bank->subject,
                'grade_level' => $bank->grade_level,
                'description' => $bank->description,
                'questions_count' => $bank->questions_count,
            ]);

        return Page::render('Banks/Index', [
            'banks' => $banks,
        ]);
    }

    public function create(): View
    {
        return Page::render('Banks/Form', [
            'bank' => null,
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $data = $this->validated($request);

        $bank = QuestionBank::create($data + ['owner_id' => $request->user()->id]);

        return redirect()
            ->route('banks.show', $bank)
            ->with('success', 'Bank soal berhasil dibuat.');
    }

    public function show(QuestionBank $bank): View
    {
        $bank->load(['questions' => fn ($query) => $query->orderByDesc('id')]);

        return Page::render('Banks/Show', [
            'bank' => [
                'id' => $bank->id,
                'title' => $bank->title,
                'subject' => $bank->subject,
                'grade_level' => $bank->grade_level,
                'description' => $bank->description,
            ],
            'questions' => $bank->questions->map(fn ($question) => [
                'id' => $question->id,
                'prompt' => $question->prompt,
                'topic' => $question->topic,
                'difficulty' => $question->difficulty,
                'status' => $question->status,
                'source' => $question->source,
                'options_count' => $question->options->count(),
                'correct_label' => $question->options->firstWhere('is_correct', true)?->label,
            ]),
            'exams' => $bank->exams()->latest()->get()->map(fn ($exam) => [
                'id' => $exam->id,
                'title' => $exam->title,
                'token' => $exam->token,
                'status' => $exam->status,
                'duration_minutes' => $exam->duration_minutes,
                'attempts_count' => $exam->attempts()->count(),
            ]),
        ]);
    }

    public function edit(QuestionBank $bank): View
    {
        return Page::render('Banks/Form', [
            'bank' => [
                'id' => $bank->id,
                'title' => $bank->title,
                'subject' => $bank->subject,
                'grade_level' => $bank->grade_level,
                'description' => $bank->description,
            ],
        ]);
    }

    public function update(Request $request, QuestionBank $bank): RedirectResponse
    {
        $bank->update($this->validated($request));

        return redirect()
            ->route('banks.show', $bank)
            ->with('success', 'Bank soal berhasil diperbarui.');
    }

    public function destroy(QuestionBank $bank): RedirectResponse
    {
        $bank->delete();

        return redirect()
            ->route('banks.index')
            ->with('success', 'Bank soal berhasil dihapus.');
    }

    private function validated(Request $request): array
    {
        return $request->validate([
            'title' => ['required', 'string', 'max:180'],
            'subject' => ['required', 'string', 'max:80'],
            'grade_level' => ['required', 'string', 'max:20'],
            'description' => ['nullable', 'string', 'max:2000'],
        ], [
            'title.required' => 'Judul bank soal wajib diisi.',
            'subject.required' => 'Mata pelajaran wajib diisi.',
            'grade_level.required' => 'Tingkat kelas wajib diisi.',
        ]);
    }
}
