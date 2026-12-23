(function () {
    let form = document.getElementById("shelterMedicalFilterForm");
    let body = document.getElementById("shelterMedicalBody");
    if (!form || !body) return;

    let qEl = document.getElementById("searchAnimal");

    function render(items) {
        while (body.firstChild) body.removeChild(body.firstChild);
        if (!items.length) {
            let tr = el("tr");
            tr.appendChild(el("td", { colspan: "5", style: "text-align:center;" }, "No medical logs found."));
            body.appendChild(tr);
            return;
        }
        items.forEach(function (lg) {
            let tr = el("tr");
            tr.appendChild(el("td", null, lg.log_date));
            tr.appendChild(el("td", null, lg.animal_name + " (#" + lg.listing_id + ")"));
            tr.appendChild(el("td", null, lg.treatment));
            tr.appendChild(el("td", null, lg.vet_name));
            tr.appendChild(el("td", null, lg.notes || "—"));
            body.appendChild(tr);
        });
    }

    async function runSearch() {
        let res = await apiGet("shelter-medical.search", { q: qEl ? qEl.value.trim() : "" });
        if (res.ok) render(res.data.items || []);
    }

    let debounced = debounce(runSearch, 300);
    form.addEventListener("submit", function (ev) { ev.preventDefault(); runSearch(); });
    if (qEl) qEl.addEventListener("input", debounced);
})();
