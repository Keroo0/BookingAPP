import { useState } from 'react';
import { useForm } from '@inertiajs/react';
import { Button } from '@/components/ui/button';

export type Proposal = { date: string; start_time: string; rate: number; difference: number; decision: 'pending' | 'approved' | 'rejected' };

export function ProposalSummary({ proposal }: { proposal: Proposal }) {
    const diff = proposal.difference;
    return (
        <div className="rounded-xl bg-secondary p-3 text-sm text-primary-dark">
            <strong>{proposal.date} ? {proposal.start_time} WIB</strong>
            <p>{diff === 0 ? 'Biaya tetap' : diff > 0 ? 'Tambahan Rp' + diff.toLocaleString('id-ID') :
                'Lebih murah Rp' + (-diff).toLocaleString('id-ID') + '. Selisih tidak dikembalikan dan tagihan tetap.'}</p>
        </div>
    );
}

export function ChangeSchedule({ id, proposal }: { id: number; proposal: Proposal | null }) {
    const form = useForm({ date: '', start_time: '', rate: 0 });
    const [quote, setQuote] = useState<Proposal>();
    const [error, setError] = useState('');
    const [checking, setChecking] = useState(false);
    const url = '/bookings/' + id + '/reschedule';

    if (proposal) return proposal.decision === 'pending' ? (
        <div><p>Menunggu keputusan admin</p><ProposalSummary proposal={proposal} /></div>
    ) : <p>Perubahan jadwal {proposal.decision === 'approved' ? 'disetujui' : 'ditolak'}.</p>;

    async function check() {
        setChecking(true);
        setError('');
        try {
            const query = new URLSearchParams({ date: form.data.date, start_time: form.data.start_time });
            const response = await fetch(url + '?' + query, { headers: { Accept: 'application/json' }, cache: 'no-store' });
            const data = await response.json();
            if (!response.ok) return setError(data.message);
            setQuote(data);
            form.setData('rate', data.rate);
        } catch {
            setError('Gagal memeriksa jadwal. Coba lagi.');
        } finally {
            setChecking(false);
        }
    }

    return (
        <details className="my-3 text-sm">
            <summary className="cursor-pointer font-semibold text-primary">Ubah jadwal</summary>
            <form className="mt-3 grid gap-3" onSubmit={e => {
                e.preventDefault();
                if (!quote) return void check();
                form.post(url, { preserveScroll: true, onError: errors => { setQuote(undefined); setError(Object.values(errors).join(' ')); } });
            }}>
                <p>Hanya satu kali pengajuan. Lapangan dan durasi tetap.</p>
                <fieldset disabled={checking || form.processing} className="flex flex-wrap gap-2">
                    <input required className="rounded-xl border p-2" aria-label="Tanggal pengganti" type="date"
                        onChange={e => { setQuote(undefined); form.setData('date', e.target.value); }} />
                    <input required className="rounded-xl border p-2" aria-label="Jam pengganti WIB" type="time" step={3600}
                        onChange={e => { setQuote(undefined); form.setData('start_time', e.target.value); }} />
                </fieldset>
                {quote && <ProposalSummary proposal={quote} />}
                {error && <p role="alert" className="text-danger">{error}</p>}
                <Button type="submit" loading={checking || form.processing}>{quote ? 'Ajukan perubahan' : 'Cek jadwal dan biaya'}</Button>
            </form>
        </details>
    );
}
