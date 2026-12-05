<?php

namespace App\Enums;

/**
 * Everything the recommender learns from. The weight says how strongly
 * an action moves the user's taste profile (see config/recommendation.php).
 */
enum InteractionAction: string
{
    case View = 'view';
    case Like = 'like';         // swipe right
    case Dislike = 'dislike';   // swipe left
    case Book = 'book';
    case Onboarding = 'onboarding';

    public function weight(): int
    {
        return (int) config('recommendation.weights.'.$this->value);
    }
}
