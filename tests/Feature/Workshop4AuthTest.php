<?php

namespace Tests\Feature;

use App\Models\Course;
use App\Models\User;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class Workshop4AuthTest extends TestCase
{
    use RefreshDatabase;

    private array $registration = [
        'name' => 'User A',
        'email' => 'usera@example.com',
        'password' => 'Password@123',
        'password_confirmation' => 'Password@123',
    ];

    private array $course = [
        'name' => 'Laravel Basics',
        'description' => 'MVC, auth and gates',
        'duration' => 8,
        'fee' => 15000,
        'difficulty' => 'Easy',
        'is_active' => 1,
    ];

    public function test_user_can_register_and_is_logged_in_with_a_hashed_password(): void
    {
        $this->post('/register', $this->registration)->assertRedirect('/courses');

        $user = User::firstWhere('email', 'usera@example.com');
        $this->assertAuthenticatedAs($user);
        $this->assertNotSame('Password@123', $user->password);
        $this->assertTrue(Hash::check('Password@123', $user->password));
    }

    public function test_registration_rejects_invalid_input(): void
    {
        User::factory()->create(['email' => 'taken@example.com']);

        $this->post('/register', [])->assertSessionHasErrors(['name', 'email', 'password']);
        $this->post('/register', ['email' => 'taken@example.com'] + $this->registration)->assertSessionHasErrors('email');
        $this->post('/register', ['email' => 'not-an-email'] + $this->registration)->assertSessionHasErrors('email');
        $this->post('/register', ['password_confirmation' => 'different'] + $this->registration)->assertSessionHasErrors('password');

        $this->assertGuest();
        $this->assertDatabaseCount('users', 1);
    }

    public function test_role_sent_from_the_register_form_is_ignored(): void
    {
        $this->post('/register', ['role' => 'admin'] + $this->registration);

        $this->assertDatabaseHas('users', ['email' => 'usera@example.com', 'role' => 'user']);
    }

    public function test_login_works_and_failed_logins_show_the_same_message(): void
    {
        $user = User::factory()->create(['password' => 'Password@123']);
        $error = ['email' => 'The provided credentials are incorrect.'];

        $this->post('/login', ['email' => $user->email, 'password' => 'wrong'])->assertSessionHasErrors($error);
        $this->post('/login', ['email' => 'nobody@example.com', 'password' => 'wrong'])->assertSessionHasErrors($error);
        $this->assertGuest();

        $this->post('/login', ['email' => $user->email, 'password' => 'Password@123'])->assertRedirect('/courses');
        $this->assertAuthenticatedAs($user);
    }

    public function test_guests_cannot_open_courses_or_students(): void
    {
        foreach (['/courses', '/courses/create', '/students', '/students/create', '/courses/1', '/students/1/edit'] as $url) {
            $this->get($url)->assertRedirect('/login');
        }
        $this->post('/courses', $this->course)->assertRedirect('/login');
        $this->assertDatabaseCount('courses', 0);
    }

    public function test_logout_is_post_only_and_ends_the_session(): void
    {
        $this->actingAs(User::factory()->create());

        $this->get('/logout')->assertStatus(405);
        $this->post('/logout')->assertRedirect('/login');
        $this->assertGuest();
        $this->get('/courses')->assertRedirect('/login');
    }

    public function test_course_owner_is_the_logged_in_user_even_if_user_id_is_sent(): void
    {
        $owner = User::factory()->create();
        $other = User::factory()->create();

        $this->actingAs($owner)->post('/courses', ['user_id' => $other->id] + $this->course);
        $course = Course::sole();
        $this->assertSame($owner->id, $course->user_id);

        $this->put("/courses/{$course->id}", ['user_id' => $other->id] + $this->course);
        $this->assertSame($owner->id, $course->fresh()->user_id);
    }

    public function test_user_cannot_see_or_manage_another_users_course(): void
    {
        $course = User::factory()->create()->courses()->create($this->course);
        $this->actingAs(User::factory()->create());

        $this->get('/courses')->assertOk()->assertDontSee('Laravel Basics');
        $this->get("/courses/{$course->id}")->assertForbidden();
        $this->get("/courses/{$course->id}/edit")->assertForbidden();
        $this->put("/courses/{$course->id}", $this->course)->assertForbidden();
        $this->delete("/courses/{$course->id}")->assertForbidden();
        $this->assertModelExists($course);
    }

    public function test_seeded_admin_can_manage_every_course(): void
    {
        $this->seed(DatabaseSeeder::class);
        $this->seed(DatabaseSeeder::class); // safe to run twice
        $admin = User::where('role', 'admin')->sole();
        $course = User::factory()->create()->courses()->create($this->course);
        $this->actingAs($admin);

        $this->get('/courses')->assertSee('Laravel Basics');
        $this->get("/courses/{$course->id}")->assertOk();
        $this->get("/courses/{$course->id}/edit")->assertOk();
        $this->put("/courses/{$course->id}", ['name' => 'Renamed'] + $this->course)->assertRedirect();
        $this->assertSame('Renamed', $course->fresh()->name);
        $this->delete("/courses/{$course->id}")->assertRedirect('/courses');
        $this->assertModelMissing($course);
    }

    public function test_students_are_shared_by_all_users(): void
    {
        $this->actingAs(User::factory()->create())->post('/students', [
            'name' => 'Aarav Shrestha', 'email' => 'aarav@example.com', 'phone' => '9801234567',
        ])->assertRedirect('/students');

        $this->actingAs(User::factory()->create());
        $this->get('/students')->assertSee('Aarav Shrestha');
        $this->delete('/students/1')->assertRedirect('/students');
        $this->assertDatabaseCount('students', 0);
    }
}
