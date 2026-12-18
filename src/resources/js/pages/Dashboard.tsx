import { Head, router } from '@inertiajs/react';
import { Layout, type Role } from '@/components/layout';

export default function Dashboard({ role }: { role: Role }) {
    return (
        <Layout role={role} active="dashboard" onNavigate={section => router.visit(section === 'dashboard' ? '/dashboard' : section === 'verification' ? '/payments/verification' : '/')}>
            <Head title="Dashboard - Icon Futsal" />
            <h1 className="text-2xl font-bold tracking-tight">Dashboard admin</h1>
            <p className="mt-2 text-muted-foreground">Ringkasan operasional admin akan tampil di sini.</p>
        </Layout>
    );
}
