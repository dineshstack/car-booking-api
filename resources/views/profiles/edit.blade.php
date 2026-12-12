<x-layout title="Edit profile" script="resources/js/profile-form.js">
    <h1 class="mb-6 text-2xl font-semibold">Edit profile</h1>

    @include('profiles._form', ['id' => $id])
</x-layout>
