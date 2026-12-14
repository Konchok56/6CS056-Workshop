<x-layouts.app title="Login">
    <div class="flex items-center justify-center py-4 md:py-12">
        <div class="w-full max-w-md rounded-lg border border-gray-200 bg-white p-6 shadow-sm sm:p-8">
            <h1 class="mb-1 text-2xl font-bold text-gray-900">Login</h1>
            <p class="mb-6 text-sm text-gray-500">Sign in to manage courses and students.</p>

            <form action="{{ route('login.store') }}" method="POST">
                @csrf

                <x-form-input name="email" label="Email" type="email" autocomplete="email" />
                <x-form-input name="password" label="Password" type="password" autocomplete="current-password" />

                <button type="submit" class="mt-2 w-full inline-flex items-center justify-center rounded-md bg-blue-600 px-4 py-2 text-sm font-medium text-white hover:bg-blue-700 cursor-pointer">Login</button>
            </form>

            <p class="mt-6 text-center text-sm text-gray-600">
                <a href="{{ route('register') }}" class="font-medium text-blue-600 hover:text-blue-700 hover:underline">Need an account? Register</a>
            </p>
        </div>
    </div>
</x-layouts.app>
