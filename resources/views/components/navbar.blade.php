@php
    $link = 'block rounded-md px-3 py-2 text-sm font-medium text-gray-300 hover:bg-gray-700 hover:text-white';
    $active = 'block rounded-md px-3 py-2 text-sm font-medium bg-gray-800 text-white';
@endphp

<nav class="bg-gray-900 text-white">
    <div class="mx-auto flex flex-col gap-3 px-4 py-3 sm:px-6 md:flex-row md:items-center md:justify-between lg:max-w-6xl lg:px-8">
        <a href="{{ url('/') }}" class="text-lg font-bold tracking-tight text-white">Training Institute</a>

        <div class="flex flex-wrap items-center gap-1 md:gap-2">
            @guest
                <a href="{{ route('register') }}"
                   class="{{ request()->routeIs('register') ? $active : $link }}">
                    Register
                </a>
                <a href="{{ route('login') }}"
                   class="{{ request()->routeIs('login') ? $active : $link }}">
                    Login
                </a>
            @endguest

            @auth
                <a href="{{ route('courses.index') }}"
                   class="{{ request()->routeIs('courses.*') ? $active : $link }}">
                    Courses
                </a>
                <a href="{{ route('students.index') }}"
                   class="{{ request()->routeIs('students.*') ? $active : $link }}">
                    Students
                </a>
                <span class="px-3 py-2 text-sm text-gray-400">{{ auth()->user()->name }} ({{ auth()->user()->role }})</span>
                <form action="{{ route('logout') }}" method="POST">
                    @csrf
                    <button type="submit" class="{{ $link }} cursor-pointer">Log Out</button>
                </form>
            @endauth
        </div>
    </div>
</nav>
