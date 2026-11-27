(() => {
    "use strict";

    const board = document.querySelector("[data-kitchen-board]");
    if (!board) return;

    const feedUrl = board.dataset.feedUrl;
    const csrf = board.dataset.csrf;
    const adminMode = board.dataset.adminMode === "1";
    const livePill = document.querySelector("[data-kitchen-live]");
    const countsRoot = document.querySelector("[data-kitchen-counts]");

    const formatElapsed = (seconds) => {
        const safe = Math.max(0, Math.floor(seconds));
        return `${Math.floor(safe / 60)}m ${safe % 60}s`;
    };

    const refreshElapsed = () => {
        board.querySelectorAll("[data-kitchen-ticket]").forEach((card) => {
            const printedAt = card.dataset.printedAt;
            const label = card.querySelector("[data-elapsed]");
            if (!printedAt || !label) return;
            const seconds = Math.max(0, Math.floor((Date.now() - Date.parse(printedAt)) / 1000));
            label.textContent = formatElapsed(seconds);
        });
    };

    const escapeHtml = (value) => String(value ?? "")
        .replaceAll("&", "&amp;")
        .replaceAll("<", "&lt;")
        .replaceAll(">", "&gt;")
        .replaceAll('"', "&quot;");

    const renderItems = (ticket) => (ticket.items || []).map((item) => {
        const isVoid = Boolean(item.is_void);
        const qty = isVoid ? (item.quantity || 0) : (item.active_quantity ?? item.quantity ?? 0);
        const cancelled = Number(item.cancelled_quantity || 0);
        const classes = [
            isVoid ? "is-void-line" : "",
            cancelled > 0 && !isVoid ? "is-partial-cancel" : "",
        ].filter(Boolean).join(" ");
        const cancelForm = (!adminMode && item.can_cancel && item.cancel_url) ? `
            <form method="POST" action="${escapeHtml(item.cancel_url)}" data-kitchen-cancel-item>
                <input type="hidden" name="_token" value="${escapeHtml(csrf)}">
                <input type="hidden" name="quantity" value="${escapeHtml(qty)}">
                <input type="hidden" name="reason" value="">
                <button class="button button-secondary kitchen-cancel-item-btn" type="submit">Cancel qty</button>
            </form>
        ` : "";

        return `
            <li class="${classes}">
                <strong>${escapeHtml(qty)}×</strong>
                <span>
                    ${escapeHtml(item.name || "Item")}
                    ${cancelled > 0 && !isVoid ? `<small class="kitchen-cancelled-note">${escapeHtml(cancelled)} cancelled</small>` : ""}
                </span>
                ${item.instructions ? `<em>${escapeHtml(item.instructions)}</em>` : ""}
                ${cancelForm}
            </li>
        `;
    }).join("");

    const renderTicket = (ticket) => {
        const statusClass = ticket.kitchen_status === "accepted" ? "confirmed" : ticket.kitchen_status;
        const typeLabel = String(ticket.order_type || "dine_in").replaceAll("_", " ");
        const modifiers = [
            ticket.is_void ? "is-void" : "",
            ticket.is_additional ? "is-additional" : "",
        ].filter(Boolean).join(" ");
        const actions = adminMode ? "" : `
            <footer class="kitchen-ticket-actions">
                ${ticket.next_status ? `
                    <form method="POST" action="${escapeHtml(ticket.update_url)}" data-kitchen-action>
                        <input type="hidden" name="_token" value="${escapeHtml(csrf)}">
                        <input type="hidden" name="_method" value="PATCH">
                        <input type="hidden" name="status" value="${escapeHtml(ticket.next_status)}">
                        <button class="button button-primary" type="submit">${escapeHtml(ticket.next_label || "Update")}</button>
                    </form>
                ` : ""}
                ${ticket.can_cancel ? `
                    <form method="POST" action="${escapeHtml(ticket.update_url)}" data-kitchen-action data-confirm="Cancel this kitchen ticket?">
                        <input type="hidden" name="_token" value="${escapeHtml(csrf)}">
                        <input type="hidden" name="_method" value="PATCH">
                        <input type="hidden" name="status" value="cancelled">
                        <input type="hidden" name="reason" value="Cancelled from kitchen display">
                        <button class="button button-secondary" type="submit">Cancel ticket</button>
                    </form>
                ` : ""}
                <a class="button button-secondary" href="${escapeHtml(ticket.print_url)}" target="_blank" rel="noopener">Print</a>
            </footer>
        `;

        return `
            <article class="kitchen-ticket kitchen-status-${escapeHtml(ticket.kitchen_status)} ${modifiers}" data-kitchen-ticket="${escapeHtml(ticket.id)}" data-status="${escapeHtml(ticket.kitchen_status)}" data-printed-at="${escapeHtml(ticket.printed_at)}">
                <header class="kitchen-ticket-header">
                    <div>
                        <strong class="kitchen-ticket-number">${escapeHtml(ticket.kot_number)}</strong>
                        <span class="kitchen-ticket-order">${escapeHtml(ticket.order_number)}</span>
                    </div>
                    <span class="order-status-badge order-status-${escapeHtml(statusClass)}">${escapeHtml(String(ticket.kitchen_status || "").replace(/^./, (c) => c.toUpperCase()))}</span>
                </header>
                <div class="kitchen-ticket-meta">
                    <span>${escapeHtml(typeLabel.replace(/\b\w/g, (c) => c.toUpperCase()))}</span>
                    ${ticket.table_number ? `<span>Table ${escapeHtml(ticket.table_number)}</span>` : ""}
                    <span>Round ${escapeHtml(ticket.kot_sequence || 1)}${ticket.is_void ? "" : `/${escapeHtml(ticket.rounds_total || ticket.kot_sequence || 1)}`}</span>
                    ${ticket.is_void ? `<span class="kitchen-void-pill">Void notice</span>` : ""}
                    ${ticket.is_additional ? `<span class="kitchen-add-pill">Additional</span>` : ""}
                    <span>${escapeHtml(ticket.printed_at_label)}</span>
                    <span class="kitchen-elapsed" data-elapsed>${escapeHtml(formatElapsed(ticket.elapsed_seconds))}</span>
                    <span class="kitchen-pay-pill">${escapeHtml(String(ticket.payment_status || "unpaid").replaceAll("_", " "))}</span>
                </div>
                <ul class="kitchen-item-list">${renderItems(ticket)}</ul>
                ${actions}
            </article>
        `;
    };

    const applyCounts = (counts) => {
        if (!countsRoot || !counts) return;
        Object.entries(counts).forEach(([key, value]) => {
            const node = countsRoot.querySelector(`[data-count="${key}"]`);
            if (node) node.textContent = String(value);
        });
    };

    const syncBoard = async () => {
        if (!feedUrl || document.hidden) return;
        try {
            const response = await fetch(feedUrl, {
                credentials: "same-origin",
                headers: { Accept: "application/json" },
                cache: "no-store",
            });
            if (!response.ok) return;
            const payload = await response.json();
            applyCounts(payload.counts || {});
            const tickets = payload.tickets || [];
            if (tickets.length === 0) {
                board.innerHTML = `
                    <div class="empty-state kitchen-empty" data-kitchen-empty>
                        <h3>No kitchen tickets</h3>
                        <p>Print a KOT from POS to send tickets here. Unpaid drafts appear immediately.</p>
                    </div>
                `;
            } else {
                board.innerHTML = tickets.map(renderTicket).join("");
            }
            if (livePill) livePill.textContent = "Live · updated";
        } catch (_) {
            if (livePill) livePill.textContent = "Live · retrying";
        }
    };

    document.querySelectorAll("[data-kitchen-filters]").forEach((form) => {
        let timer;
        form.querySelectorAll("[data-auto-submit]").forEach((control) => {
            control.addEventListener("change", () => form.requestSubmit());
        });
        form.querySelectorAll("[data-debounce]").forEach((control) => {
            control.addEventListener("input", () => {
                window.clearTimeout(timer);
                timer = window.setTimeout(() => form.requestSubmit(), 350);
            });
        });
    });

    board.addEventListener("submit", async (event) => {
        const cancelForm = event.target.closest("[data-kitchen-cancel-item]");
        if (cancelForm && !adminMode) {
            event.preventDefault();
            const maxQty = Number(cancelForm.querySelector("input[name='quantity']")?.value || 1);
            const qtyRaw = window.prompt(`Cancel how many? (1-${maxQty})`, String(maxQty));
            if (qtyRaw === null) return;
            const quantity = Number.parseInt(qtyRaw, 10);
            if (!Number.isFinite(quantity) || quantity < 1 || quantity > maxQty) {
                window.alert("Enter a valid cancellation quantity.");
                return;
            }
            const reason = window.prompt("Cancellation reason (required)");
            if (!reason || reason.trim().length < 3) {
                window.alert("A cancellation reason is required.");
                return;
            }
            cancelForm.querySelector("input[name='quantity']").value = String(quantity);
            cancelForm.querySelector("input[name='reason']").value = reason.trim();
            const button = cancelForm.querySelector("button[type='submit']");
            if (button) button.disabled = true;
            try {
                const response = await fetch(cancelForm.action, {
                    method: "POST",
                    credentials: "same-origin",
                    headers: {
                        Accept: "application/json",
                        "X-Requested-With": "XMLHttpRequest",
                    },
                    body: new FormData(cancelForm),
                });
                if (!response.ok) {
                    const payload = await response.json().catch(() => ({}));
                    window.alert(payload.message || Object.values(payload.errors || {}).flat()[0] || "Cancellation failed.");
                    return;
                }
                await syncBoard();
            } catch (_) {
                window.alert("Cancellation failed.");
            } finally {
                if (button) button.disabled = false;
            }
            return;
        }

        const form = event.target.closest("[data-kitchen-action]");
        if (!form || adminMode) return;
        event.preventDefault();
        if (form.dataset.confirm && !window.confirm(form.dataset.confirm)) return;
        const button = form.querySelector("button[type='submit']");
        if (button) button.disabled = true;
        try {
            const response = await fetch(form.action, {
                method: "POST",
                credentials: "same-origin",
                headers: {
                    Accept: "application/json",
                    "X-Requested-With": "XMLHttpRequest",
                },
                body: new FormData(form),
            });
            if (!response.ok) {
                const payload = await response.json().catch(() => ({}));
                window.alert(payload.message || Object.values(payload.errors || {}).flat()[0] || "Kitchen update failed.");
                return;
            }
            await syncBoard();
        } catch (_) {
            window.alert("Kitchen update failed.");
        } finally {
            if (button) button.disabled = false;
        }
    });

    window.setInterval(refreshElapsed, 1000);
    window.setInterval(syncBoard, 8000);
    refreshElapsed();
})();
