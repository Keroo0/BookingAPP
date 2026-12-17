import { Head, Link } from '@inertiajs/react';
import { ShieldAlert } from 'lucide-react';
import { Layout, type Role } from '@/components/layout';
import { Button } from '@/components/ui/button';

export default function Forbidden({ role }: { role: Role }) {
    const destination = role === 'admin' ? '/dashboard' : '/';

    return (
        <Layout role={role} onNavigate={() => {}}>
            <Head title="Akses ditolak - Icon Futsal" />
            <section className="mx-auto max-w-lg rounded-2xl bg-white p-6 text-center shadow-sm sm:p-10">
                <ShieldAlert size={48} className="mx-auto text-danger" aria-hidden />
                <h1 className="mt-4 text-2xl font-bold tracking-tight">Akses ditolak</h1>
                <p className="mt-2 text-muted-foreground">Anda tidak memiliki izin untuk membuka halaman ini.</p>
                <Button asChild variant="ghost" className="mt-6">
                    <Link href={destination}>{role === 'admin' ? 'Kembali ke dashboard' : 'Kembali ke beranda'}</Link>
                </Button>
            </section>
        </Layout>
    );
}
