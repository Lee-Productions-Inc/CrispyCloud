/* CrispyCloud: page interactions. Keep the Blade view markup-only. */
(function () {
    const noEffect = document.getElementById("air-no-effect-checkbox");
    const amounts = document.querySelectorAll(
        "#air-recipe-table [data-stock-amount]",
    );
    const search = document.getElementById("air-ingredient-search");
    if (search)
        search.addEventListener("input", () => {
            const term = search.value.trim().toLocaleLowerCase();
            document
                .querySelectorAll("#air-recipe-table tbody tr")
                .forEach((row) => {
                    row.hidden = !row.textContent
                        .toLocaleLowerCase()
                        .includes(term);
                });
        });
    const costOutput = document.getElementById("air-recipe-cost");
    function previewCost() {
        if (!costOutput) return;
        let total = 0;
        let missing = false;
        amounts.forEach(input => {
            const qty = Number(input.value);
            if (!Number.isFinite(qty) || qty <= 0) return;
            if (input.dataset.unitCost === "") missing = true;
            else total += Math.round(qty * Number(input.dataset.unitCost) * 100) / 100;
        });
        costOutput.textContent = missing ? "Estimated recipe cost: unavailable (missing unit costs)" : `Estimated recipe cost: ₱${total.toFixed(2)}`;
    }
    amounts.forEach(input => input.addEventListener("input", previewCost));
    if (!noEffect) return;
    function sync() {
        if (noEffect.checked)
            amounts.forEach((input) => {
                input.value = "0";
                input.disabled = true;
            });
        else
            amounts.forEach((input) => {
                input.disabled = false;
            });
        previewCost();
    }
    noEffect.addEventListener("change", sync);
    if (noEffect.checked) sync();
    else previewCost();
})();
