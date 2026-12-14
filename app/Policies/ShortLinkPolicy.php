<?php

declare(strict_types=1);

namespace App\Policies;

use App\Models\ShortLink;
use App\Models\User;

class ShortLinkPolicy
{
    public function viewAny(User $user): bool
    {
        return $user->can('settings.manage');
    }

    public function view(User $user, ShortLink $shortLink): bool
    {
        return $user->can('settings.manage');
    }

    public function create(User $user): bool
    {
        return $user->can('settings.manage');
    }

    public function update(User $user, ShortLink $shortLink): bool
    {
        return $user->can('settings.manage');
    }

    public function delete(User $user, ShortLink $shortLink): bool
    {
        return $user->can('settings.manage');
    }
}
