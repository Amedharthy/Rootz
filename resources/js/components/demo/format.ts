/** Both ends of a range at the same precision: "1.4–2.0", but "55–70". */
export function band(min: number, max: number): string {
    const [low, high] = bandEdges(min, max);

    return `${low}–${high}`;
}

export function bandEdges(min: number, max: number): [string, string] {
    const decimals = Number.isInteger(min) && Number.isInteger(max) ? 0 : 1;

    return [min.toFixed(decimals), max.toFixed(decimals)];
}

/** 14700 -> "14.700 OMR". Money travels as whole baisa, so this is the only rounding. */
export function omr(baisa: number): string {
    return `${(baisa / 1000).toFixed(3)} OMR`;
}
