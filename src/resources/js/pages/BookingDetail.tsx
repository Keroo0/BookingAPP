import { Head, Link, router } from '@inertiajs/react';
import { Clock3 } from 'lucide-react';
import { StatusBadge, type BookingStatus } from '@/components/booking';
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
    expires_at: string;
};

const rupiah = (amount: number) => 'Rp' + amount.toLocaleString('id-ID');

export default function BookingDetail({ role, booking }: { role: Role; booking: BookingDetailData }) {
    return (
        <Layout role={role} active="courts"
            onNavigate={section => router.visit(section === 'courts' ? '/courts' : section === 'profile' ? '/profile' : '/')}>
            <Head title="Booking dibuat - Icon Futsal" />
            <section className="mx-auto grid max-w-lg gap-4 rounded-2xl border border-border bg-white p-5 shadow-sm sm:p-8">
                <div className="flex items-center justify-between gap-2">
                    <h1 className="text-2xl font-bold tracking-tight">Booking berhasil dibuat</h1>
                    <StatusBadge status={booking.status} />
                </div>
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
                <p className="flex items-center gap-2 rounded-xl bg-warning-light p-3 text-sm text-warning">
                    <Clock3 size={18} aria-hidden />
                    Selesaikan pembayaran DP dalam 10 menit agar booking tidak kedaluwarsa.
                </p>
                <p className="text-xs text-muted-foreground">Kode booking {booking.booking_code}</p>
                <Button asChild variant="ghost">
                    <Link href="/courts">Kembali ke pilihan lapangan</Link>
                </Button>
            </section>
        </Layout>
    );
}
