import * as React from 'react';
import { cn } from '@/lib/utils';
import { Check } from 'lucide-react';

export interface CheckboxProps extends Omit<React.InputHTMLAttributes<HTMLInputElement>, 'type'> {
    onCheckedChange?: (checked: boolean) => void;
}

const Checkbox = React.forwardRef<HTMLInputElement, CheckboxProps>(
    ({ className, checked, onCheckedChange, onChange, ...props }, ref) => {
        return (
            <div className={cn('relative flex items-center justify-center h-4 w-4 shrink-0', className)}>
                <input
                    type="checkbox"
                    className={cn(
                        'peer h-4 w-4 appearance-none rounded-sm border border-border bg-surface-raised cursor-pointer transition-colors duration-150',
                        'checked:bg-gold checked:border-gold',
                        'focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-ring focus-visible:ring-offset-2',
                        'disabled:cursor-not-allowed disabled:opacity-50'
                    )}
                    ref={ref}
                    checked={checked}
                    onChange={(e) => {
                        onChange?.(e);
                        onCheckedChange?.(e.target.checked);
                    }}
                    {...props}
                />
                <Check className="pointer-events-none absolute h-3 w-3 text-white opacity-0 peer-checked:opacity-100" strokeWidth={3} />
            </div>
        );
    }
);

Checkbox.displayName = 'Checkbox';

export { Checkbox };
