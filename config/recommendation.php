<?php

return [

    // How much each action moves a tag in the user's taste profile.
    'weights' => [
        'view' => 1,
        'like' => 3,
        'dislike' => -2,
        'book' => 8,
        'onboarding' => 4,
    ],

    // A taste score loses half its strength after this many days.
    'half_life_days' => 30,

    // Parts of the final item score. They add up to 1.
    'score' => [
        'taste' => 0.55,
        'quality' => 0.20,
        'popularity' => 0.15,
        'trust' => 0.10,
    ],

    // Share of swipe cards that deliberately show topics the user has not tried.
    'exploration_share' => 0.15,

    // Bayesian rating prior: a new guide starts at this rating with this many "virtual" reviews.
    'rating_prior' => ['mean' => 4.3, 'count' => 5],

];
