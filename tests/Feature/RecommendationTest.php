<?php

namespace Tests\Feature;

use App\Enums\InteractionAction;
use App\Models\Interaction;
use App\Models\User;
use App\Services\RecommendationService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Tests\Feature\Concerns\BuildsMarketplace;
use Tests\TestCase;

class RecommendationTest extends TestCase
{
    use BuildsMarketplace, RefreshDatabase;

    private RecommendationService $recommender;

    protected function setUp(): void
    {
        parent::setUp();
        $this->recommender = app(RecommendationService::class);
    }

    public function test_liking_an_item_raises_the_score_of_its_tags(): void
    {
        $user = User::factory()->create();

        $this->recommender->record($user, $this->tour(tags: ['Wine', 'Food']), InteractionAction::Like);

        $profile = $this->recommender->tasteProfile($user)->pluck('score', 'tag.name');
        $this->assertEquals(3.0, $profile['Wine']);
        $this->assertEquals(3.0, $profile['Food']);
    }

    public function test_tours_matching_the_users_taste_are_ranked_first(): void
    {
        $user = User::factory()->create();
        $guide = $this->guide();
        $wine = $this->tour($guide, tags: ['Wine']);
        $nightlife = $this->tour($guide, tags: ['Nightlife']);

        $this->recommender->record($user, $this->place(['Wine']), InteractionAction::Like);
        $this->recommender->record($user, $this->place(['Nightlife']), InteractionAction::Dislike);

        $ranked = $this->recommender->rank($user, collect([$nightlife, $wine])->each->load(['tags', 'guide.guideProfile', 'guide.badges']));

        $this->assertTrue($ranked->first()->is($wine));
        $this->assertSame('Because you like Wine', $ranked->first()->rec_reason);
    }

    public function test_nothing_is_tracked_without_consent(): void
    {
        $user = User::factory()->withoutConsent()->create();

        $this->recommender->record($user, $this->tour(), InteractionAction::Like);
        $this->recommender->setInterests($user, [$this->tag('Wine')->id]);

        $this->assertSame(0, Interaction::count());
        $this->assertSame(0, DB::table('user_tag_scores')->count());
    }

    public function test_swiped_cards_do_not_come_back(): void
    {
        $user = User::factory()->create();
        $seen = $this->tour();
        $fresh = $this->tour();

        $this->recommender->record($user, $seen, InteractionAction::Dislike);

        $deck = $this->recommender->swipeDeck($user);
        $this->assertTrue($deck->contains(fn ($item) => $item->is($fresh)));
        $this->assertFalse($deck->contains(fn ($item) => $item->is($seen)));
    }

    public function test_old_activity_fades_with_a_30_day_half_life(): void
    {
        $user = User::factory()->create();
        $this->recommender->record($user, $this->tour(tags: ['Wine']), InteractionAction::Book); // +8

        $this->travel(30)->days();

        $this->assertEqualsWithDelta(4.0, $this->recommender->tasteProfile($user)->first()->score, 0.01);
    }

    public function test_repeated_page_views_are_only_counted_once_a_day(): void
    {
        $user = User::factory()->create();
        $tour = $this->tour();

        $this->recommender->record($user, $tour, InteractionAction::View);
        $this->recommender->record($user, $tour, InteractionAction::View);

        $this->assertSame(1, Interaction::count());
    }

    public function test_switching_personalisation_off_erases_the_history(): void
    {
        $user = User::factory()->create();
        $this->recommender->record($user, $this->tour(), InteractionAction::Like);

        $this->actingAs($user)->put('/my-data/consent', ['personalization_consent' => 0])->assertRedirect();

        $this->assertFalse($user->fresh()->personalization_consent);
        $this->assertSame(0, Interaction::count());
        $this->assertSame(0, DB::table('user_tag_scores')->count());
    }

    public function test_the_swipe_endpoint_stores_a_like_and_returns_the_new_taste(): void
    {
        $user = User::factory()->create();
        $tour = $this->tour(tags: ['Cycling']);

        $this->actingAs($user)->getJson('/swipe/cards')->assertOk()->assertJsonPath('cards.0.id', $tour->id);

        $this->actingAs($user)
            ->postJson('/swipe', ['type' => 'tour', 'id' => $tour->id, 'direction' => 'like'])
            ->assertOk()
            ->assertJsonPath('taste.0.name', '⭐ Cycling');

        // Only known item types are accepted – no arbitrary class names.
        $this->actingAs($user)->postJson('/swipe', ['type' => 'user', 'id' => 1, 'direction' => 'like'])->assertStatus(422);
    }

    public function test_a_guide_can_switch_recommendations_on_and_they_learn_from_what_the_guide_does(): void
    {
        $guide = $this->guide();
        $guide->forceFill(['personalization_consent' => false])->save();
        $ownTour = $this->tour($guide, tags: ['Food']);
        $otherTour = $this->tour(tags: ['Wine']);

        // Off: the Discover page offers a one-click switch that leads to the Swipe screen.
        $this->actingAs($guide)->get('/')->assertOk()->assertSee('Turn on personal recommendations');
        $this->actingAs($guide)->put('/my-data/consent', ['personalization_consent' => 1, 'then' => 'swipe'])->assertRedirect('/swipe');
        $this->assertTrue($guide->fresh()->personalization_consent);
        $this->actingAs($guide)->get('/')->assertOk()->assertSee('we do not know your taste yet');

        // A guide can swipe; their own tour is never in the deck.
        $this->actingAs($guide)->get('/swipe')->assertOk();
        $cards = $this->actingAs($guide)->getJson('/swipe/cards')->assertOk()->json('cards');
        $this->assertNotContains($ownTour->id, array_column(array_filter($cards, fn ($card) => $card['type'] === 'tour'), 'id'));
        $this->actingAs($guide)->postJson('/swipe', ['type' => 'tour', 'id' => $otherTour->id, 'direction' => 'like'])->assertOk();

        // Opening another guide's tour counts as a view, opening your own does not.
        $before = $guide->interactions()->count();
        $this->actingAs($guide)->get("/tours/{$ownTour->id}")->assertOk();
        $this->assertSame($before, $guide->interactions()->count());

        $this->actingAs($guide)->get('/')->assertOk()->assertSee('Sorted for you');
        $this->actingAs($guide)->get('/my-data')->assertOk()->assertSee('Wine');
    }
}
