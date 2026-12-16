import type { ReactNode } from 'react';
import { CalendarDays, CircleAlert } from 'lucide-react';
import { Button } from '@/components/ui/button';

type Props =
    | { state: 'ready'; children: ReactNode }
    | { state: 'loading' }
    | { state: 'empty' | 'error'; message: string; action: string; onAction: () => void };

export function PageState(props: Props) {
    if (props.state === 'ready') return props.children;
    if (props.state === 'loading') {
        return (
            <div aria-busy="true" role="status" className="grid gap-3">
                <span className="sr-only">Memuat data</span>
                {[1, 2, 3].map(key => (
                    <div key={key} className="space-y-3 rounded-2xl bg-white p-4 motion-safe:animate-pulse">
                        <div className="h-5 w-1/3 rounded bg-border" />
                        <div className="h-4 w-2/3 rounded bg-border" />
                    </div>
                ))}
            </div>
        );
    }
    const failed = props.state === 'error';
    return (
        <div role={failed ? 'alert' : 'status'}
            className={`flex flex-col items-center gap-4 rounded-2xl p-6 text-center ${failed ? 'bg-danger-light text-danger' : 'bg-white'}`}>
            {failed ? <CircleAlert aria-hidden /> : <CalendarDays aria-hidden />}
            <p>{props.message}</p>
            <Button variant={failed ? 'outline' : 'default'} onClick={props.onAction}>{props.action}</Button>
        </div>
    );
}
