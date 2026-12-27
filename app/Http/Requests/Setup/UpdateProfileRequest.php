<?php

namespace App\Http\Requests\Setup;

use App\Enums\SchoolSection;
use App\Http\Requests\SchoolRequest;
use App\Models\Level;
use App\Models\School;
use Closure;
use Illuminate\Validation\Rule;

class UpdateProfileRequest extends SchoolRequest
{
    public function authorize(): bool
    {
        return (bool) $this->user()?->can('manage-setup');
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        // SVGs carry no raster dimensions; the size rule applies to PNGs only.
        $logoRules = ['sometimes', 'file', 'mimes:png,svg', 'max:2048'];

        if ($this->hasFile('logo')
            && strtolower((string) $this->file('logo')->getClientOriginalExtension()) !== 'svg'
        ) {
            $logoRules[] = Rule::dimensions()->minWidth(256)->minHeight(256)->ratio(1);
        }

        return [
            'name' => ['sometimes', 'string', 'max:255'],
            'motto' => ['sometimes', 'nullable', 'string', 'max:120'],
            'code' => ['sometimes', 'string', 'max:255'],
            'ownership' => ['sometimes', Rule::in(School::OWNERSHIP_OPTIONS)],
            'region' => ['sometimes', 'nullable', Rule::in(School::REGIONS)],
            'town' => ['sometimes', 'nullable', 'string', 'max:255'],
            'subsystem' => ['sometimes', 'nullable', Rule::in(School::SUBSYSTEM_OPTIONS)],
            'sections' => ['sometimes', 'required', 'array', $this->keepsSectionsInUse(...)],
            'sections.*' => ['distinct', Rule::enum(SchoolSection::class)],
            'currency' => ['sometimes', 'string', 'size:3'],
            'timezone' => ['sometimes', 'string', 'max:255'],
            'locale' => ['sometimes', Rule::in(array_keys(School::LOCALES))],
            'logo' => $logoRules,
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'sections.required' => __('A school keeps at least one section.'),
        ];
    }

    /**
     * A section can only go once the school has no level left in it.
     */
    protected function keepsSectionsInUse(string $attribute, mixed $value, Closure $fail): void
    {
        $kept = (array) $value;
        $used = Level::where('school_id', $this->school()->id)
            ->get(['id', 'cycle'])
            ->map(fn (Level $level) => $level->cycle->section())
            ->first(fn (SchoolSection $section) => ! in_array($section->value, $kept, true));

        if ($used) {
            $fail(__(':section still has levels, so it cannot be removed.', ['section' => $used->label()]));
        }
    }
}
