<?php

namespace Database\Factories;

use App\Models\QuestionBank;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

class QuestionBankFactory extends Factory
{
    protected $model = QuestionBank::class;

    public function definition(): array
    {
        return [
            'title' => 'Bank Soal Uji',
            'subject' => 'Informatika',
            'grade_level' => 'X',
            'description' => 'Bank soal untuk pengujian otomatis.',
            'owner_id' => User::factory()->state(['role' => User::ROLE_TEACHER]),
        ];
    }
}
