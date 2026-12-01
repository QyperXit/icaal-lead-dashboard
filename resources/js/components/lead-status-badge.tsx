import { Badge } from '@/components/ui/badge';
import type { LeadStatus } from '@/types';

const variants: Record<
    LeadStatus['value'],
    'default' | 'secondary' | 'destructive' | 'outline'
> = {
    new: 'outline',
    allocated: 'secondary',
    contacted: 'secondary',
    quoted: 'secondary',
    won: 'default',
    lost: 'destructive',
    rejected: 'destructive',
};

export function LeadStatusBadge({ status }: { status: LeadStatus }) {
    return <Badge variant={variants[status.value]}>{status.label}</Badge>;
}
