import { Link } from '@inertiajs/react'
import { CircleCheck } from 'lucide-react'
import { Dialog, DialogContent, DialogDescription, DialogTitle } from '@/components/ui/dialog'
import { ModerationStatusBadge } from '@/components/listings/ModerationStatusBadge'

interface ListingSubmittedModalProps {
    title: string | null
    onClose: () => void
}

// Confirmación "Publicación enviada a revisión" (TFG Fig. 29).
export function ListingSubmittedModal({ title, onClose }: ListingSubmittedModalProps) {
    return (
        <Dialog open={title !== null} onOpenChange={(open) => !open && onClose()}>
            <DialogContent className="max-w-[520px] gap-5 p-8 text-center">
                <div className="mx-auto flex h-14 w-14 items-center justify-center rounded-full bg-[#DCFCE7]">
                    <CircleCheck className="h-7 w-7 text-[#15803D]" />
                </div>
                <DialogTitle className="text-xl font-bold text-[#0F172A]">Publicación enviada a revisión</DialogTitle>
                <DialogDescription className="text-[14px] text-[#475569]">
                    Tu publicación fue enviada correctamente. Un administrador revisará la información antes de que esté
                    disponible públicamente.
                </DialogDescription>

                <div className="flex flex-col gap-3 rounded-[10px] border border-border bg-[#F8FAFC] p-4 text-left text-[13px]">
                    <div className="flex items-center justify-between gap-4">
                        <span className="text-[#475569]">Propiedad</span>
                        <span className="font-semibold text-[#0F172A]">{title}</span>
                    </div>
                    <div className="flex items-center justify-between gap-4">
                        <span className="text-[#475569]">Estado</span>
                        <ModerationStatusBadge status="in_review" />
                    </div>
                </div>

                <div className="flex flex-col-reverse justify-center gap-3 sm:flex-row">
                    <Link
                        href="/listings/create"
                        className="rounded-[8px] border border-border px-4 py-2.5 text-[14px] font-medium text-[#0F172A] hover:bg-muted"
                    >
                        Crear otra publicación
                    </Link>
                    <button
                        type="button"
                        onClick={onClose}
                        className="rounded-[8px] bg-primary px-4 py-2.5 text-[14px] font-semibold text-primary-foreground hover:bg-primary/90"
                    >
                        Volver al panel
                    </button>
                </div>
            </DialogContent>
        </Dialog>
    )
}
