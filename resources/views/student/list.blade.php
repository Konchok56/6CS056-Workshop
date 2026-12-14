<x-layouts.app title="Students">
    <div class="mb-6 flex flex-col gap-4 md:flex-row md:items-center md:justify-between">
        <div>
            <h1 class="text-2xl font-bold text-gray-900 sm:text-3xl">Students</h1>
            <p class="mt-1 text-sm text-gray-500">Students of the institute, shared by all staff.</p>
        </div>
        <a href="{{ route('students.create') }}" class="inline-flex items-center justify-center rounded-md bg-blue-600 px-4 py-2 text-sm font-medium text-white hover:bg-blue-700 cursor-pointer">Add Student</a>
    </div>

    <div class="rounded-lg border border-gray-200 bg-white shadow-sm">
        <div class="border-b border-gray-200 p-4">
            <label for="student-search" class="mb-1 block text-sm font-medium text-gray-700">Search Students</label>
            <input
                type="search"
                id="student-search"
                placeholder="Search by name, email or phone..."
                autocomplete="off"
                class="block w-full rounded-md border border-gray-300 bg-white px-3 py-2 text-sm shadow-sm focus:border-blue-500 focus:outline-none focus:ring-2 focus:ring-blue-200 md:max-w-sm"
            >
            <p id="student-error" class="mt-2 text-sm text-red-600" hidden></p>
        </div>

        <div class="overflow-x-auto">
    <table class="w-full min-w-[640px] text-sm">
        <thead class="bg-gray-50">
            <tr class="border-b border-gray-200">
                <th class="px-4 py-3 text-left text-xs font-semibold tracking-wide text-gray-600 uppercase whitespace-nowrap">ID</th>
                <th class="px-4 py-3 text-left text-xs font-semibold tracking-wide text-gray-600 uppercase whitespace-nowrap">Name</th>
                <th class="px-4 py-3 text-left text-xs font-semibold tracking-wide text-gray-600 uppercase whitespace-nowrap">Email</th>
                <th class="px-4 py-3 text-left text-xs font-semibold tracking-wide text-gray-600 uppercase whitespace-nowrap">Phone</th>
                <th class="px-4 py-3 text-left text-xs font-semibold tracking-wide text-gray-600 uppercase whitespace-nowrap">Actions</th>
            </tr>
        </thead>
        <tbody id="student-table-body" class="text-gray-700">
            {{-- Students will be loaded using Fetch API --}}
        </tbody>
    </table>
        </div>

        <div id="student-pagination" class="flex items-center justify-between gap-3 border-t border-gray-200 p-4">
            <button type="button" id="student-previous" class="inline-flex items-center justify-center rounded-md border border-gray-300 bg-white px-4 py-2 text-sm font-medium text-gray-700 hover:bg-gray-100 cursor-pointer disabled:cursor-not-allowed disabled:opacity-50" disabled>
                Previous
            </button>

            <span id="student-page" class="text-sm text-gray-600">
                Page 1
            </span>

            <button type="button" id="student-next" class="inline-flex items-center justify-center rounded-md border border-gray-300 bg-white px-4 py-2 text-sm font-medium text-gray-700 hover:bg-gray-100 cursor-pointer disabled:cursor-not-allowed disabled:opacity-50">
                Next
            </button>
        </div>
    </div>

    <script>
        const studentDataUrl = @json(route('students.data'));
        const studentTableBody = document.querySelector('#student-table-body');
        const studentSearch = document.querySelector('#student-search');
        const studentError = document.querySelector('#student-error');

        // Pagination state
        let currentStudentPage = 1;
        let lastStudentPage = 1;
        let studentController = null;  // AbortController for the request in flight
        let studentSearchTimeout;      // used for debouncing

        async function loadStudents(page = 1) {
            // Abort the previous request.
            if (studentController) {
                studentController.abort();
            }

            // Create a new AbortController.
            studentController = new AbortController();

            // Get the current search value.
            const search = studentSearch.value.trim();

            // Build the URL containing search and page.
            const params = new URLSearchParams({ page });
            if (search !== '') {
                params.set('search', search);
            }
            const url = `${studentDataUrl}?${params}`;

            try {
                // Send the Fetch request.
                const response = await fetch(url, {
                    headers: { 'Accept': 'application/json' },
                    signal: studentController.signal,
                });

                // Check whether the response was successful.
                if (!response.ok) {
                    throw new Error(`Server responded with status ${response.status}`);
                }

                // Convert the response to JSON.
                const data = await response.json();

                hideStudentError();

                // Render the students.
                studentTableBody.innerHTML = renderStudents(data);

                // Update the pagination state variables and the controls.
                currentStudentPage = data.current_page;
                lastStudentPage = data.last_page;
                updateStudentPagination(currentStudentPage, lastStudentPage);
            } catch (error) {
                // A request we cancelled on purpose is not an error.
                if (error.name === 'AbortError') {
                    return;
                }

                // Handle a genuine request error.
                console.error(error);
                showStudentError('Could not load students. Please check your connection and try again.');
            }
        }

        // Student details come from users, so escape them before putting them into HTML.
        function escapeHtml(value) {
            return String(value ?? '')
                .replaceAll('&', '&amp;')
                .replaceAll('<', '&lt;')
                .replaceAll('>', '&gt;')
                .replaceAll('"', '&quot;')
                .replaceAll("'", '&#039;');
        }

        function renderStudents(data) {
            if (data.students.length === 0) {
                return `
                    <tr>
                        <td colspan="5" class="px-4 py-6 text-center text-gray-500">No students found.</td>
                    </tr>
                `;
            }

            const csrfToken = document.querySelector('meta[name="csrf-token"]')?.getAttribute('content');
            let studentTableRows = '';

            data.students.forEach(student => {
                studentTableRows += `
                    <tr class="border-b border-gray-100 hover:bg-gray-50">
                        <td class="px-4 py-3 whitespace-nowrap">${student.id}</td>
                        <td class="px-4 py-3 whitespace-nowrap font-medium text-gray-900">${escapeHtml(student.name)}</td>
                        <td class="px-4 py-3 whitespace-nowrap">${escapeHtml(student.email)}</td>
                        <td class="px-4 py-3 whitespace-nowrap">${escapeHtml(student.phone)}</td>
                        <td class="px-4 py-3 whitespace-nowrap">
                            <div class="flex items-center gap-3">
                            <a href="/students/${student.id}" class="font-medium text-blue-600 hover:text-blue-800 hover:underline">View</a>
                            <a href="/students/${student.id}/edit" class="font-medium text-blue-600 hover:text-blue-800 hover:underline">Edit</a>
                            <form action="/students/${student.id}" method="POST" class="inline"
                                  onsubmit="return confirm('Are you sure you want to delete this record?')">
                                <input type="hidden" name="_token" value="${csrfToken}" autocomplete="off">
                                <input type="hidden" name="_method" value="DELETE">
                                <button type="submit" class="cursor-pointer rounded-md bg-red-600 px-3 py-1.5 text-sm font-medium text-white hover:bg-red-700">Delete</button>
                            </form>
                            </div>
                        </td>
                    </tr>
                `;
            });

            return studentTableRows;
        }

        function updateStudentPagination(currentStudentPage, lastStudentPage) {
            const previousButton = document.querySelector('#student-previous');
            const nextButton = document.querySelector('#student-next');
            const pageLabel = document.querySelector('#student-page');

            // Disable Previous on the first page.
            previousButton.disabled = currentStudentPage === 1;

            // Disable Next on the last page.
            nextButton.disabled = currentStudentPage === lastStudentPage;

            // Display the current page.
            pageLabel.textContent = `Page ${currentStudentPage} of ${lastStudentPage}`;
        }

        function showStudentError(message) {
            studentError.textContent = message;
            studentError.hidden = false;
        }

        function hideStudentError() {
            studentError.textContent = '';
            studentError.hidden = true;
        }

        // Initial page load: fetch page 1 (index() did not query any students).
        document.addEventListener('DOMContentLoaded', function () {
            loadStudents(1);
        });

        // Next button
        document.querySelector('#student-next').addEventListener('click', function () {
            if (currentStudentPage >= lastStudentPage) {
                return;
            }

            loadStudents(currentStudentPage + 1);
        });

        // Previous button
        document.querySelector('#student-previous').addEventListener('click', function () {
            if (currentStudentPage <= 1) {
                return;
            }

            loadStudents(currentStudentPage - 1);
        });

        // Debounced search: a new search always starts from page 1.
        studentSearch.addEventListener('input', function () {
            // Cancel the previous timeout.
            clearTimeout(studentSearchTimeout);

            // Start a new timeout, then load page 1.
            studentSearchTimeout = setTimeout(() => loadStudents(1), 300);
        });
    </script>
</x-layouts.app>
