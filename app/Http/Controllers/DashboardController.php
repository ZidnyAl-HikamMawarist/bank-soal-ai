<?php

namespace App\Http\Controllers;

use App\Models\Attempt;
use App\Models\Exam;
use App\Models\Question;
use App\Models\QuestionBank;
use Illuminate\Http\Request;
use App\Support\Page;
use Illuminate\Contracts\View\View;

class DashboardController extends Controller
{
    public function __invoke(Request $request): View
    {
        $user = $request->user();
        $isTeacher = $user->isTeacher();

        return Page::render('Dashboard', [
            'stats' => [
                'banks' => $isTeacher ? QuestionBank::count() : 0,
                'questions' => $isTeacher ? Question::count() : 0,
                'exams' => $isTeacher ? Exam::count() : 0,
                'attempts' => Attempt::where('user_id', $user->id)->count(),
            ],
            'banks' => $isTeacher
                ? QuestionBank::withCount('questions')->latest()->take(5)->get()
                    ->map(fn (QuestionBank $bank) => [
                        'id' => $bank->id,
                        'title' => $bank->title,
                        'subject' => $bank->subject,
                        'grade_level' => $bank->grade_level,
                        'questions_count' => $bank->questions_count,
                    ])
                : [],
            'recentAttempts' => Attempt::with('exam')
                ->where('user_id', $user->id)
                ->latest()
                ->take(5)
                ->get()
                ->map(fn (Attempt $attempt) => [
                    'id' => $attempt->id,
                    'exam' => $attempt->exam->title,
                    'status' => $attempt->status,
                    'score' => $attempt->score,
                    'submitted_at' => $attempt->submitted_at?->toDateTimeString(),
                ]),
            'role' => $user->role,
        ]);
    }
}
