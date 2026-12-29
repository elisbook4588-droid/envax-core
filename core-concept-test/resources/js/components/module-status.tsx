import { Badge } from '@/components/ui/badge';
import { statusTone, type ModuleStatus } from '@/lib/envax-modules';

export function ModuleStatusBadge({ status }: { status: ModuleStatus }) {
    return <Badge variant="outline" className={`rounded-full px-2.5 py-1 text-[10px] font-bold tracking-[0.08em] ${statusTone[status]}`}>{status}</Badge>;
}
