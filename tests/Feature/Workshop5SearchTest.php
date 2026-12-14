<?php

namespace Tests\Feature;

use App\Models\Course;
use App\Models\Student;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class Workshop5SearchTest extends TestCase
{
    use RefreshDatabase;

    private function course(User $owner, string $name): Course
    {
        return $owner->courses()->create([
            'name' => $name,
            'duration' => 8,
            'fee' => 15000,
            'difficulty' => 'Easy',
            'is_active' => true,
        ]);
    }

    public function test_course_search_returns_only_matching_courses_of_the_user(): void
    {
        $userA = User::factory()->create();
        $userB = User::factory()->create();
        $this->course($userA, 'Laravel Basics');
        $this->course($userA, 'React Intro');
        $this->course($userB, 'Laravel Advanced');

        $this->actingAs($userA)->getJson('/courses/search?search=laravel')
            ->assertOk()
            ->assertJsonCount(1)
            ->assertJsonPath('0.name', 'Laravel Basics');

        // Empty search returns all of the user's own courses, never another user's.
        $this->actingAs($userA)->getJson('/courses/search?search=')
            ->assertOk()
            ->assertJsonCount(2)
            ->assertJsonMissing(['name' => 'Laravel Advanced']);
    }

    public function test_admin_course_search_covers_every_user(): void
    {
        $admin = User::factory()->create();
        $admin->forceFill(['role' => 'admin'])->save();
        $this->course(User::factory()->create(), 'Laravel Basics');
        $this->course(User::factory()->create(), 'Laravel Advanced');

        $this->actingAs($admin)->getJson('/courses/search?search=laravel')
            ->assertOk()
            ->assertJsonCount(2);
    }

    public function test_guests_cannot_use_the_search_endpoints(): void
    {
        $this->get('/courses/search?search=a')->assertRedirect('/login');
        $this->get('/students/data')->assertRedirect('/login');
    }

    public function test_student_index_only_returns_the_view(): void
    {
        Student::factory()->count(3)->create();

        $this->actingAs(User::factory()->create())->get('/students')
            ->assertOk()
            ->assertViewIs('student.list')
            ->assertViewMissing('students')
            ->assertSee('student-table-body', false);
    }

    public function test_student_data_is_paginated_with_ten_per_page(): void
    {
        Student::factory()->count(47)->create();
        $user = User::factory()->create();

        $this->actingAs($user)->getJson('/students/data?page=1')
            ->assertOk()
            ->assertJsonCount(10, 'students')
            ->assertJsonPath('current_page', 1)
            ->assertJsonPath('last_page', 5);

        $this->actingAs($user)->getJson('/students/data?page=5')
            ->assertJsonCount(7, 'students')
            ->assertJsonPath('current_page', 5);

        // A page past the end is clamped to the last page.
        $this->actingAs($user)->getJson('/students/data?page=99')
            ->assertJsonPath('current_page', 5);
    }

    public function test_student_search_filters_and_starts_at_page_one(): void
    {
        Student::factory()->count(20)->create();
        Student::factory()->create(['name' => 'Johnathan Zed']);
        $user = User::factory()->create();

        $this->actingAs($user)->getJson('/students/data?search=Johnathan%20Zed&page=1')
            ->assertOk()
            ->assertJsonCount(1, 'students')
            ->assertJsonPath('students.0.name', 'Johnathan Zed')
            ->assertJsonPath('last_page', 1);

        $this->actingAs($user)->getJson('/students/data?search=zzzzqqq')
            ->assertJsonCount(0, 'students')
            ->assertJsonPath('last_page', 1);
    }
}
