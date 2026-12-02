import { cn } from '@/lib/utils';
import { cva, type VariantProps } from 'class-variance-authority';

const badgeVariants = cva(
    'inline-flex items-center rounded px-2 py-0.5 text-xs font-medium',
    {
        variants: {
            variant: {
                default: 'bg-surface text-secondary border border-border',
                success: 'bg-success-bg text-success',
                'success-dark': 'bg-success text-white',
                danger: 'bg-danger-bg text-danger',
                warning: 'bg-warning-bg text-warning',
            },
        },
        defaultVariants: {
            variant: 'default',
        },
    },
);

interface BadgeProps
    extends React.HTMLAttributes<HTMLSpanElement>,
        VariantProps<typeof badgeVariants> {}

function Badge({ className, variant, ...props }: BadgeProps) {
    return (
        <span className={cn(badgeVariants({ variant, className }))} {...props} />
    );
}

export { Badge, badgeVariants };
