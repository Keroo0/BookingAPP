import { Head, router, useForm } from '@inertiajs/react';
import { Layout } from '@/components/layout';

type Slot = { court_id: number; start_time: string };
type Court = { id: number; name: string; opens_at: string; closes_at: string };

export default function Schedule({ date, courts, blocks, bookings }: {
    date: string; courts: Court[]; blocks: Slot[]; bookings: (Slot & { end_time: string })[];
}) {
    const form = useForm({ date, start_time: '', blocked: false });

    return (
        <Layout role="admin" active="schedule" onNavigate={key => router.visit(key === 'orders' ? '/admin/bookings' : key === 'verification' ? '/payments/verification' : '/dashboard')}>
            <Head title="Jadwal lapangan" />
            <div className="mb-5 flex flex-wrap items-center justify-between gap-3">
                <h1 className="text-2xl font-bold">Jadwal lapangan</h1>
                <input aria-label="Tanggal bermain" type="date" className="rounded-xl border bg-white p-3" value={date}
                    onChange={e => e.target.value && router.get('/admin/schedule', { date: e.target.value })} />
            </div>
            <p className="mb-4 text-sm text-muted-foreground">Pilih jam tersedia untuk memblokir satu jam. Pilih jam diblokir untuk membukanya kembali. Semua waktu dalam WIB.</p>
            {form.errors.start_time && <p role="alert" className="text-danger">{form.errors.start_time}</p>}
            <div className="grid gap-4 md:grid-cols-3">
                {courts.map(court => (
                    <section key={court.id} className="rounded-2xl border bg-white p-4">
                        <h2 className="mb-3 font-semibold">{court.name}</h2>
                        <div className="grid grid-cols-2 gap-2 md:grid-cols-1 xl:grid-cols-2">
                            {Array.from({ length: parseInt(court.closes_at) - parseInt(court.opens_at) }, (_, i) => {
                                const time = String(i + parseInt(court.opens_at)).padStart(2, '0') + ':00';
                                const booked = bookings.some(b => b.court_id === court.id && b.start_time <= time + ':00' && b.end_time > time + ':00');
                                const blocked = blocks.some(b => b.court_id === court.id && b.start_time.startsWith(time));
                                return (
                                    <button key={time} disabled={booked || form.processing}
                                        className={'grid rounded-xl p-2 text-sm hover:ring-2 enabled:cursor-pointer ' + (booked ? 'bg-border' : blocked ? 'bg-danger-light text-danger' : 'bg-secondary text-primary-dark')}
                                        onClick={() => { form.transform(() => ({ date, start_time: time, blocked: !blocked })); form.put('/admin/schedule/' + court.id, { preserveScroll: true }); }}>
                                        <strong>{time}</strong>{booked ? 'Dipesan' : blocked ? 'Diblokir' : 'Tersedia'}
                                    </button>
                                );
                            })}
                        </div>
                    </section>
                ))}
            </div>
        </Layout>
    );
}
