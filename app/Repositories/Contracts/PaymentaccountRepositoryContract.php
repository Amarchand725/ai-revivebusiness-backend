<?php

namespace App\Repositories\Contracts;

interface PaymentAccountRepositoryContract extends BaseRepositoryContract
{
    /**
     * Generate NMI env key names (SK, PK, PROCESSOR_ID) from an account name.
     *
     * @param string $accountName
     * @return array
     */
    public function generateNMIAccountKey(string $accountName): array;
}