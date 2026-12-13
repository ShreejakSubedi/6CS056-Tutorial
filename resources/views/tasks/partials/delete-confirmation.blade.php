<p>Are you sure you want to delete <strong>{{ $task->title }}</strong>? This action cannot be undone.</p>

<form action="{{ route('tasks.destroy', $task) }}" method="POST" data-confirm-delete>
    @csrf
    @method('DELETE')

    <div class="modal-actions">
        <button class="btn btn-outline" type="button" data-modal-close>Cancel</button>
        <button class="btn btn-danger" type="submit">Delete task</button>
    </div>
</form>
