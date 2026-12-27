<?php

namespace App\Policies;

use App\Models\Scheme;
use App\Models\SchemeOpening;
use App\Models\User;

/**
 * Who may follow and approve a scheme of work. The rules themselves
 * live on the scheme: a principal or administrator always; an academic
 * lead, and a head of department for their department when heads
 * approve, for any scheme but their own.
 */
class SchemePolicy
{
    /**
     * Approve a submitted scheme, or send it back.
     */
    public function approve(User $user, Scheme $scheme, ?SchemeOpening $opening): bool
    {
        return $scheme->canBeApprovedBy($user, $opening);
    }

    /**
     * Open a scheme from the school's list: those who manage schemes,
     * those who may approve it, and a head of department for their own.
     */
    public function view(User $user, Scheme $scheme, ?SchemeOpening $opening): bool
    {
        return $user->can('manage-schemes')
            || $this->approve($user, $scheme, $opening)
            || ($user->can('follow-schemes') && $scheme->classSubject?->staff_id === $user->id);
    }
}
