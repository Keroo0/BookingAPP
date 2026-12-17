import { useState } from 'react';
import { ChevronLeft, ChevronRight } from 'lucide-react';
import { Button } from '@/components/ui/button';
import { cn } from '@/lib/utils';

// Calendar dates are YYYY-MM-DD in WIB. Use UTC for arithmetic on date-only values.
const monthLabel = new Intl.DateTimeFormat('id-ID', { month: 'long', year: 'numeric', timeZone: 'UTC' });
export const dateLabel = new Intl.DateTimeFormat('id-ID', { dateStyle: 'full', timeZone: 'UTC' });
const weekdays = ['Sen', 'Sel', 'Rab', 'Kam', 'Jum', 'Sab', 'Min'];

function monthStart(date: string, offset = 0) {
    const [year, month] = date.split('-').map(Number);
    return new Date(Date.UTC(year, month - 1 + offset, 1));
}

type Props = {
    today: string;
    selected: string | null;
    onSelect: (date: string) => void;
};

export function BookingCalendar({ today, selected, onSelect }: Props) {
    const [cursor, setCursor] = useState(selected ?? today);
    const visible = cursor < today ? today : cursor;
    const first = monthStart(visible);
    const firstColumn = (first.getUTCDay() + 6) % 7;
    const last = monthStart(visible, 1);
    last.setUTCDate(0);

    function moveMonth(offset: number) {
        setCursor(monthStart(visible, offset).toISOString().slice(0, 10));
    }

    return (
        <section aria-label="Kalender bermain" className="rounded-2xl border border-border bg-white p-2 shadow-sm sm:p-4">
            <div className="flex items-center justify-between gap-2">
                <Button type="button" variant="ghost" size="sm" className="px-2" aria-label="Bulan sebelumnya"
                    disabled={first.getTime() === monthStart(today).getTime()} onClick={() => moveMonth(-1)}>
                    <ChevronLeft size={20} />
                </Button>
                <h3 aria-live="polite" className="text-lg font-semibold">{monthLabel.format(first)}</h3>
                <Button type="button" variant="ghost" size="sm" className="px-2" aria-label="Bulan berikutnya"
                    onClick={() => moveMonth(1)}>
                    <ChevronRight size={20} />
                </Button>
            </div>
            <div className="mt-2 grid grid-cols-7 gap-y-1 text-center tabular-nums">
                {weekdays.map((day, index) => (
                    <span key={day} className={cn('py-2 text-xs font-semibold text-muted-foreground', index >= 5 && 'text-primary-dark')}>
                        {day}
                    </span>
                ))}
                {Array.from({ length: last.getUTCDate() }, (_, index) => {
                    const day = index + 1;
                    const date = new Date(first);
                    date.setUTCDate(day);
                    const iso = date.toISOString().slice(0, 10);
                    return (
                        <button key={iso} type="button" aria-label={dateLabel.format(date)} disabled={iso < today}
                            aria-current={iso === today ? 'date' : undefined} aria-pressed={iso === selected}
                            style={day === 1 ? { gridColumnStart: firstColumn + 1 } : undefined}
                            onClick={() => onSelect(iso)}
                            className={cn('h-11 rounded-xl text-sm font-medium enabled:hover:bg-secondary',
                                'disabled:text-muted-foreground disabled:line-through aria-current:ring-1 aria-current:ring-inset aria-current:ring-primary',
                                'aria-pressed:bg-primary aria-pressed:text-white aria-pressed:enabled:hover:bg-primary-dark')}>
                            {day}
                        </button>
                    );
                })}
            </div>
            <div className="mt-3 flex items-center justify-between border-t border-border pt-2">
                <Button type="button" size="sm" variant="ghost" onClick={() => { setCursor(today); onSelect(today); }}>
                    Hari ini
                </Button>
                <span className="pr-2 text-xs text-muted-foreground">Waktu Indonesia Barat</span>
            </div>
        </section>
    );
}
