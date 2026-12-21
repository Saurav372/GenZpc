<?php

namespace App;

use App\Models\AdminUser;
use App\Models\User;
use Symfony\Component\HttpFoundation\StreamedResponse;

/**
 * C0 first-party v1 boundaries. Implementations belong to later phases.
 * Resolve actors from the session, represent money as INR decimal strings,
 * reject stale versions with a conflict, and recheck authorization on use.
 */
interface CommerceContracts
{
    /** @param list<string> $lines
     * @return array{version:int,lines:list<array>,differences:list<array>,exclusions:list<string>,limits:array,expiresAt:\DateTimeImmutable}
     */
    public function reprice(User $owner, string $cart, int $version, array $lines, array $destination, ?string $coupon): array;

    /** @param list<array{variant:string,slot:string,quantity:int}> $components
     * @return array{rules:list<array{severity:string,slots:list<string>}>,missing:list<string>,requiresSignOff:bool}
     */
    public function evaluate(array $components, int $ruleVersion): array;

    /** @return array{reference:string,digest:string,inr:string} */
    public function confirmDelivery(AdminUser $actor, string $packageAndCartDigest, string $pin, string $inr, array $taxFacts, string $reason): array;

    /** Return the original session and references for an identical retry. Reject key reuse with different input.
     * @param  array<string,int>  $quotes
     * @param  array<string,string>  $acceptedTotals
     * @return array{session:string,orders:list<array{reference:string,dueNow:string,balance:string}>}
     */
    public function submit(User $customer, string $cartDigest, array $quotes, string $shippingReference, array $acceptedTotals, string $requestKey): array;

    /** @return array{version:int,status:string} */
    public function transition(AdminUser $actor, string $reference, int $version, string $transition, ?string $reason): array;

    /** @return StreamedResponse|array{job:string} */
    public function download(AdminUser $actor, string $scope, array $filters, ?string $boundToken): StreamedResponse|array;
}
