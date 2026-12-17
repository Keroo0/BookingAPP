import { Head, router } from '@inertiajs/react';
import { Layout, type Role } from '@/components/layout';
import { Button } from '@/components/ui/button';

export default function Booking({ role, court }: { role: Role; court: { id: number; name: string } }) {
    return (
        <Layout role={role} active="courts"
            onNavigate={section => router.visit(section === 'courts' ? '/courts' : section === 'profile' ? '/profile' : '/')}>
            <Head title="Pilih tanggal - Icon Futsal" />
            <section className="mx-auto max-w-lg rounded-2xl bg-white p-5 shadow-sm sm:p-8">
                <p className="text-sm font-semibold text-primary">Langkah berikutnya</p>
                <h1 className="mt-1 text-2xl font-bold tracking-tight">Pilih tanggal bermain</h1>
                <p className="mt-2 text-muted-foreground">
                    Lapangan terpilih: <strong className="text-foreground">{court.name}</strong>
                </p>
                <p className="mt-4 text-sm text-muted-foreground">Kalender pemilihan tanggal akan tersedia di langkah berikutnya.</p>
                <Button asChild variant="ghost" className="mt-4">
                    <a href="/courts">Ganti lapangan</a>
                </Button>
            </section>
        </Layout>
    );
}
