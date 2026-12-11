<?php

namespace App\Http\Controllers;

use App\Models\QuestionBank;
use App\Services\QuestionGenerator;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use App\Support\Page;
use Illuminate\Contracts\View\View;

class QuestionGeneratorController extends Controller
{
    public function __construct(private readonly QuestionGenerator $generator)
    {
    }

    public function create(QuestionBank $bank): View
    {
        return Page::render('Banks/Generate', [
            'bank' => [
                'id' => $bank->id,
                'title' => $bank->title,
                'subject' => $bank->subject,
                'grade_level' => $bank->grade_level,
            ],
            'aiConfigured' => $this->generator->hasRemoteProvider(),
        ]);
    }

    public function store(Request $request, QuestionBank $bank): RedirectResponse
    {
        $data = $request->validate([
            'topic' => ['nullable', 'string', 'max:120'],
            'count' => ['required', 'integer', 'min:1', 'max:10'],
            'difficulty' => ['required', 'in:mudah,sedang,sulit'],
            'publish' => ['boolean'],
        ], [
            'count.min' => 'Minimal satu soal.',
            'count.max' => 'Maksimal sepuluh soal sekali generate.',
        ]);

        $generated = $this->generator->generate(
            $bank->subject,
            $bank->grade_level,
            (string) ($data['topic'] ?? ''),
            (int) $data['count'],
            $data['difficulty'],
        );

        $created = DB::transaction(function () use ($generated, $bank, $data, $request) {
            $rows = [];

            foreach ($generated as $item) {
                $question = $bank->questions()->create([
                    'prompt' => $item['prompt'],
                    'explanation' => $item['explanation'],
                    'topic' => $item['topic'],
                    'difficulty' => $item['difficulty'],
                    'status' => ! empty($data['publish']) ? 'published' : 'draft',
                    'source' => 'ai',
                    'created_by' => $request->user()->id,
                ]);

                foreach (array_values($item['options']) as $index => $option) {
                    $question->options()->create([
                        'label' => chr(65 + $index),
                        'text' => $option['text'],
                        'is_correct' => (bool) $option['is_correct'],
                        'position' => $index,
                    ]);
                }

                $rows[] = $question->id;
            }

            return $rows;
        });

        return redirect()
            ->route('banks.show', $bank)
            ->with('success', count($created).' soal berhasil dibuat oleh generator.');
    }
}
