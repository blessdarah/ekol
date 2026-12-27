<?php

namespace App\Http\Requests\Announcements;

use App\Enums\AnnouncementKind;
use App\Http\Requests\SchoolRequest;
use Carbon\CarbonImmutable;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Validator;

/**
 * An announcement as the form sends it. A draft only needs a title;
 * the rest is asked for when it is published or scheduled.
 */
class SaveAnnouncementRequest extends SchoolRequest
{
    public function authorize(): bool
    {
        return (bool) $this->user()?->can('manage-announcements');
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        $finished = $this->input('intent') !== 'draft';

        return [
            'intent' => ['required', Rule::in(['draft', 'now', 'schedule'])],
            'kind' => ['required', Rule::enum(AnnouncementKind::class)],
            'title' => ['required', 'string', 'max:120'],
            'body' => [$finished ? 'required' : 'nullable', 'string', 'max:5000'],
            'title_fr' => ['nullable', Rule::requiredIf($finished && $this->filled('body_fr')), 'string', 'max:120'],
            'body_fr' => ['nullable', Rule::requiredIf($finished && $this->filled('title_fr')), 'string', 'max:5000'],
            'publish_on' => ['nullable', 'required_if:intent,schedule', 'date_format:Y-m-d'],
            'publish_time' => ['nullable', 'required_if:intent,schedule', 'date_format:H:i'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'title.required' => __('Give the announcement a title.'),
            'body.required' => __('Write what you want to tell teachers.'),
            'title_fr.required' => __('Add the French title, or clear the French text.'),
            'body_fr.required' => __('Add the French text, or clear the French title.'),
            'publish_on.required_if' => __('Choose a date.'),
            'publish_time.required_if' => __('Choose a time.'),
        ];
    }

    /**
     * @return array<int, callable(Validator): void>
     */
    public function after(): array
    {
        return [
            function (Validator $validator): void {
                if ($this->input('intent') === 'schedule' && $validator->errors()->isEmpty() && ! $this->publishAt()?->isFuture()) {
                    $validator->errors()->add('publish_on', __('Choose a time that has not passed yet.'));
                }
            },
        ];
    }

    /**
     * When teachers should see it: null for a draft. The date and time
     * asked for are the school's own.
     */
    public function publishAt(): ?CarbonImmutable
    {
        return match ($this->input('intent')) {
            'now' => CarbonImmutable::now(),
            'schedule' => CarbonImmutable::parse("{$this->input('publish_on')} {$this->input('publish_time')}", $this->school()->timezone)
                ->setTimezone((string) config('app.timezone')),
            default => null,
        };
    }
}
