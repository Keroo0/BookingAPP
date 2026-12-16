import { Layout } from '@/components/layout';
import { useState } from 'react';
import { ArrowDown, ArrowUp, Clock3 } from 'lucide-react';
import { Button } from '@/components/ui/button';

export default function Home() {
    const [open, setOpen] = useState(false);
    const Arrow = open ? ArrowUp : ArrowDown;

    return (
        <Layout role="guest" active={open ? 'pricing' : 'home'} onNavigate={section => setOpen(section === 'pricing')}>
            <section className="relative isolate overflow-hidden rounded-2xl bg-primary-dark px-6 py-12 text-white sm:px-16 sm:py-24">
                <svg aria-hidden="true" viewBox="0 0 240 360" fill="none" stroke="currentColor"
                    className="absolute -top-12 -right-14 -z-10 h-[150%] rotate-12 stroke-2 opacity-20 sm:right-0">
                    <rect x="6" y="6" width="228" height="348" rx="2" />
                    <path d="M6 180H234 M55 6a65 65 0 0 0 130 0 M55 354a65 65 0 0 1 130 0" />
                    <circle cx="120" cy="180" r="40" />
                    <circle cx="120" cy="180" r="3" fill="currentColor" />
                </svg>
                <p className="text-sm font-semibold tracking-widest uppercase">3 lapangan futsal</p>
                <h1 className="my-5 text-5xl font-bold tracking-tight sm:text-7xl">Icon Futsal</h1>
                <p className="flex items-center gap-2"><Clock3 size={18} /> Setiap hari, 07.00–23.00 WIB</p>
            </section>
            <div className="my-6 flex flex-wrap items-center justify-between gap-4">
                <p className="text-muted-foreground">Pemesanan online segera tersedia.</p>
                <Button className="w-full sm:w-auto" aria-expanded={open} aria-controls="tarif" onClick={() => setOpen(!open)}>
                    {open ? 'Tutup tarif' : 'Lihat tarif'} <Arrow size={18} />
                </Button>
            </div>
            <dl id="tarif" hidden={!open} className="divide-y divide-border rounded-2xl bg-white px-5 shadow-sm">
                {['Senin–Jumat', 'Sabtu–Minggu'].map((day, index) => (
                    <div key={day} className="flex flex-wrap justify-between gap-2 py-4">
                        <dt>{day}</dt>
                        <dd className="font-semibold">{index === 0 ? 'Rp80.000' : 'Rp100.000'}/jam</dd>
                    </div>
                ))}
            </dl>
        </Layout>
    );
}
