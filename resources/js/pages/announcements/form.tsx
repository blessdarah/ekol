import { Head, Link, router, useForm } from '@inertiajs/react';
import { useState } from 'react';
import {
    destroy,
    index,
    show,
    store,
    update,
} from '@/actions/App/Http/Controllers/AnnouncementController';
import { ConfirmDialog } from '../../components/announcements/confirm-dialog';
import {
    KINDS,
    KIND_LABELS,
    type AnnouncementKind,
    type AnnouncementStatus,
} from '../../components/announcements/model';
import { KindLabel, chipClass } from '../../components/announcements/ui';
import { DateInput } from '../../components/date-input';
import { longDate } from '../../components/setup/shared';
import PageHeader from '../../components/shell/page-header';
import {
    ErrorText,
    capsLabelClass,
    fieldInputClass,
    fieldLabelClass,
    outlineButtonClass,
    segmentClass,
    solidButtonClass,
} from '../../components/structure/ui';
import { withAppShell } from '../../layouts/app-layout';
import { t, tChoice } from '../../lib/i18n';

interface FormProps {
    teachers: number;
    today: string;
    announcement: {
        id: string;
        kind: AnnouncementKind;
        status: AnnouncementStatus;
        title: string;
        body: string | null;
        title_fr: string | null;
        body_fr: string | null;
        publish_on: string | null;
        publish_time: string | null;
    } | null;
}

type Intent = 'draft' | 'now' | 'schedule';
type Language = 'en' | 'fr';
type Question = 'send' | 'delete';

const LANGUAGES: { value: Language; label: string }[] = [
    { value: 'en', label: 'English' },
    { value: 'fr', label: 'Français' },
];

