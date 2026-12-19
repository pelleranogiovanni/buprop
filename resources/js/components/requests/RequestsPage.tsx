import { Head, Link, router, usePage } from '@inertiajs/react'
import { useState } from 'react'
import { CircleCheck, X } from 'lucide-react'
import { AuthenticatedHeader } from '@/components/AuthenticatedHeader'
import { PublicFooter } from '@/components/PublicFooter'
import type { SharedData } from '@/types'
import { Pagination } from './RequestParts'
import type { Paginated } from './types'

interface Props<T> {
    title: string
    description: string
    parent: { label: string; href: string }
    url: string
    statuses: Record<string, string>
    status: string
    page: Paginated<T>
    emptyText: string
    children: React.ReactNode
}

type PageProps = SharedData & { flash?: { success?: string | null } }

/** Listados "Ver todas" de consultas y visitas (publicador e interesado). */
export function RequestsPage<T>({ title, description, parent, url, statuses, status, page, emptyText, children }: Props<T>) {
    const { auth, flash } = usePage<PageProps>().props
    const [closedFlash, setClosedFlash] = useState<unknown>(null)
    const success = flash?.success && closedFlash !== flash ? flash.success : null

    const filter = (value: string) => {
        router.get(url, value ? { status: value } : {}, { preserveState: true, preserveScroll: true, replace: true })
    }

    return (
        <>
            <Head title={`${title} — BuProp`} />
            <div className="flex min-h-screen flex-col bg-[#F8FAFC]">
                <AuthenticatedHeader user={auth.user} />

                <div className="w-full border-b border-border bg-card">
                    <nav className="mx-auto flex w-full max-w-[960px] items-center gap-2 px-6 py-3 text-[13px]">
                        <Link href="/" className="text-primary hover:underline">Inicio</Link>
                        <span className="text-[#94A3B8]">›</span>
                        <Link href={parent.href} className="text-primary hover:underline">{parent.label}</Link>
                        <span className="text-[#94A3B8]">›</span>
                        <span className="font-medium text-[#0F172A]">{title}</span>
                    </nav>
                </div>

                <main className="mx-auto flex w-full max-w-[960px] flex-1 flex-col gap-5 px-6 py-9">
                    {success && (
                        <div className="flex items-center gap-3 rounded-[10px] border border-[#BBF7D0] bg-[#F0FDF4] px-4 py-3 text-[14px] text-[#15803D]">
                            <CircleCheck className="h-4 w-4 shrink-0" />
                            <span className="flex-1">{success}</span>
                            <button type="button" onClick={() => setClosedFlash(flash)} aria-label="Cerrar" className="text-[#15803D]/70 hover:text-[#15803D]">
                                <X className="h-4 w-4" />
                            </button>
                        </div>
                    )}

                    <div className="flex flex-wrap items-end justify-between gap-4">
                        <div className="flex flex-col gap-1">
                            <h1 className="text-[24px] font-bold text-[#0F172A]">{title}</h1>
                            <p className="text-[14px] text-[#475569]">{description}</p>
                        </div>
                        <label className="flex items-center gap-2 text-[13px] text-[#475569]">
                            Estado:
                            <select
                                value={status}
                                onChange={(event) => filter(event.target.value)}
                                className="rounded-[8px] border border-border bg-card px-3 py-2 text-[13px] text-[#0F172A]"
                            >
                                <option value="">Todos</option>
                                {Object.entries(statuses).map(([value, label]) => (
                                    <option key={value} value={value}>{label}</option>
                                ))}
                            </select>
                        </label>
                    </div>

                    <span className="text-[13px] text-[#64748B]">{page.total} {page.total === 1 ? 'resultado' : 'resultados'}</span>

                    {page.data.length === 0 ? (
                        <div className="rounded-[12px] border border-dashed border-border bg-card p-6 text-center text-[13px] text-[#475569]">
                            {status ? 'No hay resultados con ese estado.' : emptyText}
                        </div>
                    ) : (
                        <div className="flex flex-col gap-3">{children}</div>
                    )}

                    <Pagination page={page} />
                </main>

                <PublicFooter />
            </div>
        </>
    )
}
