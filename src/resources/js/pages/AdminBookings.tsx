import { useState } from 'react';
import { Head, Link, router } from '@inertiajs/react';
import { CircleAlert } from 'lucide-react';
import { StatusBadge, type BookingStatus } from '@/components/booking';
import { dateLabel } from '@/components/booking-calendar';
import { Layout, type Role } from '@/components/layout';
import { PageState } from '@/components/page-state';
import { Button } from '@/components/ui/button';
import { Input } from '@/components/ui/input';

type StatusOption = { value: BookingStatus; label: string };

type AdminBooking = {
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
    status_label: string;
    customer: { id: number; name: string; phone: string; email: string };
    dp_status: string | null;
    settled: boolean;
};

type Filters = { status: string; date: string; search: string };

const rupiah = (amount: number) => 'Rp' + amount.toLocaleString('id-ID');

export default function AdminBookings({ role, bookings, filters, statuses, manualStatuses }: {
    role: Role;
    bookings: AdminBooking[];
    filters: Filters;
    statuses: StatusOption[];
    manualStatuses: StatusOption[];
}) {
    const [loading, setLoading] = useState(false);
    const [failed, setFailed] = useState(false);
    const [search, setSearch] = useState(filters.search);
    const [status, setStatus] = useState(filters.status);
    const [date, setDate] = useState(filters.date);
    const [updating, setUpdating] = useState<number | null>(null);
    const [updateError, setUpdateError] = useState('');

    function apply(next: Partial<Filters> = {}) {
        const params: Record<string, string> = {
            status: next.status ?? status,
            date: next.date ?? date,
            search: next.search ?? search,
        };
        const clean = Object.fromEntries(Object.entries(params).filter(([, value]) => value !== ''));
        router.get('/admin/bookings', clean, {
            preserveState: true,
            preserveScroll: true,
            replace: true,
            onStart: () => { setLoading(true); setFailed(false); },
            onFinish: () => setLoading(false),
            onError: () => setFailed(true),
            onHttpException: () => { setFailed(true); return false; },
        });
    }

    function reset() {
        setSearch('');
        setStatus('');
        setDate('');
        apply({ status: '', date: '', search: '' });
    }

    function changeStatus(booking: AdminBooking, target: string) {
        if (!target) return;
        if (target === 'cancelled' && !window.confirm('Batalkan booking ' + booking.booking_code + '? DP yang dibayar akan hangus.')) return;
        setUpdating(booking.id);
        setUpdateError('');
        router.patch('/admin/bookings/' + booking.id + '/status', { status: target }, {
            preserveScroll: true,
            onFinish: () => setUpdating(null),
            onError: errors => setUpdateError(errors.status ?? 'Gagal memperbarui status.'),
            onHttpException: () => { setUpdateError('Gagal memperbarui status.'); return false; },
            onNetworkError: () => setUpdateError('Gagal memperbarui status.'),
        });
    }

    function navigate(section: string) {
        router.visit(section === 'dashboard' ? '/dashboard'
            : section === 'verification' ? '/payments/verification'
                : section === 'orders' ? '/admin/bookings'
                    : section === 'courts' ? '/courts' : '/');
    }

    const hasFilter = filters.status !== '' || filters.date !== '' || filters.search !== '';

    return (
        <Layout role={role} active="orders" onNavigate={navigate}>
            <Head title="Kelola booking - Icon Futsal" />
            <div className="mb-4 flex flex-wrap items-center justify-between gap-2">
                <div>
                    <h1 className="text-2xl font-bold tracking-tight">Kelola booking</h1>
                    <p className="mt-1 text-muted-foreground">Cari pesanan, ubah status, dan catat pelunasan di lokasi.</p>
                </div>
                <Button asChild size="sm">
                    <Link href="/courts">Booking atas nama pelanggan</Link>
                </Button>
            </div>

            <form className="mb-4 grid gap-3 rounded-2xl border border-border bg-white p-4 shadow-sm sm:grid-cols-[1fr_1fr_1fr_auto]"
                onSubmit={event => { event.preventDefault(); apply(); }}>
                <label className="grid gap-1 text-sm font-semibold">
                    Status
                    <select value={status} onChange={event => setStatus(event.target.value)}
                        className="h-12 rounded-xl border border-control bg-white px-3 text-base font-normal">
                        <option value="">Semua status</option>
                        {statuses.map(option => (
                            <option key={option.value} value={option.value}>{option.label}</option>
                        ))}
                    </select>
                </label>
                <Input label="Tanggal" type="date" value={date} onChange={event => setDate(event.target.value)} />
                <Input label="Cari" placeholder="Kode, nama, atau telepon" value={search}
                    onChange={event => setSearch(event.target.value)} />
                <div className="flex items-end gap-2">
                    <Button type="submit" className="flex-1 sm:flex-none">Terapkan</Button>
                    {hasFilter && (
                        <Button type="button" variant="ghost" onClick={reset}>Reset</Button>
                    )}
                </div>
            </form>

            {updateError && (
                <div role="alert" className="mb-4 flex items-center gap-2 rounded-xl bg-danger-light p-3 text-sm text-danger">
                    <CircleAlert size={18} aria-hidden />
                    <span><strong>Gagal memperbarui status.</strong> {updateError}</span>
                </div>
            )}

            {failed ? (
                <PageState state="error" message="Gagal memuat daftar booking" action="Coba lagi" onAction={() => apply()} />
            ) : loading ? (
                <PageState state="loading" />
            ) : bookings.length === 0 ? (
                <PageState state="empty" message={hasFilter ? 'Tidak ada booking yang cocok dengan filter' : 'Belum ada booking'}
                    action={hasFilter ? 'Reset filter' : 'Buat booking'}
                    onAction={hasFilter ? reset : () => router.visit('/courts')} />
            ) : (
                <div className="overflow-x-auto rounded-2xl border border-border bg-white shadow-sm">
                    <table className="w-full min-w-[56rem] text-left text-sm">
                        <thead className="border-b border-border text-xs uppercase text-muted-foreground">
                            <tr>
                                <th className="p-3 font-semibold">Kode</th>
                                <th className="p-3 font-semibold">Pelanggan</th>
                                <th className="p-3 font-semibold">Lapangan & jadwal</th>
                                <th className="p-3 font-semibold">Biaya</th>
                                <th className="p-3 font-semibold">Status</th>
                                <th className="p-3 font-semibold">Aksi</th>
                            </tr>
                        </thead>
                        <tbody>
                            {bookings.map(booking => (
                                <tr key={booking.id} className="border-b border-border last:border-0">
                                    <td className="p-3 font-semibold">{booking.booking_code}</td>
                                    <td className="p-3">
                                        <p className="font-semibold">{booking.customer.name}</p>
                                        <p className="text-xs text-muted-foreground">{booking.customer.phone}</p>
                                    </td>
                                    <td className="p-3">
                                        <p className="font-semibold">{booking.court}</p>
                                        <p className="text-xs text-muted-foreground">
                                            {dateLabel.format(new Date(booking.date))} · {booking.start_time}–{booking.end_time} WIB
                                        </p>
                                    </td>
                                    <td className="p-3 tabular-nums">
                                        <p>{rupiah(booking.total_amount)}</p>
                                        <p className="text-xs text-muted-foreground">
                                            DP {rupiah(booking.dp_amount)} · Sisa {rupiah(booking.balance)}
                                        </p>
                                        <p className="text-xs text-muted-foreground">
                                            {booking.settled ? 'Lunas' : 'Belum lunas'}
                                        </p>
                                    </td>
                                    <td className="p-3">
                                        <StatusBadge status={booking.status} label={booking.status_label} />
                                    </td>
                                    <td className="p-3">
                                        <div className="flex flex-wrap items-center gap-2">
                                            <Button asChild variant="outline" size="sm">
                                                <Link href={'/admin/bookings/' + booking.id}>Detail</Link>
                                            </Button>
                                            <select aria-label={'Ubah status ' + booking.booking_code}
                                                value="" disabled={updating === booking.id}
                                                onChange={event => changeStatus(booking, event.target.value)}
                                                className="h-11 rounded-xl border border-control bg-white px-2 text-sm disabled:bg-border">
                                                <option value="">{updating === booking.id ? 'Memproses...' : 'Ubah status'}</option>
                                                {manualStatuses.map(option => (
                                                    <option key={option.value} value={option.value}>{option.label}</option>
                                                ))}
                                            </select>
                                        </div>
                                    </td>
                                </tr>
                            ))}
                        </tbody>
                    </table>
                </div>
            )}
        </Layout>
    );
}
