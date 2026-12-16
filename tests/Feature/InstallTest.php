<?php

namespace Tests\Feature;

use App\Models\User;
use App\Support\SetupCode;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

/**
 * Proves the first-run screen lets the organisation choose its own password,
 * and that a stranger cannot use it to take over the site.
 */
class InstallTest extends TestCase
{
    use RefreshDatabase;

    private const PASSWORD = 'a phrase of several words';

    protected function setUp(): void
    {
        parent::setUp();
        Storage::fake('local');
    }

    private function form(array $overrides = []): array
    {
        return $overrides + [
            'setup_code' => trim((string) Storage::disk('local')->get(SetupCode::FILE)),
            'email' => 'admin@example.test',
            'password' => self::PASSWORD,
            'password_confirmation' => self::PASSWORD,
        ];
    }

    public function test_the_organisation_creates_its_own_account_in_the_browser(): void
    {
        $this->get('/admin/login')->assertRedirect('/admin/install');
        $this->get('/admin/install')->assertOk()->assertSee(SetupCode::DISPLAY_PATH);

        $this->post('/admin/install', $this->form())->assertRedirect('/admin/setup');

        $this->assertAuthenticated();
        $user = User::sole();
        $this->assertSame('admin@example.test', $user->email);
        $this->assertStringStartsWith('$argon2id$', $user->password);
        $this->assertStringNotContainsString(self::PASSWORD, $this->databaseDump());
        Storage::disk('local')->assertMissing(SetupCode::FILE);

        $this->post('/admin/logout');
        $this->post('/admin/login', ['email' => 'admin@example.test', 'password' => self::PASSWORD])->assertRedirect('/admin');
        $this->assertAuthenticated();
    }

    public function test_nobody_can_create_the_account_without_the_code_from_the_server(): void
    {
        // Before the code file even exists.
        $this->post('/admin/install', $this->form(['setup_code' => '0000-0000-0000-0000']))->assertSessionHasErrors('setup_code');

        // The page never reveals the code.
        $page = $this->get('/admin/install');
        $code = trim(Storage::disk('local')->get(SetupCode::FILE));
        $this->assertMatchesRegularExpression('/^([0-9A-Z]{4}-){3}[0-9A-Z]{4}$/', $code);
        $page->assertDontSee($code);

        foreach (['', '0000-0000-0000-0000', substr($code, 0, -1)] as $wrong) {
            $this->post('/admin/install', $this->form(['setup_code' => $wrong]))->assertSessionHasErrors('setup_code');
        }
        $this->assertSame(0, User::count());

        // Case, spaces and dashes do not matter.
        $this->post('/admin/install', $this->form(['setup_code' => strtolower(str_replace('-', ' ', $code))]))->assertRedirect('/admin/setup');
        $this->assertSame(1, User::count());
    }

    public function test_the_screen_is_closed_once_an_account_exists(): void
    {
        $this->get('/admin/install')->assertOk();
        $form = $this->form();
        User::create(['name' => 'Admin', 'email' => 'first@example.test', 'password' => 'correct horse battery']);

        $this->get('/admin/install')->assertRedirect('/admin/login');
        $this->post('/admin/install', $form)->assertRedirect('/admin/login');

        $this->assertGuest();
        $this->assertSame('first@example.test', User::sole()->email);
    }

    public function test_weak_or_mistyped_passwords_are_refused_with_a_translated_message(): void
    {
        $this->get('/admin/install');

        $this->post('/admin/install', $this->form(['password' => 'short', 'password_confirmation' => 'short']))
            ->assertSessionHasErrors(['password' => __('ui.install.password_length')]);
        $this->post('/admin/install', $this->form(['password_confirmation' => 'something else entirely']))
            ->assertSessionHasErrors(['password' => __('ui.install.password_mismatch')]);
        $this->post('/admin/install', $this->form(['email' => 'nope']))
            ->assertSessionHasErrors(['email' => __('ui.install.bad_email')]);

        $this->assertSame(0, User::count());
    }
}
