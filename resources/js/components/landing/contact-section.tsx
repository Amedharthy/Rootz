import { type LandingContent } from '@/types/landing';
import { type FormEvent, useId, useRef, useState } from 'react';

/*
 * =============================================================================
 * THIS FORM DOES NOT SEND ANYTHING. IT IS A MOCK.
 * =============================================================================
 * Submitting shows a success state and discards the message. That is carried
 * over deliberately from the source prototype, but it means a real enquiry
 * from a real customer would vanish silently while they believe they have
 * reached you.
 *
 * Wire it up before this page is public. The work is small:
 *   1. POST to a `contact.store` route instead of calling `setSent(true)`.
 *   2. Move the rules below into a FormRequest so validation is enforced
 *      server-side too -- the checks here are a convenience, not a control.
 *   3. Swap `useState` for Inertia's `useForm`, which already tracks
 *      `processing`, `errors` and `wasSuccessful`.
 * =============================================================================
 */

type Field = 'name' | 'email' | 'message';
type Errors = Partial<Record<Field, string>>;

const MIN_MESSAGE_LENGTH = 10;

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

const EMPTY = { name: '', email: '', message: '' };

const FIELD_CLASS =
    'w-full rounded-[10px] border border-[#d9d4c7] bg-field px-3.5 py-3.5 text-[15px] text-ink outline-forest placeholder:text-stone-dim/80';
const LABEL_CLASS = 'mb-1.5 block text-[11px] font-medium tracking-[.16em] text-stone';

export default function ContactSection({ contact }: { contact: LandingContent['contact'] }) {
    const fieldId = useId();
    const [values, setValues] = useState<Record<Field, string>>(EMPTY);
    const [errors, setErrors] = useState<Errors>({});
    const [sent, setSent] = useState(false);
    const confirmationRef = useRef<HTMLDivElement>(null);

    const update = (field: Field) => (event: { target: { value: string } }) => setValues((current) => ({ ...current, [field]: event.target.value }));

    function handleSubmit(event: FormEvent) {
        event.preventDefault();
        const found = validate(values);
        setErrors(found);

        if (Object.keys(found).length > 0) {
            return;
        }

        setSent(true);
        // Move focus to the confirmation so screen reader users are told the
        // form succeeded rather than being left on a button that vanished.
        window.setTimeout(() => confirmationRef.current?.focus(), 0);
    }

    function reset() {
        setValues(EMPTY);
        setErrors({});
        setSent(false);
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
                        <a href={`tel:${contact.phone.replace(/\s/g, '')}`} className="hover:text-tech">
                            {contact.phone}
                        </a>
                        <br />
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
                            onClick={reset}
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
                                placeholder="Ada Reyes"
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
                                placeholder="ada@restaurant.com"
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

                        <button type="submit" className="bg-tech text-forest rounded-full px-4 py-3.5 text-[15px] font-semibold hover:bg-[#cfdd52]">
                            Send message
                        </button>
                    </form>
                )}
            </div>
        </section>
    );
}
