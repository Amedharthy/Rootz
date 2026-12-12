import DemoShell from '@/components/demo/demo-shell';
import { band, omr } from '@/components/demo/format';
import { cn } from '@/lib/utils';
import { type BatchSummary, type Flash, type Metric } from '@/types/demo';
import { useForm, usePage } from '@inertiajs/react';
import { Camera, CircleCheck, Minus, Plus, QrCode } from 'lucide-react';
import { type ComponentProps, type FormEvent, useState } from 'react';

type FeaturedBatch = Pick<
    BatchSummary,
    'code' | 'variety' | 'zone' | 'day' | 'cycleDays' | 'progress' | 'statusLabel' | 'sown' | 'sownRelative' | 'harvest' | 'harvestRelative'
> & { readings: (Metric & { value: string })[] };

interface PricedVariety {
    id: number;
    name: string;
    priceBaisa: number;
}

interface PortalProps {
    client: { name: string; account: string };
    today: string;
    nextDelivery: { date: string; relative: string } | null;
    nextRun: string;
    batch: FeaturedBatch | null;
    varieties: PricedVariety[];
    orders: { number: string; date: string; items: string; totalBaisa: number; status: string }[];
    invoices: { number: string; order: string; date: string; amountBaisa: number; status: string }[];
    records: { code: string; variety: string; meta: string }[];
}

const MAX_KG = 100;

const BADGES: Record<string, { label: string; className: string }> = {
    scheduled: { label: 'Scheduled', className: 'bg-tech/35 text-forest' },
    delivered: { label: 'Delivered', className: 'bg-forest/8 text-forest' },
    paid: { label: 'Paid', className: 'bg-forest/8 text-forest' },
    due: { label: 'Due', className: 'bg-alert/12 text-[#8f4014]' },
};

function Card({ className, ...props }: ComponentProps<'section'>) {
    return <section className={cn('border-line min-w-0 rounded-[20px] border bg-white p-5 sm:p-6', className)} {...props} />;
}

function Badge({ status }: { status: string }) {
    const badge = BADGES[status] ?? { label: status, className: 'bg-forest/8' };

    return <span className={cn('rounded-full px-3 py-1 text-[13px] font-semibold', badge.className)}>{badge.label}</span>;
}

export default function Portal({ client, today, nextDelivery, nextRun, batch, varieties, orders, invoices, records }: PortalProps) {
    return (
        <DemoShell title="Client portal" user={client.name} theme="light">
            <header className="mb-6 flex flex-wrap items-end justify-between gap-x-6 gap-y-3">
                <div>
                    <p className="text-stone text-sm">Client portal · account {client.account}</p>
                    <h1 className="text-forest mt-1 text-[clamp(1.625rem,3.4vw,2.25rem)] leading-tight font-bold text-balance">
                        Good morning, {client.name}.
                    </h1>
                </div>
                <p className="text-stone text-[15px]">
                    {today}
                    {nextDelivery && (
                        <span className="text-ink block font-medium">
                            Next delivery {nextDelivery.relative}, {nextDelivery.date}
                        </span>
                    )}
                </p>
            </header>

            <div className="grid items-start gap-4 lg:grid-cols-2">
                {batch ? <BatchCard batch={batch} /> : <Card>No batch is growing for you at the moment.</Card>}
                <OrderForm varieties={varieties} nextRun={nextRun} />
            </div>

            <Card className="mt-4">
                <h2 className="mb-2 text-lg font-bold">Orders and deliveries</h2>
                <ul>
                    {orders.map((order) => (
                        <li
                            key={order.number}
                            className="border-line grid grid-cols-[1fr_auto] items-center gap-x-4 gap-y-1 border-t py-3.5 sm:grid-cols-[6rem_1fr_9rem_7rem_6.5rem]"
                        >
                            <span className="font-semibold tabular-nums">{order.number}</span>
                            <span className="text-stone order-3 col-span-2 sm:order-none sm:col-span-1">{order.items}</span>
                            <span className="text-stone order-4 sm:order-none">{order.date}</span>
                            <span className="order-5 text-right tabular-nums sm:order-none">{omr(order.totalBaisa)}</span>
                            <span className="justify-self-end">
                                <Badge status={order.status} />
                            </span>
                        </li>
                    ))}
                </ul>
            </Card>

            <div className="mt-4 grid items-start gap-4 lg:grid-cols-2">
                <Card>
                    <h2 className="mb-2 text-lg font-bold">Invoices</h2>
                    <ul>
                        {invoices.map((invoice) => (
                            <li key={invoice.number} className="border-line flex items-center gap-x-4 border-t py-3.5">
                                <span className="mr-auto">
                                    <span className="font-semibold tabular-nums">{invoice.number}</span>
                                    <span className="text-stone block text-sm">
                                        {invoice.date} · {invoice.order}
                                    </span>
                                </span>
                                <span className="flex flex-col items-end gap-1 sm:flex-row sm:items-center sm:gap-4">
                                    <span className="tabular-nums">{omr(invoice.amountBaisa)}</span>
                                    <Badge status={invoice.status} />
                                </span>
                            </li>
                        ))}
                    </ul>
                </Card>

                <Card id="records">
                    <h2 className="text-lg font-bold">QR batch records</h2>
                    <p className="text-stone mb-2 text-[15px]">The public record behind the QR code on every case you receive.</p>
                    <ul>
                        {records.map((record) => (
                            <li key={record.code} className="border-line border-t">
                                <a href={`/batch/${record.code}`} className="group flex min-h-16 items-center gap-3.5 py-2.5">
                                    <QrCode className="text-forest size-8 shrink-0" strokeWidth={1.5} aria-hidden />
                                    <span className="min-w-0 flex-1">
                                        <span className="block font-semibold tabular-nums">
                                            {record.code} · {record.variety}
                                        </span>
                                        <span className="text-stone block text-sm">{record.meta}</span>
                                    </span>
                                    <span className="text-forest text-[15px] font-semibold underline-offset-4 group-hover:underline">Open</span>
                                </a>
                            </li>
                        ))}
                    </ul>
                </Card>
            </div>
        </DemoShell>
    );
}

