import { Head, Link, router, useForm } from '@inertiajs/react';
import { Layout } from '@/components/layout';
import { Button } from '@/components/ui/button';
import { StatusBadge, type BookingStatus } from '@/components/booking';

type Money = { dp: number; settlement: number; due: number };
type Transaction = Money & {
    id: number; code: string; customer: string; court: string; date: string;
    duration: number; total: number; status: BookingStatus; payment: string;
};
const rupiah = (value: number) => 'Rp' + value.toLocaleString('id-ID');

export default function Reports({ from, to, rows, summary }: {
    from: string; to: string; rows: Transaction[]; summary: Money & { revenue: number };
}) {
    const form = useForm({ from, to });
    const cards = [
        ['Pendapatan', summary.revenue], ['DP terverifikasi', summary.dp],
        ['Pelunasan', summary.settlement], ['Sisa tagihan', summary.due],
    ] as const;
    return (
        <Layout role="admin" active="reports" onNavigate={key => router.visit(key === 'orders' ? '/admin/bookings' : key === 'verification' ? '/payments/verification' : '/dashboard')}>
            <Head title="Laporan transaksi" />
            <h1 className="text-2xl font-bold">Laporan transaksi</h1>
            <p className="mt-1 text-sm text-muted-foreground">Berdasarkan tanggal bermain (WIB). Pendapatan hanya mencakup pembayaran terverifikasi.</p>
            <form className="my-5 flex flex-wrap items-end gap-3" onSubmit={e => { e.preventDefault(); form.get('/admin/reports'); }}>
                {(['from', 'to'] as const).map(key => (
                    <label key={key} className="grid gap-1 text-sm">
                        {key === 'from' ? 'Dari' : 'Sampai'}
                        <input type="date" required className="rounded-xl border bg-white p-2" min={key === 'to' ? form.data.from : undefined}
                            value={form.data[key]} onChange={e => form.setData(key, e.target.value)} />
                        {form.errors[key] && <span role="alert" className="text-danger">{form.errors[key]}</span>}
                    </label>
                ))}
                <Button type="submit" loading={form.processing}>Tampilkan</Button>
            </form>
            <dl className="grid gap-3 sm:grid-cols-2 lg:grid-cols-4">
                {cards.map(([title, value], i) => (
                    <div key={title} className={'rounded-2xl border p-4 ' + (i ? 'bg-white' : 'bg-primary-dark text-white')}>
                        <dt className="text-sm">{title}</dt>
                        <dd className="mt-2 text-xl font-bold tabular-nums">{rupiah(value)}</dd>
                    </div>
                ))}
            </dl>
            <h2 className="my-4 font-semibold">{rows.length} booking ? {from} ? {to}</h2>
            {!rows.length ? <p>Tidak ada transaksi pada periode ini. Pilih periode lain.</p> : (
                <div className="overflow-x-auto rounded-2xl border bg-white">
                    <table className="w-full whitespace-nowrap text-left text-sm tabular-nums">
                        <thead className="bg-secondary text-primary-dark">
                            <tr>{['Booking', 'Jadwal', 'Status', 'Biaya', 'DP', 'Pelunasan', 'Sisa'].map(label => <th key={label} className="p-3">{label}</th>)}</tr>
                        </thead>
                        <tbody className="divide-y">
                            {rows.map(row => (
                                <tr key={row.id} className="[&>td]:p-3">
                                    <td><Link className="font-semibold text-primary underline" href={'/admin/bookings/' + row.id}>{row.code}</Link><br />{row.customer}</td>
                                    <td>{row.court}<br />{row.date} ? {row.duration} jam</td>
                                    <td><StatusBadge status={row.status} /><p className="mt-1">{row.payment}</p></td>
                                    <td>{rupiah(row.total)}</td><td>{rupiah(row.dp)}</td><td>{rupiah(row.settlement)}</td><td>{rupiah(row.due)}</td>
                                </tr>
                            ))}
                        </tbody>
                    </table>
                </div>
            )}
        </Layout>
    );
}
