<?php

namespace App\Services;

use App\Enums\InteractionAction;
use App\Models\Interaction;
use App\Models\PointOfInterest;
use App\Models\Tag;
use App\Models\Tour;
use App\Models\User;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Carbon;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

/**
 * Rule-based, explainable recommender.
 *
 * 1. Every action (view, swipe, booking) is logged in `interactions` – only with consent.
 * 2. Each action moves the user's score for the tags of that item (the "taste profile").
 *    Scores fade over time (half-life), so recent behaviour counts more.
 * 3. An item's score = taste match + guide quality + popularity + trust (agency badge).
 *
 * Deliberately simple: every number can be explained to the user ("Because you like Wine").
 * Next step at scale: move profile updates to a queue and add collaborative filtering
 * on top of the same `interactions` log.
 */
class RecommendationService
{
    // ───────────────────────────── learning ─────────────────────────────

    /**
     * Log an action and update the taste profile. Does nothing without consent.
     */
    public function record(User $user, Tour|PointOfInterest $item, InteractionAction $action): void
    {
        if (! $user->personalization_consent) {
            return;
        }

        // Refreshing a page must not inflate the profile: one counted view per item per day.
        if ($action === InteractionAction::View && $this->viewedRecently($user, $item)) {
            return;
        }

        DB::transaction(function () use ($user, $item, $action) {
            Interaction::create([
                'user_id' => $user->id,
                'item_type' => $item->getMorphClass(),
                'item_id' => $item->getKey(),
                'action' => $action,
                'weight' => $action->weight(),
            ]);

            $this->addToTagScores($user, $item->tags()->pluck('tags.id')->all(), $action->weight());
        });
    }

    /**
     * Cold start: the interests picked during onboarding become the first scores.
     *
     * @param  list<int>  $tagIds
     */
    public function setInterests(User $user, array $tagIds): void
    {
        if (! $user->personalization_consent) {
            return;
        }

        $this->addToTagScores($user, $tagIds, InteractionAction::Onboarding->weight());
    }

    /** "Forget me": erase everything the recommender knows about this user. */
    public function forget(User $user): void
    {
        DB::transaction(function () use ($user) {
            $user->interactions()->delete();
            DB::table('user_tag_scores')->where('user_id', $user->id)->delete();
        });
    }

    /**
     * The user's current taste profile, strongest interest first.
     *
     * @return Collection<int, object{tag: Tag, score: float}>
     */
    public function tasteProfile(User $user): Collection
    {
        return $user->tagScores()->get()
            ->map(fn (Tag $tag) => (object) [
                'tag' => $tag,
                'score' => round($this->decayed((float) $tag->pivot->score, $tag->pivot->updated_at), 2),
            ])
            ->sortByDesc('score')
            ->values();
    }

    // ───────────────────────────── ranking ─────────────────────────────

    /**
     * Score items for a user and sort best-first. Works for guests too
     * (then only quality, popularity and trust count).
     *
     * Every returned item gets two extra attributes: rec_score and rec_reason
     * (the reason is null when the user has no matching interests yet).
     *
     * @template T of Tour|PointOfInterest
     *
     * @param  Collection<int, T>  $items  must have `tags` loaded (tours also guide.guideProfile, guide.badges)
     * @return Collection<int, T>
     */
    public function rank(?User $user, Collection $items): Collection
    {
        $profile = $this->profileMap($user);
        $popularity = $this->popularityMap();
        $maxPopularity = max(1, $popularity->max() ?? 1);
        $maxTaste = max(1e-9, $profile->map(fn (float $s) => abs($s))->max() ?? 0);
        $weights = config('recommendation.score');

        return $items->each(function (Tour|PointOfInterest $item) use ($profile, $popularity, $maxPopularity, $maxTaste, $weights) {
            $isTour = $item instanceof Tour;

            // Taste: average of the user's (normalised) scores for this item's tags, mapped to 0..1.
            $tagScores = $item->tags->map(fn (Tag $tag) => ($profile[$tag->id] ?? 0.0) / $maxTaste);
            $taste = $profile->isEmpty() || $tagScores->isEmpty() ? 0.5 : ($tagScores->avg() + 1) / 2;

            // Quality: the guide's rating, pulled toward the prior while there are few reviews.
            $quality = $isTour ? ($this->bayesianRating($item) - 1) / 4 : 0.5;

            // Popularity: likes and bookings by everyone, on a log scale so hits don't dominate.
            $count = $popularity[$item->getMorphClass().':'.$item->getKey()] ?? 0;
            $popular = log(1 + $count) / log(1 + $maxPopularity);

            // Trust: guides approved by an agency get a boost. Places are neutral.
            $trust = $isTour ? ($item->guide->badges->isNotEmpty() ? 1.0 : 0.0) : 0.5;

            $item->rec_score = round(
                $weights['taste'] * $taste + $weights['quality'] * $quality
                + $weights['popularity'] * $popular + $weights['trust'] * $trust,
                4
            );
            $item->rec_reason = $this->reason($item, $profile);
        })->sortByDesc('rec_score')->values();
    }

