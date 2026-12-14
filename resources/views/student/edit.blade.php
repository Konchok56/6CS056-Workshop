<x-layouts.app title="Edit Student">
    <h1 class="mb-6 text-2xl font-bold text-gray-900 sm:text-3xl">Edit Student</h1>

    <div class="w-full rounded-lg border border-gray-200 bg-white p-4 shadow-sm sm:p-6 md:max-w-2xl">
        <form action="{{ route('students.update', $student) }}" method="POST">
            @csrf
            @method('PUT')

            <x-students.form :student="$student" />

            <div class="mt-6 flex flex-col gap-3 sm:flex-row">
                <button type="submit" class="inline-flex items-center justify-center rounded-md bg-blue-600 px-4 py-2 text-sm font-medium text-white hover:bg-blue-700 cursor-pointer">Update Student</button>
                <a href="{{ route('students.show', $student) }}" class="inline-flex items-center justify-center rounded-md border border-gray-300 bg-white px-4 py-2 text-sm font-medium text-gray-700 hover:bg-gray-100">Cancel</a>
            </div>
        </form>
    </div>
</x-layouts.app>
