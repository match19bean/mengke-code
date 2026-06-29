<?php
namespace App\Repositories;

use App\Models\SocialMap;
use App\Models\User;

class SocialMapRepository extends Repository
{
    use RepositoryTrait;

    public function model(): string
    {
        return SocialMap::class;
    }

    public function findByProvider(string $provider, string $providerUserId): ?SocialMap
    {
        return SocialMap::where('provider', $provider)
            ->where('provider_user_id', $providerUserId)
            ->with('user')
            ->first();
    }

    public function createForUser(User $user, array $data): SocialMap
    {
        return $user->socialMaps()->create($data);
    }

    public function updateTokens(SocialMap $account, array $data): void
    {
        $account->update($data);
    }
}
