<?php

namespace App\Actions\Staff;

use App\Enums\UserRole;
use App\Models\AuditEvent;
use App\Models\School;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class SaveStaffAccess
{
    public function __construct(private InviteStaffMember $invite) {}

    /**
     * Save who the person is to the portal (role, sign-in email and
     * phone, invitation channel) and, when asked, invite them once the
     * change is committed.
     *
     * @param  array{role: UserRole|string, email: string, phone: string, channel: string, create_now: bool}  $data
     */
    public function handle(School $school, User $member, ?User $actor, array $data): User
    {
        abort_unless($member->school_id === $school->id
            && ($actor === null || $actor->school_id === null || $actor->school_id === $school->id), 404);

        $role = $data['role'] instanceof UserRole ? $data['role'] : UserRole::tryFrom($data['role']);

        if ($role === null) {
            throw ValidationException::withMessages(['role' => trans('validation.enum', ['attribute' => 'role'])]);
        }

        $invite = $data['create_now'];

        $member = DB::transaction(function () use ($school, $member, $actor, $data, $role, $invite): User {
            $managerIds = User::where('school_id', $school->id)
                ->whereIn('role', self::managerRoles())
                ->orderBy('id')
                ->lockForUpdate()
                ->pluck('id');
            $target = User::where('school_id', $school->id)->whereKey($member->id)->lockForUpdate()->firstOrFail();

            if ($role !== $target->role) {
                $this->ensureRoleMayChange($target, $actor, $role, $managerIds->count());
            }

            $before = $target->only(['role', 'email', 'phone']);
            $target->update([
                'role' => $role,
                'email' => $data['email'],
                'phone' => $data['phone'],
                'invitation_channel' => $data['channel'],
            ]);

            AuditEvent::record($school, $actor, 'staff', $target->id, 'access_saved', [
                'before' => $before,
                'after' => $target->only(['role', 'email', 'phone']),
                'invited' => $invite,
            ]);

            return $target;
        });

        if ($invite) {
            $this->invite->handle($school, $member, $actor, $data['channel']);
        }

        return $member;
    }

    /**
     * A role the school cannot hand out is kept as it is, nobody changes
     * their own role, and the school always keeps one person who can
     * manage staff and setup.
     */
    private function ensureRoleMayChange(User $target, ?User $actor, UserRole $role, int $managerCount): void
    {
        if (! in_array($role, UserRole::assignable(), true)) {
            throw ValidationException::withMessages(['role' => trans('validation.enum', ['attribute' => 'role'])]);
        }

        if ($actor !== null && $actor->is($target)) {
            throw ValidationException::withMessages(['role' => __('You cannot change your own role. Ask another administrator.')]);
        }

        if (in_array($target->role, self::managerRoles(), true)
            && ! in_array($role, self::managerRoles(), true)
            && $managerCount <= 1) {
            throw ValidationException::withMessages(['role' => __('The school needs at least one principal or administrator. Give the role to someone else first.')]);
        }
    }

    /**
     * Roles that can manage staff and setup, so the school is never left
     * without one.
     *
     * @return array<int, UserRole>
     */
    private static function managerRoles(): array
    {
        return array_values(array_filter(
            UserRole::cases(),
            fn (UserRole $role): bool => $role->managesStaff() && $role->managesSetup(),
        ));
    }
}
