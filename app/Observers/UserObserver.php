<?php

namespace App\Observers;

use App\Models\User;
use Illuminate\Contracts\Events\ShouldHandleEventsAfterCommit;

class UserObserver implements ShouldHandleEventsAfterCommit
{
    public function creating(User $model): void
    {
        $user = auth()->user();

        if (! $user) {
            return;
        }

        if ($model->getAttribute('company_id') === null) {
            $model->company_id = $user->company_id;
        }

        if ($model->getAttribute('created_by') === null) {
            $model->created_by = $user->company_id;
        }
    }
}
