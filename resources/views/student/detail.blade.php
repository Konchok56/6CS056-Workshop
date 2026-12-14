<x-layouts.app title="Student Details">
    <h1 class="mb-6 text-2xl font-bold text-gray-900 sm:text-3xl">Student Details</h1>

    <div class="rounded-lg border border-gray-200 bg-white p-4 shadow-sm sm:p-6">
        <p class="text-sm text-gray-500">Student #{{ $student->id }}</p>
        <h2 class="mb-6 text-xl font-semibold text-gray-900">{{ $student->name }}</h2>

        <dl class="grid grid-cols-1 gap-4 md:grid-cols-2">
            <div>
                <dt class="text-sm text-gray-500">Email</dt>
                <dd class="font-medium break-all text-gray-900">{{ $student->email }}</dd>
            </div>
            <div>
                <dt class="text-sm text-gray-500">Phone</dt>
                <dd class="font-medium text-gray-900">{{ $student->phone }}</dd>
            </div>
            <div>
                <dt class="text-sm text-gray-500">Address</dt>
                <dd class="font-medium text-gray-900">{{ $student->address ?: 'Not provided' }}</dd>
            </div>
            <div>
                <dt class="text-sm text-gray-500">Date of Birth</dt>
                <dd class="font-medium text-gray-900">{{ $student->date_of_birth?->format('d M Y') ?? 'Not provided' }}</dd>
            </div>
            <div>
                <dt class="text-sm text-gray-500">Age</dt>
                <dd class="font-medium text-gray-900">{{ $student->age ?? 'Not available' }}</dd>
            </div>
        </dl>

        <div class="mt-6 flex flex-col gap-3 sm:flex-row">
            <a href="{{ route('students.edit', $student) }}" class="inline-flex items-center justify-center rounded-md bg-blue-600 px-4 py-2 text-sm font-medium text-white hover:bg-blue-700 cursor-pointer">Edit Student</a>
            <a href="{{ route('students.index') }}" class="inline-flex items-center justify-center rounded-md border border-gray-300 bg-white px-4 py-2 text-sm font-medium text-gray-700 hover:bg-gray-100">Back to Students</a>
        </div>
    </div>
</x-layouts.app>
