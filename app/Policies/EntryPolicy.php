<?php

declare(strict_types=1);

namespace App\Policies;

use App\Models\Entry;
use App\Models\User;

class EntryPolicy
{
    public function viewAny(User $user): bool
    {
        return $user->can('entries.view');
    }

    public function view(User $user, Entry $entry): bool
    {
        return $user->can('entries.view');
    }

    public function create(User $user): bool
    {
        return $user->can('entries.create');
    }

    public function update(User $user, Entry $entry): bool
    {
        if ($user->can('entries.update') && $user->can('entries.publish.others')) {
            return true;
        }

        return $user->can('entries.update') && $entry->author_id === $user->id;
    }

    public function delete(User $user, Entry $entry): bool
    {
        if ($user->can('entries.delete') && $user->can('entries.publish.others')) {
            return true;
        }

        return $user->can('entries.delete') && $entry->author_id === $user->id;
    }
}
