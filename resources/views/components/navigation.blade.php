<aside class="sidebar">
    <div class="logo">
        Task Manager
    </div>
    <nav>
        @auth
            <a href="{{ route('tasks.index') }}"
                class="nav-link {{ request()->routeIs('tasks.index') ? 'active' : '' }}">
                Tasks
            </a>

            <a href="{{ route('tasks.create') }}"
                class="nav-link {{ request()->routeIs('tasks.create') ? 'active' : '' }}">
                Create Task
            </a>

            @can('admin')
                <span class="nav-link">Administrator</span>
            @endcan

            <form action="{{ route('logout') }}" method="POST">
                @csrf
                <button class="nav-link" type="submit">Log Out</button>
            </form>
        @else
            <a href="{{ route('login') }}"
                class="nav-link {{ request()->routeIs('login') ? 'active' : '' }}">
                Log In
            </a>

            <a href="{{ route('register') }}"
                class="nav-link {{ request()->routeIs('register') ? 'active' : '' }}">
                Register
            </a>
        @endauth
    </nav>
</aside>