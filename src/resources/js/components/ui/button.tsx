import type { ComponentProps } from 'react';
import { LoaderCircle } from 'lucide-react';
import { Slot } from '@radix-ui/react-slot';
import { cva, type VariantProps } from 'class-variance-authority';
import { cn } from '@/lib/utils';

const buttonVariants = cva(
    'inline-flex items-center justify-center gap-2 rounded-xl font-semibold transition-colors focus-visible:outline-3 focus-visible:outline-offset-2 focus-visible:outline-primary disabled:pointer-events-none min-w-11 disabled:bg-border disabled:text-muted-foreground',
    {
        variants: {
            variant: {
                default: 'bg-primary text-primary-foreground hover:bg-primary-dark',
                ghost: 'text-primary-dark hover:bg-secondary',
                outline: 'border-2 border-primary text-primary hover:bg-secondary',
            },
            size: { default: 'h-12 px-5', sm: 'h-11 px-4 text-sm' },
        },
        defaultVariants: { variant: 'default', size: 'default' },
    },
);

function Button({ className, variant, size, asChild = false, loading = false, children, ...props }:
    ComponentProps<'button'> & VariantProps<typeof buttonVariants> & { asChild?: boolean; loading?: boolean }) {
    const Comp = asChild && !loading ? Slot : 'button';
    return <Comp data-slot="button" className={cn(buttonVariants({ variant, size }), className)} {...props}
        disabled={loading || props.disabled} aria-busy={loading}>
        {loading ? <><LoaderCircle className="motion-safe:animate-spin" size={18} aria-hidden />Memproses</> : children}
    </Comp>;
}

export { Button, buttonVariants };
