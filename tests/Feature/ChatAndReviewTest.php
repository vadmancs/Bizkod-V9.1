<?php

namespace Tests\Feature;

use App\Enums\ComplaintReason;
use App\Enums\UserRole;
use App\Enums\VerificationStatus;
use App\Models\Booking;
use App\Models\Conversation;
use App\Models\Message;
use App\Models\Region;
use App\Models\Review;
use App\Models\User;
use App\Services\Booking\BookingService;
use App\Services\Booking\TripService;
use App\Services\Chat\ChatService;
use App\Services\ReviewService;
use App\Support\Party;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\Feature\Concerns\BuildsMarketplace;
use Tests\TestCase;

/** Chat (private and group), reviews with the guide's answer, the printable day, Serbia-only data. */
class ChatAndReviewTest extends TestCase
{
    use BuildsMarketplace, RefreshDatabase;

    /** Go through a whole tour so that the booking can be reviewed. */
    private function finishedBooking(?User $guide = null): Booking
    {
        $booking = $this->booking(tour: $this->tour($guide ?? $this->guide()));
        $this->checkIn($booking);
        $this->travelTo($booking->ends_at);
        app(TripService::class)->endByGuide($booking, $booking->tour->guide, null, null);
        $this->afterSeconds(73 * 3600);

        return $booking->fresh();
    }

    // ───────── Private chat ─────────

    public function test_a_tourist_asks_a_guide_before_booking_and_contact_details_are_hidden_until_they_book(): void
    {
        $guide = $this->guide();
        $tour = $this->tour($guide);
        $tourist = User::factory()->create(['name' => 'Tina Tourist']);

        $this->actingAs($tourist)->get("/tours/{$tour->id}")->assertOk()->assertSee('Ask '.explode(' ', $guide->name)[0]);
        $this->actingAs($tourist)->post("/guides/{$guide->id}/chat", ['tour' => $tour->id])->assertRedirect();
        $conversation = Conversation::sole();
        $this->assertSame([Conversation::PRIVATE, $guide->id, $tourist->id, $tour->id], [$conversation->type, $conversation->guide_id, $conversation->tourist_id, $conversation->tour_id]);

        // Asking again opens the same chat: there is one private chat per pair.
        $this->actingAs($tourist)->post("/guides/{$guide->id}/chat")->assertRedirect("/chats/{$conversation->id}");
        $this->assertSame(1, Conversation::count());

        // Before a booking: phone numbers, e-mail addresses and links are removed.
        $chat = "/chats/{$conversation->id}";
        $this->actingAs($tourist)->post("{$chat}/messages", ['body' => 'Call me on +381 64 123 4567 or mail tina@example.com, see www.example.com/me'])->assertRedirect($chat);
        $stored = Message::sole();
        $this->assertTrue($stored->contact_hidden);
        foreach (['123', 'tina@', 'www.'] as $secret) {
            $this->assertStringNotContainsString($secret, $stored->body);
        }
        $this->actingAs($guide)->get($chat)->assertOk()->assertSee('contact details are hidden until a booking is made')->assertSee('Tina Tourist');

        // Normal text and prices are not touched.
        $this->actingAs($guide)->post("{$chat}/messages", ['body' => 'Hello! The tour costs 25 euro per adult, 3 hours.'])->assertRedirect();
        $this->assertFalse(Message::latest('id')->first()->contact_hidden);

        // After they have a booking together the filter is off.
        app(BookingService::class)->book($tourist, $tour, new Party(2), startsAt: now()->addDays(3));
        $this->actingAs($tourist)->post("{$chat}/messages", ['body' => 'My number is +381 64 123 4567'])->assertRedirect();
        $this->assertStringContainsString('+381 64 123 4567', Message::latest('id')->first()->body);
        $this->actingAs($guide)->get($chat)->assertDontSee('are hidden until you have a booking');
    }

