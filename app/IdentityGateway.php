<?php

namespace App;

interface IdentityGateway
{
    /** Validate Google issuer, audience, expiry, nonce and verified email. Return only the immutable subject. */
    public function verifiedSubject(string $credential, string $nonce): ?string;
}
