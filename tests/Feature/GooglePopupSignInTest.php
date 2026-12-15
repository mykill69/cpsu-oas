<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Laravel\Socialite\Facades\Socialite;
use Laravel\Socialite\Two\User as GoogleUser;
use Mockery;
use Tests\TestCase;

/** Google sign-in from inside CPSU ONE's frame goes through a popup; normal sign-in is unchanged. */
class GooglePopupSignInTest extends TestCase
{
    use DatabaseTransactions;

    private User $user;

    protected function setUp(): void
    {
        parent::setUp();
        config(['services.google.client_id' => 'cid', 'services.google.client_secret' => 'secret', 'oas.allowed_domain' => 'cpsu.edu.ph']);

        $this->user = User::create(['name' => 'Popup Tester', 'email' => 'popup.tester@cpsu.edu.ph']);
        $this->user->syncRoles('campus_incharge');

        $google = (new GoogleUser())->setRaw(['email_verified' => true])->map(['id' => 'sub-popup', 'email' => 'popup.tester@cpsu.edu.ph']);
        $provider = Mockery::mock();
        $provider->shouldReceive('redirectUrl')->andReturnSelf();
        $provider->shouldReceive('with')->andReturnSelf();
        $provider->shouldReceive('redirect')->andReturn(redirect('https://accounts.google.com/o/oauth2/auth'));
        $provider->shouldReceive('user')->andReturn($google);
        Socialite::shouldReceive('driver')->with('google')->andReturn($provider);
    }

    public function test_popup_sign_in_closes_the_popup_and_signs_the_browser_in()
    {
        $this->get('/auth/check')->assertJson(['signed_in' => false]);

        $this->get('/auth/google?popup=1')->assertRedirect()->assertSessionHas('google_popup', true);

        $this->get('/auth/google/callback')
            ->assertOk()
            ->assertSee("You're signed in", false)
            ->assertSee('BroadcastChannel', false);
        $this->assertAuthenticatedAs($this->user);
        $this->assertFalse(session()->has('google_popup'));

        $this->get('/auth/check')->assertJson(['signed_in' => true]);
    }

    public function test_normal_sign_in_still_redirects_as_before()
    {
        $this->get('/auth/google')->assertRedirect()->assertSessionHas('google_popup', false);

        $this->get('/auth/google/callback')->assertRedirect(route('dashboard'));
        $this->assertAuthenticatedAs($this->user);
    }

    public function test_login_page_has_the_framed_popup_fallback_but_the_button_stays_a_normal_link()
    {
        $this->get('/login')
            ->assertOk()
            ->assertSee('href="' . route('auth.google') . '"', false)
            ->assertSee('framedNote', false);
    }
}
