import { Clock3 } from 'lucide-react';
import { dateLabel } from '@/components/booking-calendar';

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
};

export function PlayingTime({ court, date, currentTime }: Props) {
    const day = new Date(date);
    const weekend = [0, 6].includes(day.getUTCDay());
    const rate = weekend ? court.weekend_rate : court.weekday_rate;
    const start = Number(court.opens_at.slice(0, 2));
    const end = Number(court.closes_at.slice(0, 2));
    const hours = Array.from({ length: end - start }, (_, index) => String(start + index).padStart(2, '0') + ':00')
        .filter(hour => !currentTime || hour > currentTime);

    return (
        <section className="grid gap-4 rounded-2xl border border-border bg-white p-5 shadow-sm" aria-label="Jam bermain">
            <div aria-live="polite">
                <h2 className="text-lg font-semibold"><time dateTime={date}>{dateLabel.format(day)}</time></h2>
                <p className="mt-1 text-sm text-muted-foreground">{court.name} · Rp{rate.toLocaleString('id-ID')}/jam</p>
            </div>
            {hours.length ? (
                <label className="grid gap-2 text-sm font-semibold">
                    <span className="flex items-center gap-2"><Clock3 aria-hidden size={18} /> Jam mulai (WIB)</span>
                    <select name="start_time" defaultValue="" className="h-12 rounded-xl border border-control bg-white px-3 text-base font-normal">
                        <option value="" disabled>Pilih jam mulai</option>
                        {hours.map(hour => <option key={hour} value={hour}>{hour.replace(':', '.')}</option>)}
                    </select>
                    <span className="font-normal text-muted-foreground">Jam sesuai waktu operasional. Ketersediaan belum diperiksa.</span>
                </label>
            ) : (
                <p role="status" className="text-sm text-muted-foreground">Jam bermain hari ini sudah lewat. Pilih tanggal lain.</p>
            )}
        </section>
    );
}
