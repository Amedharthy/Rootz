/** Props for the event demo. Mirrors app/Support/Demo/*Presenter.php. */

export type MetricKey = 'ec' | 'ph' | 'air_temp' | 'water_temp' | 'humidity';

export interface Metric {
    key: MetricKey;
    label: string;
    unit: string;
    min: number;
    max: number;
    decimals: number;
}

export interface Series {
    labels: string[];
    values: Record<MetricKey, number[]>;
}

export interface BatchSummary {
    code: string;
    variety: string;
    zone: string;
    plants: number;
    day: number;
    cycleDays: number;
    progress: number;
    status: string;
    statusLabel: string;
    sown: string;
    sownRelative: string;
    harvest: string;
    harvestRelative: string;
    isHarvested: boolean;
    isLocked: boolean;
    allocations: { client: string; percent: number }[];
    bufferPercent: number;
}

export interface BatchEvent {
    id: number;
    type: string;
    description: string;
    actor: string;
    at: string;
    batch?: string;
}

export interface BatchDetail extends BatchSummary {
    seedVariety: string;
    seedLot: string;
    notes: string | null;
    isEditable: boolean;
    nextStatus: { value: string; label: string } | null;
    stages: { value: string; label: string }[];
    placements: { zone: string; from: string; to: string | null }[];
    events: BatchEvent[];
    series: Series;
    harvestRecord: {
        harvestedAt: string;
        totalWeightKg: string;
        averageHeadWeightG: number;
        grade: string;
        rejectCount: number;
        rejectReason: string | null;
    } | null;
    publicUrl: string;
}

export interface FarmAlert {
    id: number;
    title: string;
    zone: string;
    batch: string;
    metric: MetricKey;
    value: string;
    optimal: string;
    openedAt: string;
    acknowledgedAt: string | null;
}

export interface ZoneOverview {
    name: string;
    capacity: number;
    planted: number;
    batches: BatchSummary[];
    latest: Record<MetricKey, number> | null;
    day: Series;
    week: Series;
    events: BatchEvent[];
}

export interface Option {
    id: number;
    name: string;
}

export interface ZoneOption extends Option {
    isChannel: boolean;
    capacity: number;
    free: number;
}

/** A type, not an interface: Inertia's form types only accept the former. */
export type Allocation = {
    client_id: number;
    percent: number | string;
};

export interface Flash {
    message?: string | null;
    order?: { number: string; totalBaisa: number; delivery: string } | null;
}
