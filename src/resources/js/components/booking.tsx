import type { ReactNode } from 'react';
import { Timer } from 'lucide-react';
import { cn } from '@/lib/utils';

const neutral = 'bg-border text-foreground';
const waiting = 'bg-warning-light text-warning';
export const statuses = {
    pending_payment: ['Menunggu bayar', waiting],
    pending_verification: ['Menunggu verifikasi', neutral],
    confirmed: ['Terkonfirmasi', 'bg-secondary text-primary-dark'],
    reschedule_requested: ['Reschedule diproses', waiting],
    completed: ['Selesai', neutral],
    cancelled: ['Dibatalkan', neutral],
    expired: ['Kedaluwarsa', neutral],
    no_show: ['Tidak hadir', 'bg-danger-light text-danger'],
} as const;
export type BookingStatus = keyof typeof statuses;
const money = (amount: number) => 'Rp' + amount.toLocaleString('id-ID');

export function StatusBadge({ status, label }: { status: BookingStatus; label?: string }) {
    const [fallback, color] = statuses[status];
    return <span className={cn('inline-block rounded-full px-2.5 py-1 text-xs font-semibold', color)}>{label ?? fallback}</span>;
}

export function TimeBanner({ seconds }: { seconds: number }) {
    const pad = (value: number) => String(value).padStart(2, '0');
    return (
        <div className="flex items-center gap-2 rounded-xl bg-warning-light p-3 text-sm font-semibold text-warning">
            <Timer aria-hidden size={20} />
            {seconds > 0 ? <>Sisa waktu bayar <span role="timer" className="ml-auto tabular-nums">
                {pad(Math.floor(seconds / 60))}:{pad(seconds % 60)}
            </span></> : 'Waktu pembayaran habis'}
        </div>
    );
}

type SlotProps = {
    time: string;
    price: number;
    state: 'available' | 'selected' | 'booked' | 'blocked' | 'past';
    onSelect: () => void;
};

export function TimeSlot({ time, price, state, onSelect }: SlotProps) {
    const labels = { available: money(price), selected: 'Dipilih', booked: 'Terisi', blocked: 'Diblokir', past: 'Lewat' };
    const disabled = state !== 'available' && state !== 'selected';
    return (
        <button type="button" disabled={disabled} aria-pressed={state === 'selected'} onClick={onSelect}
            className="flex h-14 flex-col items-center justify-center rounded-xl border border-control bg-white enabled:hover:border-primary aria-pressed:border-primary aria-pressed:bg-primary aria-pressed:text-white disabled:border-border disabled:bg-border disabled:text-muted-foreground">
            <span className={cn('font-semibold', disabled && 'line-through')}>{time}</span>
            <span className="text-xs font-medium">{labels[state]}</span>
        </button>
    );
}

type Booking = {
    court: string;
    schedule: string;
    status: BookingStatus;
    total: number;
    deposit: number;
    code: string;
    remainingSeconds?: number;
    children?: ReactNode;
};

export function BookingCard({ court, schedule, status, total, deposit, code, remainingSeconds, children }: Booking) {
    return (
        <article className="grid gap-3 rounded-2xl border border-border bg-white p-4 shadow-sm">
            <div className="flex flex-wrap items-center justify-between gap-2">
                <h3 className="text-lg font-semibold">{court}</h3>
                <StatusBadge status={status} />
            </div>
            <p className="text-sm text-muted-foreground">{schedule}</p>
            {status === 'pending_payment' && remainingSeconds !== undefined && <TimeBanner seconds={remainingSeconds} />}
            <dl className="grid grid-cols-[1fr_auto] gap-2 border-t border-border pt-3 text-sm [&>dd]:text-right [&>dd]:font-semibold">
                <dt>Total</dt><dd>{money(total)}</dd>
                <dt>{deposit === Math.round(total * 0.3) ? 'DP 30%' : 'DP awal'}</dt><dd>{money(deposit)}</dd>
                <dt>Bayar di lokasi</dt><dd>{money(total - deposit)}</dd>
            </dl>
            <p className="text-xs text-muted-foreground">Kode booking {code}</p>
            {children}
        </article>
    );
}
