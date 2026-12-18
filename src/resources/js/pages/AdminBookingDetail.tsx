import { ProposalSummary, type Proposal } from '@/components/change-schedule';
import { useState } from 'react';
import { Head, Link, router } from '@inertiajs/react';
import { CircleAlert } from 'lucide-react';
import { StatusBadge, type BookingStatus } from '@/components/booking';
import { dateLabel } from '@/components/booking-calendar';
import { Layout, type Role } from '@/components/layout';
import { Button } from '@/components/ui/button';

type StatusOption = { value: BookingStatus; label: string };

type PaymentRecord = {
    id: number;
    type: string;
    amount: number;
    status: string;
    proof_name: string | null;
    created_at: string | null;
    histories: { status: string; note: string | null; created_at: string | null }[];
};

type AdminBooking = {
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
    status_label: string;
    customer: { id: number; name: string; phone: string; email: string };
    dp_status: string | null;
    settled: boolean;
    reschedule: Proposal | null;
    payments: PaymentRecord[];
};

const rupiah = (amount: number) => 'Rp' + amount.toLocaleString('id-ID');
const stamp = new Intl.DateTimeFormat('id-ID', { dateStyle: 'medium', timeStyle: 'short', timeZone: 'Asia/Jakarta' });
const typeLabel: Record<string, string> = { dp: 'DP', settlement: 'Pelunasan' };
const paymentStatusLabel: Record<string, string> = {
    pending_verification: 'Menunggu verifikasi', verified: 'Terverifikasi', rejected: 'Ditolak',
};