    /**
     * Next cards for the swipe screen: best matches the user has not swiped yet,
     * plus a few "something new" cards so they are not stuck in a bubble.
     *
     * @return Collection<int, Tour|PointOfInterest>
     */
    public function swipeDeck(User $user, int $size = 6): Collection
    {
        $swiped = $user->interactions()
            ->whereIn('action', [InteractionAction::Like, InteractionAction::Dislike])
            ->get(['item_type', 'item_id'])
            ->groupBy('item_type')
            ->map(fn (Collection $rows) => $rows->pluck('item_id')->all());

        $tours = Tour::published()
            ->with(['tags', 'city.region', 'guide.guideProfile', 'guide.badges', 'stops'])
            ->where('guide_id', '!=', $user->id)
            ->whereNotIn('id', $swiped['tour'] ?? [])
            ->get();

        $places = PointOfInterest::with(['tags', 'city.region'])
            ->whereNotIn('id', $swiped['poi'] ?? [])
            ->get();

        $ranked = $this->rank($user, $tours->toBase()->merge($places));

        $exploreCount = (int) round($size * config('recommendation.exploration_share'));
        $top = $ranked->take($size - $exploreCount);
        $rest = $ranked->slice($size - $exploreCount)->values();

        // Exploration: random cards that carry at least one tag the user has no opinion on yet.
        $known = $this->profileMap($user)->keys();
        $explore = $rest
            ->filter(fn ($item) => $known->isNotEmpty() && $item->tags->pluck('id')->diff($known)->isNotEmpty())
            ->shuffle()
            ->take($exploreCount)
            ->each(function ($item) use ($known) {
                $newTag = $item->tags->first(fn (Tag $tag) => ! $known->contains($tag->id));
                $item->rec_reason = "Something new to try: {$newTag->name}";
            });

        // If there was nothing new to explore, fill up with the next best cards.
        $fill = $rest->reject(fn ($item) => $explore->contains(fn ($picked) => $picked === $item));

        return $top->concat($explore)->concat($fill)->take($size)->values();
    }

    /**
     * "You might also like": tours sharing the most tags (Jaccard similarity).
     *
     * @return Collection<int, Tour>
     */
    public function similarTours(Tour $tour, int $limit = 3): Collection
    {
        $tagIds = $tour->tags->pluck('id');

        return Tour::published()
            ->with(['tags', 'city.region', 'guide.badges', 'stops'])->withCount('reviews')->withAvg('reviews', 'rating')
            ->whereKeyNot($tour->id)
            ->whereHas('tags', fn ($q) => $q->whereIn('tags.id', $tagIds))
            ->get()
            ->sortByDesc(function (Tour $other) use ($tagIds) {
                $otherIds = $other->tags->pluck('id');

                return $tagIds->intersect($otherIds)->count() / max(1, $tagIds->merge($otherIds)->unique()->count());
            })
            ->take($limit)
            ->values();
    }

