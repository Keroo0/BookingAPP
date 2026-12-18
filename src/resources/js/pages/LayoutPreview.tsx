import { useState } from 'react';
import { Layout, type Role, type Section } from '@/components/layout';
import { PageState } from '@/components/page-state';
import { BookingCard } from '@/components/booking';

const roles = { guest: 'Pengunjung', customer: 'Pelanggan', admin: 'Admin' };
const states = { ready: 'Tampil', loading: 'Memuat', empty: 'Kosong', error: 'Gagal' };
const titles: Record<Section, string> = {
    home: 'Beranda', pricing: 'Tarif lapangan', courts: 'Cari lapangan', bookings: 'Booking saya',
    profile: 'Profil saya', dashboard: 'Dashboard admin', verification: 'Verifikasi DP', schedule: 'Jadwal lapangan',
    orders: 'Kelola booking', customers: 'Daftar pelanggan', reports: 'Laporan transaksi',
};

export default function LayoutPreview() {
    const [role, setRole] = useState<Role>('guest');
    const [active, setActive] = useState<Section>('home');
    const [state, setState] = useState<keyof typeof states>('ready');

    function navigate(section: Section) {
        setActive(section);
        setState('ready');
    }

    return (
        <Layout role={role} active={active} onNavigate={navigate}>
            <div className="mb-6 flex flex-wrap items-center gap-3 rounded-xl bg-secondary p-4">
                <strong className="mr-auto text-primary-dark">Pratinjau lokal</strong>
                <label className="grid gap-1 text-sm font-medium">Peran
                    <select className="h-11 rounded-lg border border-control bg-white px-2 text-base" value={role}
                        onChange={event => {
                            const next = event.target.value as Role;
                            setRole(next);
                            navigate(next === 'admin' ? 'dashboard' : next === 'customer' ? 'courts' : 'home');
                        }}>
                        {Object.entries(roles).map(([key, name]) => <option key={key} value={key}>{name}</option>)}
                    </select>
                </label>
                <label className="grid gap-1 text-sm font-medium">Kondisi
                    <select className="h-11 rounded-lg border border-control bg-white px-2 text-base" value={state}
                        onChange={event => setState(event.target.value as keyof typeof states)}>
                        {Object.entries(states).map(([key, name]) => <option key={key} value={key}>{name}</option>)}
                    </select>
                </label>
            </div>
            <h1 className="mb-4 text-2xl font-bold">{titles[active]}</h1>
            {state === 'loading' && <PageState state="loading" />}
            {state === 'error' && <PageState state="error" message="Data gagal dimuat." action="Coba lagi" onAction={() => setState('ready')} />}
            {state === 'empty' && <PageState state="empty" message="Belum ada data." action="Lihat contoh" onAction={() => setState('ready')} />}
            {state === 'ready' && (
                <PageState state="ready">
                    <p className="mb-4 text-muted-foreground">Contoh tampilan untuk {roles[role].toLowerCase()}.</p>
                    {['bookings', 'orders', 'schedule', 'dashboard'].includes(active) &&
                        <BookingCard court="Lapangan 1" code="IF-281126-016" schedule="Sabtu, 28 Nov 2026 · 17.00–19.00 WIB"
                            total={200000} deposit={60000} status="confirmed" />}
                </PageState>
            )}
        </Layout>
    );
}
