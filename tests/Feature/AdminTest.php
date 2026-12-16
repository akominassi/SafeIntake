<?php

namespace Tests\Feature;

use App\Models\OrganizationSetting;
use App\Models\Report;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class AdminTest extends TestCase
{
    use RefreshDatabase;

    private function admin(): User
    {
        return User::create(['name' => 'Admin', 'email' => 'admin@example.test', 'password' => 'correct horse battery']);
    }

    public function test_the_admin_command_stores_an_argon2id_hash_and_keeps_a_single_admin(): void
    {
        Storage::fake('local');
        User::create(['name' => 'Old', 'email' => 'old@example.test', 'password' => 'whatever-123']);
        config([
            'safeintake.admin.email' => 'admin@example.test',
            'safeintake.admin.password' => 'a long enough password',
        ]);

        $this->artisan('safeintake:admin')->assertSuccessful();

        $this->assertSame(1, User::count());
        $this->assertStringStartsWith('$argon2id$', User::first()->password);
    }

    public function test_the_organisation_area_requires_login(): void
    {
        $this->get('/admin/setup')->assertRedirect('/admin/login');
        $this->get('/admin')->assertRedirect('/admin/login');

        $this->admin();
        $this->post('/admin/login', ['email' => 'admin@example.test', 'password' => 'wrong'])->assertSessionHasErrors('email');
        $this->post('/admin/login', ['email' => 'admin@example.test', 'password' => 'correct horse battery'])->assertRedirect('/admin');
        $this->assertAuthenticated();
    }

    public function test_only_a_4096_bit_rsa_public_key_is_accepted(): void
    {
        $this->actingAs($this->admin());

        $weakPem = file_get_contents(base_path('tests/fixtures/weak-2048-public-key.pem'));
        $weakSpki = preg_replace('/-----[^-]+-----|\s+/', '', $weakPem);

        $this->postJson('/admin/setup/key', ['public_key' => $weakSpki])->assertUnprocessable();
        $this->postJson('/admin/setup/key', ['public_key' => 'not a key'])->assertUnprocessable();

        $this->postJson('/admin/setup/key', ['public_key' => $this->orgPublicKeySpki()])
            ->assertOk()
            ->assertJsonStructure(['fingerprint']);
        $this->assertTrue(OrganizationSetting::current()->hasKey());

        // Replacing an active key needs explicit confirmation.
        $this->postJson('/admin/setup/key', ['public_key' => $this->orgPublicKeySpki()])->assertStatus(409);
        $this->postJson('/admin/setup/key', ['public_key' => $this->orgPublicKeySpki(), 'replace' => true])->assertOk();
    }

    public function test_the_admin_receives_ciphertext_and_can_change_the_status(): void
    {
        Storage::fake('local');
        $this->configureOrganisation();
        $envelope = $this->encryptLikeTheBrowser(['category' => 'other', 'description' => 'SECRET-ADMIN-123'], 'FILE-BYTES');
        $this->postJson('/reports', $envelope)->assertCreated();
        $report = Report::first();

        $this->actingAs($this->admin());
        $this->get('/admin')->assertOk()->assertDontSee('SECRET-ADMIN-123');

        $payload = $this->getJson("/admin/reports/{$report->id}/payload")->assertOk();
        $this->assertStringNotContainsString('SECRET-ADMIN-123', $payload->getContent());
        $this->assertSame($envelope['wrapped_key'], $payload->json('wrapped_key'));

        $attachment = $this->getJson("/admin/reports/{$report->id}/attachment")->assertOk();
        $this->assertSame('FILE-BYTES', $this->decryptLikeTheOrganisation(
            $report->wrapped_key, $attachment->json('iv'), $attachment->json('ciphertext'), 'attachment'
        ));

        $this->patchJson("/admin/reports/{$report->id}/status", ['status' => 'in_review'])->assertOk();
        $this->assertSame('in_review', $report->fresh()->status);
        $this->patchJson("/admin/reports/{$report->id}/status", ['status' => 'deleted'])->assertUnprocessable();

        $this->deleteJson("/admin/reports/{$report->id}")->assertOk();
        $this->assertSame(0, Report::count());
        Storage::disk('local')->assertMissing($report->attachmentPath());
    }
}
