import { useEffect, useState } from 'react';
import { BookingCard, StatusBadge, statuses, TimeSlot, type BookingStatus } from '@/components/booking';
import { Input } from '@/components/ui/input';
import { Button } from '@/components/ui/button';

export default function Components() {
    const [hour, setHour] = useState(19);
    const [phone, setPhone] = useState('');
    const [seconds, setSeconds] = useState(600);
    useEffect(() => {
        if (!seconds) return;
        const timer = setTimeout(() => setSeconds(seconds - 1), 1000);
        return () => clearTimeout(timer);
    }, [seconds]);

    return (
        <main className="mx-auto max-w-4xl space-y-6 px-4 py-10">
            <header>
                <p className="text-sm font-semibold text-primary">Icon Futsal · Data contoh</p>
                <h1 className="text-2xl font-bold">Komponen pemesanan</h1>
            </header>
            <div className="grid gap-6 md:grid-cols-2">
                <section className="space-y-4">
                    <Input label="Nomor telepon" type="tel" placeholder="08…" value={phone}
                        onChange={event => setPhone(event.target.value)}
                        error={phone && !/^\d{10,15}$/.test(phone) ? 'Gunakan 10–15 digit.' : undefined} />
                    <h2 className="text-xl font-semibold">Pilih jam mulai</h2>
                    <div className="grid grid-cols-3 gap-2">
                        {[17, 18, 19, 20, 21, 22].map(time => (
                            <TimeSlot key={time} time={time + '.00'} price={100000} onSelect={() => setHour(time)}
                                state={time === 18 ? 'booked' : time === hour ? 'selected' : 'available'} />
                        ))}
                    </div>
                    <Button variant="outline" onClick={() => { setHour(19); setPhone(''); setSeconds(600); }}>Atur ulang</Button>
                    <Button variant="ghost" loading>Simpan</Button>
                </section>
                <section className="space-y-3">
                    <h2 className="text-xl font-semibold">Ringkasan booking</h2>
                    <BookingCard court="Lapangan 2" schedule={`Sabtu, 28 Nov 2026 · ${hour}.00–${hour + 1}.00 WIB (1 jam)`}
                        code="IF-281126-014" total={100000} deposit={30000}
                        status={seconds ? 'pending_payment' : 'expired'} remainingSeconds={seconds}>
                        <Button onClick={() => setSeconds(0)} disabled={!seconds}>Simulasikan waktu habis</Button>
                    </BookingCard>
                </section>
            </div>
            <h2 className="text-xl font-semibold">Status booking</h2>
            <div className="flex flex-wrap gap-2">
                {(Object.keys(statuses) as BookingStatus[]).map(status => <StatusBadge key={status} status={status} />)}
            </div>
        </main>
    );
}