export default function AdminBookingDetail({ role, booking, statuses }: {
    role: Role;
    booking: AdminBooking;
    statuses: StatusOption[];
}) {
    const [status, setStatus] = useState('');
    const [saving, setSaving] = useState(false);
    const [settling, setSettling] = useState(false);
    const [statusError, setStatusError] = useState('');
    const [settlementError, setSettlementError] = useState('');

    function decide(decision: 'approved' | 'rejected') {
        setSaving(true);
        setStatusError('');
        router.post('/admin/bookings/' + booking.id + '/reschedule', { decision }, {
            preserveScroll: true,
            onFinish: () => setSaving(false),
            onError: errors => setStatusError(errors.schedule ?? 'Gagal memproses perubahan jadwal.'),
        });
    }

    function updateStatus() {
        if (!status) return;
        if (status === 'cancelled' && !window.confirm('Batalkan booking ini? DP yang dibayar akan hangus.')) return;
        setSaving(true);
        setStatusError('');
        router.patch('/admin/bookings/' + booking.id + '/status', { status }, {
            preserveScroll: true,
            onSuccess: () => setStatus(''),
            onFinish: () => setSaving(false),
            onError: errors => setStatusError(errors.status ?? 'Gagal memperbarui status.'),
            onHttpException: () => { setStatusError('Gagal memperbarui status.'); return false; },
            onNetworkError: () => setStatusError('Gagal memperbarui status.'),
        });
    }

    function recordSettlement() {
        setSettling(true);
        setSettlementError('');
        router.post('/admin/bookings/' + booking.id + '/settlement', {}, {
            preserveScroll: true,
            onFinish: () => setSettling(false),
            onError: errors => setSettlementError(errors.settlement ?? 'Gagal mencatat pelunasan.'),
            onHttpException: () => { setSettlementError('Gagal mencatat pelunasan.'); return false; },
            onNetworkError: () => setSettlementError('Gagal mencatat pelunasan.'),
        });
    }

    function navigate(section: string) {
        router.visit(section === 'dashboard' ? '/dashboard'
            : section === 'verification' ? '/payments/verification'
                : section === 'orders' ? '/admin/bookings'
                    : section === 'courts' ? '/courts' : '/');
    }

    return (
        <Layout role={role} active="orders" onNavigate={navigate}>
            <Head title={'Detail booking ' + booking.booking_code + ' - Icon Futsal'} />
            <Button asChild variant="ghost" size="sm" className="mb-3">
                <Link href="/admin/bookings">Kembali ke daftar booking</Link>
            </Button>

            <div className="mb-4 flex flex-wrap items-center justify-between gap-2">
                <div>
                    <h1 className="text-2xl font-bold tracking-tight">Detail booking</h1>
                    <p className="mt-1 text-sm text-muted-foreground">Kode booking {booking.booking_code}</p>
                </div>
                <StatusBadge status={booking.status} label={booking.status_label} />
            </div>

            <div className="grid gap-4 lg:grid-cols-2">
                <section className="grid content-start gap-3 rounded-2xl border border-border bg-white p-4 shadow-sm">
                    <h2 className="text-lg font-semibold">Data pelanggan</h2>
                    <dl className="grid grid-cols-[auto_1fr] gap-x-4 gap-y-1 text-sm">
                        <dt className="text-muted-foreground">Nama</dt><dd className="font-semibold">{booking.customer.name}</dd>
                        <dt className="text-muted-foreground">Telepon</dt><dd>{booking.customer.phone}</dd>
                        <dt className="text-muted-foreground">Email</dt><dd className="break-all">{booking.customer.email}</dd>
                    </dl>
                </section>

                <section className="grid content-start gap-3 rounded-2xl border border-border bg-white p-4 shadow-sm">
                    <h2 className="text-lg font-semibold">Jadwal & biaya</h2>
                    <div className="text-sm">
                        <p className="font-semibold">{booking.court}</p>
                        <p className="text-muted-foreground">
                            {dateLabel.format(new Date(booking.date))} · {booking.start_time.replace(':', '.')}–{booking.end_time.replace(':', '.')} WIB · {booking.duration} jam
                        </p>
                    </div>
                    <dl className="grid grid-cols-[1fr_auto] gap-1 border-t border-border pt-2 text-sm tabular-nums [&>dd]:text-right [&>dd]:font-semibold">
                        <dt>Total sewa</dt><dd>{rupiah(booking.total_amount)}</dd>
                        <dt>DP awal</dt><dd>{rupiah(booking.dp_amount)}</dd>
                        <dt>Sisa pembayaran</dt><dd>{rupiah(booking.balance)}</dd>
                        <dt>Status DP</dt><dd>{booking.dp_status ? paymentStatusLabel[booking.dp_status] ?? booking.dp_status : 'Belum ada'}</dd>
                        <dt>Pelunasan</dt><dd>{booking.settled ? 'Sudah dicatat' : 'Belum dicatat'}</dd>
                    </dl>
                </section>

                <section className="grid content-start gap-3 rounded-2xl border border-border bg-white p-4 shadow-sm lg:col-span-2">
                    <h2 className="text-lg font-semibold">Pembayaran</h2>
                    {booking.payments.length === 0 ? (
                        <p className="text-sm text-muted-foreground">Belum ada catatan pembayaran.</p>
                    ) : (
                        <ul className="grid gap-2">
                            {booking.payments.map(payment => (
                                <li key={payment.id} className="grid gap-1 rounded-xl bg-secondary p-3 text-sm text-primary-dark">
                                    <div className="flex flex-wrap items-center justify-between gap-2">
                                        <span className="font-semibold">
                                            {typeLabel[payment.type] ?? payment.type} · {rupiah(payment.amount)}
                                        </span>
                                        <span>{paymentStatusLabel[payment.status] ?? payment.status}</span>
                                    </div>
                                    {payment.proof_name && (
                                        <p className="text-xs">Bukti: {payment.proof_name}</p>
                                    )}
                                    {payment.histories.map((history, index) => (
                                        <p key={index} className="text-xs">
                                            {history.note ?? history.status}
                                            {history.created_at && ' · ' + stamp.format(new Date(history.created_at)) + ' WIB'}
                                        </p>
                                    ))}
                                </li>
                            ))}
                        </ul>
                    )}
                </section>

                <section className="grid content-start gap-3 rounded-2xl border border-border bg-white p-4 shadow-sm lg:col-span-2">
                    <h2 className="text-lg font-semibold">Tindakan admin</h2>

                    {booking.status === 'reschedule_requested' && booking.reschedule && (
                        <div className="grid gap-3">
                            <h3 className="font-semibold">Usulan pengganti untuk {booking.date} ? {booking.start_time} WIB</h3>
                            <ProposalSummary proposal={booking.reschedule} />
                            <div className="flex flex-wrap gap-2">
                                <Button disabled={saving} onClick={() => decide('approved')}>Setujui jadwal</Button>
                                <Button disabled={saving} variant="outline" onClick={() => decide('rejected')}>Tolak pengajuan</Button>
                            </div>
                        </div>
                    )}

                    {booking.status === 'confirmed' && (
                        <div className="grid gap-2">
                            <Button type="button" loading={settling} disabled={booking.settled || settling}
                                onClick={recordSettlement}>
                                {booking.settled ? 'Pelunasan sudah tercatat' : 'Catat pelunasan ' + rupiah(booking.balance)}
                            </Button>
                            {settlementError && (
                                <p role="alert" className="flex items-center gap-2 rounded-xl bg-danger-light p-3 text-sm text-danger">
                                    <CircleAlert size={16} aria-hidden />Gagal mencatat pelunasan. {settlementError}
                                </p>
                            )}
                        </div>
                    )}

                    <div className="grid gap-2 sm:max-w-sm">
                        <label htmlFor="status" className="text-sm font-semibold">Ubah status manual</label>
                        <div className="flex flex-wrap gap-2">
                            <select id="status" value={status} onChange={event => setStatus(event.target.value)}
                                disabled={saving}
                                className="h-11 flex-1 rounded-xl border border-control bg-white px-3 text-sm disabled:bg-border">
                                <option value="">Pilih status</option>
                                {statuses.map(option => (
                                    <option key={option.value} value={option.value}>{option.label}</option>
                                ))}
                            </select>
                            <Button type="button" size="sm" loading={saving} disabled={!status || saving} onClick={updateStatus}>
                                Simpan status
                            </Button>
                        </div>
                        <p className="text-xs text-muted-foreground">
                            Konfirmasi hanya melalui verifikasi DP. Status selesai butuh pelunasan tercatat.
                        </p>
                        {statusError && (
                            <p role="alert" className="flex items-center gap-2 rounded-xl bg-danger-light p-3 text-sm text-danger">
                                <CircleAlert size={16} aria-hidden />Gagal memperbarui status. {statusError}
                            </p>
                        )}
                    </div>
                </section>
            </div>
        </Layout>
    );
}
