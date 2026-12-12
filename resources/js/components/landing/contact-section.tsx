import { type LandingContent } from '@/types/landing';
import { router, useForm } from '@inertiajs/react';
import { type FormEvent, useEffect, useId, useRef, useState } from 'react';

type Field = 'name' | 'email' | 'message';
type Errors = Partial<Record<Field, string>>;

const MIN_MESSAGE_LENGTH = 10;
const SEND_FAILED = 'Your message could not be sent. Please try again, or email us directly.';

/** Instant feedback only. App\Http\Requests\ContactRequest is what enforces these. */
function validate(values: Record<Field, string>): Errors {
    const errors: Errors = {};

    if (!values.name.trim()) {
        errors.name = 'Please add your name';
    }

    if (!/^\S+@\S+\.\S+$/.test(values.email)) {
        errors.email = 'Enter a valid email address';
    }

    if (values.message.trim().length < MIN_MESSAGE_LENGTH) {
        errors.message = `Tell us a little more (${MIN_MESSAGE_LENGTH}+ characters)`;
    }

    return errors;
}

const FIELD_CLASS =
    'w-full rounded-[10px] border border-[#d9d4c7] bg-field px-3.5 py-3.5 text-[15px] text-ink outline-forest placeholder:text-stone-dim/80';
const LABEL_CLASS = 'mb-1.5 block text-[11px] font-medium tracking-[.16em] text-stone';

