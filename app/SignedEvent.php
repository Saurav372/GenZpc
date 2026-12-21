<?php

namespace App;

interface SignedEvent
{
    public function externalKey(): string;

    public function kind(): string;

    public function signedAt(): \DateTimeImmutable;

    public function sanitizedPayload(): array;
}
