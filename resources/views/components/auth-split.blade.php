{{-- Login and sign-up: the form on one side, what the app is about on the other. --}}
<div class="grid items-stretch gap-6 lg:grid-cols-2">
    <section class="cover-0 hidden flex-col justify-center rounded-2xl p-10 text-white lg:flex">
        <p class="text-5xl font-extrabold leading-tight tracking-tight">See the city through a local's eyes.</p>
        <ul class="mt-8 space-y-4 text-lg">
            <li>💚 <span class="font-bold">Swipe</span> – we learn what you enjoy and find tours that fit you.</li>
            <li>✔ <span class="font-bold">Trusted guides</span> – approved by local agencies.</li>
            <li>🔒 <span class="font-bold">Protected payment</span> – the guide is paid only after the tour has taken place.</li>
        </ul>
    </section>
    <section class="flex flex-col justify-center">{{ $slot }}</section>
</div>
