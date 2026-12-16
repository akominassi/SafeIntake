<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/**
 * The chosen language must survive every link and form, even though public
 * pages have no cookie to remember it.
 */
class LanguageTest extends TestCase
{
    use RefreshDatabase;

    public function test_public_links_and_the_tracking_form_keep_english(): void
    {
        $this->get('/?lang=en')->assertOk()
            ->assertSee('href="'.url('/track').'?lang=en"', false);

        $this->get('/track?lang=en')->assertOk()
            ->assertSee('Track a report')
            ->assertSee('href="'.url('/').'?lang=en"', false)
            ->assertSee('action="'.url('/track').'?lang=en"', false)
            ->assertSee('href="'.url('/track').'?lang=fr"', false);

        $this->post('/track?lang=en', ['code' => 'abc'])->assertOk()
            ->assertSee(trans('ui.track.invalid', [], 'en'))
            ->assertDontSee(trans('ui.track.invalid', [], 'fr'));
    }

    public function test_public_pages_are_in_french_by_default(): void
    {
        $this->get('/track')->assertOk()
            ->assertSee('Suivre un signalement')
            ->assertSee('action="'.url('/track').'"', false);
    }

    public function test_the_organisation_area_remembers_the_language(): void
    {
        User::create(['name' => 'Admin', 'email' => 'admin@example.test', 'password' => 'correct horse battery']);

        $this->get('/admin?lang=en')->assertRedirect('/admin/login?lang=en');
        $this->get('/admin/login?lang=en')->assertOk()->assertSee('Sign in');
        $this->post('/admin/login', ['email' => 'admin@example.test', 'password' => 'correct horse battery']);
        $this->assertAuthenticated();
        $this->post('/admin/setup/name', ['name' => 'Test organisation'])->assertRedirect('/admin/setup');
        $this->get('/admin/setup')->assertOk()->assertSee('Name saved.')->assertSee('Encryption key');

        $this->get('/admin/setup?lang=fr')->assertSee('Clé de chiffrement');
        $this->get('/admin/setup')->assertSee('Clé de chiffrement');

        $this->get('/admin/setup?lang=en');
        $this->post('/admin/logout')->assertRedirect('/admin/login?lang=en');
    }
}
