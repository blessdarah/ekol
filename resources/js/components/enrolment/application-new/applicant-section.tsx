import { t } from '../../../lib/i18n';
import { DateInput } from '../../date-input';
import {
    ErrorText,
    capsLabelClass,
    fieldInputClass,
    fieldLabelClass,
    Select,
    segmentClass,
} from '../../structure/ui';
import { type NewApplication } from './model';

/** Who is applying, and to which level. */
export function ApplicantSection({
    application,
}: {
    application: NewApplication;
}) {
    const { levels, religions, canSeePrivate, data, setData, errors } =
        application;

    return (
        <section className="flex flex-col gap-[14px]">
            <p className={capsLabelClass}>{t('Applicant')}</p>
            <div className="grid grid-cols-1 gap-4 sm:grid-cols-2">
                <label className={`flex flex-col gap-[6px] ${fieldLabelClass}`}>
                    {t('Surname')}
                    <input
                        type="text"
                        value={data.surname}
                        onChange={(e) => setData('surname', e.target.value)}
                        className={fieldInputClass}
                    />
                    <ErrorText message={errors.surname} />
                </label>
                <label className={`flex flex-col gap-[6px] ${fieldLabelClass}`}>
                    {t('Given names')}
                    <input
                        type="text"
                        value={data.given_names}
                        onChange={(e) => setData('given_names', e.target.value)}
                        className={fieldInputClass}
                    />
                    <ErrorText message={errors.given_names} />
                </label>
                <label className={`flex flex-col gap-[6px] ${fieldLabelClass}`}>
                    {t('Date of birth')}
                    <DateInput
                        value={data.date_of_birth}
                        onChange={(iso) => setData('date_of_birth', iso)}
                    />
                    <ErrorText message={errors.date_of_birth} />
                </label>
                <label className={`flex flex-col gap-[6px] ${fieldLabelClass}`}>
                    {t('Place of birth')}
                    <input
                        type="text"
                        value={data.place_of_birth}
                        onChange={(e) =>
                            setData('place_of_birth', e.target.value)
                        }
                        className={fieldInputClass}
                    />
                    <ErrorText message={errors.place_of_birth} />
                </label>
                <div className="flex flex-col gap-[6px]">
                    <span className={fieldLabelClass}>{t('Gender')}</span>
                    <div
                        role="radiogroup"
                        aria-label={t('Gender')}
                        className="flex gap-2"
                    >
                        {[
                            { value: 'female', label: t('Girl') },
                            { value: 'male', label: t('Boy') },
                        ].map((option) => (
                            <button
                                key={option.value}
                                type="button"
                                role="radio"
                                aria-checked={data.gender === option.value}
                                onClick={() => setData('gender', option.value)}
                                className={segmentClass(
                                    data.gender === option.value,
                                )}
                            >
                                {t(option.label)}
                            </button>
                        ))}
                    </div>
                    <ErrorText message={errors.gender} />
                </div>
                <div className={`flex flex-col gap-[6px] ${fieldLabelClass}`}>
                    {t('Applying to')}
                    <Select
                        value={data.level_id}
                        onChange={(v) => setData('level_id', v)}
                        placeholder={t('Choose a level')}
                        options={levels.map((level) => ({
                            value: level.id,
                            label: level.name,
                        }))}
                    />
                    <ErrorText message={errors.level_id} />
                </div>
                {canSeePrivate && (
                    <>
                        <div
                            className={`flex flex-col gap-[6px] ${fieldLabelClass}`}
                        >
                            {t('Religion')}
                            <Select
                                value={data.religion}
                                onChange={(v) => setData('religion', v)}
                                placeholder={t('Not given')}
                                options={religions.map((religion) => ({
                                    value: religion,
                                    label: religion,
                                }))}
                            />
                            <ErrorText message={errors.religion} />
                        </div>
                        <label
                            className={`flex flex-col gap-[6px] ${fieldLabelClass}`}
                        >
                            {t('Disability or support needed')}
                            <input
                                type="text"
                                value={data.disability}
                                onChange={(e) =>
                                    setData('disability', e.target.value)
                                }
                                placeholder={t('Leave empty for none')}
                                className={fieldInputClass}
                            />
                            <ErrorText message={errors.disability} />
                        </label>
                    </>
                )}
            </div>
        </section>
    );
}