    public function test_only_the_two_people_of_a_private_chat_can_read_or_write_it(): void
    {
        $booking = $this->booking();
        $guide = $booking->tour->guide;

        // Either of the two can open it from the booking page.
        $this->actingAs($guide)->post("/bookings/{$booking->id}/chat")->assertRedirect();
        $conversation = Conversation::sole();
        $chat = "/chats/{$conversation->id}";
        $this->actingAs($booking->tourist)->post("/bookings/{$booking->id}/chat")->assertRedirect($chat);
        $this->actingAs($booking->tourist)->post("{$chat}/messages", ['body' => 'See you on Monday!'])->assertRedirect();

        // Nobody else: not another tourist, not another guide, not even an admin.
        $admin = User::factory()->role(UserRole::Admin)->create();
        foreach ([User::factory()->create(), $this->guide(), $admin] as $stranger) {
            $this->actingAs($stranger)->get($chat)->assertForbidden();
            $this->actingAs($stranger)->getJson("{$chat}/messages")->assertForbidden();
            $this->actingAs($stranger)->post("{$chat}/messages", ['body' => 'hi'])->assertForbidden();
            $this->actingAs($stranger)->post("/bookings/{$booking->id}/chat")->assertForbidden();
            $this->actingAs($stranger)->get('/chats')->assertOk()->assertDontSee('See you on Monday!');
        }
        $this->assertSame(1, Message::count());

        // A chat cannot be started with somebody who is not a verified guide, and guides cannot cold-message.
        $tourist = User::factory()->create();
        $this->actingAs($tourist)->post("/guides/{$tourist->id}/chat")->assertSessionHasErrors('booking');
        $this->actingAs($tourist)->post('/guides/'.$this->guide(VerificationStatus::CallBooked)->id.'/chat')->assertSessionHasErrors('booking');
        $this->actingAs($guide)->post("/guides/{$guide->id}/chat")->assertForbidden();
        $this->assertSame(1, Conversation::count());
    }

    public function test_messages_are_validated_escaped_and_rate_limited(): void
    {
        $booking = $this->booking();
        $conversation = app(ChatService::class)->forBooking($booking);
        $chat = "/chats/{$conversation->id}";
        $tourist = $booking->tourist;

        $this->actingAs($tourist)->post("{$chat}/messages", ['body' => '   '])->assertSessionHasErrors('body');
        $this->actingAs($tourist)->post("{$chat}/messages", ['body' => str_repeat('a', 2001)])->assertSessionHasErrors('body');

        // Text typed by a person is shown as text.
        $this->actingAs($tourist)->postJson("{$chat}/messages", ['body' => '<script>alert(1)</script>'])->assertOk()->assertJsonPath('message.mine', true);
        $this->actingAs($booking->tour->guide)->get($chat)->assertOk()->assertSee('&lt;script&gt;alert(1)&lt;/script&gt;', false)->assertDontSee('<script>alert(1)</script>', false);

        // 30 messages a minute, then "too many requests".
        for ($i = 0; $i < 27; $i++) {
            $this->actingAs($tourist)->postJson("{$chat}/messages", ['body' => "message {$i}"])->assertOk();
        }
        $this->actingAs($tourist)->postJson("{$chat}/messages", ['body' => 'one too many'])->assertStatus(429);
    }

    // ───────── Group chat ─────────

