<?php

namespace App\Models;

use App\Enums\EmploymentType;
use App\Enums\Gender;
use App\Enums\UserRole;
use App\Models\Concerns\BelongsToSchool;
use Database\Factories\UserFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Hidden;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;

/**
 * Single auth table absorbing ERD `staff` (Option A merge).
 *
 * @property string $id
 * @property bool $is_platform_admin
 * @property Carbon|null $last_signed_in_at
 * @property string|null $school_id
 * @property string $staff_code
 * @property string $full_name
 * @property string $initials
 * @property string $email
 * @property string|null $locale
 * @property UserRole $role
 * @property string $phone
 * @property bool $is_form_master
 * @property Carbon|null $invited_at
 * @property Carbon|null $setup_completed_at
 * @property Carbon|null $email_verified_at
 * @property string|null $password
 * @property string|null $given_name
 * @property string|null $family_name
 * @property Gender|null $gender
 * @property string|null $address
 * @property string|null $qualification
 * @property EmploymentType|null $employment_type
 * @property string|null $photo_path
 * @property Carbon|null $password_changed_at
 * @property string|null $password_reset_token_hash
 * @property string|null $password_reset_code_hash
 * @property int $password_reset_attempts
 * @property Carbon|null $password_reset_expires_at
 * @property Carbon|null $joined_on
 * @property int|null $teaching_days
 * @property int|null $max_periods_week
 * @property int|null $max_periods_day
 * @property array<int, array{weekday: int, from: string, to: string, reason: string|null}>|null $unavailable_times
 * @property string|null $invitation_token_hash
 * @property string|null $invitation_channel
 * @property Carbon|null $invitation_expires_at
 * @property string|null $remember_token
 * @property Carbon|null $created_at
 * @property Carbon|null $updated_at
 * @property Carbon|null $deleted_at
 */
#[Fillable(['school_id', 'staff_code', 'full_name', 'initials', 'email', 'role', 'phone', 'is_form_master', 'invited_at', 'setup_completed_at', 'password', 'given_name', 'family_name', 'gender', 'address', 'qualification', 'employment_type', 'photo_path', 'joined_on', 'teaching_days', 'max_periods_week', 'max_periods_day', 'unavailable_times', 'invitation_token_hash', 'invitation_channel', 'invitation_expires_at', 'locale'])]
#[Hidden(['password', 'remember_token', 'invitation_token_hash', 'password_reset_token_hash', 'password_reset_code_hash'])]
class User extends Authenticatable
{
    /** @use HasFactory<UserFactory> */
    use BelongsToSchool, HasFactory, HasUuids, Notifiable, SoftDeletes;

