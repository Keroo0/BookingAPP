import { useEffect, useState } from 'react';
import { Head, Link, router } from '@inertiajs/react';
import { EmptySummary } from '@/components/booking-summary';
import { BookingCalendar } from '@/components/booking-calendar';
import { PlayingTime, type BookingCourt } from '@/components/playing-time';
import type { CustomerOption } from '@/components/booking-summary';
import { Layout, type Role } from '@/components/layout';
import { Button } from '@/components/ui/button';

// WIB is UTC+7 year-round, independent of the device's timezone.
function nowInWib() {
    return new Date(Date.now() + 7 * 60 * 60 * 1000).toISOString().slice(0, 16);
}

export default function Booking({ role, court, customers = [] }: { role: Role; court: BookingCourt; customers?: CustomerOption[] }) {
    const [now, setNow] = useState(nowInWib);
    const [selected, setSelected] = useState<string | null>(null);
    const today = now.slice(0, 10);
    const date = selected && selected >= today ? selected : null;

    useEffect(() => {
        const refresh = () => setNow(nowInWib());
        const timer = window.setInterval(refresh, 15_000);
        window.addEventListener('focus', refresh);
        return () => {
            window.clearInterval(timer);
            window.removeEventListener('focus', refresh);
        };
    }, []);

    function selectDate(value: string) {
        const current = nowInWib();
        setNow(current);
        if (value >= current.slice(0, 10)) setSelected(value);
    }

    return (
        <Layout role={role} active="courts"
            onNavigate={section => router.visit(section === 'courts' ? '/courts' : section === 'bookings' ? '/bookings' : section === 'profile' ? '/profile' : section === 'orders' ? '/admin/bookings' : section === 'dashboard' ? '/dashboard' : section === 'verification' ? '/payments/verification' : '/')}>
            <Head title="Pilih tanggal - Icon Futsal" />
            <section className="mx-auto max-w-lg md:max-w-4xl">
                <div className="mb-4 flex flex-wrap items-center justify-between gap-2">
                    <div>
                        <p className="text-sm font-semibold text-primary">{court.name}</p>
                        <h1 className="mt-1 text-2xl font-bold tracking-tight">Pilih tanggal bermain</h1>
                    </div>
                    <Button asChild variant="ghost" size="sm">
                        <Link href="/courts">Ganti lapangan</Link>
                    </Button>
                </div>
                <div className="grid items-start gap-4 md:grid-cols-[1.2fr_1fr]">
                    <BookingCalendar today={today} selected={date} onSelect={selectDate} />
                    {date ? (
                        <PlayingTime key={court.id + ':' + date} court={court} date={date}
                            currentTime={date === today ? now.slice(11) : null}
                            onChooseAnotherDate={() => setSelected(null)} customers={customers} />
                    ) : (
                        <div className="rounded-2xl border border-border bg-white p-5 shadow-sm">
                            <EmptySummary />
                        </div>
                    )}
                </div>
            </section>
        </Layout>
    );
}
