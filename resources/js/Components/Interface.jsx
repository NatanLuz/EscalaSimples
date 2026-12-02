import { useEffect, useRef } from 'react';

export function PageHeading({ title, description, actions }) {
  return <div className="flex flex-wrap items-start justify-between gap-4"><div><h1 className="text-3xl font-bold">{title}</h1>{description && <p className="mt-2 text-sm text-slate-400">{description}</p>}</div>{actions && <div className="flex flex-wrap gap-2">{actions}</div>}</div>;
}

export function Panel({ children, className = '' }) {
  return <section className={`rounded-xl border border-slate-700 bg-slate-900 p-5 ${className}`}>{children}</section>;
}

export function EmptyState({ children }) {
  return <p className="py-5 text-sm text-slate-400">{children}</p>;
}

export function Feedback({ message, error = false }) {
  return message ? <p role={error ? 'alert' : 'status'} className={`mt-4 rounded p-3 text-sm ${error ? 'bg-rose-950 text-rose-200' : 'bg-emerald-950 text-emerald-200'}`}>{message}</p> : null;
}

export function Drawer({ title, onClose, children }) {
  const panel = useRef(null);
  useEffect(() => {
    const previous = document.activeElement;
    panel.current?.focus();
    const keydown = event => {
      if (event.key === 'Escape') onClose();
      if (event.key !== 'Tab') return;
      const controls = Array.from(panel.current?.querySelectorAll('button:not(:disabled), a[href], input:not(:disabled), select:not(:disabled), textarea:not(:disabled), [tabindex]:not([tabindex="-1"])') || []);
      if (!controls.length) { event.preventDefault(); return; }
      const first = controls[0], last = controls[controls.length - 1];
      if (event.shiftKey && (document.activeElement === first || document.activeElement === panel.current)) { event.preventDefault(); last.focus(); }
      else if (!event.shiftKey && document.activeElement === last) { event.preventDefault(); first.focus(); }
    };
    document.addEventListener('keydown', keydown);
    return () => { document.removeEventListener('keydown', keydown); previous?.focus(); };
  }, [onClose]);
  return <div className="ds-drawer-backdrop" onMouseDown={event => { if (event.target === event.currentTarget) onClose(); }}>
    <section ref={panel} tabIndex={-1} role="dialog" aria-modal="true" aria-labelledby="drawer-title" className="ds-drawer">
      <div className="flex items-center justify-between gap-4"><h2 id="drawer-title" className="text-xl font-semibold">{title}</h2><button type="button" onClick={onClose} aria-label="Fechar painel" className="p-2 text-xl">×</button></div>
      {children}
    </section>
  </div>;
}
