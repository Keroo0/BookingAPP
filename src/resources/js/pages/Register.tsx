import { useState } from 'react';
import { Form, Head, router } from '@inertiajs/react';
import { ArrowRight, CircleAlert, Eye, EyeOff } from 'lucide-react';
import { CourtMarking } from '@/components/court-marking';
import { Layout } from '@/components/layout';
import { Button } from '@/components/ui/button';
import { Input } from '@/components/ui/input';

export default function Register() {
    const [showPassword, setShowPassword] = useState(false);
    const [failed, setFailed] = useState(false);

    function showFailure() {
        setFailed(true);
        return false;
    }

    return (
        <Layout role="guest" onNavigate={section => router.visit(section === 'pricing' ? '/#tarif' : '/')}>
            <Head title="Daftar · Icon Futsal" />
            <section className="mx-auto max-w-lg overflow-hidden rounded-2xl bg-white shadow-sm">
                <div className="relative isolate overflow-hidden bg-primary-dark p-5 text-white sm:p-8">
                    <CourtMarking className="absolute -right-10 top-1/2 -z-10 h-64 -translate-y-1/2 rotate-12 stroke-[3] opacity-25" />
                    <h1 className="text-2xl font-bold tracking-tight">Buat akun pelanggan</h1>
                </div>
                <Form action="/register" method="post" noValidate className="grid gap-4 p-5 sm:p-8"
                    onStart={() => setFailed(false)} onHttpException={showFailure} onNetworkError={showFailure}>
                    {({ errors, hasErrors, processing }) => (
                        <>
                            {(failed || hasErrors) && (
                                <div role="alert" className="flex items-center gap-2 rounded-xl bg-danger-light p-3 text-sm text-danger">
                                    <CircleAlert size={18} className="shrink-0" aria-hidden />
                                    {failed ? 'Pendaftaran gagal. Silakan coba lagi.' : errors.role ?? 'Periksa kembali isian yang ditandai.'}
                                </div>
                            )}
                            <Input label="Nama lengkap" name="name" autoComplete="name" required
                                maxLength={255} error={errors.name} />
                            <Input label="Nomor telepon" name="phone" type="tel" autoComplete="tel" required
                                inputMode="numeric" placeholder="081234567890" error={errors.phone} />
                            <Input label="Email" name="email" type="email" autoComplete="email" required
                                maxLength={254} placeholder="nama@contoh.id" error={errors.email} />
                            <div className="relative">
                                <Input label="Kata sandi" name="password" type={showPassword ? 'text' : 'password'}
                                    autoComplete="new-password" required className="pr-14" placeholder="Minimal 8 karakter"
                                    error={errors.password} />
                                <Button type="button" variant="ghost" size="sm" className="absolute right-0.5 top-[30px] px-2"
                                    aria-label={showPassword ? 'Sembunyikan kata sandi' : 'Tampilkan kata sandi'}
                                    onClick={() => setShowPassword(!showPassword)}>
                                    {showPassword ? <EyeOff size={20} /> : <Eye size={20} />}
                                </Button>
                            </div>
                            <Button type="submit" className="mt-2" loading={processing}>
                                {failed ? 'Coba lagi' : 'Daftar'} <ArrowRight size={18} aria-hidden />
                            </Button>
                        </>
                    )}
                </Form>
            </section>
        </Layout>
    );
}
