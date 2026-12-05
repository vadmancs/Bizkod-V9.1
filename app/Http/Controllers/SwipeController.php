<?php

namespace App\Http\Controllers;

use App\Enums\InteractionAction;
use App\Models\Tour;
use App\Models\User;
use App\Services\RecommendationService;
use Illuminate\Database\Eloquent\Relations\Relation;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class SwipeController extends Controller
{
    public function __construct(private readonly RecommendationService $recommendations) {}

    public function index(): View
    {
        return view('swipe');
    }

    /** JSON: the next few cards plus the current taste profile. */
    public function cards(Request $request): JsonResponse
    {
        $user = $request->user();
        abort_unless($user->personalization_consent, 403, 'Personalisation is switched off.');

        return response()->json([
            'cards' => $this->recommendations->swipeDeck($user)->map($this->recommendations->toCard(...)),
            'taste' => $this->taste($user),
        ]);
    }

    /** JSON: store one swipe and return the updated taste profile. */
    public function store(Request $request): JsonResponse
    {
        $user = $request->user();
        abort_unless($user->personalization_consent, 403, 'Personalisation is switched off.');

        $data = $request->validate([
            'type' => ['required', Rule::in(['tour', 'poi'])],
            'id' => ['required', 'integer'],
            'direction' => ['required', Rule::in(['like', 'dislike'])],
        ]);

        $item = Relation::getMorphedModel($data['type'])::findOrFail($data['id']);
        abort_if($item instanceof Tour && ! $item->isPublished(), 404);

        $this->recommendations->record($user, $item, InteractionAction::from($data['direction']));

        return response()->json(['taste' => $this->taste($user)]);
    }

    /** @return list<array{name: string, score: float}> */
    private function taste(User $user): array
    {
        return $this->recommendations->tasteProfile($user)
            ->filter(fn (object $row) => $row->score > 0)
            ->take(6)
            ->map(fn (object $row) => ['name' => trim($row->tag->emoji.' '.$row->tag->name), 'score' => $row->score])
            ->values()
            ->all();
    }
}
