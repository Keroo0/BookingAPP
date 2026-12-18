import { ChangeSchedule, type Proposal } from '@/components/change-schedule';
import { useState } from 'react';
import { Head, Link, router } from '@inertiajs/react';
import { BookingCard, type BookingStatus } from '@/components/booking';
import { dateLabel } from '@/components/booking-calendar';
import { Layout, type Role } from '@/components/layout';
import { PageState } from '@/components/page-state';
import { Button } from '@/components/ui/button';

type HistoryBooking = {
    id: number;
    booking_code: string;
    court: string;
    date: string;
    start_time: string;
    end_time: string;
    duration: number;
    total_amount: number;
    dp_amount: number;
    balance: number;
    status: BookingStatus;
    status_label?: string;
    reschedule: Proposal | null;
};

const bookAgain: BookingStatus[] = ['completed', 'cancelled', 'expired', 'no_show'];

export default function BookingHistory({ role, bookings }: { role: Role; bookings: HistoryBooking[] }) {
    const [loading, setLoading] = useState(false);
    const [failed, setFailed] = useState(false);

    function reload() {
        router.reload({
            only: ['bookings'],
            onStart: () => { setLoading(true); setFailed(false); },
            onFinish: () => setLoading(false),
            onError: () => setFailed(true),
            onHttpException: () => { setFailed(true); return false; },
        });
    }

    function navigate(section: string) {
        router.visit(section === 'bookings' ? '/bookings' : section === 'courts' ? '/courts' : section === 'profile' ? '/profile' : '/');
    }

    return (
        <Layout role={role} active="bookings" onNavigate={navigate}>
            <Head title="Riwayat booking - Icon Futsal" />
            <h1 className="text-2xl font-bold tracking-tight">Riwayat booking</h1>
            <p className="mt-1 mb-4 text-muted-foreground">Cek status pesanan dan tindakan berikutnya.</p>

            {failed ? (
                <PageState state="error" message="Gagal memuat riwayat" action="Coba lagi" onAction={reload} />
            ) : loading ? (
                <PageState state="loading" />
            ) : bookings.length === 0 ? (
                <PageState state="empty" message="Belum ada booking" action="Cari lapangan" onAction={() => router.visit('/courts')} />
            ) : (
                <div className="grid gap-4 md:grid-cols-2">
                    {bookings.map(booking => (
                        <BookingCard
                            key={booking.id}
                            court={booking.court}
                            schedule={`${dateLabel.format(new Date(booking.date))} · ${booking.start_time.replace(':', '.')}–${booking.end_time.replace(':', '.')} WIB · ${booking.duration} jam`}
                            status={booking.status}
                            total={booking.total_amount}
                            deposit={booking.dp_amount}
                            code={booking.booking_code}
                        >
                            {(booking.status === 'confirmed' || booking.status === 'reschedule_requested') &&
                                <ChangeSchedule id={booking.id} proposal={booking.reschedule} />}
                            <div className="flex flex-wrap gap-2">
                                {booking.status === 'pending_payment' ? (
                                    <Button asChild size="sm">
                                        <Link href={'/bookings/' + booking.id}>Bayar DP</Link>
                                    </Button>
                                ) : (
                                    <Button asChild variant={bookAgain.includes(booking.status) ? 'outline' : 'default'} size="sm">
                                        <Link href={'/bookings/' + booking.id}>Lihat detail</Link>
                                    </Button>
                                )}
                                {['confirmed', 'reschedule_requested'].includes(booking.status) && (
                                    <Button variant="outline" size="sm" className="text-danger" onClick={() => {
                                        if (!window.confirm('Batalkan booking ' + booking.booking_code + '? DP akan hangus dan tidak dapat dikembalikan.')) return;
                                        router.post('/bookings/' + booking.id + '/cancel', { confirmed: true }, {
                                            preserveScroll: true,
                                            onError: errors => window.alert(errors.status ?? 'Gagal membatalkan booking.'),
                                        });
                                    }}>Batalkan booking</Button>
                                )}
                                {bookAgain.includes(booking.status) && (
                                    <Button asChild size="sm">
                                        <Link href="/courts">Booking ulang</Link>
                                    </Button>
                                )}
                            </div>
                        </BookingCard>
                    ))}
                </div>
            )}
        </Layout>
    );
}
