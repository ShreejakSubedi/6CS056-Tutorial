<div id="task-results" aria-busy="false">
    <div class="table-wrapper">
        <table>
            <thead>
                <tr>
                    <th>Task</th>
                    <th>Status</th>
                    <th>Due Date</th>
                    <th>Actions</th>
                </tr>
            </thead>

            <tbody>
                @forelse($tasks as $task)
                    <tr class="task-row">
                        <td>
                            <strong>{{ $task->title }}</strong>
                        </td>

                        <td>
                            <span class="badge badge-{{ $task->status }}">
                                {{ ucfirst(str_replace('_', ' ', $task->status)) }}
                            </span>
                        </td>

                        <td>{{ $task->due_date?->format('M d, Y') ?? 'Not set' }}</td>

                        <td>
                            <div class="actions">
                                <a href="{{ route('tasks.show', $task) }}" class="btn btn-outline">View</a>

                                @can('manage-task', $task)
                                    <a href="{{ route('tasks.edit', $task) }}" class="btn btn-secondary">Edit</a>

                                    <form action="{{ route('tasks.destroy', $task) }}"
                                        method="POST"
                                        data-delete-url="{{ route('tasks.delete-confirmation', $task) }}"
                                        onsubmit="return confirm('Delete this task?')">
                                        @csrf
                                        @method('DELETE')

                                        <button class="btn btn-danger" type="submit">Delete</button>
                                    </form>
                                @endcan
                            </div>
                        </td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="4">
                            <div class="empty-state">
                                <h3>No tasks found</h3>
                                <p>Create your first task to get started.</p>
                            </div>
                        </td>
                    </tr>
                @endforelse
            </tbody>
        </table>
    </div>

    <nav class="pagination" data-task-pagination
        data-current-page="{{ $tasks->currentPage() }}"
        data-last-page="{{ $tasks->lastPage() }}"
        aria-label="Task pagination"
        @if (! $tasks->hasPages()) hidden @endif>
        @if ($tasks->hasPages())
            @if ($tasks->onFirstPage())
                <span class="pagination-disabled" aria-disabled="true">Previous</span>
            @else
                <a href="{{ $tasks->previousPageUrl() }}" rel="prev">Previous</a>
            @endif

            <span>Page {{ $tasks->currentPage() }} of {{ $tasks->lastPage() }}</span>

            @if ($tasks->hasMorePages())
                <a href="{{ $tasks->nextPageUrl() }}" rel="next">Next</a>
            @else
                <span class="pagination-disabled" aria-disabled="true">Next</span>
            @endif
        @endif
    </nav>
</div>
