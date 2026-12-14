@extends('layouts.app')

@section('title', 'Courses')

@section('content')
    @php($isAdmin = auth()->user()->role === 'admin')

    <div class="mb-6 flex flex-col gap-4 md:flex-row md:items-center md:justify-between">
        <div>
            <h1 class="text-2xl font-bold text-gray-900 sm:text-3xl">Courses</h1>
            <p class="mt-1 text-sm text-gray-500">{{ $isAdmin ? 'All courses from every staff member.' : 'Courses you have created.' }}</p>
        </div>
        <a href="{{ route('courses.create') }}" class="inline-flex items-center justify-center rounded-md bg-blue-600 px-4 py-2 text-sm font-medium text-white hover:bg-blue-700 cursor-pointer">Add Course</a>
    </div>

    <div class="rounded-lg border border-gray-200 bg-white shadow-sm">
        <div class="border-b border-gray-200 p-4">
            <label for="course-search" class="mb-1 block text-sm font-medium text-gray-700">Search Courses</label>
            <input
                type="search"
                id="course-search"
                placeholder="Search by course name..."
                autocomplete="off"
                class="block w-full rounded-md border border-gray-300 bg-white px-3 py-2 text-sm shadow-sm focus:border-blue-500 focus:outline-none focus:ring-2 focus:ring-blue-200 md:max-w-sm"
            >
            <p id="course-search-error" class="mt-2 text-sm text-red-600" hidden></p>
        </div>

        <div class="overflow-x-auto">
    <table class="w-full min-w-[700px] text-sm">
        <thead class="bg-gray-50">
            <tr class="border-b border-gray-200">
                <th class="px-4 py-3 text-left text-xs font-semibold tracking-wide text-gray-600 uppercase whitespace-nowrap">ID</th>
                <th class="px-4 py-3 text-left text-xs font-semibold tracking-wide text-gray-600 uppercase whitespace-nowrap">Name</th>
                @if($isAdmin)
                    <th class="px-4 py-3 text-left text-xs font-semibold tracking-wide text-gray-600 uppercase whitespace-nowrap">Owner</th>
                @endif
                <th class="px-4 py-3 text-left text-xs font-semibold tracking-wide text-gray-600 uppercase whitespace-nowrap">Duration</th>
                <th class="px-4 py-3 text-left text-xs font-semibold tracking-wide text-gray-600 uppercase whitespace-nowrap">Fee</th>
                <th class="px-4 py-3 text-left text-xs font-semibold tracking-wide text-gray-600 uppercase whitespace-nowrap">Difficulty</th>
                <th class="px-4 py-3 text-left text-xs font-semibold tracking-wide text-gray-600 uppercase whitespace-nowrap">Active</th>
                <th class="px-4 py-3 text-left text-xs font-semibold tracking-wide text-gray-600 uppercase whitespace-nowrap">Actions</th>
            </tr>
        </thead>
        <tbody id="course-results" class="text-gray-700">
            @forelse($courses as $course)
                <tr class="border-b border-gray-100 hover:bg-gray-50">
                    <td class="px-4 py-3 whitespace-nowrap">{{ $course->id }}</td>
                    <td class="px-4 py-3 whitespace-nowrap font-medium text-gray-900">{{ $course->name }}</td>
                    @if($isAdmin)
                        <td class="px-4 py-3 whitespace-nowrap">{{ $course->user->name }}</td>
                    @endif
                    <td class="px-4 py-3 whitespace-nowrap">{{ $course->duration }} weeks</td>
                    <td class="px-4 py-3 whitespace-nowrap">Rs. {{ number_format($course->fee, 2) }}</td>
                    <td class="px-4 py-3 whitespace-nowrap">{{ $course->difficulty }}</td>
                    <td class="px-4 py-3 whitespace-nowrap">{{ $course->is_active ? 'Yes' : 'No' }}</td>
                    <td class="px-4 py-3 whitespace-nowrap">
                        <div class="flex items-center gap-3">
                        <a href="{{ route('courses.show', $course) }}" class="font-medium text-blue-600 hover:text-blue-800 hover:underline">View</a>
                        <a href="{{ route('courses.edit', $course) }}" class="font-medium text-blue-600 hover:text-blue-800 hover:underline">Edit</a>
                        <x-delete-form :action="route('courses.destroy', $course)" />
                        </div>
                    </td>
                </tr>
            @empty
                <tr>
                    <td colspan="{{ $isAdmin ? 8 : 7 }}" class="px-4 py-6 text-center text-gray-500">No courses found.</td>
                </tr>
            @endforelse
        </tbody>
    </table>
        </div>
    </div>

    <script>
        const searchInput = document.querySelector('#course-search');
        const courseResults = document.querySelector('#course-results');
        const searchError = document.querySelector('#course-search-error');
        const searchUrl = @json(route('courses.search'));
        const isAdmin = @json($isAdmin);
        const columnCount = isAdmin ? 8 : 7;

        let searchTimeout;          // used for debouncing
        let searchController = null; // used to abort the previous request

        async function searchCourses(search) {
            // Abort the previous request so an old response can never overwrite newer results.
            if (searchController) {
                searchController.abort();
            }
            searchController = new AbortController();

            // Build URLSearchParams with the search term.
            const params = new URLSearchParams({ search: search.trim() });

            try {
                // Send a fetch request to the /courses/search route.
                const response = await fetch(`${searchUrl}?${params}`, {
                    headers: { 'Accept': 'application/json' },
                    signal: searchController.signal,
                });

                // fetch() only rejects on network failure, so check the status for server errors.
                if (!response.ok) {
                    throw new Error(`Server responded with status ${response.status}`);
                }

                const courses = await response.json();

                hideError();

                // Update the table with the returned data.
                if (courses.length === 0) {
                    courseResults.innerHTML = `<tr><td colspan="${columnCount}" class="px-4 py-6 text-center text-gray-500">No courses found.</td></tr>`;
                    return;
                }

                courseResults.innerHTML = courses.map(buildTableRow).join('');
            } catch (error) {
                // A request we cancelled on purpose is not an error.
                if (error.name === 'AbortError') {
                    return;
                }

                console.error(error);
                showError('Could not load courses. Please check your connection and try again.');
            }
        }

        // Debounced search: only send the request once the user stops typing for 300 ms.
        searchInput.addEventListener('input', function () {
            clearTimeout(searchTimeout);

            const value = this.value;
            searchTimeout = setTimeout(() => searchCourses(value), 300);
        });

        function showError(message) {
            searchError.textContent = message;
            searchError.hidden = false;
        }

        function hideError() {
            searchError.textContent = '';
            searchError.hidden = true;
        }

        // Course names come from users, so escape them before putting them into HTML.
        function escapeHtml(value) {
            return String(value ?? '')
                .replaceAll('&', '&amp;')
                .replaceAll('<', '&lt;')
                .replaceAll('>', '&gt;')
                .replaceAll('"', '&quot;')
                .replaceAll("'", '&#039;');
        }

        function buildTableRow(course) {
            const csrfToken = document.querySelector('meta[name="csrf-token"]')?.getAttribute('content');
            const ownerCell = isAdmin ? `<td class="px-4 py-3 whitespace-nowrap">${escapeHtml(course.user?.name)}</td>` : '';

            return `
                <tr class="border-b border-gray-100 hover:bg-gray-50">
                    <td class="px-4 py-3 whitespace-nowrap">${course.id}</td>
                    <td class="px-4 py-3 whitespace-nowrap font-medium text-gray-900">${escapeHtml(course.name)}</td>
                    ${ownerCell}
                    <td class="px-4 py-3 whitespace-nowrap">${course.duration} weeks</td>
                    <td class="px-4 py-3 whitespace-nowrap">Rs. ${Number(course.fee).toLocaleString('en-US', { minimumFractionDigits: 2, maximumFractionDigits: 2 })}</td>
                    <td class="px-4 py-3 whitespace-nowrap">${escapeHtml(course.difficulty)}</td>
                    <td class="px-4 py-3 whitespace-nowrap">${course.is_active ? 'Yes' : 'No'}</td>
                    <td class="px-4 py-3 whitespace-nowrap">
                        <div class="flex items-center gap-3">
                        <a href="/courses/${course.id}" class="font-medium text-blue-600 hover:text-blue-800 hover:underline">View</a>
                        <a href="/courses/${course.id}/edit" class="font-medium text-blue-600 hover:text-blue-800 hover:underline">Edit</a>
                        <form action="/courses/${course.id}" method="POST" class="inline"
                              onsubmit="return confirm('Are you sure you want to delete this record?')">
                            <input type="hidden" name="_token" value="${csrfToken}" autocomplete="off">
                            <input type="hidden" name="_method" value="DELETE">
                            <button type="submit" class="cursor-pointer rounded-md bg-red-600 px-3 py-1.5 text-sm font-medium text-white hover:bg-red-700">Delete</button>
                        </form>
                        </div>
                    </td>
                </tr>
            `;
        }
    </script>
@endsection
