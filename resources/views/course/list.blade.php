@extends('layouts.app')

@section('title', 'Courses')

@section('content')
    @php($isAdmin = auth()->user()->role === 'admin')

    <h1>Courses</h1>

    <a href="{{ route('courses.create') }}" class="btn">Create Course</a>

    <div class="form-group search-group">
        <label for="course-search">Search Courses</label>
        <input
            type="search"
            id="course-search"
            placeholder="Search by course name..."
            autocomplete="off"
        >
    </div>

    <p id="course-search-error" class="error" hidden></p>

    <table>
        <thead>
            <tr>
                <th>ID</th>
                <th>Name</th>
                @if($isAdmin)
                    <th>Owner</th>
                @endif
                <th>Duration</th>
                <th>Fee</th>
                <th>Difficulty</th>
                <th>Active</th>
                <th>Actions</th>
            </tr>
        </thead>
        <tbody id="course-results">
            @forelse($courses as $course)
                <tr>
                    <td>{{ $course->id }}</td>
                    <td>{{ $course->name }}</td>
                    @if($isAdmin)
                        <td>{{ $course->user->name }}</td>
                    @endif
                    <td>{{ $course->duration }} weeks</td>
                    <td>Rs. {{ number_format($course->fee, 2) }}</td>
                    <td>{{ $course->difficulty }}</td>
                    <td>{{ $course->is_active ? 'Yes' : 'No' }}</td>
                    <td>
                        <a href="{{ route('courses.show', $course) }}">View</a>
                        <a href="{{ route('courses.edit', $course) }}">Edit</a>
                        <x-delete-form :action="route('courses.destroy', $course)" />
                    </td>
                </tr>
            @empty
                <tr>
                    <td colspan="{{ $isAdmin ? 8 : 7 }}">No courses found.</td>
                </tr>
            @endforelse
        </tbody>
    </table>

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
                    courseResults.innerHTML = `<tr><td colspan="${columnCount}">No courses found.</td></tr>`;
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
            const ownerCell = isAdmin ? `<td>${escapeHtml(course.user?.name)}</td>` : '';

            return `
                <tr>
                    <td>${course.id}</td>
                    <td>${escapeHtml(course.name)}</td>
                    ${ownerCell}
                    <td>${course.duration} weeks</td>
                    <td>Rs. ${Number(course.fee).toLocaleString('en-US', { minimumFractionDigits: 2, maximumFractionDigits: 2 })}</td>
                    <td>${escapeHtml(course.difficulty)}</td>
                    <td>${course.is_active ? 'Yes' : 'No'}</td>
                    <td>
                        <a href="/courses/${course.id}">View</a>
                        <a href="/courses/${course.id}/edit">Edit</a>
                        <form action="/courses/${course.id}" method="POST" class="inline-form"
                              onsubmit="return confirm('Are you sure you want to delete this record?')">
                            <input type="hidden" name="_token" value="${csrfToken}" autocomplete="off">
                            <input type="hidden" name="_method" value="DELETE">
                            <button type="submit" class="btn">Delete</button>
                        </form>
                    </td>
                </tr>
            `;
        }
    </script>
@endsection
