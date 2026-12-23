(function () {
    let form = document.getElementById("ownerMedicalFilterForm");
    let body = document.getElementById("ownerMedicalBody");
    if (!form || !body) return;

    let qEl = document.getElementById("searchRecord");
    let typeEl = document.getElementById("filterType");
    let fromEl = document.getElementById("filterDateFrom");
    let toEl = document.getElementById("filterDateTo");

    function render(items) {
        while (body.firstChild) body.removeChild(body.firstChild);
        if (!items.length) {
            let tr = el("tr");
            tr.appendChild(el("td", { colspan: "7", style: "text-align:center;" }, "No medical records found."));
            body.appendChild(tr);
            return;
        }
        items.forEach(function (r) {
            let tr = el("tr");
            tr.appendChild(el("td", null, r.visit_date));
            tr.appendChild(el("td", null, r.pet_name));
            let tdType = el("td");
            tdType.appendChild(el("span", { "class": "status-pill" }, r.record_type));
            tr.appendChild(tdType);
            tr.appendChild(el("td", null, r.title));
            tr.appendChild(el("td", null, r.dosage || "—"));
            tr.appendChild(el("td", null, r.vet_name || "—"));
            let tdFile = el("td");
            if (r.file_url) {
                tdFile.appendChild(el("a", { href: r.file_url }, "Download"));
            } else {
                tdFile.textContent = "—";
            }
            tr.appendChild(tdFile);
            body.appendChild(tr);
        });
    }

    async function runSearch() {
        let res = await apiGet("medical.search", {
            q: qEl ? qEl.value.trim() : "",
            record_type: typeEl ? typeEl.value : "all",
            date_from: fromEl ? fromEl.value : "",
            date_to: toEl ? toEl.value : ""
        });
        if (res.ok) render(res.data.items || []);
    }

    let debounced = debounce(runSearch, 300);
    form.addEventListener("submit", function (ev) { ev.preventDefault(); runSearch(); });
    if (qEl) qEl.addEventListener("input", debounced);
    if (typeEl) typeEl.addEventListener("change", runSearch);
    if (fromEl) fromEl.addEventListener("change", runSearch);
    if (toEl) toEl.addEventListener("change", runSearch);
})();
