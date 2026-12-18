import { moderationStatusClasses, moderationStatusLabels } from '@/lib/listing'
import { cn } from '@/lib/utils'

export function ModerationStatusBadge({ status, className }: { status: string; className?: string }) {
    return (
        <span
            className={cn(
                'inline-flex items-center rounded-full px-2.5 py-0.5 text-[12px] font-semibold',
                moderationStatusClasses[status] ?? 'bg-muted text-muted-foreground',
                className,
            )}
        >
            {moderationStatusLabels[status] ?? status}
        </span>
    )
}
