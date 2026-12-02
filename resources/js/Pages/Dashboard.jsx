import { Link } from '@inertiajs/react';
import AppLayout from '../Layouts/AppLayout.jsx';
import { EmptyState, PageHeading, Panel } from '../Components/Interface.jsx';

export default function Dashboard({ company, administrator, activeEmployees, recentSchedules }) {
  return <AppLayout title="Visão geral"><PageHeading title="Visão geral" description={`Olá, ${administrator.name}. Acompanhe as escalas de ${company.name}.`} />
    <div className="mt-6 flex flex-wrap items-center gap-4"><Link className="ds-primary" href="/minhas-escalas">Abrir escala mensal</Link><Link className="text-emerald-400 underline" href="/colaboradores">{activeEmployees} colaboradores ativos</Link></div>
    <Panel className="mt-8"><h2 className="text-lg font-semibold">Escalas recentes</h2>{recentSchedules.length ? <ul className="mt-4 space-y-3">{recentSchedules.map(item => <li key={item.month}><Link className="text-emerald-400 underline" href={`/minhas-escalas?month=${item.month}`}>{item.month}</Link></li>)}</ul> : <EmptyState>Nenhuma escala salva ainda.</EmptyState>}</Panel>
  </AppLayout>;
}
