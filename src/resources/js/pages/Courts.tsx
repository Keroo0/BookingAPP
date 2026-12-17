import { useState } from 'react';
import { Head, Link, router } from '@inertiajs/react';
import { ArrowRight, Clock3 } from 'lucide-react';
import { Layout, type Role } from '@/components/layout';
import { PageState } from '@/components/page-state';
import { Button } from '@/components/ui/button';

type Court = {
    id: number;
    name: string;
    is_active: boolean;
    opens_at: string;
    closes_at: string;
    weekday_rate: number;
    weekend_rate: number;
};

const money = (amount: number) => 'Rp' + amount.toLocaleString('id-ID');
const hour = (time: string) => time.slice(0, 5).replace(':', '.');

export default function Courts({ role, courts }: { role: Role; courts: Court[] }) {
    const [loading, setLoading] = useState(false);
    const [failed, setFailed] = useState(false);

    function reload() {
        router.reload({
            only: ['courts'],
            onStart: () => { setLoading(true); setFailed(false); },
            onFinish: () => setLoading(false),
            onError: () => setFailed(true),
            onHttpException: () => { setFailed(true); return false; },
        });
    }

    function navigate(section: string) {
        router.visit(section === 'courts' ? '/courts' : section === 'bookings' ? '/bookings' : section === 'profile' ? '/profile' : '/');
    }

    return (
        <Layout role={role} active="courts" onNavigate={navigate}>
            <Head title="Lapangan - Icon Futsal" />
            <h1 className="text-2xl font-bold tracking-tight">Pilih lapangan</h1>
            <p className="mt-1 mb-4 text-muted-foreground">Bandingkan jam operasional dan tarif tiap lapangan.</p>

            {failed ? (
                <PageState state="error" message="Gagal memuat lapangan" action="Coba lagi" onAction={reload} />
            ) : loading ? (
                <PageState state="loading" />
            ) : courts.length === 0 ? (
                <PageState state="empty" message="Belum ada lapangan aktif" action="Muat ulang" onAction={reload} />
            ) : (
                <div className="grid gap-3 md:grid-cols-3">
                    {courts.map(court => (
                        <article key={court.id} className="flex flex-col gap-3 rounded-2xl border border-border bg-white p-4 shadow-sm">
                            <div className="flex items-center justify-between gap-2">
                                <h2 className="text-lg font-semibold">{court.name}</h2>
                                <span className="rounded-full bg-secondary px-2.5 py-1 text-xs font-semibold text-primary-dark">Aktif</span>
                            </div>
                            <p className="flex items-center gap-2 text-sm text-muted-foreground">
                                <Clock3 size={18} aria-hidden />
                                {hour(court.opens_at)}–{hour(court.closes_at)} WIB
                            </p>
                            <dl className="grid grid-cols-[1fr_auto] gap-2 border-t border-border pt-3 text-sm [&>dd]:text-right [&>dd]:font-semibold">
                                <dt>Senin–Jumat</dt><dd>{money(court.weekday_rate)}/jam</dd>
                                <dt>Sabtu–Minggu</dt><dd>{money(court.weekend_rate)}/jam</dd>
                            </dl>
                            <Button asChild className="mt-auto">
                                <Link href={`/booking?court=${court.id}`}>
                                    Pilih lapangan <ArrowRight size={18} aria-hidden />
                                </Link>
                            </Button>
                        </article>
                    ))}
                </div>
            )}
        </Layout>
    );
}
