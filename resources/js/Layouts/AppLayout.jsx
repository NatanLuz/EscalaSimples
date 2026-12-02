import { Head, Link, usePage } from '@inertiajs/react';
import { useEffect, useState } from 'react';

const main = [['Visão geral', '/dashboard', '◫'], ['Escalas', '/minhas-escalas', '▦'], ['Colaboradores', '/colaboradores', '♙'], ['Feriados', '/feriados', '◇']];
const admin = [['Minha empresa', '/empresa', '▣'], ['Configurações', '/configuracoes', '⚙']];

export default function AppLayout({ title, children, onNavigate }) {
  const { url, props } = usePage();
  const [open, setOpen] = useState(false);
  const [collapsed, setCollapsed] = useState(false);
  const [theme, setTheme] = useState(() => localStorage.getItem('escala-theme') || 'dark');
  useEffect(() => { document.documentElement.dataset.theme = theme; localStorage.setItem('escala-theme', theme); window.dispatchEvent(new Event('escala-theme-change')); }, [theme]);
  useEffect(() => { const sync = () => setTheme(localStorage.getItem('escala-theme') === 'light' ? 'light' : 'dark'); window.addEventListener('escala-theme-change', sync); return () => window.removeEventListener('escala-theme-change', sync); }, []);
  const active = href => href === '/minhas-escalas' ? url.startsWith('/minhas-escalas') || url.startsWith('/escalas') : href === '/empresa' ? ['/setores', '/jornadas', '/atribuicoes', '/empresa'].some(path => url.startsWith(path)) : url.startsWith(href);
  const nav = links => links.map(([label, href, icon]) => <Link key={href} href={href} onClick={e => { if (onNavigate && !onNavigate()) e.preventDefault(); else setOpen(false); }} aria-current={active(href) ? 'page' : undefined} title={collapsed ? label : undefined} className={`ds-nav-link ${active(href) ? 'is-active' : ''}`}><span aria-hidden="true" className="ds-nav-icon">{icon}</span><span className={collapsed ? 'ds-collapsed-label' : ''}>{label}</span></Link>);
  return <div className={`ds-app ${collapsed ? 'sidebar-collapsed' : ''}`}><Head title={title} />
    {open && <button className="ds-backdrop" aria-label="Fechar menu" onClick={() => setOpen(false)} />}
    <aside className={`ds-sidebar ${open ? 'is-open' : ''}`}><div className="ds-brand"><span className="ds-brand-icon" aria-hidden="true">▦</span><span className={collapsed ? 'ds-collapsed-label' : ''}>EscalaSimples</span><button type="button" className="ds-sidebar-toggle" onClick={() => setCollapsed(!collapsed)} aria-label={collapsed ? 'Expandir menu' : 'Recolher menu'}>☰</button></div>
      <nav aria-label="Navegação principal"><p className="ds-nav-heading">Principal</p>{nav(main)}<p className="ds-nav-heading">Administração</p>{nav(admin)}</nav>
      <div className="ds-account"><span className="ds-avatar">{(props.auth?.company?.name || 'E').charAt(0).toUpperCase()}</span><span className={collapsed ? 'ds-collapsed-label' : ''}><strong>{props.auth?.company?.name || 'Minha empresa'}</strong><small>{props.auth?.user?.name || 'Administrador'}</small></span><Link href="/logout" method="post" as="button" onClick={e => { if (onNavigate && !onNavigate()) e.preventDefault(); }} className="ds-logout">Sair</Link></div>
    </aside>
    <div className="ds-body"><header className="ds-topbar"><button type="button" className="ds-mobile-menu" onClick={() => setOpen(true)} aria-label="Abrir menu">☰</button><span>EscalaSimples / {title}</span><button type="button" className="ds-theme-button" onClick={() => setTheme(theme === 'dark' ? 'light' : 'dark')} aria-label={theme === 'dark' ? 'Ativar tema claro' : 'Ativar tema escuro'}>{theme === 'dark' ? '☀' : '☾'}</button></header><main className="ds-content">{active('/empresa') && <nav aria-label="Organização da empresa" className="ds-subnav">{[['Dados e localização', '/empresa'], ['Setores', '/setores'], ['Jornadas e padrões', '/jornadas'], ['Atribuições', '/atribuicoes']].map(([label, href]) => <Link key={href} href={href} aria-current={url.startsWith(href) ? 'page' : undefined}>{label}</Link>)}</nav>}{children}</main></div>
  </div>;
}