export default function ContactSection({ contact }: { contact: LandingContent['contact'] }) {
    const fieldId = useId();
    // `website` is a honeypot: hidden from people, irresistible to scripts.
    const form = useForm({ name: '', email: '', message: '', website: '' });
    const [sent, setSent] = useState(false);
    const [failure, setFailure] = useState<string | null>(null);
    const confirmationRef = useRef<HTMLDivElement>(null);

    const values = form.data;
    const errors: Errors = form.errors;

    const update = (field: Field) => (event: { target: { value: string } }) => form.setData(field, event.target.value);

    // Move focus to the confirmation so screen reader users are told the form
    // succeeded rather than being left on a button that vanished.
    useEffect(() => {
        if (sent) {
            confirmationRef.current?.focus();
        }
    }, [sent]);

    function handleSubmit(event: FormEvent) {
        event.preventDefault();
        setFailure(null);
        form.clearErrors();

        const found = validate(values);

        if (Object.keys(found).length > 0) {
            Object.entries(found).forEach(([field, message]) => form.setError(field as Field, message));
            return;
        }

        // A dropped connection or an error page from the proxy never reaches
        // onError. Catch both here, so the visitor's text stays on screen.
        const fallBack = (failed: Event) => {
            failed.preventDefault();
            setFailure(SEND_FAILED);
        };
        const stopListening = [router.on('invalid', fallBack), router.on('exception', fallBack)];

        form.post('/contact', {
            preserveScroll: true,
            preserveState: true,
            // Only reached once the mail server has accepted the message.
            onSuccess: () => {
                form.reset();
                setSent(true);
            },
            onError: (serverErrors) => {
                const general = serverErrors as Record<string, string>;
                setFailure(general.contact ?? general.expired ?? null);
            },
            onFinish: () => stopListening.forEach((stop) => stop()),
        });
    }

    function describedBy(field: Field) {
        return errors[field] ? `${fieldId}-${field}-error` : undefined;
    }

    function fieldError(field: Field) {
        if (!errors[field]) {
            return null;
        }

        return (
            <p id={`${fieldId}-${field}-error`} role="alert" className="text-alert mt-1.5 text-[12.5px]">
                {errors[field]}
            </p>
        );
    }

    return (
        <section id="contact" className="mx-auto max-w-[1220px] px-6 pt-14 pb-20">
            <div
                className="bg-forest grid items-center gap-10 rounded-[28px] p-[clamp(1.75rem,5vw,3.5rem)] md:grid-cols-2"
                style={{
                    backgroundImage: 'radial-gradient(600px 300px at 85% 0%, rgba(196,210,53,.14), transparent 70%)',
                }}
            >
                <div className="text-bone">
                    <p className="text-tech mb-4 text-xs font-medium tracking-[.22em]">{contact.eyebrow}</p>
                    <h2 className="mb-4 text-[clamp(1.75rem,3.6vw,2.75rem)] leading-[1.1] font-bold tracking-[-.01em]">{contact.heading}</h2>
                    <p className="text-bone/85 mb-7 max-w-[400px] text-[15.5px] leading-[1.6]">{contact.body}</p>
                    <address className="text-bone/85 text-[13.5px] leading-[2.1] not-italic">
                        <a href={`mailto:${contact.email}`} className="hover:text-tech">
                            {contact.email}
                        </a>
                        <br />
                        {contact.phone && (
                            <>
                                <a href={`tel:${contact.phone.replace(/\s/g, '')}`} className="hover:text-tech">
                                    {contact.phone}
                                </a>
                                <br />
                            </>
                        )}
                        {contact.address}
                    </address>
                </div>

                {sent ? (
                    <div
                        ref={confirmationRef}
                        tabIndex={-1}
                        className="flex flex-col items-center gap-3.5 rounded-[18px] bg-white px-6 py-11 text-center outline-none"
                    >
                        <svg width="52" height="52" viewBox="0 0 52 52" fill="none" aria-hidden>
                            <circle cx="26" cy="26" r="24" stroke="var(--color-tech)" strokeWidth="2.5" />
                            <path d="M16 26.5l7 7L37 20" stroke="var(--color-forest)" strokeWidth="3" strokeLinecap="round" strokeLinejoin="round" />
                        </svg>
                        <p className="text-ink text-[22px] font-bold">Message sent</p>
                        <p className="text-stone max-w-[300px] text-[14.5px] leading-[1.6]">Thanks — we&rsquo;ll reply within one business day.</p>
                        <button
                            type="button"
                            onClick={() => setSent(false)}
                            className="text-ink hover:border-forest hover:text-forest mt-1.5 rounded-full border border-[#d9d4c7] px-5.5 py-2.5 text-[13.5px] font-semibold"
                        >
                            Send another
                        </button>
                    </div>
                ) : (
                    <form noValidate onSubmit={handleSubmit} className="flex flex-col gap-4 rounded-[18px] bg-white p-6.5">
                        <div>
                            <label htmlFor={`${fieldId}-name`} className={LABEL_CLASS}>
                                NAME
                            </label>
                            <input
                                id={`${fieldId}-name`}
                                name="name"
                                autoComplete="name"
                                value={values.name}
                                onChange={update('name')}
                                aria-invalid={Boolean(errors.name)}
                                aria-describedby={describedBy('name')}
                                placeholder="Your name"
                                className={FIELD_CLASS}
                            />
                            {fieldError('name')}
                        </div>

                        <div>
                            <label htmlFor={`${fieldId}-email`} className={LABEL_CLASS}>
                                EMAIL
                            </label>
                            <input
                                id={`${fieldId}-email`}
                                name="email"
                                type="email"
                                autoComplete="email"
                                value={values.email}
                                onChange={update('email')}
                                aria-invalid={Boolean(errors.email)}
                                aria-describedby={describedBy('email')}
                                placeholder="you@example.com"
                                className={FIELD_CLASS}
                            />
                            {fieldError('email')}
                        </div>

                        <div>
                            <label htmlFor={`${fieldId}-message`} className={LABEL_CLASS}>
                                MESSAGE
                            </label>
                            <textarea
                                id={`${fieldId}-message`}
                                name="message"
                                rows={4}
                                value={values.message}
                                onChange={update('message')}
                                aria-invalid={Boolean(errors.message)}
                                aria-describedby={describedBy('message')}
                                placeholder="Tell us what you're growing toward…"
                                className={`${FIELD_CLASS} resize-y`}
                            />
                            {fieldError('message')}
                        </div>

                        <div aria-hidden className="absolute -left-[9999px]">
                            <label htmlFor={`${fieldId}-website`}>Leave this empty</label>
                            <input
                                id={`${fieldId}-website`}
                                name="website"
                                tabIndex={-1}
                                autoComplete="off"
                                value={values.website}
                                onChange={(event) => form.setData('website', event.target.value)}
                            />
                        </div>

                        {failure && (
                            <p role="alert" className="text-alert text-[14.5px]">
                                {failure}{' '}
                                <a href={`mailto:${contact.email}`} className="underline underline-offset-2">
                                    {contact.email}
                                </a>
                            </p>
                        )}

                        <button
                            type="submit"
                            disabled={form.processing}
                            className="bg-tech text-forest rounded-full px-4 py-3.5 text-[15px] font-semibold hover:bg-[#cfdd52] disabled:opacity-60"
                        >
                            {form.processing ? 'Sending…' : 'Send message'}
                        </button>
                    </form>
                )}
            </div>
        </section>
    );
}
