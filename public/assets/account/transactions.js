/* =========================================================
   HRZPLAY — TRANSACTION FILTER INTERACTIONS
   Phase 3.3.7.7
========================================================= */

(() => {
    "use strict";

    function initTransactionFilters() {
        const root = document.getElementById("hrzAccount");

        const form = root?.querySelector(
            "[data-ha-history-filter]"
        );

        if (!form || form.dataset.enhanced === "true") {
            return;
        }

        const search = form.querySelector('[name="q"]');
        const period = form.querySelector('[name="period"]');
        const clearButton = form.querySelector(
            "[data-ha-search-clear]"
        );

        if (!search || !period || !clearButton) {
            return;
        }

        const page = document.documentElement;
        const moreStatuses = form.querySelector("[data-ha-status-more]");

        const debounceDelay = 400;

        const results = root.querySelector("[data-ha-history-results]");
        const loading = root.querySelector("[data-ha-history-loading]");
        let loadingTimer = null;
        function resetLoading() {
            window.clearTimeout(loadingTimer);
            loadingTimer = null;
            if (results) {
                results.hidden = false;
                results.removeAttribute("aria-busy");
            }
            if (loading) loading.hidden = true;
        }
        function scheduleLoading() {
            if (!results || !loading) return;
            results.setAttribute("aria-busy", "true");
            window.clearTimeout(loadingTimer);
            loadingTimer = window.setTimeout(() => {
                loadingTimer = null;
                results.hidden = true;
                loading.hidden = false;
            }, 180);
        }
        let timer = null;
        let submitting = false;
        let composing = false;

        const originalPlaceholder = search.placeholder;

        function filterSignature() {
            const selected = form.querySelector(
                '[name="status"]:checked'
            );

            return JSON.stringify([
                search.value.trim(),
                selected?.value || "all",
                period.value
            ]);
        }

        const initialSignature = filterSignature();

        function updateClearButton() {
            clearButton.hidden = search.value.length === 0;
        }

        function syncLanguage() {
            const english = /^en(?:-|$)/i.test(page.lang);

            search.placeholder = english
                ? (search.dataset.placeholderEn || originalPlaceholder)
                : originalPlaceholder;
        }

        function cancelPending() {
            window.clearTimeout(timer);
            timer = null;
        }

        function submitFilters() {
            cancelPending();

            if (
                submitting ||
                composing ||
                filterSignature() === initialSignature
            ) {
                return;
            }

            if (form.checkValidity()) {
                form.requestSubmit();
            }
        }

        function scheduleSearch() {
            cancelPending();
            updateClearButton();

            if (composing) return;

            timer = window.setTimeout(
                submitFilters,
                debounceDelay
            );
        }

        // Search with debounce.
        search.addEventListener("input", scheduleSearch);

        // Support IME input without premature submission.
        search.addEventListener("compositionstart", () => {
            composing = true;
            cancelPending();
        });

        search.addEventListener("compositionend", () => {
            composing = false;
            scheduleSearch();
        });

        // Status and period filters apply immediately.
        form.addEventListener("change", event => {
            if (
                event.target.matches(
                    '[name="status"], [name="period"]'
                )
            ) {
                if (event.target.matches('[name="status"]') && moreStatuses) {
                    if (moreStatuses.contains(event.target)) moreStatuses.querySelector("summary")?.focus();
                    moreStatuses.open = false;
                }
                submitFilters();
            }
        });

        // Clear search without resetting other filters.
        clearButton.addEventListener("click", () => {
            search.value = "";
            updateClearButton();
            search.focus();
            submitFilters();
        });

        // Additional status menu interactions.
        if (moreStatuses) {
            const trigger = moreStatuses.querySelector("summary");

            document.addEventListener("click", event => {
                if (
                    moreStatuses.open &&
                    !moreStatuses.contains(event.target)
                ) {
                    moreStatuses.open = false;
                }
            });

            moreStatuses.addEventListener("keydown", event => {
                if (event.key === "Escape" && moreStatuses.open) {
                    event.preventDefault();

                    moreStatuses.open = false;
                    trigger?.focus();
                }
            });
        }

        // Prevent duplicate submissions.
        form.addEventListener("submit", event => {
            cancelPending();

            if (submitting || composing) {
                event.preventDefault();
                return;
            }

            submitting = true;
            form.setAttribute("aria-busy", "true");
            scheduleLoading();
        });

        // Restore state when returning via browser history.
        window.addEventListener("pageshow", () => {
            submitting = false;
            resetLoading();
            form.removeAttribute("aria-busy");
            updateClearButton();
        });

        window.addEventListener("pagehide", () => {
            cancelPending();
            resetLoading();
        });

        new MutationObserver(syncLanguage).observe(page, {
            attributes: true,
            attributeFilter: ["lang"]
        });

        syncLanguage();
        updateClearButton();

        form.dataset.enhanced = "true";
    }

    if (document.readyState === "loading") {
        document.addEventListener(
            "DOMContentLoaded",
            initTransactionFilters,
            { once: true }
        );
    } else {
        initTransactionFilters();
    }
})();
