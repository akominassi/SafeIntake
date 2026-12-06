<?php

namespace Tests\Feature;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Log\Events\MessageLogged;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\Facades\Route;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

/**
 * Proves no IP address (nor user agent) is recorded for public routes.
 */
class NoIdentifyingDataTest extends TestCase
{
    use RefreshDatabase;

    private const IP = '203.0.113.42';

    private const FORWARDED_IP = '198.51.100.77';

    private const USER_AGENT = 'Identifiable-Browser/9.9 (Unique fingerprint 5521)';

    private array $logged = [];

    protected function setUp(): void
    {
        parent::setUp();
        Storage::fake('local');

        Event::listen(MessageLogged::class, function (MessageLogged $event) {
            $this->logged[] = $event->message.' '.json_encode($event->context);
        });
    }

    private function identifyingServer(): array
    {
        return [
            'REMOTE_ADDR' => self::IP,
            'HTTP_USER_AGENT' => self::USER_AGENT,
            'HTTP_X_FORWARDED_FOR' => self::FORWARDED_IP,
            'HTTP_X_REAL_IP' => self::FORWARDED_IP,
            'HTTP_REFERER' => 'https://referrer.example/'.self::FORWARDED_IP,
        ];
    }

    public function test_no_ip_address_or_user_agent_is_stored_when_reporting(): void
    {
        $this->configureOrganisation();
        $envelope = $this->encryptLikeTheBrowser(['category' => 'other', 'description' => 'test']);

        $this->withServerVariables($this->identifyingServer())->get('/')->assertOk();
        $code = $this->withServerVariables($this->identifyingServer())
            ->postJson('/reports', $envelope)
            ->assertCreated()
            ->json('tracking_code');
        $this->withServerVariables($this->identifyingServer())->post('/track', ['code' => $code])->assertOk();
        $this->withServerVariables($this->identifyingServer())->postJson('/reports', ['bad' => 'input'])->assertUnprocessable();

        $dump = $this->databaseDump();
        foreach ([self::IP, self::FORWARDED_IP, self::USER_AGENT, 'Identifiable-Browser'] as $identifier) {
            $this->assertStringNotContainsString($identifier, $dump);
            $this->assertStringNotContainsString($identifier, implode("\n", $this->logged));
        }
    }

    public function test_the_application_never_sees_the_client_identity_on_public_routes(): void
    {
        Route::middleware('public')->get('/__probe', fn () => response()->json([
            'ip' => request()->ip(),
            'ips' => request()->ips(),
            'user_agent' => request()->userAgent(),
            'referer' => request()->headers->get('referer'),
            'server_ip' => $_SERVER['REMOTE_ADDR'] ?? null,
        ]));

        $this->withServerVariables($this->identifyingServer())
            ->getJson('/__probe')
            ->assertExactJson([
                'ip' => '0.0.0.0',
                'ips' => ['0.0.0.0'],
                'user_agent' => null,
                'referer' => null,
                'server_ip' => '0.0.0.0',
            ]);
    }

    public function test_public_pages_set_no_cookie(): void
    {
        $this->configureOrganisation();
        $envelope = $this->encryptLikeTheBrowser(['category' => 'other', 'description' => 'test']);

        $responses = [
            $this->get('/'),
            $this->get('/track'),
            $this->post('/track', ['code' => 'ABCD']),
            $this->postJson('/reports', $envelope),
        ];

        foreach ($responses as $response) {
            $this->assertEmpty($response->headers->getCookies(), 'A public page set a cookie.');
        }
    }

    public function test_there_is_no_table_or_column_able_to_hold_an_ip_address(): void
    {
        $this->assertFalse(Schema::hasTable('sessions'));

        foreach (['users', 'reports', 'organization_settings'] as $table) {
            foreach (Schema::getColumnListing($table) as $column) {
                $this->assertDoesNotMatchRegularExpression('/(^|_)ip(_|$)|agent|referr?er|address/i', $column, "{$table}.{$column}");
            }
        }
    }

    public function test_public_pages_send_strict_privacy_headers(): void
    {
        $response = $this->get('/');

        $csp = $response->headers->get('Content-Security-Policy');
        $this->assertStringContainsString("default-src 'none'", $csp);
        $this->assertStringContainsString("script-src 'self'", $csp);
        $this->assertStringNotContainsString('http', $csp, 'No third-party origin may be allowed.');
        $response->assertHeader('Referrer-Policy', 'no-referrer');
        $this->assertStringContainsString('no-store', $response->headers->get('Cache-Control'));
    }
}
