/* =========================================================
   HRZPLAY — TRANSACTION FILTER INTERACTIONS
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

        const originalPlaceholder = search.dataset.placeholderId || search.placeholder;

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

            // A checked radio outside the disclosure otherwise takes the only Tab stop.
            moreStatuses.addEventListener("toggle", () => {
                if (!moreStatuses.open || !trigger?.matches(":focus-visible")) return;
                const option = moreStatuses.querySelector("input:checked") || moreStatuses.querySelector("input");
                option?.focus();
            });
            moreStatuses.addEventListener("focusout", event => {
                if (event.relatedTarget && !moreStatuses.contains(event.relatedTarget)) {
                    moreStatuses.open = false;
                }
            });

            document.addEventListener("click", event => {
                if (
                    moreStatuses.open &&
                    !moreStatuses.contains(event.target)
                ) {
                    moreStatuses.open = false;
                }
            });

            form.addEventListener("keydown", event => {
                const radio = event.target.matches('input[name="status"]');
                if (!radio && event.target !== trigger) return;
                // Move focus without a GET on each arrow. Space or Enter applies the choice.
                // With a secondary selection the closed disclosure is the only Tab stop.
                const step = { ArrowUp: -1, ArrowDown: 1, ArrowLeft: -1, ArrowRight: 1 }[event.key];
                if (step) {
                    const group = moreStatuses.open ? moreStatuses : form.querySelector(".ha-status-primary");
                    const choices = [...group.querySelectorAll("input")];
                    const current = radio ? choices.indexOf(event.target) : (step > 0 ? -1 : 0);
                    event.preventDefault();
                    choices[(current + step + choices.length) % choices.length]?.focus();
                } else if (radio && event.key === "Enter") {
                    event.preventDefault();
                    event.target.click();
                } else if (event.key === "Escape" && moreStatuses.open) {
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
