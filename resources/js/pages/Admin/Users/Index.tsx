import { Head, Link, router, useForm, usePage } from '@inertiajs/react'
import { ReactNode, useEffect, useRef, useState } from 'react'
import { Building2, CircleCheck, Search, ShieldCheck, ShieldAlert, UserCog, UserRound, Users, X } from 'lucide-react'
import { AuthenticatedHeader } from '@/components/AuthenticatedHeader'
import { PublicFooter } from '@/components/PublicFooter'
import { ADMIN_CONTAINER, AdminBreadcrumb, AdminNav, AdminTitle } from '@/components/admin/AdminPageHeader'
import { Dialog, DialogContent, DialogDescription, DialogTitle } from '@/components/ui/dialog'
import { formatDate } from '@/lib/listing'
import { useInitials } from '@/hooks/use-initials'
import type { SharedData } from '@/types'

interface UserRow {
    id: number
    name: string
    contact_name: string
    email: string
    role: string | null
    is_active: boolean
    created_at: string | null
    listings_count: number | null
}

interface AuditEntry {
    at: string
    admin_name: string
    action: 'role_changed' | 'deactivated' | 'reactivated'
    changes: { from?: string; to?: string }
}

interface UserDetail extends UserRow {
    phone: string | null
    business_name: string | null
    tax_id: string | null
    contact_requests_count: number
    visit_requests_count: number
    active_listings_count: number
    history: AuditEntry[]
}

interface Filters {
    search: string
    role: string
    status: string
}

interface Props {
    stats: { total: number; tenants: number; publishers: number; admins: number }
    users: {
        data: UserRow[]
        total: number
        last_page: number
        links: Array<{ url: string | null; label: string; active: boolean }>
    }
    filters: Filters
    selectedUser: UserDetail | null
}

type PageProps = SharedData & {
    flash?: { userUpdated?: { type: 'role' | 'deactivated' | 'reactivated'; name: string; from?: string; to?: string } | null }
}

const roleLabels: Record<string, string> = {
    tenant: 'Interesado',
    owner: 'Propietario',
    agency: 'Inmobiliaria',
    admin: 'Administrador',
}

const roleClasses: Record<string, string> = {
    tenant: 'bg-[#E0F2FE] text-[#0369A1]',
    owner: 'bg-[#F3E8FF] text-[#7E22CE]',
    agency: 'bg-[#EEF2FF] text-primary',
    admin: 'bg-[#0F172A] text-white',
}

const selectClass = 'h-10 rounded-[8px] border border-border bg-[#F8FAFC] px-3 text-[14px]'