    public function test_everybody_booked_on_a_group_date_shares_one_chat_and_cancelling_leaves_it(): void
    {
        $guide = $this->guide();
        $tour = $this->tour($guide, 'group');
        $slot = $tour->slots()->create(['starts_at' => now()->addDays(3)->setTime(10, 0), 'capacity' => 6]);
        $bookings = app(BookingService::class);
        [$anna, $ben, $outsider] = [User::factory()->create(['name' => 'Anna Petrova']), User::factory()->create(['name' => 'Ben Miller']), User::factory()->create()];
        $a = $bookings->book($anna, $tour, new Party(1), $slot);
        $b = $bookings->book($ben, $tour, new Party(2), $slot->fresh());

        $this->actingAs($anna)->post("/bookings/{$a->id}/group-chat")->assertRedirect();
        $group = Conversation::sole();
        $chat = "/chats/{$group->id}";
        $this->assertSame([Conversation::GROUP, $slot->id, null], [$group->type, $group->tour_slot_id, $group->tourist_id]);

        // The same chat for the other guest and for the guide.
        $this->actingAs($ben)->post("/bookings/{$b->id}/group-chat")->assertRedirect($chat);
        $this->actingAs($guide)->post("/bookings/{$a->id}/group-chat")->assertRedirect($chat);
        $this->assertSame(1, Conversation::count());

        $this->actingAs($guide)->post("{$chat}/messages", ['body' => 'Welcome all!'])->assertRedirect();
        $this->actingAs($anna)->post("{$chat}/messages", ['body' => 'Hello from Anna'])->assertRedirect();

        // The unread number counts what others wrote; opening the chat (or writing in it) clears it.
        $this->assertSame(2, app(ChatService::class)->unreadCount($ben));
        $this->assertSame(1, app(ChatService::class)->unreadCount($guide));
        $this->assertSame(0, app(ChatService::class)->unreadCount($anna));

        // Other travellers see first names only.
        $page = $this->actingAs($ben)->get($chat)->assertOk()->assertSee('Welcome all!')->assertSee('Hello from Anna')->assertSee('In this chat (3)');
        $page->assertDontSee('Anna Petrova')->assertDontSee($anna->email)->assertSee($guide->name);
        $this->assertSame(0, app(ChatService::class)->unreadCount($ben));
        $this->actingAs($guide)->get('/chats')->assertOk()->assertSee('Group: '.$tour->title);

        // The open page asks only for what is new.
        $last = Message::max('id');
        $this->actingAs($ben)->getJson("{$chat}/messages?after={$last}")->assertOk()->assertJsonCount(0, 'messages');
        $this->actingAs($anna)->postJson("{$chat}/messages", ['body' => 'Is there parking?'])->assertOk();
        $this->actingAs($ben)->getJson("{$chat}/messages?after={$last}")->assertOk()->assertJsonCount(1, 'messages')
            ->assertJsonPath('messages.0.name', 'Anna')->assertJsonPath('messages.0.mine', false)->assertJsonMissingPath('messages.0.email');

        // Somebody without a booking on this date is not in, and a private booking has no group chat.
        $this->actingAs($outsider)->get($chat)->assertForbidden();
        $this->actingAs($outsider)->post("{$chat}/messages", ['body' => 'hi'])->assertForbidden();
        $this->actingAs($outsider)->post("/bookings/{$a->id}/group-chat")->assertForbidden();
        $private = $this->booking($outsider);
        $this->actingAs($outsider)->post("/bookings/{$private->id}/group-chat")->assertNotFound();

        // Cancelling the booking closes the door.
        $bookings->cancelByTourist($b);
        $this->actingAs($ben)->get($chat)->assertForbidden();
        $this->actingAs($ben)->post("/bookings/{$b->id}/group-chat")->assertForbidden();
        $this->actingAs($ben)->get('/chats')->assertOk()->assertDontSee('Group: '.$tour->title);
        $this->actingAs($anna)->get($chat)->assertOk()->assertSee('In this chat (2)');
    }

    public function test_an_admin_sees_the_chat_of_a_dispute_as_evidence(): void
    {
        $admin = User::factory()->role(UserRole::Admin)->create();
        $booking = $this->booking();
        $chat = app(ChatService::class);
        $chat->send($chat->forBooking($booking), $booking->tourist, 'Where are you? I am at the fountain.');
        $this->checkIn($booking);
        app(TripService::class)->flagProblem($booking, $booking->tourist, ComplaintReason::Safety, null, null);

        $this->actingAs($admin)->get("/admin/disputes/{$booking->dispute->id}")->assertOk()->assertSee('Where are you? I am at the fountain.');
    }

    // ───────── Reviews ─────────

