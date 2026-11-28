<?php

namespace Tests\Feature;

use App\Models\AppEvent;
use App\Models\DeviceToken;
use Illuminate\Console\Scheduling\Schedule;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/**
 * Prazos de conservação que a política de privacidade promete.
 */
class DataRetentionTest extends TestCase
{
    use RefreshDatabase;

    private const HEADERS = ['X-App-Name' => 'PortugalBus'];

    public function test_device_tokens_unused_for_6_months_are_pruned(): void
    {
        $old = DeviceToken::create(['token' => 'old']);
        $old->forceFill(['updated_at' => now()->subMonths(6)->subDay()])->saveQuietly();
        DeviceToken::create(['token' => 'recent']);

        $this->artisan('model:prune', ['--model' => [DeviceToken::class]])->assertSuccessful();

        $this->assertDatabaseMissing('device_tokens', ['token' => 'old']);
        $this->assertDatabaseHas('device_tokens', ['token' => 'recent']);
    }

    public function test_registering_an_existing_token_marks_it_as_used(): void
    {
        $token = DeviceToken::create(['token' => 'abc']);
        $token->forceFill(['updated_at' => now()->subMonths(5)])->saveQuietly();

        $this->postJson('http://' . config('app.api_domain') . '/api/v1/devices', ['token' => 'abc'], self::HEADERS)
            ->assertCreated();

        $this->assertTrue($token->fresh()->updated_at->isToday());
        $this->assertSame(1, DeviceToken::count());
    }

    public function test_app_events_older_than_12_months_are_pruned(): void
    {
        $old = AppEvent::create(['event_type' => 'provider_selected']);
        $old->forceFill(['created_at' => now()->subMonths(12)->subDay()])->saveQuietly();
        AppEvent::create(['event_type' => 'provider_selected']);

        $this->artisan('model:prune', ['--model' => [AppEvent::class]])->assertSuccessful();

        $this->assertSame(1, AppEvent::count());
    }

    public function test_pruning_is_scheduled_daily(): void
    {
        $events = collect(app(Schedule::class)->events())
            ->filter(fn ($e) => str_contains($e->command ?? '', 'model:prune'));

        $this->assertCount(1, $events);
        $this->assertStringContainsString('DeviceToken', $events->first()->command);
        $this->assertStringContainsString('AppEvent', $events->first()->command);
    }
}
