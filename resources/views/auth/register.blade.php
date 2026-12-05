@php $asGuide = old('role', request('as')) === 'guide'; @endphp
<x-layout :title="$asGuide ? 'Become a guide' : 'Sign up'">
<x-auth-split>
    <div class="card mx-auto w-full max-w-xl p-8">
        <h1 class="mb-1 text-2xl font-extrabold">{{ $asGuide ? 'Register as a licensed guide' : 'Create your account' }}</h1>
        <p class="mb-4 text-sm text-mist">
            @if ($asGuide)
                Looking for tours instead? <a class="link" href="{{ route('register') }}">Sign up as a traveller</a>
            @else
                Are you a licensed tour guide? <a class="link" href="{{ route('register', ['as' => 'guide']) }}">Register as a guide</a>
            @endif
        </p>

        <form method="POST" action="{{ route('register') }}" class="space-y-4">
            @csrf
            <input type="hidden" name="role" value="{{ $asGuide ? 'guide' : 'tourist' }}">

            @if ($asGuide)
                <div class="rounded-xl bg-sun/10 p-3 text-sm text-sun">
                    <span class="font-bold">Next steps:</span> verify e-mail and phone → upload your ID and guide licence → book a 5-minute video call → we confirm and your tours go live.
                </div>
                <div class="grid gap-4 sm:grid-cols-2">
                    <div>
                        <label class="label" for="first_name">First name <span class="font-normal text-mist">(as on your ID)</span></label>
                        <input class="input" id="first_name" name="first_name" value="{{ old('first_name') }}" required maxlength="100" autocomplete="given-name">
                    </div>
                    <div>
                        <label class="label" for="last_name">Last name</label>
                        <input class="input" id="last_name" name="last_name" value="{{ old('last_name') }}" required maxlength="100" autocomplete="family-name">
                    </div>
                    <div>
                        <label class="label" for="username">Username</label>
                        <input class="input" id="username" name="username" value="{{ old('username') }}" required minlength="3" maxlength="40" pattern="[A-Za-z0-9_\-]+" autocomplete="nickname">
                    </div>
                    <div>
                        <label class="label" for="phone">Phone number</label>
                        <input class="input" id="phone" type="tel" name="phone" value="{{ old('phone', '+381') }}" required pattern="\+381[0-9]{8,9}" placeholder="+381641234567" autocomplete="tel">
                    </div>
                </div>
            @else
                <div>
                    <label class="label" for="name">Name</label>
                    <input class="input" id="name" name="name" value="{{ old('name') }}" required autocomplete="name">
                </div>
            @endif

            <div>
                <label class="label" for="email">E-mail</label>
                <input class="input" id="email" type="email" name="email" value="{{ old('email') }}" required autocomplete="username">
            </div>
            <div class="grid gap-4 sm:grid-cols-2">
                <div>
                    <label class="label" for="password">Password</label>
                    <input class="input" id="password" type="password" name="password" required autocomplete="new-password" minlength="10">
                </div>
                <div>
                    <label class="label" for="password_confirmation">Repeat password</label>
                    <input class="input" id="password_confirmation" type="password" name="password_confirmation" required autocomplete="new-password">
                </div>
            </div>
            <p class="-mt-2 text-xs text-mist">At least 10 characters, with upper- and lower-case letters and a number.</p>

            @if ($asGuide)
                <label class="flex items-start gap-2 rounded-xl border border-line p-3 text-sm">
                    <input class="check mt-0.5" type="checkbox" name="declaration" value="1" required @checked(old('declaration'))>
                    <span>
                        I declare that I hold a valid tourist guide licence of the Republic of Serbia and that all documents I upload are genuine and belong to me. I understand that I bear full legal and financial responsibility if this declaration is false, and that my account will then be permanently banned.
                        <span class="mt-1 block text-xs text-mist" lang="sr">Izjavljujem da posedujem važeću licencu turističkog vodiča Republike Srbije i da su svi dokumenti koje postavljam autentični i da pripadaju meni. Upoznat/upoznata sam da snosim punu pravnu i finansijsku odgovornost ako je ova izjava netačna i da će u tom slučaju moj nalog biti trajno ugašen.</span>
                    </span>
                </label>
                <label class="flex items-start gap-2 rounded-xl border border-line p-3 text-sm">
                    <input type="hidden" name="ministry_consent" value="0">
                    <input class="check mt-0.5" type="checkbox" name="ministry_consent" value="1" @checked(old('ministry_consent'))>
                    <span>
                        <span class="font-semibold">Optional.</span> I consent to {{ config('app.name') }} sending my first name, surname and tourist guide ID card number to the Ministry of Tourism and Youth of the Republic of Serbia, only to confirm that my tourist guide ID card is valid. I can withdraw this consent at any time by writing to privacy@example.com; if I do, the “Confirmed by the Ministry” badge may be removed from my profile.
                        <span class="mt-1 block text-xs text-mist" lang="sr">Saglasan/saglasna sam da {{ config('app.name') }} dostavi moje ime, prezime i broj legitimacije turističkog vodiča Ministarstvu turizma i omladine Republike Srbije, isključivo radi provere da li je moja legitimacija turističkog vodiča važeća. Upoznat/upoznata sam da ovu saglasnost mogu u svakom trenutku povući pisanim putem na privacy@example.com i da u tom slučaju oznaka „Potvrđeno od strane Ministarstva” može biti uklonjena sa mog profila.</span>
                    </span>
                </label>
            @endif

            <label class="flex items-start gap-2 text-sm">
                <input class="check mt-0.5" type="checkbox" name="terms" value="1" required @checked(old('terms'))>
                <span>I accept the <a class="link" href="{{ route('terms') }}" target="_blank" rel="noopener">terms of use</a>.</span>
            </label>

            <button class="btn btn-primary w-full">{{ $asGuide ? 'Create guide account' : 'Sign up' }}</button>
        </form>
        <p class="mt-4 text-sm text-mist">Already registered? <a class="font-semibold text-sun underline" href="{{ route('login') }}">Log in</a></p>
    </div>
</x-auth-split>
</x-layout>