// Gestión de usuarios y roles (TFG Fig. 35, HU-003).
export default function AdminUsersIndex({ stats, users, filters, selectedUser }: Props) {
    const { auth, flash } = usePage<PageProps>().props
    const getInitials = useInitials()
    const [search, setSearch] = useState(filters.search)
    const [modal, setModal] = useState<'role' | 'status' | null>(null)
    const [closedFlash, setClosedFlash] = useState<unknown>(null)
    const firstRender = useRef(true)

    const query = Object.fromEntries(Object.entries(filters).filter(([, value]) => value !== ''))
    const listUrl = (extra: Record<string, string> = {}) => {
        const params = new URLSearchParams({ ...query, ...extra }).toString()
        return `/admin/usuarios${params ? `?${params}` : ''}`
    }

    const applyFilters = (changes: Partial<Filters>) => {
        const next = { ...filters, search, ...changes }
        router.get('/admin/usuarios', Object.fromEntries(Object.entries(next).filter(([, value]) => value !== '')), {
            preserveState: true,
            preserveScroll: true,
            replace: true,
        })
    }

    useEffect(() => {
        if (firstRender.current) {
            firstRender.current = false
            return
        }
        const timeout = setTimeout(() => applyFilters({ search }), 350)
        return () => clearTimeout(timeout)
        // eslint-disable-next-line react-hooks/exhaustive-deps
    }, [search])

    const closeDetail = () => router.get(listUrl(), {}, { preserveScroll: true, preserveState: true })
    const hasFilters = Object.values(filters).some((value) => value !== '')
    const result = flash?.userUpdated && closedFlash !== flash ? flash.userUpdated : null
    const isSelf = selectedUser?.id === auth.user.id

    const statCards = [
        { label: 'Usuarios totales', value: stats.total, icon: Users, tone: 'bg-[#EEF2FF] text-primary' },
        { label: 'Interesados', value: stats.tenants, icon: UserRound, tone: 'bg-[#E0F2FE] text-[#0369A1]' },
        { label: 'Propietarios / Inmobiliarias', value: stats.publishers, icon: Building2, tone: 'bg-[#F3E8FF] text-[#7E22CE]' },
        { label: 'Administradores', value: stats.admins, icon: ShieldCheck, tone: 'bg-[#F1F5F9] text-[#0F172A]' },
    ]

    return (
        <>
            <Head title="Usuarios y roles — BuProp" />

            <div className="flex min-h-screen flex-col bg-[#F8FAFC]">
                <AuthenticatedHeader user={auth.user} />
                <AdminBreadcrumb items={[{ label: 'Administración' }, { label: 'Usuarios y roles' }]} />

                <main className={`${ADMIN_CONTAINER} flex flex-1 flex-col gap-6 py-9`}>
                    <AdminTitle title="Usuarios y roles" description="Gestioná los usuarios registrados y sus roles dentro de BuProp." />
                    <AdminNav current="users" />

                    <div className="grid grid-cols-2 gap-4 lg:grid-cols-4">
                        {statCards.map(({ label, value, icon: Icon, tone }) => (
                            <div key={label} className="flex flex-col gap-4 rounded-[12px] border border-border bg-card p-5">
                                <div className="flex items-start justify-between">
                                    <span className={`flex h-10 w-10 items-center justify-center rounded-[10px] ${tone}`}>
                                        <Icon className="h-5 w-5" />
                                    </span>
                                    <span className="text-[30px] leading-none font-bold text-[#0F172A]">{value}</span>
                                </div>
                                <span className="text-[13px] text-[#334155]">{label}</span>
                            </div>
                        ))}
                    </div>

                    <div className="flex flex-wrap items-center gap-3 rounded-[12px] border border-border bg-card p-4">
                        <label className="relative min-w-[240px] flex-1">
                            <Search className="pointer-events-none absolute top-1/2 left-3 h-4 w-4 -translate-y-1/2 text-[#94A3B8]" />
                            <input
                                value={search}
                                onChange={(event) => setSearch(event.target.value)}
                                placeholder="Buscar por nombre o email..."
                                aria-label="Buscar por nombre o email"
                                className="h-10 w-full rounded-[8px] border border-border bg-[#F8FAFC] pr-3 pl-9 text-[14px] outline-none focus:border-primary"
                            />
                        </label>
                        <select value={filters.role} onChange={(e) => applyFilters({ role: e.target.value })} aria-label="Filtrar por rol" className={selectClass}>
                            <option value="">Rol: Todos</option>
                            {Object.entries(roleLabels).map(([value, label]) => <option key={value} value={value}>{label}</option>)}
                        </select>
                        <select value={filters.status} onChange={(e) => applyFilters({ status: e.target.value })} aria-label="Filtrar por estado" className={selectClass}>
                            <option value="">Estado: Todos</option>
                            <option value="active">Activos</option>
                            <option value="inactive">Desactivados</option>
                        </select>
                        {hasFilters && <ClearButton onClick={() => { setSearch(''); router.get('/admin/usuarios', {}, { replace: true }) }} />}
                    </div>

                    <section className="overflow-hidden rounded-[12px] border border-border bg-card">
                        <div className="flex items-center justify-between bg-[#1E3A8A] px-5 py-3 text-white">
                            <h2 className="text-[15px] font-semibold">Usuarios registrados</h2>
                            <span className="text-[12px] text-white/70">{users.total} {users.total === 1 ? 'resultado' : 'resultados'}</span>
                        </div>

                        {users.data.length === 0 ? (
                            <div className="flex flex-col items-center gap-3 px-6 py-14 text-center">
                                <span className="flex h-14 w-14 items-center justify-center rounded-full bg-[#EEF2FF] text-primary"><Users className="h-7 w-7" /></span>
                                <h3 className="text-[17px] font-semibold text-[#0F172A]">No se encontraron usuarios</h3>
                                <p className="text-[14px] text-[#475569]">Probá modificar los filtros o buscar por otro nombre o email.</p>
                                {hasFilters && <ClearButton label="Limpiar filtros" onClick={() => { setSearch(''); router.get('/admin/usuarios', {}, { replace: true }) }} />}
                            </div>
                        ) : (
                            <div className="overflow-x-auto">
                                <table className="w-full min-w-[920px] text-left text-[13px]">
                                    <thead className="bg-[#EFF6FF] text-[12px] font-semibold text-primary">
                                        <tr>
                                            <th className="px-4 py-2.5">Usuario</th>
                                            <th className="px-4 py-2.5">Email</th>
                                            <th className="px-4 py-2.5">Rol</th>
                                            <th className="px-4 py-2.5">Estado</th>
                                            <th className="px-4 py-2.5">Registro</th>
                                            <th className="px-4 py-2.5">Publicaciones</th>
                                            <th className="px-4 py-2.5">Acciones</th>
                                        </tr>
                                    </thead>
                                    <tbody>
                                        {users.data.map((user) => (
                                            <tr key={user.id} className="border-t border-border even:bg-[#F8FAFC]">
                                                <td className="px-4 py-3">
                                                    <span className="flex items-center gap-3">
                                                        <span className="flex h-8 w-8 items-center justify-center rounded-full bg-[#EEF2FF] text-[12px] font-semibold text-primary">{getInitials(user.name)}</span>
                                                        <span className="font-medium text-[#0F172A]">{user.name}</span>
                                                    </span>
                                                </td>
                                                <td className="px-4 py-3 text-[#475569]">{user.email}</td>
                                                <td className="px-4 py-3"><RoleBadge role={user.role} /></td>
                                                <td className="px-4 py-3"><StatusBadge active={user.is_active} /></td>
                                                <td className="px-4 py-3 whitespace-nowrap text-[#475569]">{formatDate(user.created_at)}</td>
                                                <td className="px-4 py-3 text-[#0F172A]">{user.listings_count ?? '—'}</td>
                                                <td className="px-4 py-3">
                                                    <div className="flex gap-2">
                                                        <Link href={`/admin/usuarios/${user.id}${listUrl().replace('/admin/usuarios', '')}`} preserveScroll preserveState className="rounded-[6px] bg-[#EEF2FF] px-3 py-1 text-[12px] font-medium text-primary hover:bg-[#E0E7FF]">
                                                            Ver
                                                        </Link>
                                                        {user.id !== auth.user.id && (
                                                            <Link
                                                                href={`/admin/usuarios/${user.id}${listUrl().replace('/admin/usuarios', '')}`}
                                                                preserveScroll
                                                                preserveState
                                                                onSuccess={() => setModal('role')}
                                                                className="rounded-[6px] border border-border bg-[#F1F5F9] px-3 py-1 text-[12px] font-medium text-[#334155] hover:bg-muted"
                                                            >
                                                                Cambiar rol
                                                            </Link>
                                                        )}
                                                    </div>
                                                </td>
                                            </tr>
                                        ))}
                                    </tbody>
                                </table>
                            </div>
                        )}

                        {users.last_page > 1 && (
                            <div className="flex flex-wrap justify-end gap-1 border-t border-border px-4 py-3">
                                {users.links.map((link, index) => (
                                    <Link
                                        key={index}
                                        href={link.url ?? '#'}
                                        preserveScroll
                                        className={`rounded-[6px] px-3 py-1 text-[12px] ${link.active ? 'bg-primary text-primary-foreground' : 'text-[#475569] hover:bg-muted'} ${link.url ? '' : 'pointer-events-none opacity-40'}`}
                                        dangerouslySetInnerHTML={{ __html: link.label }}
                                    />
                                ))}
                            </div>
                        )}
                    </section>
                </main>

                <PublicFooter />
            </div>

            {/* Detalle del usuario */}
            <Dialog open={selectedUser !== null && modal === null && result === null} onOpenChange={(open) => !open && closeDetail()}>
                {selectedUser && (
                    <DialogContent className="max-w-[560px] gap-4 p-6">
                        <div className="flex items-center gap-4">
                            <span className="flex h-14 w-14 items-center justify-center rounded-full bg-[#EEF2FF] text-[18px] font-semibold text-primary">{getInitials(selectedUser.name)}</span>
                            <div className="flex flex-col gap-1">
                                <DialogTitle className="text-[18px] font-bold text-[#0F172A]">{selectedUser.name}</DialogTitle>
                                <DialogDescription asChild>
                                    <span className="flex gap-2"><RoleBadge role={selectedUser.role} /><StatusBadge active={selectedUser.is_active} /></span>
                                </DialogDescription>
                            </div>
                        </div>
                        <div className="flex flex-col gap-2.5 rounded-[10px] border border-border bg-[#F8FAFC] p-4 text-[13px]">
                            {selectedUser.role === 'agency' && <Row label="Contacto">{selectedUser.contact_name}</Row>}
                            <Row label="Email">{selectedUser.email}</Row>
                            <Row label="Teléfono">{selectedUser.phone || '—'}</Row>
                            <Row label="Fecha de registro">{formatDate(selectedUser.created_at)}</Row>
                            <Row label="Publicaciones">{selectedUser.listings_count ?? '—'}</Row>
                            <Row label="Consultas enviadas">{selectedUser.contact_requests_count}</Row>
                            <Row label="Solicitudes de visita">{selectedUser.visit_requests_count}</Row>
                        </div>

                        {selectedUser.history.length > 0 && (
                            <div className="flex flex-col gap-2">
                                <span className="text-[13px] font-semibold text-[#0F172A]">Historial de cambios</span>
                                <ul className="flex max-h-[140px] flex-col gap-1.5 overflow-y-auto text-[12px] text-[#475569]">
                                    {selectedUser.history.map((entry, index) => (
                                        <li key={index}>
                                            <span className="text-[#94A3B8]">{new Date(entry.at).toLocaleString('es-AR')}</span> · {describe(entry)} · por {entry.admin_name}
                                        </li>
                                    ))}
                                </ul>
                            </div>
                        )}

                        <div className="flex flex-wrap justify-end gap-3">
                            <button type="button" onClick={closeDetail} className="rounded-[8px] border border-border px-4 py-2 text-[14px] hover:bg-muted">Cerrar</button>
                            {!isSelf && (
                                <>
                                    <button
                                        type="button"
                                        onClick={() => setModal('status')}
                                        className={`rounded-[8px] border px-4 py-2 text-[14px] font-medium ${selectedUser.is_active ? 'border-[#FECACA] bg-[#FEF2F2] text-[#DC2626] hover:bg-[#FEE2E2]' : 'border-[#A7F3D0] bg-[#ECFDF5] text-[#15803D] hover:bg-[#D1FAE5]'}`}
                                    >
                                        {selectedUser.is_active ? 'Desactivar cuenta' : 'Reactivar cuenta'}
                                    </button>
                                    <button type="button" onClick={() => setModal('role')} className="inline-flex items-center gap-2 rounded-[8px] bg-primary px-4 py-2 text-[14px] font-semibold text-primary-foreground hover:bg-primary/90">
                                        <UserCog className="h-4 w-4" /> Cambiar rol
                                    </button>
                                </>
                            )}
                        </div>
                    </DialogContent>
                )}
            </Dialog>

            {selectedUser && modal === 'role' && (
                <ChangeRoleModal user={selectedUser} onClose={() => setModal(null)} onDone={() => setModal(null)} />
            )}
            {selectedUser && modal === 'status' && (
                <StatusModal user={selectedUser} onClose={() => setModal(null)} onDone={() => setModal(null)} />
            )}

            {/* Resultado */}
            <Dialog open={result !== null} onOpenChange={(open) => !open && setClosedFlash(flash)}>
                {result && (
                    <DialogContent className="max-w-[440px] gap-4 p-8 text-center">
                        <div className="mx-auto flex h-14 w-14 items-center justify-center rounded-full bg-[#DCFCE7]"><CircleCheck className="h-7 w-7 text-[#15803D]" /></div>
                        <DialogTitle className="text-[18px] font-bold text-[#0F172A]">
                            {result.type === 'role' ? 'Rol actualizado' : result.type === 'deactivated' ? 'Cuenta desactivada' : 'Cuenta reactivada'}
                        </DialogTitle>
                        <DialogDescription className="text-[14px] text-[#475569]">
                            {result.type === 'role'
                                ? 'El rol del usuario fue actualizado correctamente.'
                                : result.type === 'deactivated'
                                  ? 'El usuario ya no puede iniciar sesión y su sesión abierta se cerró.'
                                  : 'El usuario recuperó el acceso a BuProp.'}
                        </DialogDescription>
                        {result.type === 'role' && (
                            <div className="flex flex-col gap-2 rounded-[10px] border border-border bg-[#F8FAFC] p-4 text-left text-[13px]">
                                <Row label="Usuario">{result.name}</Row>
                                <Row label="Nuevo rol"><RoleBadge role={result.to ?? null} /></Row>
                            </div>
                        )}
                        <button type="button" onClick={() => { setClosedFlash(flash); closeDetail() }} className="mx-auto rounded-[8px] bg-primary px-5 py-2.5 text-[14px] font-semibold text-primary-foreground hover:bg-primary/90">
                            Volver a usuarios
                        </button>
                    </DialogContent>
                )}
            </Dialog>
        </>
    )
}

