import { useState } from 'react';
import { Head, router } from '@inertiajs/react';
import { StatusBadge, type BookingStatus } from '@/components/booking';
import { Layout, type Role } from '@/components/layout';
import { PageState } from '@/components/page-state';

type Metrics = {
    today: number;
    pending_payment: number;
    pending_verification: number;
    confirmed: number;
};

type CourtSchedule = {
    id: number;
    name: string;
    bookings: {
        id: number;
        booking_code: string;
        customer: string;
        start_time: string;
        end_time: string;
        status: BookingStatus;
        status_label: string;
    }[];
};

const rupiah = (amount: number) => 'Rp' + amount.toLocaleString('id-ID');
const dateLabel = new Intl.DateTimeFormat('id-ID', {
    weekday: 'long', day: 'numeric', month: 'long', year: 'numeric', timeZone: 'UTC',
});

export default function Dashboard({ role, today, metrics, revenue, courts }: {
    role: Role;
    today: string;
    metrics: Metrics;
    revenue: number;
    courts: CourtSchedule[];
}) {
    const [loading, setLoading] = useState(false);
    const [failed, setFailed] = useState(false);

    function reload() {
        router.reload({
            only: ['today', 'metrics', 'revenue', 'courts'],
            onStart: () => { setLoading(true); setFailed(false); },
            onFinish: () => setLoading(false),
            onError: () => setFailed(true),
            onHttpException: () => { setFailed(true); return false; },
        });
    }

    function navigate(section: string) {
        router.visit(section === 'dashboard' ? '/dashboard' : section === 'verification' ? '/payments/verification' : section === 'orders' ? '/admin/bookings' : '/');
    }

    const cards = [
        { label: 'Booking hari ini', value: metrics.today },
        { label: 'Menunggu bayar', value: metrics.pending_payment },
        { label: 'Menunggu verifikasi', value: metrics.pending_verification },
        { label: 'Terkonfirmasi', value: metrics.confirmed },
    ];

    return (
        <Layout role={role} active="dashboard" onNavigate={navigate}>
            <Head title="Dashboard admin - Icon Futsal" />
            <h1 className="text-2xl font-bold tracking-tight">Dashboard admin</h1>
            <p className="mt-1 mb-4 text-muted-foreground capitalize">{dateLabel.format(new Date(today))}</p>

            {failed ? (
                <PageState state="error" message="Gagal memuat dashboard" action="Coba lagi" onAction={reload} />
            ) : loading ? (
                <PageState state="loading" />
            ) : (
                <div className="grid gap-6">
                    <section aria-label="Metrik hari ini" className="grid gap-4 sm:grid-cols-2 lg:grid-cols-4">
                        {cards.map(card => (
                            <div key={card.label} className="rounded-2xl border border-border bg-white p-4 shadow-sm">
                                <p className="text-sm font-medium text-muted-foreground">{card.label}</p>
                                <p className="mt-1 text-3xl font-bold tabular-nums">{card.value}</p>
                            </div>
                        ))}
                    </section>

                    <section aria-label="Pendapatan diterima" className="rounded-2xl border border-border bg-white p-4 shadow-sm">
                        <p className="text-sm font-medium text-muted-foreground">Pendapatan diterima hari ini</p>
                        <p className="mt-1 text-3xl font-bold tabular-nums">{rupiah(revenue)}</p>
                    </section>

                    <section aria-label="Jadwal lapangan hari ini" className="grid gap-4 md:grid-cols-3">
                        {courts.map(court => (
                            <div key={court.id} className="grid content-start gap-3 rounded-2xl border border-border bg-white p-4 shadow-sm">
                                <h2 className="text-lg font-semibold">{court.name}</h2>
                                {court.bookings.length === 0 ? (
                                    <p className="text-sm text-muted-foreground">Belum ada booking hari ini</p>
                                ) : (
                                    <ul className="grid gap-2">
                                        {court.bookings.map(booking => (
                                            <li key={booking.id} className="grid gap-1 rounded-xl bg-secondary p-3 text-sm">
                                                <div className="flex flex-wrap items-center justify-between gap-2">
                                                    <span className="font-semibold tabular-nums">
                                                        {booking.start_time}–{booking.end_time} WIB
                                                    </span>
                                                    <StatusBadge status={booking.status} label={booking.status_label} />
                                                </div>
                                                <p className="text-muted-foreground">{booking.customer}</p>
                                                <p className="text-xs text-muted-foreground">Kode {booking.booking_code}</p>
                                            </li>
                                        ))}
                                    </ul>
                                )}
                            </div>
                        ))}
                    </section>
                </div>
            )}
        </Layout>
    );
}
