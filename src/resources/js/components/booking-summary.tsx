import { useEffect, useRef, useState } from 'react';
import { useForm } from '@inertiajs/react';
import { ArrowRight, Clock3 } from 'lucide-react';
import { dateLabel } from '@/components/booking-calendar';
import { Button } from '@/components/ui/button';

type Quote = {
    hourly_rate: number;
    total: number;
    deposit: number;
    balance: number;
    end_time: string;
};

type Selection = {
    court: { id: number; name: string };
    date: string;
    start: string;
    duration: number;
    onConflict: (message: string) => void;
};

export type CustomerOption = { id: number; name: string; phone: string };

const rupiah = (value: number) => 'Rp' + value.toLocaleString('id-ID');

export function EmptySummary() {
    return (
        <div className="grid gap-3">
            <p className="text-sm text-muted-foreground">Pilih tanggal dan jam untuk melihat rincian biaya.</p>
            <Button type="button" disabled>Lanjut bayar</Button>
        </div>
    );
}

function PaymentRules() {
    return (
        <div className="grid gap-2 rounded-xl bg-warning-light p-4 text-sm text-warning">
            <p className="flex items-center gap-2 font-semibold"><Clock3 size={18} aria-hidden /> Batas pembayaran 10 menit</p>
            <p>Bayar DP 30% dan unggah bukti dalam 10 menit setelah booking dibuat agar pesanan tidak kedaluwarsa.</p>
            <p>DP hangus jika kamu membatalkan booking yang sudah dikonfirmasi atau terlambat lebih dari 30 menit.</p>
        </div>
    );
}

export function BookingSummary({ court, date, start, duration, onConflict, customers = [] }: Selection & { customers?: CustomerOption[] }) {
    const dialog = useRef<HTMLDialogElement>(null);
    const [quote, setQuote] = useState<Quote | null>(null);
    const [error, setError] = useState('');
    const [attempt, setAttempt] = useState(0);
    const forCustomer = customers.length > 0;
    const form = useForm<{ court_id: number; date: string; start_time: string; duration: number; customer_id?: string }>(
        forCustomer
            ? { court_id: court.id, date, start_time: start, duration, customer_id: '' }
            : { court_id: court.id, date, start_time: start, duration },
    );
    const query = new URLSearchParams({ court_id: String(court.id), date, start_time: start, duration: String(duration) });
    const url = '/booking/quote?' + query;

    function reserve() {
        form.post('/bookings', {
            preserveScroll: true,
            onHttpException: ({ status, data }) => {
                if (status !== 409) return;

                dialog.current?.close();
                onConflict(typeof data === 'object' && typeof data.message === 'string'
                    ? data.message : 'Slot tidak tersedia. Pilih jam atau tanggal lain.');
                return false;
            },
        });
    }

    useEffect(() => {
        const controller = new AbortController();
        async function load() {
            try {
                const response = await fetch(url, { signal: controller.signal, headers: { Accept: 'application/json' } });
                if (!response.ok) {
                    setError(response.status === 422 || response.status === 404
                        ? 'Jadwal tidak lagi tersedia. Pilih lapangan atau jam lain.'
                        : 'Rincian biaya gagal dimuat.');
                    return;
                }
                setQuote(await response.json());
            } catch {
                if (!controller.signal.aborted) setError('Rincian biaya gagal dimuat.');
            }
        }
        load();
        return () => controller.abort();
    }, [url, attempt]);

    if (!quote) {
        return (
            <div className="grid gap-3">
                {error ? (
                    <div role="alert" className="rounded-xl bg-danger-light p-3 text-sm text-danger">
                        <p>{error}</p>
                        <Button type="button" variant="ghost" size="sm" onClick={() => { setError(''); setAttempt(attempt + 1); }}>
                            Coba lagi
                        </Button>
                    </div>
                ) : (
                    <div role="status" className="grid gap-3 motion-safe:animate-pulse">
                        <span className="sr-only">Menghitung biaya</span>
                        <div className="h-8 rounded bg-border" />
                        <div className="h-5 w-2/3 rounded bg-border" />
                    </div>
                )}
                <Button type="button" disabled>Lanjut bayar</Button>
            </div>
        );
    }

    const details = (
        <div className="grid gap-3">
            <div>
                <p className="font-semibold">{court.name} · {dateLabel.format(new Date(date))}</p>
                <p className="text-sm text-muted-foreground">{start}–{quote.end_time} WIB · {duration} jam × {rupiah(quote.hourly_rate)}</p>
            </div>
            <dl className="grid grid-cols-[1fr_auto] items-baseline gap-2 border-t border-border pt-3 text-sm tabular-nums [&>dd]:text-right [&>dd]:font-semibold">
                <dt>Total sewa</dt><dd>{rupiah(quote.total)}</dd>
                <dt className="font-semibold text-primary-dark">DP 30%</dt>
                <dd className="text-xl text-primary-dark">{rupiah(quote.deposit)}</dd>
                <dt>Sisa di lokasi</dt><dd>{rupiah(quote.balance)}</dd>
            </dl>
        </div>
    );

    return (
        <section className="grid gap-4 border-t border-border pt-4">
            <h2 className="text-lg font-semibold">Ringkasan biaya</h2>
            <div aria-live="polite">{details}</div>
            <PaymentRules />
            <Button type="button" onClick={() => dialog.current?.showModal()}>
                Lanjut bayar <ArrowRight aria-hidden size={18} />
            </Button>
            <dialog ref={dialog} aria-labelledby="confirm-title" className="m-auto w-[calc(100%-2rem)] max-w-md rounded-2xl p-5 text-foreground backdrop:bg-black/50">
                <div className="grid gap-4">
                    <h2 id="confirm-title" className="text-xl font-bold">Konfirmasi booking</h2>
                    {details}
                    <PaymentRules />
                    {form.errors.start_time && (
                        <p role="alert" className="rounded-xl bg-danger-light p-3 text-sm text-danger">
                            {form.errors.start_time}
                        </p>
                    )}
                    <p className="text-sm text-muted-foreground">Slot ditahan selama 10 menit setelah booking dibuat.</p>
                    {forCustomer && (
                        <label className="grid gap-1 text-sm font-semibold">
                            Pesan atas nama pelanggan
                            <select value={form.data.customer_id ?? ''} disabled={form.processing}
                                onChange={event => form.setData('customer_id', event.target.value)}
                                aria-invalid={!!form.errors.customer_id}
                                className="h-12 rounded-xl border border-control bg-white px-3 text-base font-normal disabled:bg-border">
                                <option value="">Pilih pelanggan</option>
                                {customers.map(customer => (
                                    <option key={customer.id} value={customer.id}>{customer.name} · {customer.phone}</option>
                                ))}
                            </select>
                            {form.errors.customer_id && (
                                <span role="alert" className="text-sm font-normal text-danger">{form.errors.customer_id}</span>
                            )}
                        </label>
                    )}
                    <Button type="button" loading={form.processing}
                        disabled={forCustomer && !form.data.customer_id} onClick={reserve}>
                        Buat booking
                    </Button>
                    <Button type="button" variant="outline" disabled={form.processing} onClick={() => dialog.current?.close()}>
                        Kembali ke jadwal
                    </Button>
                </div>
            </dialog>
        </section>
    );
}
