<?php

namespace App\Http\Controllers\Guide;

use App\Http\Controllers\Controller;
use App\Models\PayoutDetail;
use App\Services\Guide\PayoutService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

/** Payout details: sole trader, guides' association, or "neither yet" (earnings are held). */
class PayoutController extends Controller
{
    public function edit(Request $request, PayoutService $payouts): View
    {
        return view('guide.payout', [
            'detail' => $request->user()->payoutDetail ?? new PayoutDetail(['type' => 'none']),
            'heldCents' => $payouts->heldCents($request->user()),
        ]);
    }

    public function update(Request $request, PayoutService $payouts): RedirectResponse
    {
        // Numbers may be typed with dashes or spaces ("160-0000000000000-00"); only the digits count.
        $request->merge(collect($request->only(['pib', 'registration_number', 'bank_account']))
            ->map(fn ($value) => is_string($value) ? preg_replace('/\D/', '', $value) : $value)->all());

        $type = $request->validate(['type' => ['required', Rule::in(array_keys(PayoutDetail::TYPES))]])['type'];
        $hasContract = (bool) $request->user()->payoutDetail?->contract;

        $data = ['type' => $type] + ($type === 'none' ? [] : $request->validate([
            'business_name' => ['required', 'string', 'max:255'],
            'pib' => ['required', 'digits:9'],
            'registration_number' => ['required', 'digits:8'],
            'bank_account' => ['required', 'digits:18'],
            'contract' => [Rule::requiredIf($type === 'association' && ! $hasContract), 'nullable', 'file', 'mimes:pdf,jpg,jpeg,png', 'max:'.config('verification.document_max_kb')],
        ], [
            'pib.digits' => 'The PIB (tax number) has exactly 9 digits.',
            'registration_number.digits' => 'The registration number (matični broj) has exactly 8 digits.',
            'bank_account.digits' => 'A Serbian bank account has 18 digits, for example 160-0000000000000-00.',
            'contract.required' => 'Please upload your contract with the association.',
        ]));

        $released = $payouts->save($request->user(), $data, $type === 'association' ? $request->file('contract') : null);

        return back()->with('status', $released > 0
            ? "Payout details saved. {$released} held ".($released === 1 ? 'payout was' : 'payouts were').' sent to your account.'
            : 'Payout details saved.');
    }
}