function BatchCard({ batch }: { batch: FeaturedBatch }) {
    return (
        <Card>
            <div className="flex flex-wrap items-center justify-between gap-2">
                <h2 className="text-lg font-bold">
                    {batch.code} · {batch.variety}
                </h2>
                <span className="bg-tech/35 text-forest rounded-full px-3 py-1 text-[13px] font-semibold">{batch.statusLabel}</span>
            </div>

            <p className="mt-5 mb-2 flex items-baseline justify-between tabular-nums">
                <span className="text-forest text-2xl font-bold">
                    Day {batch.day} of {batch.cycleDays}
                </span>
                <span className="text-stone text-[15px]">{batch.progress}%</span>
            </p>
            <div
                role="progressbar"
                aria-label={`${batch.code} growth`}
                aria-valuenow={batch.progress}
                aria-valuemin={0}
                aria-valuemax={100}
                className="bg-line h-2.5 overflow-hidden rounded-full"
            >
                <div className="bg-forest h-full rounded-full" style={{ width: `${batch.progress}%` }} />
            </div>

            <dl className="mt-5 grid grid-cols-2 gap-4 sm:grid-cols-3">
                {[
                    ['Planted', batch.sown, batch.sownRelative],
                    ['Expected harvest', batch.harvest, batch.harvestRelative],
                    ['Grown at', 'Pilot Farm', batch.zone],
                ].map(([label, value, note]) => (
                    <div key={label}>
                        <dt className="text-stone text-sm">{label}</dt>
                        <dd className="font-medium">
                            {value}
                            <span className="text-stone block text-sm font-normal">{note}</span>
                        </dd>
                    </div>
                ))}
            </dl>

            <h3 className="mt-6 mb-2 font-semibold">Latest readings</h3>
            <dl className="border-line divide-line divide-y border-y">
                {batch.readings.map((reading) => (
                    <div key={reading.key} className="flex items-baseline gap-3 py-2">
                        <dt className="mr-auto">{reading.label}</dt>
                        <dd className="text-stone order-2 w-32 text-right text-sm tabular-nums">optimal {band(reading.min, reading.max)}</dd>
                        <dd className="font-semibold tabular-nums">
                            {reading.value} {reading.unit}
                        </dd>
                    </div>
                ))}
            </dl>

            <p className="text-stone mt-4 flex items-center gap-2 text-[15px]">
                <Camera className="size-4 shrink-0" aria-hidden />
                Plant health (camera checks, coming with pilot)
            </p>
        </Card>
    );
}

