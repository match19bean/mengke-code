<?php

namespace App\Observers\Concerns;

trait ResolvesUserId
{
    /**
     * @param  int|string|null  $value
     * @return int<0, max>|null
     */
    protected function resolvePositiveInt(int|string|null $value): ?int
    {
        if ($value === null) {
            return null;
        }

        if (is_string($value) && ! is_numeric($value)) {
            return null;
        }

        $intValue = (int) $value;

        return $intValue >= 0 ? $intValue : null;
    }

    /**
     * @return int<0, max>|null
     */
    protected function resolveCurrentUserId(): ?int
    {
        $id = auth()->id();

        if ($id === null) {
            return null;
        }

        return $this->resolvePositiveInt($id);
    }
}