function ChangeRoleModal({ user, onClose, onDone }: { user: UserDetail; onClose: () => void; onDone: () => void }) {
    const form = useForm({ role: user.role ?? 'tenant', business_name: user.business_name ?? '', tax_id: user.tax_id ?? '' })
    const needsAgencyData = form.data.role === 'agency' && !user.business_name
    const errors = form.errors as Record<string, string>

    const submit = () => form.put(`/admin/usuarios/${user.id}/rol`, { preserveScroll: true, onSuccess: onDone })

    return (
        <Dialog open onOpenChange={(open) => !open && onClose()}>
            <DialogContent className="max-w-[560px] gap-4 p-6">
                <div className="flex flex-col gap-1">
                    <DialogTitle className="text-[18px] font-bold text-[#0F172A]">Cambiar rol de usuario</DialogTitle>
                    <DialogDescription className="text-[13px] text-[#475569]">Seleccioná el nuevo rol que tendrá este usuario dentro de BuProp.</DialogDescription>
                </div>
                <div className="flex flex-col gap-2 rounded-[10px] border border-border bg-[#F8FAFC] p-4 text-[13px]">
                    <Row label="Usuario">{user.name}</Row>
                    <Row label="Email">{user.email}</Row>
                    <Row label="Rol actual"><RoleBadge role={user.role} /></Row>
                </div>
                <div className="flex flex-col gap-2">
                    <span className="text-[13px] font-semibold text-[#0F172A]">Nuevo rol</span>
                    <div role="radiogroup" className="flex flex-wrap gap-2">
                        {Object.entries(roleLabels).map(([value, label]) => (
                            <button
                                key={value}
                                type="button"
                                role="radio"
                                aria-checked={form.data.role === value}
                                onClick={() => form.setData('role', value)}
                                className={`rounded-[8px] border px-3.5 py-2 text-[13px] ${form.data.role === value ? 'border-primary bg-[#EEF2FF] font-medium text-primary' : 'border-border text-[#334155] hover:bg-muted'}`}
                            >
                                {label}
                            </button>
                        ))}
                    </div>
                    <span className="text-[12px] text-[#64748B]">El rol define las acciones principales que el usuario podrá realizar dentro del sistema.</span>
                    {errors.role && <span className="text-[12px] text-destructive">{errors.role}</span>}
                </div>

                {needsAgencyData && (
                    <div className="flex flex-col gap-3 rounded-[10px] border border-border p-4">
                        <span className="text-[13px] font-semibold text-[#0F172A]">Datos de la inmobiliaria</span>
                        <Field label="Nombre comercial *" error={errors.business_name}>
                            <input value={form.data.business_name} onChange={(e) => form.setData('business_name', e.target.value)} className="h-10 w-full rounded-[8px] border border-border bg-[#F8FAFC] px-3 text-[14px]" />
                        </Field>
                        <Field label="CUIT (opcional)" error={errors.tax_id}>
                            <input value={form.data.tax_id} onChange={(e) => form.setData('tax_id', e.target.value)} placeholder="30-12345678-9" className="h-10 w-full rounded-[8px] border border-border bg-[#F8FAFC] px-3 text-[14px]" />
                        </Field>
                    </div>
                )}

                {['owner', 'agency'].includes(user.role ?? '') && !['owner', 'agency'].includes(form.data.role) && user.active_listings_count > 0 && (
                    <Notice>Tiene {user.active_listings_count} {user.active_listings_count === 1 ? 'publicación activa' : 'publicaciones activas'}. Seguirán como están; si hace falta, suspendelas desde la revisión de publicaciones.</Notice>
                )}

                <div className="flex justify-end gap-3">
                    <button type="button" onClick={onClose} className="rounded-[8px] border border-border px-4 py-2 text-[14px] hover:bg-muted">Cancelar</button>
                    <button type="button" disabled={form.processing || form.data.role === user.role} onClick={submit} className="rounded-[8px] bg-primary px-4 py-2 text-[14px] font-semibold text-primary-foreground hover:bg-primary/90 disabled:opacity-50">
                        Guardar cambios
                    </button>
                </div>
            </DialogContent>
        </Dialog>
    )
}

