(function () {
    let form = document.getElementById("homeFilterForm");
    let grid = document.getElementById("adoptionGrid");
    let summary = document.getElementById("filterSummary");
    if (!form || !grid) return;

    let qEl = document.getElementById("searchQuery");
    let spEl = document.getElementById("filterSpecies");
    let srcEl = document.getElementById("filterSource");

    function render(items, q, species, source) {
        while (grid.firstChild) grid.removeChild(grid.firstChild);
        if (summary) {
            while (summary.firstChild) summary.removeChild(summary.firstChild);
            summary.appendChild(el("strong", null, "Showing Results for: "));
            let parts = (q ? q + " / " : "") + species.charAt(0).toUpperCase() + species.slice(1) +
                " (" + source.charAt(0).toUpperCase() + source.slice(1) + ") — " + items.length + " pet(s)";
            summary.appendChild(document.createTextNode(parts));
        }

        if (!items.length) {
            let empty = el("div", { "class": "empty-state", "style": "grid-column: 1 / -1;" });
            empty.appendChild(el("h3", null, "No matching pets available right now"));
            empty.appendChild(el("p", null, "Try clearing your filters or check back soon."));
            grid.appendChild(empty);
            return;
        }

        items.forEach(function (pet) {
            let card = el("article");
            card.appendChild(el("img", { src: pet.photo_url, alt: pet.name, width: "150", height: "150" }));
            let sp = String(pet.species || "");
            card.appendChild(el("h3", null, pet.name + " (" + sp.charAt(0).toUpperCase() + sp.slice(1) + ")"));

            let meta = el("p");
            meta.appendChild(el("strong", null, "Breed: "));
            meta.appendChild(document.createTextNode(pet.breed + " | "));
            meta.appendChild(el("strong", null, "Age: "));
            meta.appendChild(document.createTextNode(pet.age + " Years | "));
            meta.appendChild(el("strong", null, "Gender: "));
            meta.appendChild(document.createTextNode(pet.gender));
            card.appendChild(meta);

            let srcP = el("p");
            srcP.appendChild(el("strong", null, "Source: "));
            let sr = String(pet.source || "");
            srcP.appendChild(document.createTextNode(sr.charAt(0).toUpperCase() + sr.slice(1) + " — " + pet.poster_name));
            card.appendChild(srcP);

            card.appendChild(el("p", null, pet.description || pet.health || ""));
            let link = el("a", { href: pet.adopt_url });
            link.appendChild(el("button", { type: "button" }, pet.adopt_label));
            card.appendChild(link);
            grid.appendChild(card);
        });
    }

    async function runSearch() {
        let q = qEl ? qEl.value.trim() : "";
        let species = spEl ? spEl.value : "all";
        let source = srcEl ? srcEl.value : "all";
        let res = await apiGet("pets.search", { q: q, species: species, source: source });
        if (res.ok) {
            render(res.data.items || [], q, species, source);
        }
    }

    let debounced = debounce(runSearch, 300);
    form.addEventListener("submit", function (ev) {
        ev.preventDefault();
        runSearch();
    });
    if (qEl) qEl.addEventListener("input", debounced);
    if (spEl) spEl.addEventListener("change", runSearch);
    if (srcEl) srcEl.addEventListener("change", runSearch);
})();
