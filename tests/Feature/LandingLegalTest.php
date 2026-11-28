<?php

namespace Tests\Feature;

use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

/**
 * Página inicial e textos legais (domínio do site, não da API).
 */
class LandingLegalTest extends TestCase
{
    private function url(string $path, string $lang): string
    {
        return 'http://' . config('app.landing_domain') . $path . '?lang=' . $lang;
    }

    public static function languages(): array
    {
        return [['pt'], ['en'], ['es']];
    }

    #[DataProvider('languages')]
    public function test_landing_mentions_stcp_and_unir(string $lang): void
    {
        $this->get($this->url('/', $lang))
            ->assertOk()
            ->assertSee('STCP')
            ->assertSee('UNIR');
    }

    #[DataProvider('languages')]
    public function test_privacy_policy_explains_direct_requests_to_the_data_sources(string $lang): void
    {
        $this->get($this->url('/privacy_policy', $lang))
            ->assertOk()
            ->assertSee('paragens.amp.pt')
            ->assertSee('stcp.pt')
            ->assertSee('UNIR');
    }

    #[DataProvider('languages')]
    public function test_terms_and_disclaimer_mention_unir(string $lang): void
    {
        $this->get($this->url('/terms', $lang))->assertOk()->assertSee('UNIR');
    }

    public function test_last_updated_is_the_date_of_the_texts_not_today(): void
    {
        $this->travelTo(now()->addYear());

        $this->get($this->url('/privacy_policy', 'pt'))
            ->assertOk()
            ->assertSee(__('legal.legal_last_updated_date', [], 'pt'))
            ->assertDontSee(now()->format('d/m/Y'));
    }
}
