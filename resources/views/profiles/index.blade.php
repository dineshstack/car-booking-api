<x-layout title="Profiles" script="resources/js/profile-list.js">
    <div class="mb-6 flex items-center justify-between gap-4">
        <h1 class="text-2xl font-semibold">Profiles</h1>
        <a href="{{ route('profiles.create') }}" class="button-primary">Add profile</a>
    </div>

    <div class="overflow-x-auto rounded-lg border border-stone-200 bg-white">
        <table class="w-full text-left text-sm">
            <thead class="border-b border-stone-200 text-stone-500">
                <tr>
                    <th class="px-4 py-3 font-medium">Name</th>
                    <th class="px-4 py-3 font-medium">Contact</th>
                    <th class="px-4 py-3 font-medium">Birthday</th>
                    <th class="px-4 py-3 font-medium">Age</th>
                    <th class="px-4 py-3 font-medium">Gender</th>
                    <th class="px-4 py-3 font-medium">Nationality</th>
                    <th class="sticky right-0 bg-white px-4 py-3"><span class="sr-only">Actions</span></th>
                </tr>
            </thead>
            <tbody id="profiles" class="divide-y divide-stone-100"></tbody>
        </table>
        <p id="list-status" class="px-4 py-10 text-center text-sm text-stone-500">Loading profiles…</p>
    </div>

    <nav id="pages" class="mt-4 flex items-center justify-between text-sm" aria-label="Pages" hidden>
        <a id="previous-page" class="button-secondary">Previous</a>
        <span id="page-number" class="text-stone-600"></span>
        <a id="next-page" class="button-secondary">Next</a>
    </nav>

    {{-- profile-list.js copies this row for each profile and fills in the data-field elements. --}}
    <template id="profile-row">
        <tr>
            <td class="px-4 py-3">
                <div class="flex items-center gap-3">
                    <img data-picture alt="" class="size-10 shrink-0 rounded-full object-cover" hidden>
                    <span data-initials class="grid size-10 shrink-0 place-items-center rounded-full bg-teal-50 font-medium text-teal-800"></span>
                    <span data-field="name" class="max-w-48 font-medium wrap-break-word"></span>
                </div>
            </td>
            <td class="px-4 py-3">
                <div data-field="email"></div>
                <div data-field="phone" class="whitespace-nowrap text-stone-500 tabular-nums"></div>
            </td>
            <td data-field="birthday" class="px-4 py-3 whitespace-nowrap tabular-nums"></td>
            <td data-field="age" class="px-4 py-3 tabular-nums"></td>
            <td data-field="gender" class="px-4 py-3 first-letter:uppercase"></td>
            <td data-field="nationality" class="px-4 py-3"></td>
            {{-- Stays in view when a narrow screen scrolls the table sideways. --}}
            <td class="sticky right-0 bg-white px-4 py-3 text-right whitespace-nowrap">
                <a data-edit class="font-medium text-teal-700 hover:underline">Edit</a>
                <button data-delete type="button" class="ml-3 cursor-pointer font-medium text-red-700 hover:underline">Delete</button>
            </td>
        </tr>
    </template>

    {{-- Opened by profile-list.js. The value of the button clicked becomes the dialog's returnValue. --}}
    <dialog id="delete-dialog" aria-labelledby="delete-title" class="m-auto w-[calc(100%-2rem)] max-w-md rounded-lg p-6 backdrop:bg-stone-900/50">
        <form method="dialog">
            <h2 id="delete-title" class="text-lg font-semibold">Delete this profile?</h2>
            <p class="mt-2 text-stone-600">
                The profile of <strong id="delete-name" class="font-medium wrap-anywhere text-stone-900"></strong> will be deleted. This cannot be undone.
            </p>
            <div class="mt-6 flex justify-end gap-3">
                <button value="cancel" class="button-secondary" autofocus>Cancel</button>
                <button value="delete" class="button-danger">Delete</button>
            </div>
        </form>
    </dialog>
</x-layout>
