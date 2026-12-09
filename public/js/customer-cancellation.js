(() => {
    "use strict";
    document.querySelectorAll("[data-cco-cancel-dialog]").forEach((dialog) => {
        const trigger = document.querySelector(`[data-cco-cancel-open="${dialog.id}"]`);
        const form = dialog.querySelector("[data-cco-cancel-form]");
        const other = form.querySelector("[data-cco-other]");
        const textarea = form.elements.namedItem("other_reason");
        function syncOther() {
            const custom = form.querySelector('input[name="reason"]:checked')?.value === "other";
            other.hidden = !custom;
            textarea.disabled = !custom;
            textarea.required = custom;
            textarea.setCustomValidity(custom && textarea.value.trim().length < 3 ? "Enter at least 3 characters." : "");
            other.querySelector("[data-cco-count]").textContent = `${textarea.value.length}/250 characters`;
        }
        trigger?.addEventListener("click", () => { syncOther(); if (!dialog.open) dialog.showModal(); });
        dialog.querySelectorAll("[data-cco-cancel-close]").forEach((button) => button.addEventListener("click", () => dialog.close()));
        dialog.addEventListener("close", () => trigger?.focus());
        form.addEventListener("change", syncOther);
        textarea.addEventListener("input", syncOther);
        form.addEventListener("submit", (event) => { syncOther(); if (!form.reportValidity()) event.preventDefault(); });
        syncOther();
    });
})();
