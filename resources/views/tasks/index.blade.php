<x-layouts.app title="All Tasks">

    <x-page-header
        title="All Tasks"
        description="Manage and track your tasks">
        <a href="{{ route('tasks.create') }}"
            class="btn btn-primary">
            + Create Task
        </a>
    </x-page-header>

    @if(session('success'))
    <x-alert>
        {{ session('success') }}
    </x-alert>
    @endif

    <div class="card">
        <form id="task-search-form" class="task-search" method="GET" action="{{ route('tasks.index') }}">
            <label class="form-label" for="task-search">Search tasks</label>
            <input id="task-search"
                class="form-control"
                type="search"
                name="search"
                value="{{ request('search') }}"
                maxlength="255"
                autocomplete="off"
                placeholder="Search by title">
            <button class="btn btn-primary" type="submit">Search</button>
        </form>

        @include('tasks.partials.results', ['tasks' => $tasks])
    </div>

    <p id="task-results-status" class="sr-only" role="status" aria-live="polite"></p>

    <dialog id="task-delete-modal" class="task-modal" aria-labelledby="task-delete-modal-title">
        <div class="task-modal-content">
            <div class="task-modal-heading">
                <h2 id="task-delete-modal-title">Delete task</h2>
                <button class="modal-close" type="button" aria-label="Close dialog" data-modal-close>&times;</button>
            </div>
            <div id="task-delete-modal-content"></div>
            <p id="task-delete-modal-status" class="modal-status" role="status" aria-live="polite"></p>
        </div>
    </dialog>

    @push('scripts')
        <script src="{{ asset('js/tasks.js') }}" defer></script>
    @endpush

</x-layouts.app>