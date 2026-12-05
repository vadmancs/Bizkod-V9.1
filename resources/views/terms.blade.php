<x-layout title="Terms of use">
    <article class="card space-y-4 p-6 text-sm leading-relaxed text-paper/85">
        <h1 class="text-2xl font-extrabold tracking-tight text-paper">Terms of use</h1>
        <p class="rounded-xl bg-amber-400/10 p-3 text-amber-200">This is a hackathon demo. The text below is a short summary of the rules built into the app, not a legal document.</p>
        <div class="grid gap-6 md:grid-cols-2 xl:grid-cols-3">
            <section>
                <h2 class="panel-title">For travellers</h2>
                <ul class="mt-2 list-inside list-disc space-y-1">
                    <li>You book a tour at once. The price is reserved on your card and charged only when the tour is done.</li>
                    <li>There is no booking fee.</li>
                    <li>Cancelling is free until {{ config('booking.full_refund_hours') }} hours before the start. Until {{ config('booking.half_refund_hours') }} hours before, half of the price is charged; later the full price.</li>
                    <li>If the guide does not come, nothing is charged.</li>
                    <li>Problems can be reported during the tour and for a limited time after it. Our team decides open disputes.</li>
                </ul>
            </section>
            <section>
                <h2 class="panel-title">For guides</h2>
                <ul class="mt-2 list-inside list-disc space-y-1">
                    <li>Only guides with a valid tourist guide licence of the Republic of Serbia may offer tours. We check documents and hold a short video call.</li>
                    <li>The commission is {{ config('booking.platform_fee_rate') * 100 }}% of the price of the people who really came. You never pay us directly.</li>
                    <li>You are paid after the tour, when the time for complaints has passed.</li>
                    <li>Payouts need a registered business (PIB) or a guides' association. Until then earnings are held for you.</li>
                    <li>Three cancellations in {{ config('booking.guide_cancellation_limit.days') }} days pause new bookings.</li>
                </ul>
            </section>
            <section>
                <h2 class="panel-title">Your data</h2>
                <ul class="mt-2 list-inside list-disc space-y-1">
                    <li>ID and licence photos are stored encrypted and deleted as soon as the application is decided.</li>
                    <li>Location is saved only as one point when you press a button, and deleted {{ config('booking.location_retention_days') }} days after the booking closes.</li>
                    <li>Chats are private. Our team reads a chat only when one of you opens a dispute about a booking. Before a booking exists, phone numbers, e-mail addresses and links are hidden in the chat.</li>
                    <li>Recommendations use your activity only if you switch them on. You can download or delete your data under “My data”.</li>
                </ul>
            </section>
        </div>
    </article>
</x-layout>
