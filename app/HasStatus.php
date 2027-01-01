<?php

namespace App;

trait HasStatus
{
    public function isActive(): bool
    {
        return $this->is_active === true;
    }
    public function isInactive(): bool
    {
        return $this->is_active === false;
    }
}
