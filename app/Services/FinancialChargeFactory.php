<?php

namespace App\Services;

use App\Models\Charge;
use App\Models\ChargeAdjustment;
use App\Models\Enrollment;
use App\Models\FinancialAid;
use App\Models\PaymentAgreement;

class FinancialChargeFactory
{
    public function create(Enrollment $enrollment, string $concept, int $baseAmountCents, string $dueOn, int $userId, ?PaymentAgreement $agreement = null): Charge
    {
        $aid = FinancialAid::bestFor($enrollment, $dueOn, $baseAmountCents);
        $discount = $aid?->discountCents($baseAmountCents) ?? 0;
        $charge = Charge::create([
            'enrollment_id' => $enrollment->id, 'concept' => $concept, 'due_on' => $dueOn,
            'base_amount_cents' => $baseAmountCents, 'amount_cents' => $baseAmountCents - $discount,
            'financial_aid_id' => $aid?->id, 'payment_agreement_id' => $agreement?->id,
        ]);
        if ($discount > 0) {
            ChargeAdjustment::create(['charge_id' => $charge->id, 'user_id' => $userId, 'type' => 'discount', 'amount_cents' => -$discount, 'reason' => ($aid->type === 'scholarship' ? 'Beca' : 'Descuento').': '.$aid->reason]);
        }

        return $charge;
    }
}
