const siapkanSidebar = () => {
    const sidebar = document.querySelector('[data-sidebar]');

    if (!sidebar) {
        return;
    }

    const tirai = document.querySelector('[data-tirai-sidebar]');
    const tombolBuka = Array.from(document.querySelectorAll('[data-buka-sidebar]'));
    const tombolTutup = sidebar.querySelector('[data-tutup-sidebar]');
    const tautan = sidebar.querySelectorAll('a[href]');
    const desktop = window.matchMedia('(min-width: 1024px)');
    let pemicuTerakhir = null;

    const aturTerbuka = (terbuka, { fokus = true } = {}) => {
        const laciTerbuka = terbuka && !desktop.matches;

        sidebar.dataset.terbuka = laciTerbuka ? 'true' : 'false';
        sidebar.inert = !desktop.matches && !laciTerbuka;

        if (tirai) {
            tirai.hidden = !laciTerbuka;
        }

        tombolBuka.forEach((tombol) => {
            tombol.setAttribute('aria-expanded', laciTerbuka ? 'true' : 'false');
        });

        document.body.style.overflow = laciTerbuka ? 'hidden' : '';

        if (!fokus) {
            return;
        }

        if (laciTerbuka) {
            tombolTutup?.focus();

            return;
        }

        pemicuTerakhir?.focus();
        pemicuTerakhir = null;
    };

    tombolBuka.forEach((tombol) => {
        tombol.addEventListener('click', () => {
            pemicuTerakhir = tombol;
            aturTerbuka(true);
        });
    });

    tombolTutup?.addEventListener('click', () => aturTerbuka(false));
    tirai?.addEventListener('click', () => aturTerbuka(false));

    tautan.forEach((item) => {
        item.addEventListener('click', () => {
            if (!desktop.matches) {
                aturTerbuka(false, { fokus: false });
            }
        });
    });

    document.addEventListener('keydown', (event) => {
        if (event.key === 'Escape' && sidebar.dataset.terbuka === 'true') {
            aturTerbuka(false);
        }
    });

    desktop.addEventListener('change', () => aturTerbuka(false, { fokus: false }));

    aturTerbuka(false, { fokus: false });
};

if (document.readyState === 'loading') {
    document.addEventListener('DOMContentLoaded', siapkanSidebar);
} else {
    siapkanSidebar();
}
