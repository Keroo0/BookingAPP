import { Head, Link, router, useForm } from '@inertiajs/react';
import { Layout } from '@/components/layout';
import { Button } from '@/components/ui/button';
import { StatusBadge, type BookingStatus } from '@/components/booking';

type Customer = { id: number; name: string; phone: string };
type Row = { id: number; booking_code: string; date: string; start_time: string; status: BookingStatus; court: { name: string } };

export default function Customers({ customers, history, selected, search }: {
    customers: Customer[]; history: Row[]; selected: Customer | null; search: string;
}) {
    const form = useForm({ search });
    return (
        <Layout role="admin" active="customers" onNavigate={key => router.visit(key === 'orders' ? '/admin/bookings' : key === 'verification' ? '/payments/verification' : '/dashboard')}>
            <Head title="Pelanggan" />
            <h1 className="mb-4 text-2xl font-bold">Pelanggan</h1>
            <form className="mb-4 flex gap-2" onSubmit={e => { e.preventDefault(); form.get('/admin/customers'); }}>
                <input className="min-w-0 flex-1 rounded-xl border bg-white px-3" aria-label="Nama atau nomor telepon"
                    placeholder="Nama atau nomor telepon" maxLength={100} value={form.data.search} onChange={e => form.setData('search', e.target.value)} />
                <Button loading={form.processing}>Cari</Button>
            </form>
            <div className="grid items-start gap-4 md:grid-cols-[2fr_3fr]">
                <section className="divide-y rounded-2xl border bg-white">
                    {!customers.length && <p className="p-4">Pelanggan tidak ditemukan.</p>}
                    {customers.map(c => (
                        <Link key={c.id} className="flex flex-wrap justify-between gap-2 p-4 aria-current:bg-secondary hover:underline"
                            aria-current={selected?.id === c.id} href="/admin/customers" data={{ customer: c.id, search }}>
                            <strong>{c.name}</strong>{c.phone}
                        </Link>
                    ))}
                </section>
                <section className="order-first rounded-2xl border bg-white p-4 md:order-last">
                    {selected ? <>
                        <h2 className="mb-3 font-semibold">Riwayat {selected.name} ? {selected.phone}</h2>
                        {!history.length && <p>Belum ada booking.</p>}
                        {history.map(b => (
                            <Link key={b.id} href={'/admin/bookings/' + b.id} className="flex flex-wrap items-center justify-between gap-2 border-t py-3 text-sm hover:underline">
                                <span><strong>{b.booking_code}</strong><br />{b.court.name} ? {b.date} ? {b.start_time.slice(0, 5)} WIB</span>
                                <StatusBadge status={b.status} />
                            </Link>
                        ))}
                    </> : <p>Pilih pelanggan untuk melihat riwayat booking.</p>}
                </section>
            </div>
        </Layout>
    );
}
