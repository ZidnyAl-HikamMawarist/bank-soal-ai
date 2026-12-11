<?php

namespace Database\Seeders;

use App\Models\Exam;
use App\Models\Question;
use App\Models\QuestionBank;
use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;

class DatabaseSeeder extends Seeder
{
    public function run(): void
    {
        $teacher = User::updateOrCreate(
            ['email' => 'guru@smkn1ciamis.sch.id'],
            [
                'name' => 'Budi Santoso, S.Kom.',
                'password' => Hash::make('password'),
                'role' => User::ROLE_TEACHER,
                'identifier' => 'NIP-19850101',
            ]
        );

        User::updateOrCreate(
            ['email' => 'admin@smkn1ciamis.sch.id'],
            [
                'name' => 'Administrator SMKN 1 Ciamis',
                'password' => Hash::make('password'),
                'role' => User::ROLE_ADMIN,
                'identifier' => 'ADM-001',
            ]
        );

        User::updateOrCreate(
            ['email' => 'aisyah@smkn1ciamis.sch.id'],
            [
                'name' => 'Aisyah Nur Fadilah',
                'password' => Hash::make('password'),
                'role' => User::ROLE_STUDENT,
                'identifier' => 'NIS-24001',
                'class_name' => 'XII RPL 1',
            ]
        );

        User::updateOrCreate(
            ['email' => 'rizky@smkn1ciamis.sch.id'],
            [
                'name' => 'Rizky Ramadhan',
                'password' => Hash::make('password'),
                'role' => User::ROLE_STUDENT,
                'identifier' => 'NIS-24002',
                'class_name' => 'XII RPL 1',
            ]
        );

        $bankData = [
            'title' => 'Dasar Pemrograman Kelas X',
            'subject' => 'Informatika',
            'grade_level' => 'X',
            'description' => 'Kumpulan soal dasar algoritma dan pemrograman untuk kelas X RPL.',
        ];

        $bank = QuestionBank::updateOrCreate(
            ['title' => $bankData['title']],
            $bankData + ['owner_id' => $teacher->id]
        );

        $questions = [
            [
                'prompt' => 'Struktur perulangan yang pasti dijalankan minimal satu kali adalah ...',
                'explanation' => 'do-while memeriksa kondisi di akhir sehingga blok dijalankan minimal sekali.',
                'topic' => 'Perulangan',
                'options' => [
                    ['for', false],
                    ['while', false],
                    ['do-while', true],
                    ['foreach', false],
                ],
            ],
            [
                'prompt' => 'Tipe data yang tepat untuk menyimpan nilai benar atau salah adalah ...',
                'explanation' => 'Boolean hanya memiliki dua nilai: true dan false.',
                'topic' => 'Tipe Data',
                'options' => [
                    ['integer', false],
                    ['boolean', true],
                    ['string', false],
                    ['float', false],
                ],
            ],
            [
                'prompt' => 'Perangkat lunak yang menerjemahkan seluruh kode sumber menjadi bahasa mesin sebelum dijalankan disebut ...',
                'explanation' => 'Compiler menerjemahkan keseluruhan kode lebih dulu, lalu program dijalankan.',
                'topic' => 'Dasar Pemrograman',
                'options' => [
                    ['Interpreter', false],
                    ['Compiler', true],
                    ['Linker', false],
                    ['Debugger', false],
                ],
            ],
        ];

        foreach ($questions as $row) {
            $question = Question::updateOrCreate(
                ['question_bank_id' => $bank->id, 'prompt' => $row['prompt']],
                [
                    'explanation' => $row['explanation'],
                    'topic' => $row['topic'],
                    'status' => 'published',
                    'source' => 'manual',
                    'difficulty' => 'sedang',
                    'created_by' => $teacher->id,
                ]
            );

            $question->options()->delete();

            foreach ($row['options'] as $index => $option) {
                $question->options()->create([
                    'label' => chr(65 + $index),
                    'text' => $option[0],
                    'is_correct' => $option[1],
                    'position' => $index,
                ]);
            }
        }

        if (! Exam::where('token', 'RPL2024X01')->exists()) {
            $exam = Exam::create([
                'title' => 'Penilaian Harian Dasar Pemrograman',
                'question_bank_id' => $bank->id,
                'created_by' => $teacher->id,
                'duration_minutes' => 30,
                'token' => 'RPL2024X01',
                'status' => 'published',
                'published_at' => now(),
            ]);

            $position = 1;

            foreach ($bank->questions()->get() as $question) {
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
        }
    }
}
