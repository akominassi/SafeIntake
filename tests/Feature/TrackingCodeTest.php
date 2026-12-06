<?php

namespace Tests\Feature;

use App\Models\Report;
use App\Support\TrackingCode;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

/**
 * Proves tracking codes are stored hashed (Argon2id) and still work.
 */
class TrackingCodeTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        Storage::fake('local');
        $this->configureOrganisation();
    }

    private function submitReport(): string
    {
        $envelope = $this->encryptLikeTheBrowser(['category' => 'other', 'description' => 'test']);

        return $this->postJson('/reports', $envelope)->assertCreated()->json('tracking_code');
    }

    public function test_tracking_codes_are_high_entropy_and_well_formed(): void
    {
        $code = $this->submitReport();

        $this->assertMatchesRegularExpression('/^([0-9A-HJKMNP-TV-Z]{4}-){5}[0-9A-HJKMNP-TV-Z]{4}$/', $code);
        $this->assertNotSame($code, $this->submitReport());
    }

    public function test_only_an_argon2id_hash_of_the_code_is_stored(): void
    {
        $code = $this->submitReport();
        $normalized = TrackingCode::normalize($code);
        $secretPart = substr($normalized, TrackingCode::LOOKUP_LENGTH);

        $dump = $this->databaseDump();
        $this->assertStringNotContainsString($code, $dump);
        $this->assertStringNotContainsString($normalized, $dump);
        $this->assertStringNotContainsString($secretPart, $dump, 'The secret part of the code must never be stored.');

        $report = Report::first();
        $this->assertStringStartsWith('$argon2id$', $report->code_hash);
        $this->assertTrue(password_verify($normalized, $report->code_hash));
    }

    public function test_the_code_is_returned_once_and_never_again(): void
    {
        $code = $this->submitReport();

        $this->get('/track')->assertOk()->assertDontSee($code);
        $this->post('/track', ['code' => $code])->assertOk()->assertDontSee($code);
    }

    public function test_a_valid_code_shows_the_status(): void
    {
        $code = $this->submitReport();

        $this->post('/track', ['code' => $code])
            ->assertOk()
            ->assertSee(__('ui.statuses.received'));

        Report::first()->update(['status' => 'in_review']);
        $this->post('/track', ['code' => strtolower(str_replace('-', ' ', $code))])
            ->assertOk()
            ->assertSee(__('ui.statuses.in_review'));

        Report::first()->update(['status' => 'closed']);
        $this->post('/track', ['code' => $code])->assertOk()->assertSee(__('ui.statuses.closed'));
    }

    public function test_a_wrong_or_malformed_code_reveals_nothing(): void
    {
        $code = TrackingCode::normalize($this->submitReport());

        // Right lookup id, wrong secret.
        $forged = substr($code, 0, 8).str_repeat('0', 16);
        $this->post('/track', ['code' => $forged])
            ->assertOk()
            ->assertSee(__('ui.track.not_found'))
            ->assertDontSee(__('ui.statuses.received'));

        $this->post('/track', ['code' => 'abc'])->assertOk()->assertSee(__('ui.track.invalid'));
    }
}