function OrderForm({ varieties, nextRun }: { varieties: PricedVariety[]; nextRun: string }) {
    const { flash } = usePage<{ flash: Flash }>().props;
    const [dismissed, setDismissed] = useState(false);
    const form = useForm({ items: varieties.map(({ id }) => ({ variety_id: id, kg: 0 })) });

    const kgOf = (id: number) => form.data.items.find((item) => item.variety_id === id)?.kg ?? 0;
    const totalKg = form.data.items.reduce((sum, item) => sum + item.kg, 0);
    const total = varieties.reduce((sum, variety) => sum + kgOf(variety.id) * variety.priceBaisa, 0);
    const error = Object.values(form.errors as Record<string, string>)[0];

    function setKg(id: number, kg: number) {
        const value = Math.max(0, Math.min(MAX_KG, Math.floor(kg) || 0));
        form.setData(
            'items',
            form.data.items.map((item) => (item.variety_id === id ? { ...item, kg: value } : item)),
        );
        form.clearErrors();
    }

    function submit(event: FormEvent) {
        event.preventDefault();

        if (totalKg === 0) {
            form.setError('items', 'Add at least one kilogram to order.');
            return;
        }

        form.post('/client/orders', {
            preserveScroll: true,
            onSuccess: () => {
                form.reset();
                setDismissed(false);
            },
        });
    }

    if (flash?.order && !dismissed) {
        return (
            <Card className="flex flex-col items-center gap-3 py-12 text-center">
                <CircleCheck className="text-forest size-14" strokeWidth={1.5} aria-hidden />
                <h2 className="text-xl font-bold" role="status">
                    Order {flash.order.number} placed
                </h2>
                <p className="text-stone max-w-[320px]">
                    {omr(flash.order.totalBaisa)}, for delivery on {flash.order.delivery}. You can see it in your orders below.
                </p>
                <button
                    type="button"
                    onClick={() => setDismissed(true)}
                    className="border-forest/40 hover:border-forest mt-2 min-h-11 rounded-full border px-6 font-semibold"
                >
                    Place another order
                </button>
            </Card>
        );
    }

    return (
        <Card>
            <h2 className="text-lg font-bold">Place an order</h2>
            <p className="text-stone mb-3 text-[15px]">Next delivery run: {nextRun}</p>

            <form onSubmit={submit} noValidate>
                {varieties.map((variety) => {
                    const kg = kgOf(variety.id);

                    return (
                        <div key={variety.id} className="border-line flex flex-wrap items-center gap-x-4 gap-y-2 border-t py-4">
                            <label htmlFor={`kg-${variety.id}`} className="mr-auto">
                                <span className="block font-semibold">{variety.name}</span>
                                <span className="text-stone text-[15px] tabular-nums">{omr(variety.priceBaisa)} per kg</span>
                            </label>
                            <div className="border-forest/25 bg-field flex items-center rounded-full border p-0.5">
                                <button
                                    type="button"
                                    aria-label={`One kilogram less ${variety.name}`}
                                    disabled={kg === 0}
                                    onClick={() => setKg(variety.id, kg - 1)}
                                    className="hover:bg-line flex size-11 items-center justify-center rounded-full disabled:opacity-40"
                                >
                                    <Minus className="size-4" aria-hidden />
                                </button>
                                <input
                                    id={`kg-${variety.id}`}
                                    inputMode="numeric"
                                    value={kg}
                                    onChange={(event) => setKg(variety.id, Number(event.target.value.replace(/\D/g, '')))}
                                    onFocus={(event) => event.target.select()}
                                    className="h-11 w-10 bg-transparent text-center text-base font-semibold tabular-nums"
                                />
                                <span className="text-stone text-sm">kg</span>
                                <button
                                    type="button"
                                    aria-label={`One kilogram more ${variety.name}`}
                                    disabled={kg === MAX_KG}
                                    onClick={() => setKg(variety.id, kg + 1)}
                                    className="hover:bg-line flex size-11 items-center justify-center rounded-full disabled:opacity-40"
                                >
                                    <Plus className="size-4" aria-hidden />
                                </button>
                            </div>
                            <span className="ml-auto w-24 text-right tabular-nums max-sm:w-full">{omr(kg * variety.priceBaisa)}</span>
                        </div>
                    );
                })}

                <p className="border-line flex justify-between border-t pt-4 text-lg font-bold" aria-live="polite">
                    <span>Total, {totalKg} kg</span>
                    <span className="tabular-nums">{omr(total)}</span>
                </p>
                {error && (
                    <p role="alert" className="text-alert mt-2">
                        {error}
                    </p>
                )}
                <button
                    type="submit"
                    disabled={form.processing}
                    className="bg-tech text-forest mt-4 min-h-12 w-full rounded-full text-base font-semibold hover:bg-[#cfdd52] disabled:opacity-60"
                >
                    {form.processing ? 'Placing order…' : 'Place order'}
                </button>
            </form>
        </Card>
    );
}
