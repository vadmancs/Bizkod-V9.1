<?php

namespace App\Services\Guide;

use App\Models\Payment;
use App\Models\PayoutDetail;
use App\Models\User;
use App\Services\DocumentVault;
use App\Services\Payments\PaymentGateway;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;

/**
 * How a guide gets paid (docs/guide-onboarding-spec.md §6). A guide can work
 * without payout details, but the earnings are then held. They are sent as
 * soon as the details are complete.
 */
class PayoutService
{
    public function __construct(
        private readonly PaymentGateway $gateway,
        private readonly DocumentVault $vault,
    ) {}

    /**
     * @param  array<string, mixed>  $data  validated; numbers as digits only
     * @return int number of held payouts that were sent
     */
    public function save(User $guide, array $data, ?UploadedFile $contract): int
    {
        return DB::transaction(function () use ($guide, $data, $contract) {
            $detail = $guide->payoutDetail ?? new PayoutDetail(['user_id' => $guide->id]);

            if ($contract !== null) {
                $this->vault->delete($detail->contract);
                $detail->contract = $this->vault->store($contract, "payout/{$guide->id}");
            }
            if ($data['type'] !== 'association') {
                $this->vault->delete($detail->contract);
                $detail->contract = null;
            }

            $detail->fill([
                'type' => $data['type'],
                'business_name' => $data['business_name'] ?? null,
                'pib' => $data['pib'] ?? null,
                'registration_number' => $data['registration_number'] ?? null,
                'bank_account' => $data['bank_account'] ?? null,
            ])->save();
            $guide->setRelation('payoutDetail', $detail);

            return $detail->isComplete() ? $this->releaseHeld($guide) : 0;
        });
    }

    /** Send every payout that waited for the details. */
    private function releaseHeld(User $guide): int
    {
        $held = Payment::where('payout_held', true)
            ->whereHas('booking.tour', fn ($q) => $q->where('guide_id', $guide->id))
            ->lockForUpdate()->get();

        foreach ($held as $payment) {
            $this->gateway->transfer($payment, $payment->transferred_cents);
            $payment->update(['payout_held' => false, 'paid_out_at' => now()]);
        }

        return $held->count();
    }

    /** Earnings that wait for payout details, in cents. */
    public function heldCents(User $guide): int
    {
        return (int) Payment::where('payout_held', true)
            ->whereHas('booking.tour', fn ($q) => $q->where('guide_id', $guide->id))
            ->sum('transferred_cents');
    }
}
