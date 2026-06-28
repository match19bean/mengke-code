<?php

namespace App\Repositories;

use App\Models\SMSBlackList;

class SMSBlackListRepository extends Repository
{
    use RepositoryTrait;

    public function model(): string
    {
        return SMSBlackList::class;
    }

    public function SelectByPhone($phone)
    {
        return SMSBlackList::where('phone', $phone)->first();
    }
}
