import { Link } from '@inertiajs/react'
import { ClipboardCheck, Shield, Users } from 'lucide-react'
import { ReactNode } from 'react'

export const ADMIN_CONTAINER = 'mx-auto w-full max-w-[1200px] px-6'

export function AdminBreadcrumb({ items }: { items: Array<{ label: string; href?: string }> }) {
    return (
        <div className="w-full border-b border-border bg-card">
            <nav className={`${ADMIN_CONTAINER} flex flex-wrap items-center gap-2 py-3 text-[13px]`}>
                <Link href="/" className="text-primary hover:underline">Inicio</Link>
                {items.map((item) => (
                    <span key={item.label} className="flex items-center gap-2">
                        <span className="text-[#94A3B8]">›</span>
                        {item.href ? (
                            <Link href={item.href} className="text-primary hover:underline">{item.label}</Link>
                        ) : (
                            <span className="font-medium text-[#0F172A]">{item.label}</span>
                        )}
                    </span>
                ))}
            </nav>
        </div>
    )
}

export function AdminBadge() {
    return (
        <span className="inline-flex items-center gap-1.5 rounded-full bg-[#0F172A] px-2.5 py-0.5 text-[12px] font-semibold text-white">
            <Shield className="h-3.5 w-3.5" /> Administrador
        </span>
    )
}

export function AdminTitle({ title, description, extra, actions }: { title: string; description: string; extra?: ReactNode; actions?: ReactNode }) {
    return (
        <div className="flex flex-wrap items-start justify-between gap-4">
            <div className="flex flex-col gap-1.5">
                <div className="flex flex-wrap items-center gap-3">
                    <h1 className="text-[26px] font-bold text-[#0F172A]">{title}</h1>
                    <AdminBadge />
                    {extra}
                </div>
                <p className="text-[14px] text-[#475569]">{description}</p>
            </div>
            {actions}
        </div>
    )
}

// Navegación entre las pantallas del administrador.
export function AdminNav({ current }: { current: 'listings' | 'users' }) {
    const items = [
        { key: 'listings', href: '/admin/publicaciones', label: 'Revisión de publicaciones', icon: ClipboardCheck },
        { key: 'users', href: '/admin/usuarios', label: 'Usuarios y roles', icon: Users },
    ] as const

    return (
        <nav className="flex flex-wrap gap-2">
            {items.map(({ key, href, label, icon: Icon }) => (
                <Link
                    key={key}
                    href={href}
                    className={`inline-flex items-center gap-2 rounded-[8px] border px-3.5 py-2 text-[13px] font-medium ${
                        current === key ? 'border-primary bg-[#EEF2FF] text-primary' : 'border-border bg-card text-[#475569] hover:bg-muted'
                    }`}
                >
                    <Icon className="h-4 w-4" /> {label}
                </Link>
            ))}
        </nav>
    )
}
