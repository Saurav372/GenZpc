<?php

namespace App;

interface PaymentGateway
{
    /** @return array{reference:string,redirect:string} */
    public function initiate(string $checkout, string $inrDecimal, string $idempotencyKey): array;

    /** @return array{reference:string,state:string,inr:string,paidAt:?\DateTimeImmutable} */
    public function reconcile(string $reference): array;
}
