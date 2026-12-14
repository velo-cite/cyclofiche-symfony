/*
 * Back-office : thème AdminLTE 3.2 (Bootstrap 4, servi depuis public/css) + icônes Font Awesome.
 * Le JS d'AdminLTE (jQuery) n'est pas chargé : les quelques comportements utiles sont ci-dessous.
 */
import '@fortawesome/fontawesome-free/css/all.css';

// Ouverture / fermeture du menu latéral
document.querySelectorAll('[data-widget="pushmenu"]').forEach((button) => button.addEventListener('click', (event) => {
    event.preventDefault();
    const body = document.body;
    if (window.innerWidth < 992) {
        body.classList.toggle('sidebar-open');
        body.classList.remove('sidebar-collapse');
    } else {
        body.classList.toggle('sidebar-collapse');
    }
}));

document.addEventListener('click', (event) => {
    // clic hors du menu ouvert sur mobile : on le referme
    if (document.body.classList.contains('sidebar-open') && !event.target.closest('.main-sidebar, [data-widget="pushmenu"]')) {
        document.body.classList.remove('sidebar-open');
    }

    // lignes de tableau cliquables (data-href), sans gêner les liens et boutons qu'elles contiennent
    const row = event.target.closest('tr[data-href]');
    if (row && !event.target.closest('a, button, input, select, form')) {
        window.location.href = row.dataset.href;
    }

    // fermeture des messages flash
    const close = event.target.closest('[data-dismiss="alert"]');
    if (close) {
        close.closest('.alert')?.remove();
    }
});

// Carte des cyclofiches (fiche utilisateur, fiche cyclofiche) : chargée seulement si la page en contient une
if (document.querySelector('[data-user-issues-map]')) {
    import('admin-user-map');
}