function AnnouncementForm({ teachers, today, announcement }: FormProps) {
    const published = announcement?.status === 'published';
    const scheduled = announcement?.status === 'scheduled';
    const [language, setLanguage] = useState<Language>('en');
    const [later, setLater] = useState(scheduled);
    const [question, setQuestion] = useState<Question | null>(null);
    const [deleting, setDeleting] = useState(false);
    const form = useForm({
        kind: announcement?.kind ?? ('general' as AnnouncementKind),
        title: announcement?.title ?? '',
        body: announcement?.body ?? '',
        title_fr: announcement?.title_fr ?? '',
        body_fr: announcement?.body_fr ?? '',
        publish_on: scheduled ? (announcement.publish_on ?? '') : '',
        publish_time: scheduled ? (announcement.publish_time ?? '') : '07:00',
    });
    const { data, processing } = form;
    const errors: Partial<Record<string, string>> = form.errors;
    const french = language === 'fr';
    const titleField = french ? 'title_fr' : 'title';
    const bodyField = french ? 'body_fr' : 'body';
    const goesOut: Intent = later ? 'schedule' : 'now';
    const back = published ? show.url(announcement.id) : index.url();

    /** An error has said its piece once the field it is about changes. */
    function setData(field: keyof typeof data, value: string) {
        form.setData(field, value);
        form.clearErrors(field);
    }

    function send(intent: Intent) {
        form.transform((values) => ({ ...values, intent }));
        form.submit(announcement ? update(announcement.id) : store(), {
            onError: (found) => {
                if (found.title || found.body) {
                    setLanguage('en');
                } else if (found.title_fr || found.body_fr) {
                    setLanguage('fr');
                }
            },
            onFinish: () => setQuestion(null),
        });
    }

    return (
        <>
            <form
                className="flex flex-col gap-6"
                onSubmit={(event) => {
                    event.preventDefault();

                    if (published) {
                        send('now');
                    } else {
                        setQuestion('send');
                    }
                }}
            >
                <Head
                    title={
                        announcement
                            ? t('Edit announcement')
                            : t('New announcement')
                    }
                />
                <PageHeader
                    root={{ label: t('Announcements'), href: index.url() }}
                    trail={[
                        {
                            label: announcement
                                ? announcement.title
                                : t('New announcement'),
                        },
                    ]}
                    title={
                        announcement
                            ? t('Edit announcement')
                            : t('New announcement')
                    }
                    sub={
                        published
                            ? t(
                                  'Teachers can already see this. They get the new text as soon as you save.',
                              )
                            : tChoice(
                                  '{0} No teacher is registered yet, so nobody will see it for now.|{1} It goes to the :count teacher of the school.|[2,*] It goes to all :count teachers of the school.',
                                  teachers,
                              )
                    }
                    action={
                        <>
                            {announcement?.status === 'draft' && (
                                <button
                                    type="button"
                                    disabled={processing}
                                    onClick={() => setQuestion('delete')}
                                    className={`${outlineButtonClass} text-danger!`}
                                >
                                    {t('Delete')}
                                </button>
                            )}
                            <Link href={back} className={outlineButtonClass}>
                                {t('Cancel')}
                            </Link>
                            {!published && (
                                <button
                                    type="button"
                                    disabled={processing}
                                    onClick={() => send('draft')}
                                    className={outlineButtonClass}
                                >
                                    {scheduled
                                        ? t('Move to drafts')
                                        : t('Save draft')}
                                </button>
                            )}
                            <button
                                type="submit"
                                disabled={processing}
                                className={solidButtonClass}
                            >
                                {published
                                    ? t('Save changes')
                                    : later
                                      ? t('Schedule')
                                      : t('Publish now')}
                            </button>
                        </>
                    }
                />
                <ErrorText message={errors.intent} />

                <div className="flex flex-col gap-8 border-t border-solid border-border pt-6 lg:flex-row">
                    <div className="flex min-w-0 flex-1 flex-col gap-6">
                        <div className="flex flex-col gap-2">
                            <span className={fieldLabelClass}>
                                {t('Kind of announcement')}
                            </span>
                            <div
                                role="radiogroup"
                                aria-label={t('Kind of announcement')}
                                className="flex flex-wrap gap-2"
                            >
                                {KINDS.map((kind) => (
                                    <button
                                        key={kind}
                                        type="button"
                                        role="radio"
                                        aria-checked={data.kind === kind}
                                        onClick={() => setData('kind', kind)}
                                        className={chipClass(
                                            data.kind === kind,
                                            kind === 'urgent',
                                        )}
                                    >
                                        {t(KIND_LABELS[kind])}
                                    </button>
                                ))}
                            </div>
                            <ErrorText message={errors.kind} />
                        </div>

                        <div className="flex flex-col gap-4">
                            <div className="flex flex-wrap items-center justify-between gap-x-4 gap-y-1 border-b border-solid border-border">
                                <div className="flex">
                                    {LANGUAGES.map((option) => (
                                        <button
                                            key={option.value}
                                            type="button"
                                            aria-pressed={
                                                language === option.value
                                            }
                                            onClick={() =>
                                                setLanguage(option.value)
                                            }
                                            className={`-mb-px flex h-10 items-center border-b-2 border-solid px-4 text-[13px] ${language === option.value ? 'border-primary font-semibold text-primary' : 'border-transparent font-medium text-text-muted hover:text-text'}`}
                                        >
                                            {option.label}
                                        </button>
                                    ))}
                                </div>
                                <span className="pb-2 text-[12px] leading-4 text-text-muted sm:pb-0">
                                    {t(
                                        'French is optional. Without it, everyone reads the English.',
                                    )}
                                </span>
                            </div>

                            <div className="flex flex-col gap-2">
                                <label
                                    htmlFor="announcement-title"
                                    className={fieldLabelClass}
                                >
                                    {french ? t('Title in French') : t('Title')}
                                </label>
                                <input
                                    id="announcement-title"
                                    lang={language}
                                    type="text"
                                    maxLength={120}
                                    autoComplete="off"
                                    aria-invalid={Boolean(errors[titleField])}
                                    value={data[titleField]}
                                    onChange={(event) =>
                                        setData(titleField, event.target.value)
                                    }
                                    className={`${fieldInputClass} ${errors[titleField] ? 'border-danger' : ''}`}
                                />
                                <ErrorText message={errors[titleField]} />
                            </div>

                            <div className="flex flex-col gap-2">
                                <label
                                    htmlFor="announcement-body"
                                    className={fieldLabelClass}
                                >
                                    {french ? t('Text in French') : t('Text')}
                                </label>
                                <textarea
                                    id="announcement-body"
                                    lang={language}
                                    rows={8}
                                    maxLength={5000}
                                    aria-invalid={Boolean(errors[bodyField])}
                                    value={data[bodyField]}
                                    onChange={(event) =>
                                        setData(bodyField, event.target.value)
                                    }
                                    className={`w-full rounded-md border border-solid bg-white px-3 py-2 text-[14px] leading-6 font-normal text-text outline-none focus:border-primary ${errors[bodyField] ? 'border-danger' : 'border-border'}`}
                                />
                                <ErrorText message={errors[bodyField]} />
                            </div>
                        </div>

                        {!published && (
                            <div className="flex flex-col gap-3">
                                <span className={fieldLabelClass}>
                                    {t('When teachers see it')}
                                </span>
                                <div
                                    role="radiogroup"
                                    aria-label={t('When teachers see it')}
                                    className="flex gap-2"
                                >
                                    {[false, true].map((value) => (
                                        <button
                                            key={String(value)}
                                            type="button"
                                            role="radio"
                                            aria-checked={later === value}
                                            onClick={() => {
                                                setLater(value);
                                                form.clearErrors(
                                                    'publish_on',
                                                    'publish_time',
                                                );
                                            }}
                                            className={segmentClass(
                                                later === value,
                                            )}
                                        >
                                            {value
                                                ? t('At a chosen time')
                                                : t('As soon as I publish')}
                                        </button>
                                    ))}
                                </div>
                                {later && (
                                    <div className="flex flex-col gap-4 sm:flex-row">
                                        <div className="flex min-w-0 flex-1 flex-col gap-2">
                                            <span className={fieldLabelClass}>
                                                {t('Date')}
                                            </span>
                                            <DateInput
                                                aria-label={t('Date')}
                                                value={data.publish_on}
                                                min={today}
                                                onChange={(day) =>
                                                    setData('publish_on', day)
                                                }
                                            />
                                            <ErrorText
                                                message={errors.publish_on}
                                            />
                                        </div>
                                        <div className="flex min-w-0 flex-1 flex-col gap-2">
                                            <label
                                                htmlFor="announcement-time"
                                                className={fieldLabelClass}
                                            >
                                                {t('Time')}
                                            </label>
                                            <input
                                                id="announcement-time"
                                                type="time"
                                                value={data.publish_time}
                                                onChange={(event) =>
                                                    setData(
                                                        'publish_time',
                                                        event.target.value,
                                                    )
                                                }
                                                className={fieldInputClass}
                                            />
                                            <ErrorText
                                                message={errors.publish_time}
                                            />
                                        </div>
                                    </div>
                                )}
                            </div>
                        )}
                    </div>

                    <aside className="flex flex-col gap-3 border-solid border-border lg:w-[320px] lg:shrink-0 lg:border-l lg:pl-6">
                        <h2 className={capsLabelClass}>
                            {t('How a teacher sees it')}
                        </h2>
                        <div className="flex flex-col gap-2 rounded-lg border border-solid border-border bg-surface p-4">
                            <span className="text-[12px] leading-4 text-text-muted">
                                <KindLabel kind={data.kind} />
                            </span>
                            <p
                                lang={language}
                                className="text-[15px] leading-5 font-semibold break-words text-text"
                            >
                                {data[titleField] ||
                                    (french
                                        ? t('Title in French')
                                        : t('Title'))}
                            </p>
                            <p
                                lang={language}
                                className="text-[13px] leading-5 break-words whitespace-pre-line text-text"
                            >
                                {data[bodyField] ||
                                    t('The text will show here as you write.')}
                            </p>
                        </div>
                    </aside>
                </div>
            </form>
            {question === 'send' && (
                <ConfirmDialog
                    title={
                        later
                            ? t('Schedule this announcement?')
                            : t('Publish this announcement?')
                    }
                    confirmLabel={later ? t('Schedule') : t('Publish now')}
                    busy={processing}
                    onClose={() => setQuestion(null)}
                    onConfirm={() => send(goesOut)}
                >
                    {later && data.publish_on
                        ? t(
                              'Teachers see it on :date at :time. Until then you can edit it, publish it straight away or move it back to drafts.',
                              {
                                  date: longDate(data.publish_on),
                                  time: data.publish_time,
                              },
                          )
                        : later
                          ? t('Teachers see it at the time you choose.')
                          : t(
                                'Teachers see it straight away. You can still correct the text or delete it afterwards.',
                            )}
                </ConfirmDialog>
            )}
            {announcement && question === 'delete' && (
                <ConfirmDialog
                    title={t('Delete this announcement?')}
                    confirmLabel={t('Delete')}
                    danger
                    busy={deleting}
                    onClose={() => setQuestion(null)}
                    onConfirm={() =>
                        router.delete(destroy.url(announcement.id), {
                            onStart: () => setDeleting(true),
                            onFinish: () => setDeleting(false),
                        })
                    }
                >
                    {t('Teachers will never see it. This cannot be undone.')}
                </ConfirmDialog>
            )}
        </>
    );
}

export default withAppShell(AnnouncementForm);
