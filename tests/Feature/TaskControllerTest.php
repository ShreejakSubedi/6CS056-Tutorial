<?php

namespace Tests\Feature;

use App\Models\Task;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class TaskControllerTest extends TestCase
{
    use RefreshDatabase;

    public function test_guest_is_redirected_to_login_for_task_routes(): void
    {
        $response = $this->get(route('tasks.index'));

        $response->assertRedirect(route('login'));
    }

    public function test_task_creation_uses_the_authenticated_user_as_owner(): void
    {
        $owner = User::factory()->create();
        $otherUser = User::factory()->create();

        $response = $this->actingAs($owner)->post(route('tasks.store'), [
            'title' => 'My task',
            'description' => 'Owned by the signed-in user',
            'status' => 'pending',
            'user_id' => $otherUser->id,
        ]);

        $response->assertRedirect(route('tasks.index'));
        $this->assertDatabaseHas('tasks', [
            'title' => 'My task',
            'user_id' => $owner->id,
        ]);
    }

    public function test_user_only_sees_their_own_tasks(): void
    {
        $owner = User::factory()->create();
        $otherUser = User::factory()->create();
        $this->createTask($owner, 'My task');
        $this->createTask($otherUser, 'Someone else task');

        $response = $this->actingAs($owner)->get(route('tasks.index'));

        $response->assertOk();
        $response->assertSee('My task');
        $response->assertDontSee('Someone else task');
    }

    public function test_user_cannot_view_another_users_task(): void
    {
        $owner = User::factory()->create();
        $otherUserTask = $this->createTask(User::factory()->create(), 'Private task');

        $response = $this->actingAs($owner)->get(route('tasks.show', $otherUserTask));

        $response->assertForbidden();
    }

    public function test_user_cannot_update_another_users_task(): void
    {
        $owner = User::factory()->create();
        $otherUserTask = $this->createTask(User::factory()->create(), 'Private task');

        $response = $this->actingAs($owner)->put(route('tasks.update', $otherUserTask), [
            'title' => 'Changed by another user',
            'status' => 'completed',
        ]);

        $response->assertForbidden();
        $this->assertDatabaseHas('tasks', [
            'id' => $otherUserTask->id,
            'title' => 'Private task',
        ]);
    }

    public function test_user_cannot_delete_another_users_task(): void
    {
        $owner = User::factory()->create();
        $otherUserTask = $this->createTask(User::factory()->create(), 'Private task');

        $response = $this->actingAs($owner)->delete(route('tasks.destroy', $otherUserTask));

        $response->assertForbidden();
        $this->assertModelExists($otherUserTask);
    }

    public function test_admin_can_view_and_update_another_users_task(): void
    {
        $admin = User::factory()->create();
        $admin->forceFill(['role' => 'admin'])->save();
        $task = $this->createTask(User::factory()->create(), 'Another user task');

        $this->assertTrue($admin->can('admin'));

        $this->actingAs($admin)
            ->get(route('tasks.index'))
            ->assertOk()
            ->assertSee('Another user task');

        $this->actingAs($admin)
            ->put(route('tasks.update', $task), [
                'title' => 'Updated by admin',
                'status' => 'completed',
            ])
            ->assertRedirect(route('tasks.index'));

        $this->assertDatabaseHas('tasks', [
            'id' => $task->id,
            'title' => 'Updated by admin',
        ]);
    }

    private function createTask(User $user, string $title): Task
    {
        return $user->tasks()->create([
            'title' => $title,
            'status' => 'pending',
        ]);
    }
}
