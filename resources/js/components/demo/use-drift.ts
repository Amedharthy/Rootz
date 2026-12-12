import { type Metric, type MetricKey } from '@/types/demo';
import { useEffect, useState } from 'react';

const INTERVAL = 4000;

/**
 * Nudge the latest readings every few seconds so the screen looks alive.
 *
 * A reading never drifts across its threshold: a healthy card must not flash a
 * warning, and the one real warning must not flicker off mid-demo.
 */
export function useDrift(metrics: Metric[], latest: Record<MetricKey, number> | null) {
    const [tick, setTick] = useState(0);

    useEffect(() => {
        if (window.matchMedia('(prefers-reduced-motion: reduce)').matches) {
            return;
        }

        const timer = window.setInterval(() => setTick((current) => current + 1), INTERVAL);

        return () => window.clearInterval(timer);
    }, []);

    if (!latest) {
        return null;
    }

    return Object.fromEntries(
        metrics.map((metric, index) => {
            const base = latest[metric.key];
            const value = tick === 0 ? base : base + Math.sin(tick * 1.7 + index * 2) * (metric.max - metric.min) * 0.04;
            const step = 10 ** -metric.decimals;

            if (base > metric.max) {
                return [metric.key, Math.max(metric.max + step, value)];
            }

            if (base < metric.min) {
                return [metric.key, Math.min(metric.min - step, value)];
            }

            return [metric.key, Math.min(metric.max, Math.max(metric.min, value))];
        }),
    ) as Record<MetricKey, number>;
}
