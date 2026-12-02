import { useForm, usePage } from '@inertiajs/react';
import AppLayout from '../Layouts/AppLayout.jsx';

export default function Company() {
  const { auth } = usePage().props;
  const form = useForm({ city: auth.company.city || '', state: auth.company.state || '', return_to: 'company' });
  return <AppLayout title="Minha empresa"><h1 className="text-3xl font-bold">Minha empresa</h1><p className="mt-2 text-sm text-slate-400">Gerencie os dados e a organização da sua equipe.</p>
    <section id="dados" className="mt-6 max-w-2xl rounded-xl border border-slate-700 bg-slate-900 p-6"><h2 className="text-xl font-semibold">Dados gerais</h2><p className="mt-4 text-slate-300">Empresa</p><p className="mt-1 font-semibold">{auth.company.name}</p><h2 className="mt-7 text-xl font-semibold">Localização</h2><p className="mt-2 text-sm text-slate-400">Usada para identificar datas estaduais e municipais.</p><form className="mt-4 flex flex-wrap items-end gap-3" onSubmit={e => { e.preventDefault(); form.put('/feriados/localidade'); }}><label>Município<input className="mt-1 block rounded border border-slate-600 bg-slate-900 px-3 py-2" value={form.data.city} onChange={e => form.setData('city', e.target.value)} /></label><label>UF<input maxLength={2} className="mt-1 block w-20 rounded border border-slate-600 bg-slate-900 px-3 py-2" value={form.data.state} onChange={e => form.setData('state', e.target.value.toUpperCase())} /></label><button className="ds-primary" disabled={form.processing}>Salvar</button>{Object.values(form.errors).map(error => <p role="alert" key={error} className="text-rose-300">{error}</p>)}</form></section>
  </AppLayout>;
}
