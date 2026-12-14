<x-layouts.app title="Register">
    <div class="flex items-center justify-center py-4 md:py-12">
        <div class="w-full max-w-md rounded-lg border border-gray-200 bg-white p-6 shadow-sm sm:p-8">
            <h1 class="mb-1 text-2xl font-bold text-gray-900">Register</h1>
            <p class="mb-6 text-sm text-gray-500">Create a staff account.</p>

            <form action="{{ route('register.store') }}" method="POST">
                @csrf

                <x-form-input name="name" label="Name" autocomplete="name" />
                <x-form-input name="email" label="Email" type="email" autocomplete="email" />
                <x-form-input name="password" label="Password" type="password" autocomplete="new-password" />
                <x-form-input name="password_confirmation" label="Confirm Password" type="password" autocomplete="new-password" />

                <button type="submit" class="mt-2 w-full inline-flex items-center justify-center rounded-md bg-blue-600 px-4 py-2 text-sm font-medium text-white hover:bg-blue-700 cursor-pointer">Register</button>
            </form>

            <p class="mt-6 text-center text-sm text-gray-600">
                <a href="{{ route('login') }}" class="font-medium text-blue-600 hover:text-blue-700 hover:underline">Already registered? Login</a>
            </p>
        </div>
    </div>
</x-layouts.app>
