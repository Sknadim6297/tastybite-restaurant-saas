/**
 * POS Bill / KOT print helper.
 *
 * Browser JavaScript cannot silently bypass the system print dialog by itself.
 * Silent printing requires an external setup:
 * - Chrome/Edge kiosk printing: --kiosk-printing
 * - Optional production bridge: window.tastyBiteSilentPrint (e.g. QZ Tray wrapper)
 * Normal window.print() remains the reliable fallback.
 */
(function () {
    'use strict';

    function fallbackPrint() {
        window.print();
    }

    async function trySilentPrint() {
        if (typeof window.tastyBiteSilentPrint !== 'function') {
            return false;
        }

        await window.tastyBiteSilentPrint({
            documentTitle: document.title,
            paperMm: document.querySelector('[data-paper-mm]')?.getAttribute('data-paper-mm') || null,
            type: document.body?.dataset?.printDocument || 'receipt',
        });

        return true;
    }

    async function printDocument(event) {
        if (event) {
            event.preventDefault();
        }

        try {
            const usedSilent = await trySilentPrint();
            if (!usedSilent) {
                fallbackPrint();
            }
        } catch (error) {
            console.warn('Silent print unavailable; using browser print dialog.', error);
            fallbackPrint();
        }
    }

    function bindPrintTriggers() {
        document.querySelectorAll('[data-print-trigger]').forEach((button) => {
            button.addEventListener('click', printDocument);
        });
    }

    window.TastyBitePosPrint = {
        print: printDocument,
        fallbackPrint,
    };

    if (document.readyState === 'loading') {
        document.addEventListener('DOMContentLoaded', bindPrintTriggers);
    } else {
        bindPrintTriggers();
    }
})();
