/* CrispyCloud — report presentation. */
(() => {
    "use strict";

    function initReportBars() {
        const setPercent = (selector, property) => {
            document.querySelectorAll(selector).forEach((element) => {
                const percent = Number(element.dataset.percent);
                if (!Number.isFinite(percent)) return;
                element.style[property] =
                    `${Math.max(0, Math.min(100, percent))}%`;
            });
        };
        setPercent("[data-report-bar-height]", "height");
        setPercent("[data-report-bar-width]", "width");
    }

    function init() {
        initReportBars();
    }

    if (document.readyState === "loading") {
        document.addEventListener("DOMContentLoaded", init, { once: true });
    } else {
        init();
    }
})();
