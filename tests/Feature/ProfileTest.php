<?php

use App\Actions\CreateProfile;
use App\Exceptions\ProfileConflict;
use App\Models\Profile;
use App\Models\User;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Arr;
use Illuminate\Support\Facades\Storage;
use Laravel\Sanctum\Sanctum;

beforeEach(function () {
    $this->travelTo('2026-12-12 09:00:00');
    Storage::fake('local');
    Sanctum::actingAs($this->user = User::factory()->create());
});

function profileData(array $changes = []): array
{
    return [
        'first_name' => 'Sara',
        'last_name' => "O'Neil",
        'email' => 'sara@example.com',
        'phone' => '+971501234567',
        'birthday' => '1990-05-20',
        'age' => 36,
        'gender' => 'female',
        'nationality' => 'AE',
        ...$changes,
    ];
}

function picture(string $name = 'me.jpg'): UploadedFile
{
    return UploadedFile::fake()->image($name, 300, 300);
}

/**
 * A real file on disk: unlike a fake upload, its type is read from its content.
 */
function realUpload(string $name, string $content): UploadedFile
{
    file_put_contents($path = tempnam(sys_get_temp_dir(), 'upload'), $content);

    return new UploadedFile($path, $name, 'image/jpeg', null, true);
}

it('creates a profile for the current user', function () {
    $response = $this->postJson('/api/v1/profiles', profileData(['profile_picture' => picture()]))
        ->assertCreated()
        ->assertJson(['data' => [
            'user_id' => $this->user->id,
            'first_name' => 'Sara',
            'last_name' => "O'Neil",
            'email' => 'sara@example.com',
            'phone' => '+971501234567',
            'birthday' => '1990-05-20',
            'age' => 36,
            'gender' => 'female',
            'nationality' => 'AE',
        ]]);

    $path = Profile::sole()->profile_picture_path;
    Storage::assertExists($path);

    // The link carries the stored path, never the name the client gave the file.
    expect($response->json('data.profile_picture_url'))->toContain(basename($path))
        ->and($path)->not->toContain('me.jpg');
});

it('creates a profile for another user when user_id is given', function () {
    $other = User::factory()->create();

    $this->postJson('/api/v1/profiles', profileData(['user_id' => $other->id]))
        ->assertCreated()
        ->assertJsonPath('data.user_id', $other->id)
        ->assertJsonPath('data.profile_picture_url', null);
});

it('saves the age that was sent', function () {
    $this->postJson('/api/v1/profiles', profileData(['age' => '36']))
        ->assertCreated()
        ->assertJsonPath('data.age', 36);

    $this->assertDatabaseHas('profiles', ['birthday' => '1990-05-20', 'age' => 36]);
});

it('accepts an age only when it matches the birthday', function (string $today, int $age, bool $accepted) {
    $this->travelTo($today);

    $response = $this->postJson('/api/v1/profiles', profileData(['birthday' => '1990-05-20', 'age' => $age]));

    $accepted
        ? $response->assertCreated()
        : $response->assertUnprocessable()->assertOnlyJsonValidationErrors('age');
})->with([
    'too young' => ['2026-12-12 09:00:00', 35, false],
    'too old' => ['2026-12-12 09:00:00', 37, false],
    'new age, already the birthday in Dubai' => ['2026-05-19 21:00:00', 36, true],
    'old age, still the day before in New York' => ['2026-05-20 02:00:00', 35, true],
    'new age two days early' => ['2026-05-18 12:00:00', 36, false],
    'old age two days late' => ['2026-05-22 12:00:00', 35, false],
]);

it('keeps the age and birthday in step when updating', function (array $change, ?string $error) {
    $profile = Profile::factory()->create(['birthday' => '1990-05-20']);

    $response = $this->patchJson("/api/v1/profiles/{$profile->id}", $change);

    $error === null
        ? $response->assertOk()->assertJson(['data' => $change])
        : $response->assertUnprocessable()->assertOnlyJsonValidationErrors($error);
})->with([
    'both' => [['birthday' => '2000-01-01', 'age' => 26], null],
    'birthday without its age' => [['birthday' => '2000-01-01'], 'age'],
    'age that matches the saved birthday' => [['age' => 36], null],
    'age that does not match the saved birthday' => [['age' => 26], 'age'],
    'empty age' => [['age' => null], 'age'],
]);

