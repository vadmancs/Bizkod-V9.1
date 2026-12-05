@use('App\Support\Money')
@use('App\Models\PayoutDetail')
<x-layout title="Payout details">
    @php $type = old('type', $detail->type); @endphp
    <h1 class="mb-1 text-2xl font-extrabold tracking-tight">Payout details</h1>
    <p class="mb-4 text-mist">In Serbia a guide has to invoice through a registered business or a guides' association. You never pay us directly and never enter a card: our {{ config('booking.platform_fee_rate') * 100 }}% commission is taken from the tourist's payment.</p>

    @if ($heldCents > 0)
        <p class="mb-4 rounded-xl border border-amber-400/40 bg-amber-400/10 p-4 text-sm text-amber-200"><span class="font-bold">{{ Money::format($heldCents) }} is waiting for you.</span> Complete option 1 or 2 below and it is sent at once.</p>
    @endif

    <div class="grid items-start gap-6 lg:grid-cols-[minmax(0,2fr)_minmax(0,1fr)]">
        <form method="POST" action="{{ route('guide.payout.update') }}" enctype="multipart/form-data" class="card space-y-4 p-6">
            @csrf @method('PUT')
            <fieldset>
                <legend class="label">How do you invoice?</legend>
                <div class="grid gap-2 md:grid-cols-3">
                    @foreach (PayoutDetail::TYPES as $key => $label)
                        <label class="card flex cursor-pointer items-start gap-2 p-3 text-sm font-semibold has-checked:border-sun has-checked:bg-sun/10">
                            <input class="check mt-0.5" type="radio" name="type" value="{{ $key }}" @checked($type === $key) required> {{ $label }}
                        </label>
                    @endforeach
                </div>
            </fieldset>

            <p class="text-sm text-mist">Fill in the fields for option 1 or 2. For a guides' association these are the <span class="font-semibold">association's</span> name, numbers and bank account – the payout goes to the association.</p>
            <div class="grid gap-4 sm:grid-cols-2">
                <div class="sm:col-span-2">
                    <label class="label" for="business_name">Business name / association name</label>
                    <input class="input" id="business_name" name="business_name" value="{{ old('business_name', $detail->business_name) }}" maxlength="255">
                </div>
                <div>
                    <label class="label" for="pib">PIB (tax number) <span class="font-normal text-mist">9 digits</span></label>
                    <input class="input" id="pib" name="pib" value="{{ old('pib', $detail->pib) }}" inputmode="numeric" maxlength="11" autocomplete="off">
                </div>
                <div>
                    <label class="label" for="registration_number">Registration number (matični broj) <span class="font-normal text-mist">8 digits</span></label>
                    <input class="input" id="registration_number" name="registration_number" value="{{ old('registration_number', $detail->registration_number) }}" inputmode="numeric" maxlength="10" autocomplete="off">
                </div>
                <div class="sm:col-span-2">
                    <label class="label" for="bank_account">Bank account <span class="font-normal text-mist">18 digits, e.g. 160-0000000000000-00</span> @if ($detail->bank_account) <span class="chip">saved: {{ $detail->maskedAccount() }}</span> @endif</label>
                    <input class="input" id="bank_account" name="bank_account" value="{{ old('bank_account') }}" inputmode="numeric" maxlength="24" autocomplete="off" placeholder="{{ $detail->bank_account ? 'Type it again to save changes' : '' }}">
                </div>
                <div class="sm:col-span-2">
                    <label class="label" for="contract">Association only: your contract with the association <span class="font-normal text-mist">PDF, JPG or PNG, max 10 MB</span> @if ($detail->contract) <span class="chip chip-good">✔ uploaded</span> @endif</label>
                    <input class="input" id="contract" type="file" name="contract" accept="application/pdf,image/jpeg,image/png">
                </div>
            </div>
            <button class="btn btn-primary">Save payout details</button>
            <p class="text-xs text-mist">Tax and bank numbers are stored encrypted. Demo: only the number of digits is checked; an admin would compare PIB and name with the public business register (APR).</p>
        </form>

        <aside class="card space-y-3 p-5 text-sm text-paper/85">
            <h2 class="panel-title">The options</h2>
            <p><span class="font-bold">1. Registered sole trader (preduzetnik).</span> You have your own PIB and business bank account. Payouts go straight to you.</p>
            <p><span class="font-bold">2. Guides' association.</span> The association invoices for you. Upload your contract; payouts go to the association's account.</p>
            <p><span class="font-bold">3. Neither yet.</span> You can be verified and take bookings, but your earnings are held until option 1 or 2 is complete.</p>
            <p class="border-t border-line pt-3">Status: @if ($detail->exists && $detail->isComplete()) <span class="chip chip-good">✔ payouts are sent</span> @else <span class="chip chip-warn">payouts are held</span> @endif</p>
        </aside>
    </div>
</x-layout>
