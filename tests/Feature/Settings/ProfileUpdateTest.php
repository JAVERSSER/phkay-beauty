<?php

namespace Tests\Feature\Settings;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ProfileUpdateTest extends TestCase
{
    use RefreshDatabase;

    public function test_profile_page_is_displayed()
    {
        $user = User::factory()->create();

        $response = $this
            ->actingAs($user)
            ->get(route('profile.edit'));

        $response->assertOk();
    }

    public function test_profile_information_can_be_updated()
    {
        $user = User::factory()->create();

        $response = $this
            ->actingAs($user)
            ->patch(route('profile.update'), [
                'name' => 'Test User',
                'email' => 'test@example.com',
            ]);

        $response
            ->assertSessionHasNoErrors()
            ->assertRedirect(route('profile.edit'));

        $user->refresh();

        $this->assertSame('Test User', $user->name);
        $this->assertSame('test@example.com', $user->email);
        $this->assertNull($user->email_verified_at);
    }

    public function test_customer_can_save_an_address_but_not_change_their_phone()
    {
        $user = User::factory()->create(['phone' => '+85512345678', 'email' => null]);

        $this->actingAs($user)
            ->patch(route('profile.update'), [
                'name' => 'Sokha',
                'phone' => '+85598765432',
                'address' => '12 Street 100',
                'city' => 'Kampot',
            ])
            ->assertSessionHasNoErrors();

        $user->refresh();

        $this->assertSame('+85512345678', $user->phone);
        $this->assertSame('12 Street 100', $user->address);
        $this->assertSame('Kampot', $user->city);

        // Both can be emptied again.
        $this->patch(route('profile.update'), ['name' => 'Sokha', 'address' => '', 'city' => ''])
            ->assertSessionHasNoErrors();

        $this->assertNull($user->refresh()->address);
        $this->assertNull($user->city);
    }

    public function test_customer_can_save_and_empty_their_details()
    {
        $user = User::factory()->create();
        $details = ['gender' => 'Female', 'birthday' => '2000-12-31', 'nationality' => 'Cambodian', 'telegram_username' => 'sokha_chan'];

        $this->actingAs($user)
            ->patch(route('profile.update'), ['name' => 'Sokha', ...$details, 'telegram_username' => '@sokha_chan'])
            ->assertSessionHasNoErrors();
        $this->assertSame($details, array_intersect_key($user->refresh()->toArray(), $details));

        $this->patch(route('profile.update'), ['name' => 'Sokha', ...array_fill_keys(array_keys($details), '')])
            ->assertSessionHasNoErrors();
        $this->assertNull($user->refresh()->gender);
        $this->assertNull($user->nationality);
    }

    public function test_birthday_can_be_set_only_once()
    {
        $user = User::factory()->create();

        $this->actingAs($user)
            ->patch(route('profile.update'), ['name' => 'Sokha', 'birthday' => '2000-12-31'])
            ->assertSessionHasNoErrors();

        $this->patch(route('profile.update'), ['name' => 'Sokha', 'birthday' => '1999-01-01'])->assertSessionHasNoErrors();
        $this->patch(route('profile.update'), ['name' => 'Sokha', 'birthday' => ''])->assertSessionHasNoErrors();

        $this->assertSame('2000-12-31', $user->refresh()->birthday->toDateString());
    }

    public function test_saving_without_email_or_address_keeps_them()
    {
        $user = User::factory()->create(['email' => 'sokha@example.com', 'address' => '12 Street 100', 'city' => 'Kampot']);

        $this->actingAs($user)
            ->patch(route('profile.update'), ['name' => 'Sokha', 'gender' => 'Female'])
            ->assertSessionHasNoErrors();

        $user->refresh();
        $this->assertSame('sokha@example.com', $user->email);
        $this->assertSame('12 Street 100', $user->address);
        $this->assertSame('Kampot', $user->city);
    }

    public function test_edit_details_page_is_displayed()
    {
        $this->actingAs(User::factory()->create())
            ->get(route('profile.details'))
            ->assertOk()
            ->assertInertia(fn ($page) => $page->component('settings/edit-profile'));
    }

    public function test_wrong_details_are_refused()
    {
        $this->actingAs(User::factory()->create())
            ->patch(route('profile.update'), [
                'name' => 'Sokha', 'gender' => 'x', 'birthday' => now()->addDay()->toDateString(), 'telegram_username' => 'bad name/../',
            ])
            ->assertSessionHasErrors(['gender', 'birthday', 'telegram_username']);
    }

    public function test_appearance_page_is_gone()
    {
        $this->actingAs(User::factory()->create())->get('/settings/appearance')->assertNotFound();
    }

    public function test_address_and_province_must_be_complete_and_real()
    {
        $this->actingAs(User::factory()->create(['phone' => '+85512345678']));

        $this->patch(route('profile.update'), ['name' => 'Sokha', 'address' => '12 Street 100', 'city' => ''])
            ->assertSessionHasErrors('city');
        $this->patch(route('profile.update'), ['name' => 'Sokha', 'address' => '', 'city' => 'Kampot'])
            ->assertSessionHasErrors('address');
        $this->patch(route('profile.update'), ['name' => 'Sokha', 'address' => '12 Street 100', 'city' => 'Paris'])
            ->assertSessionHasErrors('city');
    }

    public function test_email_is_stored_in_lowercase_so_the_user_can_still_log_in()
    {
        $user = User::factory()->admin()->create();

        $this
            ->actingAs($user)
            ->patch(route('admin.profile.update'), [
                'name' => 'Test User',
                'email' => 'Test@Example.com',
            ])
            ->assertSessionHasNoErrors();

        $this->assertSame('test@example.com', $user->refresh()->email);

        $this->post(route('admin.logout'));

        $this->post(route('login.store'), [
            'email' => 'Test@Example.com',
            'password' => 'password',
        ]);

        $this->assertAuthenticatedAs($user);
    }

    public function test_email_must_be_unique_regardless_of_case()
    {
        User::factory()->create(['email' => 'taken@example.com']);

        $user = User::factory()->create();

        $response = $this
            ->actingAs($user)
            ->from(route('profile.edit'))
            ->patch(route('profile.update'), [
                'name' => 'Test User',
                'email' => 'Taken@Example.com',
            ]);

        $response
            ->assertSessionHasErrors('email')
            ->assertRedirect(route('profile.edit'));
    }

    public function test_email_verification_status_is_unchanged_when_the_email_address_is_unchanged()
    {
        $user = User::factory()->create();

        $response = $this
            ->actingAs($user)
            ->patch(route('profile.update'), [
                'name' => 'Test User',
                'email' => $user->email,
            ]);

        $response
            ->assertSessionHasNoErrors()
            ->assertRedirect(route('profile.edit'));

        $this->assertNotNull($user->refresh()->email_verified_at);
    }

    public function test_user_can_delete_their_account()
    {
        $user = User::factory()->create();

        $response = $this
            ->actingAs($user)
            ->delete(route('profile.destroy'), [
                'password' => 'password',
            ]);

        $response
            ->assertSessionHasNoErrors()
            ->assertRedirect(route('home'));

        $this->assertGuest();
        $this->assertNull($user->fresh());
    }

    public function test_correct_password_must_be_provided_to_delete_account()
    {
        $user = User::factory()->create();

        $response = $this
            ->actingAs($user)
            ->from(route('profile.edit'))
            ->delete(route('profile.destroy'), [
                'password' => 'wrong-password',
            ]);

        $response
            ->assertSessionHasErrors('password')
            ->assertRedirect(route('profile.edit'));

        $this->assertNotNull($user->fresh());
    }
}
