export type ShiftInput = { opens_at: string; closes_at: string; note?: string };

export type WeeklyDay = { weekday: number; name: string; shifts: ShiftInput[] };

export type OverrideRow = {
    id: number;
    date: string;
    label: string;
    isClosed: boolean;
    note: string | null;
    hours: string[];
};

export type PreviewDay = {
    date: string;
    label: string;
    isToday: boolean;
    isOverride: boolean;
    hours: string[];
    note: string | null;
};

/** Suggest the next shift: starts when the previous one closes, lasts 2 hours. */
export function suggestNextShift(previous?: ShiftInput): ShiftInput {
    if (!previous) return { opens_at: '09:00', closes_at: '12:00', note: '' };
    const [h = 9, m = 0] = previous.closes_at.split(':').map(Number);
    const start = Math.min(h + 1, 21);
    const pad = (n: number) => String(n).padStart(2, '0');
    return { opens_at: `${pad(start)}:${pad(m)}`, closes_at: `${pad(Math.min(start + 2, 23))}:${pad(m)}`, note: '' };
}
