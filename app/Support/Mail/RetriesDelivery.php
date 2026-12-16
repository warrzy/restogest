<?php

declare(strict_types=1);

namespace App\Support\Mail;

/** Politique de relance des notifications e-mail en file : 3 tentatives (1, 5 puis 15 min). */
trait RetriesDelivery
{
    public int $tries = 3;

    /** @return list<int> */
    public function backoff(): array
    {
        return [60, 300, 900];
    }
}