    /**
     * Users are found before the school is known (signing in, and the
     * super-admin visiting a school has no school), so their queries
     * keep filtering by school themselves.
     */
    public static function scopesToCurrentSchool(): bool
    {
        return false;
    }

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'is_platform_admin' => 'boolean',
            'password_changed_at' => 'datetime',
            'password_reset_expires_at' => 'datetime',
            'password_reset_attempts' => 'integer',
            'last_signed_in_at' => 'datetime',
            'role' => UserRole::class,
            'is_form_master' => 'boolean',
            'invited_at' => 'datetime',
            'setup_completed_at' => 'datetime',
            'email_verified_at' => 'datetime',
            'password' => 'hashed',
            'gender' => Gender::class,
            'employment_type' => EmploymentType::class,
            'joined_on' => 'date',
            'unavailable_times' => 'array',
            'invitation_expires_at' => 'datetime',
        ];
    }

    /**
     * A person is on the roster from registration; the portal account
     * only exists once she has chosen a password.
     */
    public function hasPortalAccount(): bool
    {
        return $this->password !== null;
    }

    /**
     * Family name first, as registers and report cards print it.
     */
    public function formalName(): string
    {
        return $this->family_name
            ? mb_strtoupper($this->family_name).' '.$this->given_name
            : $this->full_name;
    }

    /**
     * How letters and the staff pages address the person: "Mrs Ngonda".
     */
    public function salutation(): string
    {
        $title = match ($this->gender) {
            Gender::Female => 'Mrs ',
            Gender::Male => 'Mr ',
            default => '',
        };

        return $title.($this->family_name ?? $this->full_name);
    }

    /**
     * Subjects she teaches, in any class.
     *
     * @return BelongsToMany<Subject, $this>
     */
    public function subjects(): BelongsToMany
    {
        return $this->belongsToMany(Subject::class, 'class_subjects', 'staff_id', 'subject_id')
            ->distinct()
            ->orderBy('name');
    }

    /**
     * People whose work is in the classroom.
     *
     * @param  Builder<User>  $query
     */
    public function scopeTeaching(Builder $query): void
    {
        $query->whereIn('role', UserRole::teaching());
    }

    /**
     * Teachers the school pays itself, known as PTA teachers. Teachers
     * the government pays are never among them.
     *
     * @param  Builder<User>  $query
     */
    public function scopePtaTeachers(Builder $query): void
    {
        $query->where('employment_type', EmploymentType::SchoolPaid)->whereIn('role', UserRole::teaching());
    }

    public function isPtaTeacher(): bool
    {
        return $this->employment_type === EmploymentType::SchoolPaid && $this->role->teaches();
    }

    /**
     * What the school has agreed to pay, from each month on.
     *
     * @return HasMany<StaffSalary, $this>
     */
    public function salaries(): HasMany
    {
        return $this->hasMany(StaffSalary::class, 'staff_id');
    }

    /**
     * Periods counted for the months paid by the period.
     *
     * @return HasMany<StaffPayMonth, $this>
     */
    public function payMonths(): HasMany
    {
        return $this->hasMany(StaffPayMonth::class, 'staff_id');
    }

    /**
     * Salary payments made to this person, the cancelled ones included.
     *
     * @return HasMany<StaffPayment, $this>
     */
    public function salaryPayments(): HasMany
    {
        return $this->hasMany(StaffPayment::class, 'staff_id');
    }

    /**
     * Every school on Campus that has a staff account with this person's
     * email, with their role there and where to sign in to it.
     *
     * @return array<int, array{name: string, code: string, role: string, current: bool, login_url: string}>
     */
    public function schoolsOf(): array
    {
        if ($this->is_platform_admin || ! $this->email) {
            return [];
        }

        $host = (string) parse_url((string) config('app.url'), PHP_URL_HOST);

        return User::where('email', $this->email)
            ->whereNotNull('school_id')
            ->with('school:id,name,code,slug')
            ->get()
            ->filter(fn (User $account) => $account->school instanceof School)
            ->sortBy(fn (User $account) => [$account->id !== $this->id, $account->school?->name])
            ->map(fn (User $account) => [
                'name' => (string) $account->school?->name,
                'code' => (string) $account->school?->code,
                'role' => Str::headline($account->role->value),
                'current' => $account->id === $this->id,
                'login_url' => '//'.$account->school?->slug.'.'.$host.'/login',
            ])
            ->values()
            ->all();
    }

    /**
     * Check a password, taking as long for an account that does not
     * exist, so the answer's timing never tells which emails are known.
     */
    public static function passwordMatches(?self $user, string $password): bool
    {
        $known = $user?->password;
        $hash = $known ?: Cache::rememberForever('sign-in-decoy-hash', fn (): string => Hash::make(Str::random(40)));

        return Hash::check($password, $hash) && (bool) $known;
    }

    /**
     * Where wrong passwords for an account are counted: from one address,
     * or from all of them when none is given.
     */
    public static function signInLimit(School $school, string $identifier, ?string $ip = null): string
    {
        return "signin:{$school->id}:".strtolower($identifier).($ip !== null ? "|{$ip}" : '');
    }

    /**
     * End this account's sessions on every device: the remember-me token
     * is replaced, and AuthenticateSession refuses sessions opened with
     * the old password.
     */
    public function forgetDevices(): void
    {
        $this->setRememberToken(Str::random(60));
        $this->save();
    }
}
