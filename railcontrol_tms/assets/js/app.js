document.addEventListener('DOMContentLoaded',()=>{document.querySelectorAll('[data-confirm]').forEach(el=>el.addEventListener('click',e=>{if(!confirm(el.dataset.confirm))e.preventDefault()}));});
/* Mobile/tablet sidebar: backdrop + close on outside tap / Esc / link tap */
document.addEventListener('DOMContentLoaded', () => {
    const sidebar = document.getElementById('sidebar');
    if (!sidebar) return;

    const backdrop = document.createElement('div');
    backdrop.className = 'sidebar-backdrop';
    document.body.appendChild(backdrop);

    const sync = () => document.body.classList.toggle('sidebar-open', sidebar.classList.contains('open'));
    new MutationObserver(sync).observe(sidebar, { attributes: true, attributeFilter: ['class'] });

    const close = () => sidebar.classList.remove('open');
    backdrop.addEventListener('click', close);
    sidebar.querySelectorAll('a').forEach(a => a.addEventListener('click', close));
    document.addEventListener('keydown', e => { if (e.key === 'Escape') close(); });
    window.addEventListener('resize', () => { if (window.innerWidth > 1024) close(); });
});
