import { useEffect, useRef, useState } from 'react';
import { CircleAlert, Clock3 } from 'lucide-react';
import { TimeSlot } from '@/components/booking';
import { BookingSummary, EmptySummary, type CustomerOption } from '@/components/booking-summary';
import { dateLabel } from '@/components/booking-calendar';
import { PageState } from '@/components/page-state';
import { Button } from '@/components/ui/button';
import { buildSlots, endLabel, type Occupancy } from '@/lib/slot-schedule';

export type BookingCourt = {
    id: number;
    name: string;
    opens_at: string;
    closes_at: string;
    weekday_rate: number;
    weekend_rate: number;
};

type Props = {
    court: BookingCourt;
    date: string;
    currentTime: string | null;
    onChooseAnotherDate: () => void;
    customers?: CustomerOption[];
};

const displayHour = (hour: string) => hour.replace(':', '.');

export function PlayingTime({ court, date, currentTime, onChooseAnotherDate, customers = [] }: Props) {
    const [start, setStart] = useState<number | null>(null);
    const [duration, setDuration] = useState(1);
    const [occupancy, setOccupancy] = useState<Occupancy | null>(null);
    const [failed, setFailed] = useState(false);
    const [attempt, setAttempt] = useState(0);
    const [conflict, setConflict] = useState('');
    const notice = useRef<HTMLDivElement>(null);

    function refreshAfterConflict(message: string) {
        setStart(null);
        setDuration(1);
        setConflict(message);
        setOccupancy(null);
        setAttempt(value => value + 1);
    }

    useEffect(() => {
        if (conflict && occupancy) notice.current?.focus();
    }, [conflict, occupancy]);

    useEffect(() => {
        const controller = new AbortController();
        const query = new URLSearchParams({ court_id: String(court.id), date });
        setOccupancy(null);
        setFailed(false);
        fetch('/booking/availability?' + query, {
            signal: controller.signal,
            cache: 'no-store',
            headers: { Accept: 'application/json' },
        }).then(response => {
            if (!response.ok) throw new Error('availability request failed');
            return response.json() as Promise<{ booked: string[] }>;
        }).then(data => setOccupancy({ booked: data.booked, blocked: [] }))
            .catch(() => {
                if (!controller.signal.aborted) setFailed(true);
            });
        return () => controller.abort();
    }, [court.id, date, attempt]);

    if (failed) {
        return (
            <section aria-label="Jam bermain" className="rounded-2xl border border-border bg-white p-5 shadow-sm">
                <PageState state="error" message="Gagal memuat jadwal" action="Coba lagi" onAction={() => setAttempt(attempt + 1)} />
            </section>
        );
    }
    if (!occupancy) {
        return (
            <section aria-label="Jam bermain" className="rounded-2xl border border-border bg-white p-5 shadow-sm">
                <PageState state="loading" />
            </section>
        );
    }

    const day = new Date(date);
    const weekend = [0, 6].includes(day.getUTCDay());
    const rate = weekend ? court.weekend_rate : court.weekday_rate;
    const slots = buildSlots(court, currentTime, occupancy);

    const selectable = start !== null && slots[start]?.state === 'available' ? start : null;
    let maxDuration = 0;
    if (selectable !== null) {
        while (selectable + maxDuration < slots.length && slots[selectable + maxDuration].state === 'available') {
            maxDuration += 1;
        }
    }
    const chosen = selectable === null ? 0 : Math.min(duration, maxDuration);
    const anyAvailable = slots.some(slot => slot.state === 'available');
    const opens = Number(court.opens_at.slice(0, 2));

    function chooseStart(index: number) {
        setConflict('');
        setStart(index);
        setDuration(1);
    }

    function stateFor(index: number) {
        if (slots[index].state !== 'available') return slots[index].state;
        if (selectable !== null && index >= selectable && index < selectable + chosen) return 'selected';

        return 'available';
    }

    return (
        <section className="grid gap-4 rounded-2xl border border-border bg-white p-5 shadow-sm" aria-label="Jam bermain">
            <div aria-live="polite">
                <h2 className="text-lg font-semibold"><time dateTime={date}>{dateLabel.format(day)}</time></h2>
                <p className="mt-1 text-sm text-muted-foreground">{court.name} · Rp{rate.toLocaleString('id-ID')}/jam</p>
            </div>
            {conflict && (
                <div ref={notice} tabIndex={-1} role="alert" className="rounded-xl bg-danger-light p-3 text-sm text-danger">
                    <p className="flex items-start gap-2">
                        <CircleAlert size={18} aria-hidden className="mt-0.5 shrink-0" />
                        {conflict}
                    </p>
                    {anyAvailable && (
                        <Button type="button" variant="ghost" size="sm" className="mt-1" onClick={onChooseAnotherDate}>
                            Pilih tanggal lain
                        </Button>
                    )}
                </div>
            )}
            <div role="group" aria-label="Slot jam bermain" className="grid grid-cols-3 gap-2">
                {slots.map((slot, index) => (
                    <TimeSlot key={slot.hour} time={displayHour(slot.hour)} price={rate}
                        state={stateFor(index)} onSelect={() => chooseStart(index)} />
                ))}
            </div>
            {selectable !== null && (
                <div className="grid gap-3">
                    <p role="status" className="rounded-xl bg-secondary p-3 text-sm font-semibold text-primary-dark">
                        Dipilih {displayHour(slots[selectable].hour)}–{endLabel(opens + selectable + chosen)} WIB ({chosen} jam)
                    </p>
                    <label className="grid gap-2 text-sm font-semibold">
                        <span className="flex items-center gap-2"><Clock3 aria-hidden size={18} /> Durasi bermain</span>
                        <select name="duration" value={chosen} onChange={event => setDuration(Number(event.target.value))}
                            className="h-12 rounded-xl border border-control bg-white px-3 text-base font-normal">
                            {Array.from({ length: maxDuration }, (_, index) => index + 1).map(hours => (
                                <option key={hours} value={hours}>{hours} jam</option>
                            ))}
                        </select>
                    </label>
                </div>
            )}
            {!anyAvailable && (
                <div role="status" className="flex flex-col items-center gap-3 rounded-xl bg-secondary p-4 text-center text-primary-dark">
                    <p className="font-semibold">Tidak ada slot tersedia</p>
                    <Button type="button" variant="ghost" onClick={onChooseAnotherDate}>Pilih tanggal lain</Button>
                </div>
            )}
            {selectable === null ? <EmptySummary /> : (
                <BookingSummary key={selectable + ':' + chosen} court={court} date={date}
                    start={slots[selectable].hour} duration={chosen} onConflict={refreshAfterConflict}
                    customers={customers} />
            )}
        </section>
    );
}
