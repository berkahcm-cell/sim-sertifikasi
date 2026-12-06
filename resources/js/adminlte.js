import 'admin-lte/dist/js/adminlte.js';

// AdminLTE injects accessibility skip links in English. Translate them after
// its own DOMContentLoaded initialisation has completed.
document.addEventListener('DOMContentLoaded', () => {
    document.querySelectorAll('.skip-link').forEach((link) => {
        if (link.getAttribute('href') === '#main') {
            link.textContent = 'Lewati ke konten utama';
        }

        if (link.getAttribute('href') === '#navigation') {
            link.textContent = 'Lewati ke navigasi';
        }
    });
});