function StatusModal({ user, onClose, onDone }: { user: UserDetail; onClose: () => void; onDone: () => void }) {
    const form = useForm({ is_active: !user.is_active })
    const deactivating = user.is_active
    const errors = form.errors as Record<string, string>

    const submit = () => form.put(`/admin/usuarios/${user.id}/estado`, { preserveScroll: true, onSuccess: onDone })

    return (
        <Dialog open onOpenChange={(open) => !open && onClose()}>
            <DialogContent className="max-w-[500px] gap-4 p-6">
                <div className="flex items-start gap-3">
                    <span className={`flex h-10 w-10 shrink-0 items-center justify-center rounded-full ${deactivating ? 'bg-[#FEE2E2]' : 'bg-[#DCFCE7]'}`}>
                        {deactivating ? <ShieldAlert className="h-5 w-5 text-[#DC2626]" /> : <ShieldCheck className="h-5 w-5 text-[#15803D]" />}
                    </span>
                    <div className="flex flex-col gap-0.5">
                        <DialogTitle className="text-[17px] font-bold text-[#0F172A]">{deactivating ? 'Desactivar cuenta' : 'Reactivar cuenta'}</DialogTitle>
                        <DialogDescription className="text-[13px] text-[#475569]">
                            {deactivating
                                ? 'El usuario no podrá iniciar sesión y, si tiene una sesión abierta, se cerrará.'
                                : 'El usuario recuperará el acceso a BuProp con su contraseña actual.'}
                        </DialogDescription>
                    </div>
                </div>
                <div className="flex flex-col gap-2 rounded-[10px] border border-border bg-[#F8FAFC] p-4 text-[13px]">
                    <Row label="Usuario">{user.name}</Row>
                    <Row label="Email">{user.email}</Row>
                    <Row label="Estado actual"><StatusBadge active={user.is_active} /></Row>
                    <Row label="Nuevo estado"><StatusBadge active={!user.is_active} /></Row>
                </div>
                {deactivating && user.active_listings_count > 0 && (
                    <Notice>Tiene {user.active_listings_count} {user.active_listings_count === 1 ? 'publicación activa' : 'publicaciones activas'}. Seguirán como están; si hace falta, suspendelas desde la revisión de publicaciones.</Notice>
                )}
                {errors.is_active && <span className="text-[12px] text-destructive">{errors.is_active}</span>}
                <div className="flex justify-end gap-3">
                    <button type="button" onClick={onClose} className="rounded-[8px] border border-border px-4 py-2 text-[14px] hover:bg-muted">Cancelar</button>
                    <button
                        type="button"
                        disabled={form.processing}
                        onClick={submit}
                        className={`rounded-[8px] px-4 py-2 text-[14px] font-semibold text-white disabled:opacity-60 ${deactivating ? 'bg-[#DC2626] hover:bg-[#B91C1C]' : 'bg-[#15803D] hover:bg-[#166534]'}`}
                    >
                        {deactivating ? 'Confirmar desactivación' : 'Confirmar reactivación'}
                    </button>
                </div>
            </DialogContent>
        </Dialog>
    )
}