    public function test_stars_are_calculated_from_reviews_and_the_guide_can_answer(): void
    {
        $guide = $this->guide();
        $first = $this->finishedBooking($guide);
        $second = $this->finishedBooking($guide);
        $other = $this->finishedBooking();

        // The trips list invites the traveller to review; a new guide shows no invented stars.
        $this->actingAs($first->tourist)->get('/bookings')->assertOk()->assertSee('Leave a review');
        $this->get("/guides/{$guide->id}")->assertOk()->assertSee('New – no reviews yet');

        $this->actingAs($first->tourist)->post("/bookings/{$first->id}/review", ['rating' => 5, 'comment' => 'Wonderful morning.'])->assertSessionHasNoErrors();
        $this->actingAs($second->tourist)->post("/bookings/{$second->id}/review", ['rating' => 2])->assertSessionHasNoErrors();
        $this->assertSame([3.5, 2], [$guide->guideProfile->fresh()->rating_avg, $guide->guideProfile->fresh()->rating_count]);
        $this->actingAs($first->tourist)->get('/bookings')->assertDontSee('Leave a review')->assertSee('your review');

        // The guide sees both and answers one; another guide cannot answer or even see them.
        $review = Review::where('booking_id', $first->id)->sole();
        $this->actingAs($guide)->get('/guide/reviews')->assertOk()->assertSee('Wonderful morning.')->assertSee('3.5');
        $stranger = $other->tour->guide;
        $this->actingAs($stranger)->get('/guide/reviews')->assertOk()->assertDontSee('Wonderful morning.');
        $this->actingAs($stranger)->put("/guide/reviews/{$review->id}", ['reply' => 'Not mine'])->assertForbidden();
        $this->actingAs($first->tourist)->put("/guide/reviews/{$review->id}", ['reply' => 'I am a tourist'])->assertForbidden();
        $this->actingAs($guide)->put("/guide/reviews/{$review->id}", ['reply' => ''])->assertSessionHasErrors('reply');
        $this->actingAs($guide)->put("/guide/reviews/{$review->id}", ['reply' => 'Thank you <b>so</b> much!'])->assertSessionHasNoErrors();

        // Review, stars and answer are public on the guide's page and on the tour page.
        foreach (["/guides/{$guide->id}", "/tours/{$first->tour_id}"] as $url) {
            $this->get($url)->assertOk()->assertSee('Wonderful morning.')->assertSee('Thank you &lt;b&gt;so&lt;/b&gt; much!', false)->assertSee('verified booking');
        }
        $this->get('/')->assertOk();

        // If a review row disappears, the stars follow – they are never stored by hand.
        Review::where('booking_id', $second->id)->delete();
        app(ReviewService::class)->refresh($guide->id);
        $this->assertSame([5.0, 1], [$guide->guideProfile->fresh()->rating_avg, $guide->guideProfile->fresh()->rating_count]);
    }

    // ───────── The guide's day on paper ─────────

    public function test_the_guide_can_print_a_day_with_route_and_guest_list_but_without_contact_details(): void
    {
        $guide = $this->guide();
        $tour = $this->tour($guide, attributes: ['title' => 'River walk']);
        $tour->stops()->sync([$this->place()->id => ['position' => 0, 'minutes' => 45]]);
        $day = today()->addDays(4);
        $tourist = User::factory()->create(['name' => 'Greta Guest']);
        app(BookingService::class)->book($tourist, $tour, new Party(2, 1), startsAt: $day->copy()->setTime(9, 0), note: 'One of us uses a wheelchair.');

        $this->actingAs($guide)->get('/guide/calendar?day='.$day->toDateString())->assertOk()->assertSee('Print this day');
        $sheet = $this->actingAs($guide)->get('/guide/calendar/print?day='.$day->toDateString())->assertOk();
        $sheet->assertSeeInOrder(['River walk', 'Route', '09:00', '45 min', 'Greta Guest', 'uses a wheelchair', '2 adults, 1 child'])->assertSee('data-print', false);
        $sheet->assertDontSee($tourist->email);   // paper gets lost: no e-mail addresses on it

        // Another guide's sheet of the same day is empty; tourists have no such page.
        $this->actingAs($this->guide())->get('/guide/calendar/print?day='.$day->toDateString())->assertOk()->assertDontSee('Greta Guest')->assertSee('No booked tours');
        $this->actingAs($tourist)->get('/guide/calendar/print')->assertForbidden();
    }

    // ───────── Serbia only ─────────

    public function test_the_where_filter_works_with_regions_of_serbia_and_photos_fall_back_safely(): void
    {
        $north = $this->tour(attributes: ['title' => 'Plains walk']);                       // the helper's city is in Vojvodina
        $south = Region::create(['name' => 'Southern and Eastern Serbia'])->cities()->create(['name' => 'Niš', 'lat' => 43.32, 'lng' => 21.9]);
        $this->tour(attributes: ['title' => 'Fortress walk', 'city_id' => $south->id]);

        $this->get('/')->assertOk()->assertSee('Plains walk')->assertSee('Fortress walk')->assertSee('all of Serbia')->assertSee('Southern and Eastern Serbia');
        $this->get('/?regions[]='.$south->region_id)->assertOk()->assertSee('Fortress walk')->assertDontSee('Plains walk');
        $this->get('/?regions[]='.$north->city->region_id.'&show=guides')->assertOk();
        $this->get('/?countries[]=1')->assertOk()->assertSee('Plains walk');   // the old filter name is simply ignored

        // A tour without a photo of its own uses the picture of its town, and the credits page always opens.
        $this->assertStringContainsString('/images/destinations/', $north->photoUrl());
        $this->get('/credits')->assertOk()->assertSee('Wikimedia Commons');
    }
}
