{{-- Used to add and to edit. $id is null when adding. The input names match the API's field names. --}}
@use('App\Enums\Gender')
@use('App\Rules\CountryCode')

<form id="profile-form" data-id="{{ $id }}" class="rounded-lg border border-stone-200 bg-white p-6" novalidate>
    <div class="grid gap-x-6 gap-y-5 sm:grid-cols-2">
        <x-field name="first_name" label="First name">
            <input id="first_name" name="first_name" type="text" maxlength="100" class="input" aria-describedby="first_name-error">
        </x-field>

        <x-field name="last_name" label="Last name">
            <input id="last_name" name="last_name" type="text" maxlength="100" class="input" aria-describedby="last_name-error">
        </x-field>

        <x-field name="email" label="Email">
            <input id="email" name="email" type="email" maxlength="254" class="input" aria-describedby="email-error">
        </x-field>

        <x-field name="phone" label="Phone number" hint="With the country code, such as +971 50 123 4567">
            <input id="phone" name="phone" type="tel" class="input" aria-describedby="phone-error">
        </x-field>

        <x-field name="birthday" label="Birthday">
            <input id="birthday" name="birthday" type="date" class="input" aria-describedby="birthday-error">
        </x-field>

        <x-field name="age" label="Age" hint="Filled in from the birthday">
            <input id="age" name="age" type="number" min="0" max="120" class="input" aria-describedby="age-error">
        </x-field>

        <x-field name="gender" label="Gender">
            <select id="gender" name="gender" class="input" aria-describedby="gender-error">
                <option value="">Choose…</option>
                @foreach (Gender::cases() as $gender)
                    <option value="{{ $gender->value }}">{{ $gender->label() }}</option>
                @endforeach
            </select>
        </x-field>

        <x-field name="nationality" label="Nationality">
            {{-- profile-form.js turns the codes into country names. --}}
            <select id="nationality" name="nationality" class="input" aria-describedby="nationality-error">
                <option value="">Choose…</option>
                @foreach (CountryCode::all() as $code)
                    <option value="{{ $code }}">{{ $code }}</option>
                @endforeach
            </select>
        </x-field>

        <x-field name="profile_picture" label="Profile picture (optional)" hint="JPG, PNG or WebP, up to 2 MB" class="sm:col-span-2">
            <div class="flex items-center gap-4">
                <img id="picture-preview" alt="Profile picture" class="size-16 shrink-0 rounded-full object-cover" hidden>
                <input id="profile_picture" name="profile_picture" type="file" accept="image/jpeg,image/png,image/webp" class="input" aria-describedby="profile_picture-error">
            </div>
            <label id="remove-picture-option" class="mt-2 flex items-center gap-2 text-sm" hidden>
                <input id="remove-picture" type="checkbox"> Remove the current picture
            </label>
        </x-field>

        @if ($id === null)
            <x-field name="user_id" label="User ID (optional)" hint="Leave empty to use the token's own user. Each user can have one profile." class="sm:col-span-2">
                <input id="user_id" name="user_id" type="number" min="1" class="input" aria-describedby="user_id-error">
            </x-field>
        @endif
    </div>

    <div class="mt-8 flex items-center gap-3">
        <button type="submit" class="button-primary">Save</button>
        <a href="{{ route('profiles.index') }}" class="button-secondary">Cancel</a>
    </div>
</form>
