<?php

namespace App\Services\Payments;

/** For a gateway that tells its own payment id only when the customer comes back. */
interface ReturnsId
{
    /** The name of the id in the address, or null when there is none. */
    public function idName(): ?string;
}
