import { useId, type ComponentProps } from 'react';
import { CircleAlert } from 'lucide-react';
import { cn } from '@/lib/utils';

type Props = ComponentProps<'input'> & { label: string; error?: string };

export function Input({ label, error, id, className, ...props }: Props) {
    const generated = useId();
    const field = id ?? generated;
    return (
        <div className="grid gap-2">
            <label htmlFor={field} className="text-sm font-semibold">{label}</label>
            <input {...props} id={field} aria-invalid={!!error}
                aria-describedby={error ? field + '-error' : props['aria-describedby']}
                className={cn('h-12 w-full rounded-xl border border-control bg-white px-4 text-base placeholder:text-control disabled:bg-border aria-invalid:border-2 aria-invalid:border-danger', className)} />
            {error && <p role="alert" id={field + '-error'} className="flex items-center gap-2 text-sm text-danger">
                <CircleAlert size={16} aria-hidden />{error}
            </p>}
        </div>
    );
}
