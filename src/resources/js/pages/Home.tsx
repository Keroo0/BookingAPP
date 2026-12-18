import { Link, router, usePage } from '@inertiajs/react';
import { CourtMarking } from '@/components/court-marking';
import { Layout, type Role } from '@/components/layout';
import { useState } from 'react';
import { ArrowDown, ArrowRight, ArrowUp, CircleCheck, Clock3 } from 'lucide-react';
import { Button } from '@/components/ui/button';

export default function Home({ role, rates }: { role: Role; rates: { weekday_rate: number; weekend_rate: number } | null }) {
    const { flash } = usePage();
    const [open, setOpen] = useState(() => window.location.hash === '#tarif');
    const Arrow = open ? ArrowUp : ArrowDown;

    return (
        <Layout role={role} active={open ? 'pricing' : 'home'}
            onNavigate={section => section === 'pricing' ? setOpen(open)
                : router.visit(section === 'courts' ? '/courts' : section === 'bookings' ? '/bookings' : section === 'profile' ? '/profile' : '/')}>
            {flash.registered === true && (
                <p role="status" className="mb-4 flex items-center gap-2 rounded-xl bg-secondary p-4 font-semibold text-primary-dark">
                    <CircleCheck size={20} aria-hidden /> Akun pelanggan berhasil dibuat.
                </p>
            )}
            <section className="relative isolate overflow-hidden rounded-2xl bg-primary-dark px-6 py-12 text-white sm:px-16 sm:py-24">
                <CourtMarking className="absolute -top-12 -right-14 -z-10 h-[150%] rotate-12 stroke-2 opacity-20 sm:right-0" />
                <p className="text-sm font-semibold tracking-widest uppercase">3 lapangan futsal</p>
                <h1 className="my-5 text-5xl font-bold tracking-tight sm:text-7xl">Icon Futsal</h1>
                <p className="flex items-center gap-2"><Clock3 size={18} /> Setiap hari, 07.00–23.00 WIB</p>
            </section>
            <div className="my-6 flex flex-wrap items-center justify-between gap-4">
                <p className="text-muted-foreground">Pemesanan online segera tersedia.</p>
                <Button variant="outline" className="w-full sm:ml-auto sm:w-auto" aria-expanded={open} aria-controls="tarif" onClick={() => setOpen(!open)}>
                    {open ? 'Tutup tarif' : 'Lihat tarif'} <Arrow size={18} />
                </Button>
                {role === 'guest' && flash.registered !== true && (
                    <>
                        <Button asChild variant="outline" className="w-full sm:w-auto">
                            <Link href="/login">Masuk</Link>
                        </Button>
                        <Button asChild className="w-full sm:w-auto">
                            <Link href="/register">Daftar <ArrowRight size={18} aria-hidden /></Link>
                        </Button>
                    </>
                )}
            </div>
            <dl id="tarif" hidden={!open} className="divide-y divide-border rounded-2xl bg-white px-5 shadow-sm">
                {['Senin–Jumat', 'Sabtu–Minggu'].map((day, index) => (
                    <div key={day} className="flex flex-wrap justify-between gap-2 py-4">
                        <dt>{day}</dt>
                        <dd className="font-semibold">{rates ? 'Rp' + (index === 0 ? rates.weekday_rate : rates.weekend_rate).toLocaleString('id-ID') + '/jam' : 'Belum tersedia'}</dd>
                    </div>
                ))}
            </dl>
        </Layout>
    );
}
