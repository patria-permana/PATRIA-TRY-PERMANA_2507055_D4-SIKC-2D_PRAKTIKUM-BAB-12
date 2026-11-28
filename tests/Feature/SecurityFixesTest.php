<?php

namespace Tests\Feature;

use App\Models\Category;
use App\Models\Report;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class SecurityFixesTest extends TestCase
{
    use RefreshDatabase;

    private function makeReport(User $owner, Category $category): Report
    {
        return Report::create([
            'title' => 'Laporan milik ' . $owner->name,
            'description' => 'x',
            'category_id' => $category->id,
            'user_id' => $owner->id,
            'status' => 'pending',
        ]);
    }

    public function test_category_routes_are_admin_only(): void
    {
        $admin = User::factory()->create(['role' => 'admin']);
        $user = User::factory()->create(['role' => 'user']);

        $this->get('/categories')->assertRedirect(route('login'));
        $this->get('/categories/create')->assertRedirect(route('login'));

        $this->actingAs($user)->get('/categories')->assertForbidden();
        $this->actingAs($user)->get('/categories/create')->assertForbidden();

        $this->actingAs($admin)->get('/categories')->assertOk();
        $this->actingAs($admin)->get('/categories/create')->assertOk();
    }

    public function test_user_cannot_edit_update_or_delete_someone_elses_report(): void
    {
        $owner = User::factory()->create(['role' => 'user']);
        $other = User::factory()->create(['role' => 'user']);
        $category = Category::create(['name' => 'Jalan']);
        $report = $this->makeReport($owner, $category);

        $this->actingAs($other)->get("/reports/{$report->id}/edit")->assertForbidden();
        $this->actingAs($other)->put("/reports/{$report->id}", [
            'title' => 'Dibajak',
            'description' => 'x',
            'category_id' => $category->id,
        ])->assertForbidden();
        $this->actingAs($other)->delete("/reports/{$report->id}")->assertForbidden();

        $this->assertDatabaseHas('reports', ['id' => $report->id, 'title' => $report->title]);
    }

    public function test_owner_and_admin_can_edit_a_report(): void
    {
        $owner = User::factory()->create(['role' => 'user']);
        $admin = User::factory()->create(['role' => 'admin']);
        $category = Category::create(['name' => 'Jalan']);
        $report = $this->makeReport($owner, $category);

        $this->actingAs($owner)->get("/reports/{$report->id}/edit")->assertOk();
        $this->actingAs($owner)->put("/reports/{$report->id}", [
            'title' => 'Judul baru',
            'description' => 'x',
            'category_id' => $category->id,
        ])->assertRedirect(route('reports.index'));

        $this->assertSame('Judul baru', $report->fresh()->title);

        $this->actingAs($admin)->get("/reports/{$report->id}/edit")->assertOk();
        $this->actingAs($admin)->delete("/reports/{$report->id}")->assertRedirect(route('reports.index'));
        $this->assertDatabaseMissing('reports', ['id' => $report->id]);
    }

    public function test_index_hides_actions_for_other_users_reports(): void
    {
        $owner = User::factory()->create(['role' => 'user']);
        $other = User::factory()->create(['role' => 'user']);
        $category = Category::create(['name' => 'Jalan']);
        $report = $this->makeReport($owner, $category);

        $this->actingAs($other)->get('/reports')
            ->assertOk()
            ->assertDontSee(route('reports.edit', $report->id));

        $this->actingAs($owner)->get('/reports')
            ->assertOk()
            ->assertSee(route('reports.edit', $report->id));
    }

    public function test_login_is_rate_limited(): void
    {
        User::factory()->create([
            'email' => 'user@example.com',
            'password' => Hash::make('correct-password'),
        ]);

        for ($i = 0; $i < 5; $i++) {
            $this->post('/login', [
                'email' => 'user@example.com',
                'password' => 'wrong-password',
            ])->assertRedirect();
        }

        $this->post('/login', [
            'email' => 'user@example.com',
            'password' => 'wrong-password',
        ])->assertStatus(429);
    }
}
