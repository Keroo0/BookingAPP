import { useEffect, useRef, useState } from 'react';
import { Head, router } from '@inertiajs/react';
import { CircleAlert, FileText } from 'lucide-react';
import { BookingCard, type BookingStatus } from '@/components/booking';
import { dateLabel } from '@/components/booking-calendar';
import { Layout, type Role } from '@/components/layout';
import { PageState } from '@/components/page-state';
import { Button } from '@/components/ui/button';

type History = { status: string; note: string | null; created_at: string | null };

type QueuePayment = {
    id: number;
    amount: number;
    proof_name: string;
    proof_mime: string;
    proof_size: number;
    proof_url: string;
    uploaded_at: string | null;
    histories: History[];
    booking: {
        id: number;
        booking_code: string;
        customer: string;
        phone: string;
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
    };
};

const uploadedAt = new Intl.DateTimeFormat('id-ID', {
    dateStyle: 'medium', timeStyle: 'short', timeZone: 'Asia/Jakarta',
});
const sizeLabel = (bytes: number) => bytes >= 1024 * 1024
    ? (bytes / 1024 / 1024).toFixed(1) + ' MB' : Math.ceil(bytes / 1024) + ' KB';

export default function PaymentVerification({ role, payments }: { role: Role; payments: QueuePayment[] }) {
    const dialog = useRef<HTMLDialogElement>(null);
    const [preview, setPreview] = useState<QueuePayment | null>(null);
    const [proofFailed, setProofFailed] = useState(false);
    const [loading, setLoading] = useState(false);
    const [failed, setFailed] = useState(false);
    const [processing, setProcessing] = useState<number | null>(null);
    const [actionFailed, setActionFailed] = useState<number | null>(null);

    useEffect(() => {
        if (!preview) return;
        setProofFailed(false);
        dialog.current?.showModal();
    }, [preview]);

    function reload() {
        router.reload({
            only: ['payments'],
            onStart: () => { setLoading(true); setFailed(false); },
            onFinish: () => setLoading(false),
            onError: () => setFailed(true),
            onHttpException: () => { setFailed(true); return false; },
        });
    }

    function navigate(section: string) {
        router.visit(section === 'verification' ? '/payments/verification' : section === 'dashboard' ? '/dashboard' : section === 'orders' ? '/admin/bookings' : '/');
    }

    function decide(payment: QueuePayment, decision: 'approve' | 'reject') {
        setProcessing(payment.id);
        setActionFailed(null);
        router.post('/payments/' + payment.id + '/' + decision, {}, {
            preserveScroll: true,
            onFinish: () => setProcessing(null),
            onError: () => setActionFailed(payment.id),
            onHttpException: () => { setActionFailed(payment.id); return false; },
            onNetworkError: () => setActionFailed(payment.id),
        });
    }

    return (
        <Layout role={role} active="verification" onNavigate={navigate}>
            <Head title="Verifikasi pembayaran - Icon Futsal" />
            <h1 className="text-2xl font-bold tracking-tight">Verifikasi pembayaran DP</h1>
            <p className="mt-1 mb-4 text-muted-foreground">Tinjau bukti transfer dan putuskan pembayaran booking.</p>

            {failed ? (
                <PageState state="error" message="Gagal memuat antrean verifikasi" action="Coba lagi" onAction={reload} />
            ) : loading ? (
                <PageState state="loading" />
            ) : payments.length === 0 ? (
                <PageState state="empty" message="Tidak ada bukti menunggu verifikasi" action="Muat ulang" onAction={reload} />
            ) : (
                <div className="grid gap-4 md:grid-cols-2">
                    {payments.map(payment => {
                        const booking = payment.booking;
                        const busy = processing === payment.id;
                        return (
                            <BookingCard
                                key={payment.id}
                                court={booking.court}
                                schedule={`${booking.customer} · ${dateLabel.format(new Date(booking.date))} · ${booking.start_time.replace(':', '.')}–${booking.end_time.replace(':', '.')} WIB · ${booking.duration} jam`}
                                status={booking.status}
                                total={booking.total_amount}
                                deposit={booking.dp_amount}
                                code={booking.booking_code}
                            >
                                <div className="grid gap-3">
                                    <div className="flex flex-wrap items-center justify-between gap-2 rounded-xl bg-secondary p-3 text-sm text-primary-dark">
                                        <span className="flex items-center gap-2 break-all font-semibold">
                                            <FileText size={18} className="shrink-0" aria-hidden />
                                            {payment.proof_name}
                                        </span>
                                        <Button type="button" variant="outline" size="sm" className="shrink-0 bg-white"
                                            onClick={() => setPreview(payment)}>
                                            Lihat bukti
                                        </Button>
                                    </div>
                                    {payment.uploaded_at && (
                                        <p className="text-xs text-muted-foreground">
                                            Diunggah {uploadedAt.format(new Date(payment.uploaded_at))} WIB · {sizeLabel(payment.proof_size)}
                                        </p>
                                    )}
                                    {actionFailed === payment.id && (
                                        <p role="alert" className="flex items-center gap-2 rounded-xl bg-danger-light p-3 text-sm text-danger">
                                            <CircleAlert size={16} className="shrink-0" aria-hidden />
                                            Verifikasi gagal. Coba lagi.
                                        </p>
                                    )}
                                    <div className="flex flex-wrap gap-2">
                                        <Button type="button" size="sm" loading={busy}
                                            disabled={processing !== null} onClick={() => decide(payment, 'approve')}>
                                            Terima
                                        </Button>
                                        <Button type="button" size="sm" variant="outline"
                                            className="border-danger text-danger hover:bg-danger-light"
                                            disabled={processing !== null} onClick={() => decide(payment, 'reject')}>
                                            Tolak
                                        </Button>
                                    </div>
                                    <div className="grid gap-1 border-t border-border pt-2 text-xs text-muted-foreground">
                                        <p className="font-semibold text-foreground">Riwayat status</p>
                                        {payment.histories.map((history, index) => (
                                            <p key={index}>
                                                {history.note ?? history.status}
                                                {history.created_at && ' · ' + uploadedAt.format(new Date(history.created_at)) + ' WIB'}
                                            </p>
                                        ))}
                                    </div>
                                </div>
                            </BookingCard>
                        );
                    })}
                </div>
            )}

            <dialog ref={dialog} onClose={() => setPreview(null)} aria-label="Bukti transfer"
                className="w-[min(92vw,42rem)] rounded-2xl border border-border bg-white p-0 shadow-xl backdrop:bg-foreground/40">
                {preview && (
                    <div className="grid gap-4 p-4 sm:p-6">
                        <div className="flex flex-wrap items-center justify-between gap-2">
                            <h2 className="text-lg font-bold">Bukti transfer</h2>
                            <Button type="button" variant="ghost" size="sm" onClick={() => dialog.current?.close()}>Tutup</Button>
                        </div>
                        <p className="break-all text-sm text-muted-foreground">
                            {preview.proof_name} · {preview.booking.booking_code}
                        </p>
                        {preview.proof_mime.startsWith('image/') && !proofFailed ? (
                            <img src={preview.proof_url} alt="Bukti transfer pelanggan"
                                className="max-h-[70vh] w-full rounded-xl border border-border object-contain"
                                onError={() => setProofFailed(true)} />
                        ) : proofFailed ? (
                            <p role="alert" className="rounded-xl bg-danger-light p-4 text-sm text-danger">
                                Bukti gagal dibuka. Coba muat ulang halaman.
                            </p>
                        ) : (
                            <a href={preview.proof_url} target="_blank" rel="noreferrer"
                                className="rounded-xl bg-secondary p-4 font-semibold text-primary-dark underline">
                                Buka berkas bukti transfer
                            </a>
                        )}
                    </div>
                )}
            </dialog>
        </Layout>
    );
}
