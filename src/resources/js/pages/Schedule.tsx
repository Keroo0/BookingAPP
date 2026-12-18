import { Head, router, useForm } from '@inertiajs/react';
import { Layout } from '@/components/layout';

type Slot = { court_id: number; start_time: string };
type Court = { id: number; name: string; opens_at: string; closes_at: string; weekday_rate: number; weekend_rate: number };

export default function Schedule({ date, courts, blocks, bookings }: {
    date: string; courts: Court[]; blocks: Slot[]; bookings: (Slot & { end_time: string })[];
}) {
    const form = useForm({ date, start_time: '', blocked: false });

    const rates = useForm({ weekday_rate: courts[0]?.weekday_rate, weekend_rate: courts[0]?.weekend_rate });

    return (
        <Layout role="admin" active="schedule" onNavigate={key => router.visit(key === 'orders' ? '/admin/bookings' : key === 'verification' ? '/payments/verification' : '/dashboard')}>
            <Head title="Jadwal lapangan" />
            <div className="mb-5 flex flex-wrap items-center justify-between gap-3">
                <h1 className="text-2xl font-bold">Jadwal lapangan</h1>
                <input aria-label="Tanggal bermain" type="date" className="rounded-xl border bg-white p-3" value={date}
                    onChange={e => e.target.value && router.get('/admin/schedule', { date: e.target.value })} />
            </div>
            {courts.length > 0 && (
                <form className="mb-5 flex flex-wrap items-end gap-3 rounded-2xl border bg-white p-4"
                    onSubmit={event => { event.preventDefault(); rates.put('/admin/rates', { preserveScroll: true }); }}>
                    <h2 className="w-full font-semibold">Tarif per jam untuk semua lapangan</h2>
                    {(['weekday_rate', 'weekend_rate'] as const).map(key => (
                        <label className="grid gap-1 text-sm" key={key}>
                            {key === 'weekday_rate' ? 'Senin?Jumat (Rp)' : 'Sabtu?Minggu (Rp)'}
                            <input required type="number" min="1000" step="1000" className="rounded-xl border p-2"
                                value={rates.data[key]} onChange={e => rates.setData(key, Number(e.target.value))} />
                            {rates.errors[key] && <span role="alert" className="text-danger">{rates.errors[key]}</span>}
                        </label>
                    ))}
                    <button disabled={rates.processing} className="rounded-xl bg-primary px-4 py-2 text-white">Simpan tarif</button>
                    {rates.recentlySuccessful && <span role="status">Tarif tersimpan.</span>}
                </form>
            )}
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
