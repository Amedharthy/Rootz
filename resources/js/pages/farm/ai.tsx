import DemoShell from '@/components/demo/demo-shell';
import { field, primaryButton } from '@/components/demo/ui';
import { cn } from '@/lib/utils';
import { type FormEvent, useEffect, useRef, useState } from 'react';

const FALLBACK = 'Rootz AI is in development. Try one of the examples above.';

interface Message {
    from: 'visitor' | 'rootz';
    text: string;
}

/** Scripted answers only. Nothing typed here is sent anywhere, not even to our own server. */
export default function RootzAi({ examples }: { examples: { question: string; answer: string }[] }) {
    const [messages, setMessages] = useState<Message[]>([]);
    const [draft, setDraft] = useState('');
    const end = useRef<HTMLDivElement>(null);

    useEffect(() => {
        if (messages.length > 0) {
            end.current?.scrollIntoView({ block: 'end' });
        }
    }, [messages]);

    function ask(question: string, answer: string) {
        setMessages((current) => [...current, { from: 'visitor', text: question }, { from: 'rootz', text: answer }]);
    }

    function submit(event: FormEvent) {
        event.preventDefault();

        if (draft.trim()) {
            ask(draft.trim(), FALLBACK);
            setDraft('');
        }
    }

    return (
        <DemoShell title="Rootz AI preview" user="Operator">
            <div className="mx-auto flex max-w-[760px] flex-col gap-5">
                <header>
                    <h1 className="flex items-center gap-3 text-[28px] leading-tight font-bold">
                        Rootz AI <span className="bg-tech text-forest rounded-full px-3 py-1 text-sm font-semibold">Preview</span>
                    </h1>
                    <p className="text-bone/80 mt-2">
                        A look at how farm questions could be answered. The answers are prepared examples based on the demo data. No AI is running
                        yet.
                    </p>
                </header>

                <div role="group" aria-label="Example questions" className="flex flex-wrap gap-2">
                    {examples.map(({ question, answer }) => (
                        <button
                            key={question}
                            type="button"
                            onClick={() => ask(question, answer)}
                            className="border-bone/30 hover:border-tech min-h-11 rounded-2xl border px-4 py-2 text-left text-[15px]"
                        >
                            {question}
                        </button>
                    ))}
                </div>

                <div role="log" aria-label="Conversation" className="flex min-h-[200px] flex-col gap-3">
                    {messages.map((message, index) => (
                        <p
                            key={index}
                            className={cn(
                                'max-w-[85%] rounded-2xl px-4 py-3 leading-relaxed break-words',
                                message.from === 'visitor' ? 'bg-tech text-forest self-end rounded-br-md' : 'bg-bone/10 self-start rounded-bl-md',
                            )}
                        >
                            <span className="sr-only">{message.from === 'visitor' ? 'You: ' : 'Rootz AI preview: '}</span>
                            {message.text}
                        </p>
                    ))}
                    <div ref={end} className="scroll-mb-28" />
                </div>

                <form onSubmit={submit} className="bg-forest sticky bottom-0 flex gap-2 py-3">
                    <label htmlFor="question" className="sr-only">
                        Your question
                    </label>
                    <input
                        id="question"
                        value={draft}
                        maxLength={300}
                        autoComplete="off"
                        placeholder="Type a question"
                        onChange={(event) => setDraft(event.target.value)}
                        className={cn(field, 'placeholder:text-bone/65')}
                    />
                    <button type="submit" className={primaryButton}>
                        Ask
                    </button>
                </form>
            </div>
        </DemoShell>
    );
}
