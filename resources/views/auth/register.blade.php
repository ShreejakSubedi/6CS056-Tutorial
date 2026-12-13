<x-layouts.app title="Register">
    <x-page-header
        title="Create an account"
        description="Register to manage your tasks" />

    <div class="card">
        <form action="{{ route('register') }}" method="POST">
            @csrf

            <x-form.input
                label="Name"
                name="name"
                autocomplete="name"
                required />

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
                autocomplete="new-password"
                required />

            <x-form.input
                label="Confirm Password"
                name="password_confirmation"
                type="password"
                autocomplete="new-password"
                required />

            <x-button type="submit">
                Register
            </x-button>
        </form>
    </div>
</x-layouts.app>
