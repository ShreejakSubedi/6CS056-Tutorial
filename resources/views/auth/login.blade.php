<x-layouts.app title="Log In">
    <x-page-header
        title="Log in"
        description="Sign in to manage your tasks" />

    <div class="card">
        <form action="{{ route('login') }}" method="POST">
            @csrf

            <x-form.input
                label="Email"
                name="email"
                type="email"
                autocomplete="email"
                required />

            <x-form.input
                label="Password"
                name="password"
                type="password"
                autocomplete="current-password"
                required />

            <div class="form-group">
                <label class="form-label">
                    <input type="checkbox" name="remember" value="1" @checked(old('remember'))>
                    Remember me
                </label>
            </div>

            <x-button type="submit">
                Log In
            </x-button>
        </form>
    </div>
</x-layouts.app>
