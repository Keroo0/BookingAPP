import { useState, type ReactNode } from 'react';
import { router } from '@inertiajs/react';
import { CalendarDays, ChartColumn, CircleUserRound, House, LayoutDashboard, LogOut, Menu, Ticket, Wallet, X } from 'lucide-react';
import { Button } from '@/components/ui/button';
import { cn } from '@/lib/utils';

const items = {
    home: ['Beranda', House],
    pricing: ['Tarif', Wallet],
    courts: ['Lapangan', CalendarDays],
    bookings: ['Booking saya', Ticket],
    profile: ['Profil', CircleUserRound],
    dashboard: ['Dashboard', LayoutDashboard],
    verification: ['Verifikasi DP', Wallet],
    schedule: ['Jadwal', CalendarDays],
    orders: ['Kelola booking', Ticket],
    customers: ['Pelanggan', CircleUserRound],
    reports: ['Laporan', ChartColumn],
} as const;

export type Section = keyof typeof items;
export type Role = 'guest' | 'customer' | 'admin';
const navigation: Record<Role, Section[]> = {
    guest: ['home', 'courts', 'pricing'],
    customer: ['courts', 'bookings', 'profile'],
    admin: ['dashboard', 'verification', 'schedule', 'orders', 'customers', 'reports'],
};

type Props = {
    role: Role;
    active?: Section;
    onNavigate: (section: Section) => void;
    children: ReactNode;
};

export function Layout({ role, active, onNavigate, children }: Props) {
    const [open, setOpen] = useState(false);
    function navigate(section: Section) {
        setOpen(false);
        if (role === 'admin' && section === 'schedule') return router.visit('/admin/schedule');
        if (role === 'admin' && section === 'customers') return router.visit('/admin/customers');
        onNavigate(section);
    }

    return (
        <div className="min-h-svh">
            <header className="border-b border-border bg-white">
                <div className="mx-auto flex max-w-6xl flex-wrap items-center justify-between gap-2 px-4 py-3 lg:px-8">
                    <button className="flex min-h-11 items-center gap-2 text-xl font-bold tracking-tight text-primary-dark"
                        onClick={() => navigate(navigation[role][0])}>
                        <svg aria-hidden viewBox="0 0 36 36" className="size-9">
                            <rect width="36" height="36" rx="10" fill="currentColor" />
                            <g stroke="white" strokeWidth="1.6" fill="none" transform="rotate(-15 18 18)">
                                <rect x="9" y="5" width="18" height="26" rx="2" />
                                <path d="M9 18h18" /><circle cx="18" cy="18" r="4" />
                            </g>
                        </svg>
                        Icon Futsal
                    </button>
                    <Button variant="ghost" size="sm" className="px-2 lg:hidden"
                        aria-label={open ? 'Tutup menu' : 'Buka menu'} aria-expanded={open}
                        aria-controls="navigation" onClick={() => setOpen(!open)}>
                        {open ? <X /> : <Menu />}
                    </Button>
                    <nav id="navigation" aria-label="Utama"
                        className={cn('w-full flex-col gap-1 lg:flex lg:w-auto lg:flex-row', open ? 'flex' : 'hidden')}>
                        {navigation[role].map(key => {
                            const [name, Icon] = items[key];
                            return (
                                <Button key={key} variant="ghost" size="sm" aria-current={key === active ? 'page' : undefined}
                                    className="justify-start aria-current:bg-secondary" onClick={() => navigate(key)}>
                                    <Icon size={18} aria-hidden />{name}
                                </Button>
                            );
                        })}
                        {role !== 'guest' && (
                            <>
                                <span className="self-center rounded-full bg-secondary px-3 py-1 text-xs font-semibold text-primary-dark">
                                    {role === 'admin' ? 'Admin' : 'Pelanggan'}
                                </span>
                                <Button variant="ghost" size="sm" className="justify-start" onClick={() => router.post('/logout')}>
                                    <LogOut size={18} aria-hidden />Keluar
                                </Button>
                            </>
                        )}
                    </nav>
                </div>
            </header>
            <main className="mx-auto max-w-6xl px-4 py-6 lg:p-8">{children}</main>
        </div>
    );
}