    /**
     * Plain array for the swipe screen (JSON). Only public information.
     *
     * @return array<string, mixed>
     */
    public function toCard(Tour|PointOfInterest $item): array
    {
        $isTour = $item instanceof Tour;

        return [
            'type' => $item->getMorphClass(),
            'id' => $item->id,
            'title' => $isTour ? $item->title : $item->name,
            'kind' => $isTour ? $item->type->label() : 'Place',
            'location' => $item->city->label(),
            'description' => Str::limit($item->description, 150),
            'tags' => $item->tags->map(fn (Tag $t) => trim($t->emoji.' '.$t->name))->all(),
            'emoji' => $item->tags->first()?->emoji ?? '📍',
            'meta' => $isTour ? $item->priceLabel().' · '.$item->durationLabel() : null,
            'guide' => $isTour ? $item->guide->name : null,
            'verified' => $isTour && $item->guide->badges->isNotEmpty(),
            'reason' => $item->rec_reason ?? null,
            'url' => $isTour ? route('tours.show', $item) : route('places.show', $item),
            'theme' => $item->id % 6,
            'photo' => $item->photoUrl(),
        ];
    }

    // ───────────────────────────── internals ─────────────────────────────

    /**
     * Add a weight to the user's score for each tag, applying time decay first.
     *
     * @param  list<int>  $tagIds
     */
    private function addToTagScores(User $user, array $tagIds, int $weight): void
    {
        if ($tagIds === []) {
            return;
        }

        $existing = DB::table('user_tag_scores')
            ->where('user_id', $user->id)
            ->whereIn('tag_id', $tagIds)
            ->get()
            ->keyBy('tag_id');

        $rows = array_map(fn (int $tagId) => [
            'user_id' => $user->id,
            'tag_id' => $tagId,
            'score' => $this->decayed(
                (float) ($existing[$tagId]->score ?? 0),
                $existing[$tagId]->updated_at ?? null
            ) + $weight,
            'updated_at' => now(),
        ], $tagIds);

        DB::table('user_tag_scores')->upsert($rows, ['user_id', 'tag_id'], ['score', 'updated_at']);
    }

    /** Exponential decay: a score halves every `half_life_days`. */
    private function decayed(float $score, mixed $updatedAt): float
    {
        if ($updatedAt === null) {
            return $score;
        }

        $ageDays = max(0, now()->diffInSeconds(Carbon::parse($updatedAt), absolute: true) / 86400);

        return $score * (0.5 ** ($ageDays / config('recommendation.half_life_days')));
    }

    /**
     * @return Collection<int, float> tag id → current score
     */
    private function profileMap(?User $user): Collection
    {
        if (! $user?->personalization_consent) {
            return collect();
        }

        return DB::table('user_tag_scores')->where('user_id', $user->id)->get()
            ->mapWithKeys(fn (object $row) => [$row->tag_id => $this->decayed((float) $row->score, $row->updated_at)]);
    }

    /**
     * @return Collection<string, int> "type:id" → number of likes and bookings by all users
     */
    private function popularityMap(): Collection
    {
        return Interaction::query()
            ->whereIn('action', [InteractionAction::Like, InteractionAction::Book])
            ->selectRaw('item_type, item_id, count(*) as total')
            ->groupBy('item_type', 'item_id')
            ->toBase()
            ->get()
            ->mapWithKeys(fn (object $row) => [$row->item_type.':'.$row->item_id => (int) $row->total]);
    }

    private function bayesianRating(Tour $tour): float
    {
        $prior = config('recommendation.rating_prior');
        $profile = $tour->guide->guideProfile;
        $count = $profile?->rating_count ?? 0;
        $avg = $profile?->rating_avg ?? 0;

        return ($prior['mean'] * $prior['count'] + $avg * $count) / ($prior['count'] + $count);
    }

    private function viewedRecently(User $user, Model $item): bool
    {
        return $user->interactions()
            ->where('action', InteractionAction::View)
            ->where('item_type', $item->getMorphClass())
            ->where('item_id', $item->getKey())
            ->where('created_at', '>=', now()->subDay())
            ->exists();
    }

    /**
     * A short, human explanation of why the item is shown (null when there is no personal reason).
     *
     * @param  Collection<int, float>  $profile
     */
    private function reason(Tour|PointOfInterest $item, Collection $profile): ?string
    {
        $liked = $item->tags
            ->filter(fn (Tag $tag) => ($profile[$tag->id] ?? 0) > 0)
            ->sortByDesc(fn (Tag $tag) => $profile[$tag->id])
            ->take(2)
            ->pluck('name');

        // No personal reason → say nothing rather than something generic.
        return $liked->isNotEmpty() ? 'Because you like '.$liked->join(' & ') : null;
    }
}
