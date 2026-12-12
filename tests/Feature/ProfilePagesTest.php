<?php

use App\Enums\Gender;
use App\Rules\CountryCode;

beforeEach(function () {
    $this->withoutVite();
});

it('passes the token from the config to the page', function () {
    config(['services.api.token' => '1|token-from-env']);

    $this->get('/profiles')->assertOk()->assertSee("window.API_TOKEN = '1|token-from-env';", false);
});

it('has a window that asks before deleting a profile', function () {
    $this->get('/profiles')
        ->assertSee('id="delete-dialog"', false)
        ->assertSeeInOrder(['Delete this profile?', 'This cannot be undone.', 'Cancel', 'Delete']);
});

it('has an input for every field the API needs', function () {
    $page = $this->get('/profiles/create')->assertOk();

    foreach ([
        'first_name', 'last_name', 'email', 'phone', 'birthday', 'age',
        'gender', 'nationality', 'profile_picture', 'user_id',
    ] as $field) {
        $page->assertSee("name=\"{$field}\"", false)->assertSee("data-error=\"{$field}\"", false);
    }
});

it('offers the same genders and countries that the API accepts', function () {
    $page = $this->get('/profiles/create');

    foreach ([...array_column(Gender::cases(), 'value'), ...CountryCode::all()] as $value) {
        $page->assertSee("<option value=\"{$value}\">", false);
    }

    $page->assertSee('Prefer not to say');
});

it('opens the edit form for one profile, without the user field', function () {
    $this->get('/profiles/7/edit')
        ->assertOk()
        ->assertSee('data-id="7"', false)
        ->assertDontSee('name="user_id"', false);

    $this->get('/profiles/abc/edit')->assertNotFound();
});