function describe(entry: AuditEntry): string {
    if (entry.action === 'role_changed') {
        return `Rol: ${roleLabels[entry.changes.from ?? ''] ?? 'sin rol'} → ${roleLabels[entry.changes.to ?? ''] ?? entry.changes.to}`
    }
    return entry.action === 'deactivated' ? 'Cuenta desactivada' : 'Cuenta reactivada'
}

function RoleBadge({ role }: { role: string | null }) {
    if (!role) return <span className="text-[12px] text-[#94A3B8]">Sin rol</span>
    return <span className={`inline-flex rounded-full px-2.5 py-0.5 text-[12px] font-semibold ${roleClasses[role] ?? 'bg-muted'}`}>{roleLabels[role] ?? role}</span>
}

function StatusBadge({ active }: { active: boolean }) {
    return (
        <span className={`inline-flex rounded-full px-2.5 py-0.5 text-[12px] font-semibold ${active ? 'bg-[#DCFCE7] text-[#15803D]' : 'bg-[#FEE2E2] text-[#DC2626]'}`}>
            {active ? 'Activo' : 'Desactivado'}
        </span>
    )
}

function Row({ label, children }: { label: string; children: ReactNode }) {
    return (
        <div className="flex items-center justify-between gap-4">
            <span className="text-[#64748B]">{label}</span>
            <span className="font-semibold text-[#0F172A]">{children}</span>
        </div>
    )
}

function Field({ label, error, children }: { label: string; error?: string; children: ReactNode }) {
    return (
        <label className="flex flex-col gap-1.5 text-[13px] text-[#334155]">
            {label}
            {children}
            {error && <span className="text-[12px] text-destructive">{error}</span>}
        </label>
    )
}

function Notice({ children }: { children: ReactNode }) {
    return <div className="rounded-[8px] border border-[#FDE68A] bg-[#FFFBEB] px-3 py-2.5 text-[12px] text-[#92400E]">{children}</div>
}

function ClearButton({ onClick, label = 'Limpiar' }: { onClick: () => void; label?: string }) {
    return (
        <button type="button" onClick={onClick} className="inline-flex h-10 items-center gap-2 rounded-[8px] border border-border px-4 text-[14px] text-[#334155] hover:bg-muted">
            <X className="h-4 w-4" /> {label}
        </button>
    )
}
