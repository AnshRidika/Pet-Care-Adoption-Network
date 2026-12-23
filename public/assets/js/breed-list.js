/**
 * Switches the breed input's HTML5 datalist between dogBreedList and catBreedList
 * whenever the species select changes. Uses no fetch() — breeds come from PHP models/Breed.php.
 */
(function () {
    document.querySelectorAll("select[data-breed-input]").forEach(function (select) {
        let targetId = select.getAttribute("data-breed-input");
        let input = document.getElementById(targetId);
        if (!input) return;

        function syncList() {
            if (select.value === "dog") {
                input.setAttribute("list", "dogBreedList");
            } else if (select.value === "cat") {
                input.setAttribute("list", "catBreedList");
            } else {
                input.removeAttribute("list");
            }
        }

        select.addEventListener("change", syncList);
        syncList();
    });
})();
