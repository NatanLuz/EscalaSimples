import { Head, Link } from '@inertiajs/react';

export default function AuthLayout({ title, children }) {
  return <main className="ds-auth flex min-h-screen items-center justify-center px-4 py-12">
    <Head title={title} />
    <div className="w-full max-w-md">
      <Link href="/" className="text-sm font-semibold tracking-wide" style={{ color: 'var(--ds-accent)' }}>▦ EscalaSimples</Link>
      <div className="mt-5 rounded-xl border p-6 sm:p-8" style={{ background: 'var(--ds-surface)', borderColor: 'var(--ds-border)' }}>
        <h1 className="text-2xl font-bold">{title}</h1>
        {children}
      </div>
    </div>
  </main>;
}
