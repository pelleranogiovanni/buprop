import { Form, Head, Link, usePage } from '@inertiajs/react'
import { CircleCheck, MailCheck } from 'lucide-react'
import { Spinner } from '@/components/ui/spinner'
import { PublicHeader } from '@/components/PublicHeader'
import { PublicFooter } from '@/components/PublicFooter'
import { logout } from '@/routes'
import { send } from '@/routes/verification'

interface VerifyEmailProps {
    status?: string
}

interface SharedProps {
    auth?: { user?: { email?: string } | null }
    [key: string]: unknown
}

// HU-001 CA6: la cuenta se activa al confirmar el correo de validación.
export default function VerifyEmail({ status }: VerifyEmailProps) {
    const { auth } = usePage<SharedProps>().props
    const email = auth?.user?.email

    return (
        <>
            <Head title="Verificá tu correo — BuProp" />

            <div className="flex min-h-screen flex-col bg-[#F8FAFC] pb-20">
                <PublicHeader />

                <div className="flex-1 px-6 pb-16 pt-14">
                    <div className="mx-auto w-full max-w-[560px]">
                        <div className="flex flex-col gap-6 rounded-xl border border-[#E2E8F0] bg-white p-10">
                            <div className="flex h-12 w-12 items-center justify-center rounded-full bg-[#EFF6FF]">
                                <MailCheck className="h-6 w-6 text-[#3B5BDB]" />
                            </div>

                            <div className="flex flex-col gap-1.5">
                                <h1 className="text-xl font-bold text-[#0F172A]">Verificá tu correo</h1>
                                <p className="text-sm leading-relaxed text-[#475569]">
                                    Te enviamos un enlace de validación
                                    {email ? <> a <span className="font-medium text-[#0F172A]">{email}</span></> : null}.
                                    Abrilo para activar tu cuenta y empezar a usar BuProp.
                                </p>
                            </div>

                            {status === 'verification-link-sent' && (
                                <div className="flex items-start gap-2.5 rounded-lg border border-[#10B981] bg-[#ECFDF5] px-4 py-3">
                                    <CircleCheck className="mt-0.5 h-4 w-4 shrink-0 text-[#059669]" />
                                    <p className="text-[13px] font-medium leading-[1.4] text-[#059669]">
                                        Te enviamos un nuevo enlace de validación.
                                    </p>
                                </div>
                            )}

                            <p className="text-[13px] leading-relaxed text-[#94A3B8]">
                                Hasta que confirmes tu email no vas a poder publicar propiedades, enviar consultas
                                ni solicitar visitas. Si no lo encontrás, revisá la carpeta de spam.
                            </p>

                            <Form {...send.form()} className="flex flex-col gap-3 sm:flex-row sm:items-center sm:justify-between">
                                {({ processing }) => (
                                    <>
                                        <button
                                            type="submit"
                                            disabled={processing}
                                            className="flex h-[42px] items-center justify-center gap-2 rounded-lg bg-[#3B5BDB] px-5 text-sm font-semibold text-white transition-colors hover:bg-[#2F4AC7] disabled:opacity-60"
                                        >
                                            {processing && <Spinner />}
                                            Reenviar enlace
                                        </button>

                                        <Link
                                            href={logout()}
                                            as="button"
                                            className="text-[13px] font-medium text-[#475569] transition-colors hover:text-[#0F172A]"
                                        >
                                            Cerrar sesión
                                        </Link>
                                    </>
                                )}
                            </Form>
                        </div>
                    </div>
                </div>

                <PublicFooter />
            </div>
        </>
    )
}