it('brings email, phone and nationality to one format', function (string $phone) {
    $this->postJson('/api/v1/profiles', profileData([
        'email' => ' Sara@Example.COM ',
        'phone' => $phone,
        'nationality' => 'ae',
    ]))
        ->assertCreated()
        ->assertJsonPath('data.email', 'sara@example.com')
        ->assertJsonPath('data.phone', '+971501234567')
        ->assertJsonPath('data.nationality', 'AE');
})->with(['+971 50 123 4567', '00971-50-123-4567', '+971 (50) 123.4567']);

it('accepts names in any script', function () {
    $this->postJson('/api/v1/profiles', profileData(['first_name' => 'محمد', 'last_name' => 'විජේතුංග']))
        ->assertCreated()
        ->assertJsonPath('data.first_name', 'محمد');

    expect(Profile::sole()->last_name)->toBe('විජේතුංග');
});

dataset('bad fields', [
    'blank first name' => ['first_name', '   '],
    'last name too long' => ['last_name', str_repeat('a', 101)],
    'email without a domain' => ['email', 'sara@localhost'],
    'phone without a country code' => ['phone', '0501234567'],
    'phone with letters' => ['phone', '+97150CALLME'],
    'phone too long' => ['phone', '+9715012345678901'],
    'birthday today' => ['birthday', '2026-12-12'],
    'birthday over 120 years ago' => ['birthday', '1906-12-11'],
    'birthday in another format' => ['birthday', '20/05/1990'],
    'birthday that does not exist' => ['birthday', '2001-02-29'],
    'age that is not a number' => ['age', 'thirty'],
    'negative age' => ['age', -1],
    'age with decimals' => ['age', 36.5],
    'unknown gender' => ['gender', 'f'],
    'country name' => ['nationality', 'Sri Lanka'],
    'country code that does not exist' => ['nationality', 'XX'],
    'nationality as a list' => ['nationality', ['AE']],
]);

it('returns 422 for a bad field', function (string $field, mixed $value) {
    $this->postJson('/api/v1/profiles', profileData([$field => $value]))
        ->assertUnprocessable()
        ->assertOnlyJsonValidationErrors($field);

    expect(Profile::count())->toBe(0);
})->with('bad fields');

it('returns 422 for a bad field on update', function (string $field, mixed $value) {
    $profile = Profile::factory()->create(['first_name' => 'Before']);

    $this->patchJson("/api/v1/profiles/{$profile->id}", profileData([$field => $value]))
        ->assertUnprocessable()
        ->assertOnlyJsonValidationErrors($field);

    expect($profile->fresh()->first_name)->toBe('Before');
})->with('bad fields');

it('returns 422 for a user that does not exist', function () {
    $this->postJson('/api/v1/profiles', profileData(['user_id' => 999999]))
        ->assertUnprocessable()
        ->assertOnlyJsonValidationErrors('user_id');
});

it('returns 422 when a field is missing', function (string $field) {
    $this->postJson('/api/v1/profiles', Arr::except(profileData(), $field))
        ->assertUnprocessable()
        ->assertOnlyJsonValidationErrors($field);
})->with(['first_name', 'last_name', 'email', 'phone', 'birthday', 'age', 'gender', 'nationality']);

dataset('bad pictures', [
    'PHP script named .jpg' => [fn () => realUpload('me.jpg', '<?php echo 1;')],
    'SVG' => [fn () => realUpload('me.svg', '<svg xmlns="http://www.w3.org/2000/svg" width="200" height="200"/>')],
    'GIF' => [fn () => picture('me.gif')],
    'over 2 MB' => [fn () => picture()->size(2049)],
    'under 100 pixels' => [fn () => UploadedFile::fake()->image('me.jpg', 99, 300)],
    'over 4000 pixels' => [fn () => UploadedFile::fake()->image('me.png', 4001, 100)],
]);

it('returns 422 for an unsafe or unusable picture', function (Closure $file) {
    $this->postJson('/api/v1/profiles', profileData(['profile_picture' => $file()]))
        ->assertUnprocessable()
        ->assertJsonValidationErrors('profile_picture');

    expect(Storage::allFiles())->toBe([]);
})->with('bad pictures');

it('returns 422 for an unsafe or unusable picture on update', function (Closure $file) {
    $profile = Profile::factory()->create();

    $this->patchJson("/api/v1/profiles/{$profile->id}", ['profile_picture' => $file()])
        ->assertUnprocessable()
        ->assertOnlyJsonValidationErrors('profile_picture');

    expect(Storage::allFiles())->toBe([]);
})->with('bad pictures');

