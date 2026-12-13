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

    public function test_search_filters_tasks_without_exposing_another_users_tasks(): void
    {
        $owner = User::factory()->create();
        $otherUser = User::factory()->create();
        $this->createTask($owner, 'Write report');
        $this->createTask($owner, 'Buy groceries');
        $this->createTask($otherUser, 'Write private report');

        $response = $this->actingAs($owner)->get(route('tasks.index', ['search' => 'report']));

        $response->assertOk();
        $response->assertSee('Write report');
        $response->assertDontSee('Buy groceries');
        $response->assertDontSee('Write private report');
    }

    public function test_ajax_task_results_return_only_the_results_fragment_and_paginate(): void
    {
        $owner = User::factory()->create();

        foreach (range(1, 11) as $number) {
            $this->createTask($owner, "Task {$number}");
        }

        $response = $this->actingAs($owner)->get(
            route('tasks.index', ['page' => 2]),
            ['X-Requested-With' => 'XMLHttpRequest'],
        );

        $response->assertOk();
        $response->assertSee('id="task-results"', false);
        $response->assertSee('data-current-page="2"', false);
        $response->assertSee('data-last-page="2"', false);
        $response->assertSee('<strong>Task 1</strong>', false);
        $response->assertDontSee('<strong>Task 2</strong>', false);
        $response->assertDontSee('<!DOCTYPE html>', false);
    }

    public function test_delete_confirmation_is_authorized_for_the_task_owner(): void
    {
        $owner = User::factory()->create();
        $task = $this->createTask($owner, 'Confirm this task');

        $this->actingAs($owner)
            ->get(route('tasks.delete-confirmation', $task))
            ->assertOk()
            ->assertSee('Confirm this task');

        $this->actingAs(User::factory()->create())
            ->get(route('tasks.delete-confirmation', $task))
            ->assertForbidden();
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

    public function test_ajax_delete_returns_json_and_removes_the_task(): void
    {
        $owner = User::factory()->create();
        $task = $this->createTask($owner, 'Task to delete');

        $response = $this->actingAs($owner)->deleteJson(route('tasks.destroy', $task));

        $response->assertOk()
            ->assertJsonPath('message', 'Task deleted successfully.');
        $this->assertModelMissing($task);
    }

    public function test_regular_delete_still_redirects_to_the_task_list(): void
    {
        $owner = User::factory()->create();
        $task = $this->createTask($owner, 'Task to delete');

        $response = $this->actingAs($owner)->delete(route('tasks.destroy', $task));

        $response->assertRedirect(route('tasks.index'));
        $response->assertSessionHas('success', 'Task deleted successfully.');
        $this->assertModelMissing($task);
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
