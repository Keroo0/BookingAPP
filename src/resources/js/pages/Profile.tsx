import { useState } from 'react';
import { Form, Head, router, usePage } from '@inertiajs/react';
import { CircleAlert, CircleCheck, Save } from 'lucide-react';
import { Layout, type Role } from '@/components/layout';
import { Button } from '@/components/ui/button';
import { Input } from '@/components/ui/input';

type ProfileUser = { name: string; phone: string; email: string };

export default function Profile({ role, user }: { role: Role; user: ProfileUser }) {
    const { flash } = usePage();
    const [failed, setFailed] = useState(false);

    function showFailure() {
        setFailed(true);
        return false;
    }

    return (
        <Layout role={role} active="profile"
            onNavigate={section => router.visit(section === 'profile' ? '/profile' : section === 'bookings' ? '/bookings' : section === 'courts' ? '/courts' : '/')}>
            <Head title="Profil - Icon Futsal" />
            <section className="mx-auto max-w-lg overflow-hidden rounded-2xl bg-white shadow-sm">
                <div className="p-5 sm:p-8">
                    <h1 className="text-2xl font-bold tracking-tight">Profil pelanggan</h1>
                    <p className="mt-1 text-muted-foreground">Perbarui identitas dan kontak akun Anda.</p>
                </div>
                <Form action="/profile" method="put" noValidate className="grid gap-4 p-5 pt-0 sm:p-8 sm:pt-0"
                    onStart={() => setFailed(false)} onHttpException={showFailure} onNetworkError={showFailure}>
                    {({ errors, hasErrors, processing }) => (
                        <>
                            {flash.saved === true && !hasErrors && !failed && (
                                <p role="status" className="flex items-center gap-2 rounded-xl bg-secondary p-3 font-semibold text-primary-dark">
                                    <CircleCheck size={18} aria-hidden /> Profil berhasil diperbarui.
                                </p>
                            )}
                            {(failed || hasErrors) && (
                                <div role="alert" className="flex items-center gap-2 rounded-xl bg-danger-light p-3 text-sm text-danger">
                                    <CircleAlert size={18} className="shrink-0" aria-hidden />
                                    {failed ? 'Penyimpanan gagal. Silakan coba lagi.' : errors.role ?? errors.id ?? errors.user_id ?? 'Periksa kembali isian yang ditandai.'}
                                </div>
                            )}
                            <Input label="Nama lengkap" name="name" autoComplete="name" required
                                maxLength={255} defaultValue={user.name} error={errors.name} />
                            <Input label="Nomor telepon" name="phone" type="tel" autoComplete="tel" required
                                inputMode="numeric" placeholder="081234567890" defaultValue={user.phone} error={errors.phone} />
                            <Input label="Email" name="email" type="email" autoComplete="email" required
                                maxLength={254} defaultValue={user.email} error={errors.email} />
                            <Button type="submit" className="mt-2" loading={processing}>
                                {failed ? 'Coba lagi' : 'Simpan'} <Save size={18} aria-hidden />
                            </Button>
                        </>
                    )}
                </Form>
            </section>
        </Layout>
    );
}