it('allows one profile per user and one per email', function () {
    Profile::factory()->for($this->user)->create(['email' => 'sara@example.com']);

    $this->postJson('/api/v1/profiles', profileData(['email' => 'SARA@example.com']))
        ->assertUnprocessable()
        ->assertOnlyJsonValidationErrors(['user_id', 'email']);
});

it('reports a conflict and removes the upload when a duplicate slips past validation', function () {
    Profile::factory()->for($this->user)->create();

    // Calling the action directly stands in for a second request that validated at the same moment.
    $create = fn () => app(CreateProfile::class)->handle([
        ...profileData(),
        'user_id' => $this->user->id,
        'profile_picture' => picture(),
    ]);

    expect($create)->toThrow(ProfileConflict::class)
        ->and(Storage::allFiles())->toBe([]);
});

it('lists profiles a page at a time', function () {
    Profile::factory()->count(3)->create();

    $this->getJson('/api/v1/profiles?per_page=2')
        ->assertOk()
        ->assertJsonCount(2, 'data')
        ->assertJsonPath('meta.total', 3);

    $this->getJson('/api/v1/profiles?per_page=51')->assertUnprocessable();
});

it('changes only the fields that were sent', function () {
    $profile = Profile::factory()->create(['first_name' => 'Sara', 'phone' => '+971501234567', 'email' => 'sara@example.com']);

    // Sending the profile's own email back must not count as a duplicate.
    $this->patchJson("/api/v1/profiles/{$profile->id}", ['phone' => '+94771234567', 'email' => 'sara@example.com'])
        ->assertOk()
        ->assertJsonPath('data.phone', '+94771234567')
        ->assertJsonPath('data.first_name', 'Sara');

    expect($profile->fresh()->phone)->toBe('+94771234567');
});

it('returns 422 when an update blanks a field or takes another email', function (array $change, string $field) {
    Profile::factory()->create(['email' => 'taken@example.com']);
    $profile = Profile::factory()->create();

    $this->patchJson("/api/v1/profiles/{$profile->id}", $change)
        ->assertUnprocessable()
        ->assertOnlyJsonValidationErrors($field);
})->with([
    'blank name' => [['first_name' => null], 'first_name'],
    'email of another profile' => [['email' => 'Taken@example.com'], 'email'],
]);

it('never moves a profile to another user', function () {
    $profile = Profile::factory()->create();

    $this->patchJson("/api/v1/profiles/{$profile->id}", ['user_id' => $this->user->id])->assertOk();

    expect($profile->fresh()->user_id)->toBe($profile->user_id);
});

it('replaces, keeps or removes the picture', function () {
    $this->postJson('/api/v1/profiles', profileData(['profile_picture' => picture()]))->assertCreated();
    $profile = Profile::sole();
    $first = $profile->profile_picture_path;

    $this->patchJson("/api/v1/profiles/{$profile->id}", ['profile_picture' => picture('new.png')])->assertOk();
    $second = $profile->fresh()->profile_picture_path;
    expect($second)->not->toBe($first)->and(Storage::allFiles())->toBe([$second]);

    $this->patchJson("/api/v1/profiles/{$profile->id}", ['first_name' => 'Mona'])->assertOk();
    expect(Storage::allFiles())->toBe([$second]);

    $this->patchJson("/api/v1/profiles/{$profile->id}", ['profile_picture' => null])
        ->assertOk()
        ->assertJsonPath('data.profile_picture_url', null);
    expect(Storage::allFiles())->toBe([]);
});

it('deletes the profile and its picture, after which it can be created again', function () {
    $this->postJson('/api/v1/profiles', profileData(['profile_picture' => picture()]))->assertCreated();

    $this->deleteJson('/api/v1/profiles/'.Profile::sole()->id)->assertNoContent();

    expect(Profile::count())->toBe(0)->and(Storage::allFiles())->toBe([]);
    $this->postJson('/api/v1/profiles', profileData())->assertCreated();
});

it('requires an API token', function (string $method, string $path) {
    $profile = Profile::factory()->create();
    $this->app['auth']->forgetGuards();

    $this->json($method, str_replace('{id}', $profile->id, $path))->assertUnauthorized();
})->with([
    ['GET', '/api/v1/profiles'],
    ['POST', '/api/v1/profiles'],
    ['GET', '/api/v1/profiles/{id}'],
    ['PATCH', '/api/v1/profiles/{id}'],
    ['DELETE', '/api/v1/profiles/{id}'],
]);

it('returns 404 for a profile that does not exist', function () {
    $this->getJson('/api/v1/profiles/999999')->assertNotFound();
});
