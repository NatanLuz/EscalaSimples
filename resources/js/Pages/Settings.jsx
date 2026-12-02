import { Link, usePage } from '@inertiajs/react';
import AppLayout from '../Layouts/AppLayout.jsx';
import { useEffect, useState } from 'react';

export default function Settings() {
  const { auth } = usePage().props;
  const [theme, setTheme] = useState(() => localStorage.getItem('escala-theme') || 'dark');
  useEffect(() => { const sync = () => setTheme(localStorage.getItem('escala-theme') || 'dark'); window.addEventListener('escala-theme-change', sync); return () => window.removeEventListener('escala-theme-change', sync); }, []);
  const choose = value => { localStorage.setItem('escala-theme', value); setTheme(value); window.dispatchEvent(new Event('escala-theme-change')); };
  return <AppLayout title="Configurações"><h1 className="text-3xl font-bold">Configurações</h1><p className="mt-2 text-sm text-slate-400">Preferências e informações da conta.</p><section className="mt-6 max-w-2xl rounded-xl border border-slate-700 bg-slate-900 p-6"><h2 className="text-xl font-semibold">Aparência</h2><p className="mt-2 text-sm text-slate-400">Sua escolha fica salva neste navegador.</p><div className="mt-4 flex gap-3" role="group" aria-label="Tema"><button type="button" className="rounded border border-slate-600 px-4 py-2" aria-pressed={theme === 'dark'} onClick={() => choose('dark')}>Escuro {theme === 'dark' && '✓'}</button><button type="button" className="rounded border border-slate-600 px-4 py-2" aria-pressed={theme === 'light'} onClick={() => choose('light')}>Claro {theme === 'light' && '✓'}</button></div><h2 className="mt-8 text-xl font-semibold">Conta</h2><p className="mt-3">{auth.user.name}</p><p className="text-sm text-slate-400">{auth.user.email}</p><Link href="/logout" method="post" as="button" className="mt-5 underline">Sair da conta</Link></section></AppLayout>;
}
