<?php

namespace Tests\Feature;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ExampleTest extends TestCase
{
    use RefreshDatabase;

    /**
     * A basic test example.
     */
    public function test_the_application_returns_a_successful_response(): void
    {
        $response = $this->get('/');

        $response->assertStatus(200);
    }

    /**
     * Regresi: halaman generator soal AI (GET /banks/{bank}/generate) harus bisa diakses guru.
     * Sebelum perbaikan, route ini hanya mendaftar sebagai POST sehingga GET mengembalikan 405.
     */
    public function test_teacher_can_open_the_ai_generator_page(): void
    {
        $teacher = \App\Models\User::factory()->create(['role' => \App\Models\User::ROLE_TEACHER]);
        $bank = \Database\Factories\QuestionBankFactory::new()->create(['owner_id' => $teacher->id]);

        $response = $this->actingAs($teacher)->get("/banks/{$bank->id}/generate");

        $response->assertStatus(200);
        $this->assertTrue(
            \Illuminate\Support\Facades\Route::getRoutes()->hasNamedRoute('banks.generate')
            && \Illuminate\Support\Facades\Route::getRoutes()->hasNamedRoute('banks.generate.store'),
        );
    }
}
