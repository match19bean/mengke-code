<?php

namespace App\Repositories;

use App\Models\VerificationCode;

class VerificationCodeRepository extends Repository
{
    use RepositoryTrait;

    public function model(): string
    {
        return VerificationCode::class;
    }

    public function create(array $data): VerificationCode
    {
        return VerificationCode::create($data);
    }

    public function latestUnverified(string $type, string $identifier): ?VerificationCode
    {
        return VerificationCode::where('type', $type)
            ->where('identifier', $identifier)
            ->whereNull('verified_at')
            ->latest('id')
            ->first();
    }

    public function invalidateActive(string $type, string $identifier): void
    {
        VerificationCode::where('type', $type)
            ->where('identifier', $identifier)
            ->whereNull('verified_at')
            ->update(['expires_at' => now()]);
    }
}
