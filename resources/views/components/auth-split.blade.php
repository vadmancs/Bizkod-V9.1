{{-- Login and sign-up: the form on one side, what the app is about on the other. --}}
<div class="grid items-stretch gap-6 lg:grid-cols-2">
    <section class="photo-cover relative hidden flex-col justify-end overflow-hidden rounded-2xl p-10 text-white lg:flex lg:min-h-[36rem]">
        <img src="{{ asset('images/destinations/novi-sad.jpg') }}" alt="">
        <span class="hero-rule relative" aria-hidden="true"></span>
        <p class="display relative mt-4 text-6xl">See the city through a local's eyes</p>
        <ul class="relative mt-8 space-y-4 text-lg">
            <li>💚 <span class="font-bold">Swipe</span> – we learn what you enjoy and find tours that fit you.</li>
            <li>✔ <span class="font-bold">Trusted guides</span> – approved by local agencies.</li>
            <li>🔒 <span class="font-bold">Protected payment</span> – the guide is paid only after the tour has taken place.</li>
        </ul>
    </section>
    <section class="flex flex-col justify-center">{{ $slot }}</section>
</div>
