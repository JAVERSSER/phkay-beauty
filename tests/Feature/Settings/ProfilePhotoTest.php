<?php

use App\Actions\Auth\FindOrCreateCustomer;
use App\Enums\LoginProvider;
use App\Models\User;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Inertia\Testing\AssertableInertia as Assert;
use Laravel\Socialite\Two\User as SocialUser;

beforeEach(function () {
    Storage::fake('public');
    $this->user = User::factory()->create();
    $this->actingAs($this->user);
    $this->upload = fn (string $name = 'me.jpg') => $this->post(route('profile-photo.store'), ['photo' => UploadedFile::fake()->image($name)]);
});

test('users can upload, replace and remove their photo', function () {
    ($this->upload)()->assertSessionHasNoErrors()->assertRedirect(route('profile.edit'));
    $first = $this->user->refresh()->uploadedPhoto();
    Storage::disk('public')->assertExists($first);
    $this->get(route('profile.edit'))->assertInertia(fn (Assert $page) => $page
        ->where('auth.user.avatar', "/storage/{$first}")->where('hasPhoto', true));

    ($this->upload)('new.png');
    $second = $this->user->refresh()->uploadedPhoto();
    Storage::disk('public')->assertExists($second)->assertMissing($first);

    $this->delete(route('profile-photo.destroy'))->assertRedirect(route('profile.edit'));
    expect($this->user->refresh()->avatar)->toBeNull()
        ->and(Storage::disk('public')->allFiles())->toBe([]);
});

test('only real pictures that are not too big are accepted', function () {
    foreach ([UploadedFile::fake()->create('a.php', 5), UploadedFile::fake()->create('a.svg', 5, 'image/svg+xml'), UploadedFile::fake()->image('a.jpg')->size(3000), 'avatars/of-someone-else.jpg', null] as $photo) {
        $this->post(route('profile-photo.store'), ['photo' => $photo])->assertSessionHasErrors('photo');
    }

    expect(Storage::disk('public')->allFiles())->toBe([]);
});

test('guests cannot upload', function () {
    auth()->logout();

    ($this->upload)()->assertRedirect(route('login'));
    expect(Storage::disk('public')->allFiles())->toBe([]);
});

test('a login with Google keeps the uploaded photo', function () {
    $this->user->forceFill(['google_id' => '1'])->save();
    ($this->upload)();
    $photo = $this->user->refresh()->avatar;

    $login = (new SocialUser)->setRaw([])->map(['id' => '1', 'name' => 'Sokha', 'avatar' => 'https://cdn.example.com/a.jpg']);
    app(FindOrCreateCustomer::class)->handle(LoginProvider::Google, $login);
    expect($this->user->refresh()->avatar)->toBe($photo);

    $this->delete(route('profile-photo.destroy'));
    app(FindOrCreateCustomer::class)->handle(LoginProvider::Google, $login);
    expect($this->user->refresh()->avatar)->toBe('https://cdn.example.com/a.jpg');

    // That picture is not their upload, so there is nothing to remove.
    $this->delete(route('profile-photo.destroy'));
    expect($this->user->refresh()->avatar)->toBe('https://cdn.example.com/a.jpg');
});

test('the photo is deleted with the account', function () {
    ($this->upload)();
    $this->user->refresh()->delete();

    expect(Storage::disk('public')->allFiles())->toBe([]);
});
