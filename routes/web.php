<?php

use App\Http\Controllers\AuthController;
use App\Http\Controllers\DashboardController;
use App\Http\Controllers\ExamController;
use App\Http\Controllers\QuestionBankController;
use App\Http\Controllers\QuestionController;
use App\Http\Controllers\QuestionGeneratorController;
use App\Http\Controllers\StudentExamController;
use App\Http\Middleware\EnsureRole;
use Illuminate\Support\Facades\Route;
use App\Support\Page;

Route::get('/', fn () => Page::render('Home', [
    'banks' => \App\Models\QuestionBank::withCount('questions')->orderBy('title')->take(6)->get()
        ->map(fn ($bank) => [
            'id' => $bank->id,
            'title' => $bank->title,
            'subject' => $bank->subject,
            'grade_level' => $bank->grade_level,
            'questions_count' => $bank->questions_count,
        ]),
    'stats' => [
        'banks' => \App\Models\QuestionBank::count(),
        'questions' => \App\Models\Question::count(),
        'exams' => \App\Models\Exam::where('status', 'published')->count(),
    ],
]))->name('home');

Route::middleware('guest')->group(function () {
    Route::get('/masuk', [AuthController::class, 'create'])->name('login');
    Route::post('/masuk', [AuthController::class, 'store']);
});

Route::post('/keluar', [AuthController::class, 'destroy'])->middleware('auth')->name('logout');

Route::middleware('auth')->group(function () {
    Route::get('/dasbor', DashboardController::class)->name('dashboard');

    // Guru & admin: kelola bank soal, soal, dan ujian.
    Route::middleware(EnsureRole::class.':admin,teacher')->group(function () {
        Route::resource('banks', QuestionBankController::class)->except(['show']);
        Route::get('/banks/{bank}', [QuestionBankController::class, 'show'])->name('banks.show');
        Route::get('/banks/{bank}/generate', [QuestionGeneratorController::class, 'create'])->name('banks.generate');
        Route::post('/banks/{bank}/generate', [QuestionGeneratorController::class, 'store'])->name('banks.generate.store');

        Route::get('/banks/{bank}/soal/baru', [QuestionController::class, 'create'])->name('questions.create');
        Route::post('/banks/{bank}/soal', [QuestionController::class, 'store'])->name('questions.store');
        Route::get('/banks/{bank}/soal/{question}/ubah', [QuestionController::class, 'edit'])->name('questions.edit');
        Route::put('/banks/{bank}/soal/{question}', [QuestionController::class, 'update'])->name('questions.update');
        Route::delete('/banks/{bank}/soal/{question}', [QuestionController::class, 'destroy'])->name('questions.destroy');

        Route::post('/banks/{bank}/ujian', [ExamController::class, 'store'])->name('exams.store');
        Route::patch('/ujian/{exam}/tutup', [ExamController::class, 'close'])->name('exams.close');
        Route::get('/ujian/{exam}/hasil', [ExamController::class, 'results'])->name('exams.results');
    });

    // Siswa: mengerjakan ujian.
    Route::get('/ujian', [StudentExamController::class, 'index'])->name('student.exams.index');
    Route::post('/ujian/gabung', [StudentExamController::class, 'join'])->name('student.exams.join');
    Route::get('/ujian/{exam}/kerjakan', [StudentExamController::class, 'take'])->name('student.exams.take');
    Route::post('/ujian/{exam}/kerjakan', [StudentExamController::class, 'submit'])->name('student.exams.submit');
    Route::get('/ujian/{exam}/nilai', [StudentExamController::class, 'result'])->name('student.exams.result');
});
