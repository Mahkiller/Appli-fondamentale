
(function () {
    const searchInput = document.getElementById('search');
    const form = document.getElementById('catalog-filters');
    const results = document.getElementById('catalog-results');

    if (!searchInput || !form || !results) return;

    const delay = 400;
    let timeoutId = null;
    let controller = null;

    async function search() {
        // Annuler la recherche précédente si elle existe
        if (controller) {
            controller.abort();
        }

        controller = new AbortController();

        const params = new URLSearchParams(new FormData(form));
        const url = form.action + '?' + params.toString();

        try {
            const response = await fetch(url, {
                method: 'GET',
                signal: controller.signal,
                headers: {
                    'X-Requested-With': 'XMLHttpRequest'
                }
            });

            if (!response.ok) {
                throw new Error('Erreur lors de la recherche');
            }

            const html = await response.text();

            const parser = new DOMParser();
            const documentHTML = parser.parseFromString(
                html,
                'text/html'
            );

            const newResults = documentHTML.getElementById(
                'catalog-results'
            );

            if (newResults) {
                results.innerHTML = newResults.innerHTML;

                // Mettre à jour l'adresse sans recharger la page
                window.history.replaceState({}, '', url);
            }

        } catch (error) {
            if (error.name !== 'AbortError') {
                console.error(error);
            }
        }
    }

    // Recherche automatique après 400 ms sans frappe
    searchInput.addEventListener('input', function () {
        clearTimeout(timeoutId);

        timeoutId = setTimeout(function () {
            search();
        }, delay);
    });

    // Recherche immédiate avec Entrée
    form.addEventListener('submit', function (event) {
        event.preventDefault();

        clearTimeout(timeoutId);
        search();
    });

})();
