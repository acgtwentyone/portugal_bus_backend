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
            ->assertSee('UNIR')
            // alertas, notificações, erros e prazos: o que o backend e a app fazem de facto
            ->assertSee('Firebase Cloud Messaging')
            ->assertSee('Sentry')
            ->assertSee('6')
            ->assertSee('12');
    }

    #[DataProvider('languages')]
    public function test_terms_and_disclaimer_mention_unir(string $lang): void
    {
        $this->get($this->url('/terms', $lang))->assertOk()->assertSee('UNIR');
    }

    /**
     * Relatórios de erros (Sentry): dizer o que levam (incluindo os passos antes do erro),
     * onde ficam e que o IP não é guardado.
     */
    public static function errorReportWording(): array
    {
        return [
            ['pt', ['Sentry', 'União Europeia', 'ecrãs', 'endereço IP']],
            ['en', ['Sentry', 'European Union', 'screens', 'IP address']],
            ['es', ['Sentry', 'Unión Europea', 'pantallas', 'dirección IP']],
        ];
    }

    #[DataProvider('errorReportWording')]
    public function test_privacy_policy_explains_error_reports(string $lang, array $phrases): void
    {
        $response = $this->get($this->url('/privacy_policy', $lang))->assertOk();
        foreach ($phrases as $phrase) {
            $response->assertSee($phrase);
        }
    }

    public function test_last_updated_is_the_date_of_the_texts_not_today(): void
    {
        $this->travelTo(now()->addYear());

        $this->get($this->url('/privacy_policy', 'pt'))
            ->assertOk()
            ->assertSee(__('legal.legal_last_updated_date', [], 'pt'))
            ->assertDontSee(now()->format('d/m/Y'));
    }

    /** O logótipo da STCP no rodapé sugeria uma ligação oficial que não existe. */
    #[DataProvider('pages')]
    public function test_pages_do_not_show_third_party_logos(string $path): void
    {
        $this->get($this->url($path, 'pt'))
            ->assertOk()
            ->assertDontSee('stcp_logo', false);
    }

    public static function pages(): array
    {
        return [['/'], ['/privacy'], ['/terms'], ['/privacy_policy']];
    }
}
