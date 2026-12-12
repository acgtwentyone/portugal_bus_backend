<?php

namespace App;

enum AppEventTypeEnum: string
{
    case ReviewPromptTriggered = 'review_prompt_triggered';
    case ReviewPromptShown = 'review_prompt_shown';
    case ReviewCompleted = 'review_completed';
    case ReviewDismissed = 'review_dismissed';
    // Utilizador trocou de operador no ecrã de linhas (metadata: from, to, source)
    case ProviderSelected = 'provider_selected';
    // Primeiro favorito de uma instalação nova, uma só vez (PB-130).
    // metadata: seconds_since_first_open, source (first_run|dashboard_empty|other), network
    case FirstFavoriteAdded = 'first_favorite_added';
    // "Saltar" no primeiro arranque (PB-130). metadata: step (1 = linha, 2 = paragem)
    case FirstRunSkipped = 'first_run_skipped';
}
