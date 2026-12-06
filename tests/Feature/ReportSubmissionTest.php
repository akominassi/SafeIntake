<?php

namespace Tests\Feature;

use App\Models\Report;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

/**
 * Proves the report route stores no field in clear.
 */
class ReportSubmissionTest extends TestCase
{
    use RefreshDatabase;

    private const DESCRIPTION = 'Description confidentielle MARQUEUR-DESCRIPTION-4417';

    private const LOCATION = 'Lieu précis MARQUEUR-LIEU-9021';

    private const ATTACHMENT = 'Contenu du fichier MARQUEUR-FICHIER-3358';

    protected function setUp(): void
    {
        parent::setUp();
        Storage::fake('local');
    }

    private function fields(): array
    {
        return [
            'category' => 'discrimination',
            'description' => self::DESCRIPTION,
            'event_date' => '2026-11-03',
            'location' => self::LOCATION,
            'lang' => 'fr',
            'attachment' => ['name' => 'preuve-MARQUEUR-NOM.pdf', 'type' => 'application/pdf', 'size' => 40],
        ];
    }

    public function test_the_server_stores_only_ciphertext(): void
    {
        $this->configureOrganisation();
        $envelope = $this->encryptLikeTheBrowser($this->fields(), self::ATTACHMENT);

        $this->postJson('/reports', $envelope)
            ->assertCreated()
            ->assertJsonStructure(['tracking_code']);

        $this->assertSame(1, Report::count());

        // Nothing readable in the database...
        $dump = $this->databaseDump();
        foreach (['MARQUEUR-DESCRIPTION', 'MARQUEUR-LIEU', 'MARQUEUR-NOM', 'MARQUEUR-FICHIER', 'discrimination', '2026-11-03', 'preuve'] as $secret) {
            $this->assertStringNotContainsString($secret, $dump, "\"{$secret}\" was stored in clear.");
        }

        // ...nor in the stored attachment...
        $report = Report::first();
        $storedFile = Storage::disk('local')->get($report->attachmentPath());
        $this->assertNotNull($storedFile);
        $this->assertStringNotContainsString('MARQUEUR-FICHIER', $storedFile);

        // ...yet the organisation's private key recovers everything.
        $payload = $this->decryptLikeTheOrganisation($report->wrapped_key, $report->payload_iv, $report->payload_ciphertext, 'payload');
        $this->assertStringContainsString(self::DESCRIPTION, $payload);
        $file = $this->decryptLikeTheOrganisation($report->wrapped_key, $report->attachment_iv, base64_encode($storedFile), 'attachment');
        $this->assertSame(self::ATTACHMENT, $file);
    }

    public function test_the_reports_table_has_no_column_for_clear_text(): void
    {
        $columns = \Illuminate\Support\Facades\Schema::getColumnListing('reports');

        foreach (['category', 'description', 'location', 'event_date', 'ip', 'ip_address', 'user_agent', 'email', 'name'] as $forbidden) {
            $this->assertNotContains($forbidden, $columns);
        }
    }

    public function test_plain_text_fields_are_refused_and_never_stored(): void
    {
        $this->configureOrganisation();
        $envelope = $this->encryptLikeTheBrowser($this->fields());
        $envelope['description'] = 'TEXTE-EN-CLAIR-7781';
        $envelope['category'] = 'violence';

        $this->postJson('/reports', $envelope)->assertUnprocessable();

        $this->assertSame(0, Report::count());
        $this->assertStringNotContainsString('TEXTE-EN-CLAIR-7781', $this->databaseDump());
    }

    public function test_data_that_is_not_ciphertext_is_refused(): void
    {
        $this->configureOrganisation();
        $envelope = $this->encryptLikeTheBrowser($this->fields());

        $badKey = $envelope;
        $badKey['wrapped_key'] = base64_encode('too short');
        $this->postJson('/reports', $badKey)->assertUnprocessable();

        $badIv = $envelope;
        $badIv['payload']['iv'] = 'not base64 !!';
        $this->postJson('/reports', $badIv)->assertUnprocessable();

        $this->assertSame(0, Report::count());
    }

    public function test_submissions_are_refused_until_the_organisation_has_a_key(): void
    {
        $this->postJson('/reports', $this->encryptLikeTheBrowser($this->fields()))->assertStatus(503);
        $this->assertSame(0, Report::count());
    }

    public function test_a_report_encrypted_for_an_old_key_is_refused(): void
    {
        $this->configureOrganisation();
        $envelope = $this->encryptLikeTheBrowser($this->fields());
        $envelope['key_fingerprint'] = '0000:0000:0000:0000:0000:0000:0000:0000';

        $this->postJson('/reports', $envelope)->assertStatus(409);
        $this->assertSame(0, Report::count());
    }

    public function test_the_form_disables_itself_without_a_key_and_publishes_the_key_once_configured(): void
    {
        $this->get('/')->assertOk()->assertSee(__('ui.report.not_configured'));

        $org = $this->configureOrganisation();
        $this->get('/')->assertOk()
            ->assertSee('id="report-form"', false)
            ->assertSee($org->key_fingerprint);
    }
}
