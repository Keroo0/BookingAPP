import { useEffect, useState } from 'react';
import { Head, Link, router, useRemember } from '@inertiajs/react';
import { CircleAlert, Copy, Landmark } from 'lucide-react';
import { StatusBadge, TimeBanner, type BookingStatus } from '@/components/booking';
import { dateLabel } from '@/components/booking-calendar';
import { Layout, type Role } from '@/components/layout';
import { Button } from '@/components/ui/button';

type BookingDetailData = {
    id: number;
    booking_code: string;
    court: string;
    date: string;
    start_time: string;
    end_time: string;
    duration: number;
    hourly_rate: number;
    total_amount: number;
    dp_amount: number;
    balance: number;
    status: BookingStatus;
    expires_at: string | null;
};

type Account = { bank: string; number: string; holder: string };
type Props = { role: Role; booking: BookingDetailData; serverTime: number; account: Account | null };
const rupiah = (amount: number) => 'Rp' + amount.toLocaleString('id-ID');
const wib = new Intl.DateTimeFormat('id-ID', {
    timeZone: 'Asia/Jakarta', day: 'numeric', month: 'short', hour: '2-digit', minute: '2-digit', second: '2-digit',
});

function useRemainingTime(booking: BookingDetailData, serverTime: number) {
    // Keep the server clock offset when Inertia restores this visit from history.
    const [offset] = useRemember(serverTime - Date.now(), 'payment-clock-' + booking.id + '-' + serverTime);
    const deadline = booking.status === 'pending_payment' && booking.expires_at
        ? Date.parse(booking.expires_at) - offset : 0;
    const [now, setNow] = useState(Date.now);
    const running = deadline > now;

    useEffect(() => {
        if (!running) return;
        const tick = () => setNow(Date.now());
        const timer = window.setInterval(tick, 1000);
        document.addEventListener('visibilitychange', tick);
        return () => {
            window.clearInterval(timer);
            document.removeEventListener('visibilitychange', tick);
        };
    }, [running, deadline]);

    return Math.max(0, Math.ceil((deadline - now) / 1000));
}

function TransferAccount({ account }: { account: Account | null }) {
    const [notice, setNotice] = useState('');

    if (!account) {
        return (
            <div role="alert" className="flex items-start gap-2 rounded-xl bg-danger-light p-4 text-sm text-danger">
                <CircleAlert size={18} className="shrink-0" aria-hidden />
                <p>Rekening tujuan belum diatur. Jangan transfer dulu. Hubungi pengelola Icon Futsal.</p>
            </div>
        );
    }

    async function copyNumber(number: string) {
        try {
            await navigator.clipboard.writeText(number);
            setNotice('Nomor rekening disalin.');
        } catch {
            setNotice('Pilih nomor rekening di atas untuk menyalinnya secara manual.');
        }
    }

    return (
        <section className="grid gap-2 rounded-xl bg-secondary p-4 text-primary-dark">
            <h2 className="flex items-center gap-2 text-sm font-semibold">
                <Landmark size={18} aria-hidden /> Transfer ke {account.bank}
            </h2>
            <div className="flex items-center justify-between gap-2">
                <span className="select-all text-2xl font-bold tabular-nums [overflow-wrap:anywhere]">{account.number}</span>
                <Button type="button" variant="ghost" size="sm" aria-label="Salin nomor rekening"
                    className="shrink-0 bg-white px-2" onClick={() => copyNumber(account.number)}>
                    <Copy size={18} aria-hidden />
                </Button>
            </div>
            <p className="text-sm">Atas nama {account.holder}</p>
            {notice && <p className="text-sm" role="status">{notice}</p>}
        </section>
    );
}

export default function BookingDetail({ role, booking, serverTime, account }: Props) {
    const seconds = useRemainingTime(booking, serverTime);
    const status = booking.status === 'pending_payment' && !seconds ? 'expired' : booking.status;
    const paying = role === 'customer' && status === 'pending_payment';
    const title = paying ? 'Pembayaran DP' : 'Detail booking';

    return (
        <Layout role={role} active="courts"
            onNavigate={section => router.visit(section === 'courts' ? '/courts' : section === 'profile' ? '/profile' : '/')}>
            <Head title={title + ' - Icon Futsal'} />
            <section className="mx-auto grid max-w-lg gap-4 rounded-2xl border border-border bg-white p-5 shadow-sm sm:p-8">
                <div className="flex flex-wrap items-center justify-between gap-2">
                    <div>
                        <h1 className="text-2xl font-bold tracking-tight">{title}</h1>
                        <p className="mt-1 text-sm text-muted-foreground">Kode booking {booking.booking_code}</p>
                    </div>
                    <StatusBadge status={status} />
                </div>
                {paying && <TimeBanner seconds={seconds} />}
                {status === 'expired' && (
                    <p role="alert" className="rounded-xl bg-danger-light p-4 text-sm text-danger">
                        Waktu habis, booking kedaluwarsa. Jangan transfer untuk booking ini.
                    </p>
                )}
                <div>
                    <p className="font-semibold">{booking.court}</p>
                    <p className="text-sm text-muted-foreground">
                        <time dateTime={booking.date}>{dateLabel.format(new Date(booking.date))}</time>
                        {' · '}{booking.start_time.replace(':', '.')}–{booking.end_time.replace(':', '.')} WIB
                        {' · '}{booking.duration} jam
                    </p>
                </div>
                <dl className="grid grid-cols-[1fr_auto] items-baseline gap-2 border-t border-border pt-3 text-sm tabular-nums [&>dd]:text-right [&>dd]:font-semibold">
                    <dt>Total sewa</dt><dd>{rupiah(booking.total_amount)}</dd>
                    <dt className="font-semibold text-primary-dark">DP 30%</dt>
                    <dd className="text-xl text-primary-dark">{rupiah(booking.dp_amount)}</dd>
                    <dt>Sisa di lokasi</dt><dd>{rupiah(booking.balance)}</dd>
                </dl>
                {paying && (
                    <>
                        <TransferAccount account={account} />
                        {account && booking.expires_at && (
                            <p className="text-sm text-muted-foreground">
                                Transfer sesuai nominal DP dan unggah bukti sebelum{' '}
                                <time className="font-semibold text-foreground" dateTime={booking.expires_at}>
                                    {wib.format(new Date(booking.expires_at))} WIB
                                </time>.
                            </p>
                        )}
                    </>
                )}
                <Button asChild variant={status === 'expired' ? 'default' : 'ghost'}>
                    <Link href="/courts">{status === 'expired' ? 'Booking ulang' : 'Kembali ke pilihan lapangan'}</Link>
                </Button>
            </section>
        </Layout>
    );
}
