# POS Bill & KOT Silent Printing Setup

TastyBite opens Bill and KOT pages as an in-app preview. Printing starts only when staff click **Print**.

JavaScript alone cannot hide the browser print dialog. Use one of the options below for dialog-free printing on dedicated POS PCs.

## Default behavior (safe fallback)

1. Open Bill / KOT preview in the app.
2. Click **Print** → browser print dialog (or silent print if configured).
3. Click **Download PDF** → file download only (no print dialog).

## Option A — Chrome / Edge kiosk printing (Windows)

Best for a single dedicated POS terminal.

1. Create a Chrome shortcut, for example:
   ```text
   "C:\Program Files\Google\Chrome\Application\chrome.exe" --kiosk-printing --kiosk http://127.0.0.1:8000/restaurant/login
   ```
2. In Windows, set the thermal printer as the **default printer**.
3. In the printer preferences, set paper size to **58mm** or **80mm** to match **Profile → Thermal receipt paper size**.
4. Set printer density/darkness to maximum.
5. With `--kiosk-printing`, `window.print()` sends jobs to the default printer without showing the dialog.

Notes:

- Use a dedicated Windows user/profile for POS so staff cannot change the default printer accidentally.
- Prefer “Actual size” / 100% scale if any dialog still appears during setup testing without kiosk mode.

## Option B — QZ Tray (optional production bridge)

Use QZ Tray when you need named receipt/kitchen printers, multi-printer routing, or stricter production control.

1. Install [QZ Tray](https://qz.io/) on the POS PC.
2. Configure signing certificates per QZ Tray documentation.
3. Inject a site bridge that defines:

```js
window.tastyBiteSilentPrint = async function (context) {
  // Connect to QZ Tray, select the receipt or kitchen printer,
  // and print the current HTML/PDF job.
  // Throw on failure so TastyBite falls back to window.print().
};
```

4. TastyBite calls `tastyBiteSilentPrint` first when present, then falls back to the browser print dialog if it fails.

This repository does not ship a bundled QZ certificate or printer map. Treat QZ as an ops-managed integration.

## Verification checklist

- [ ] Opening Bill/KOT shows preview only (no auto print dialog).
- [ ] Print button prints (silent in kiosk/QZ, dialog otherwise).
- [ ] Download PDF downloads a file and does not open print dialog.
- [ ] Reprint Bill / Reprint KOT open preview only.
- [ ] 58mm / 80mm paper setting still matches physical roll.
- [ ] Logo, GST totals, payment rows, and KOT item notes still render.

## Limitations

- Without kiosk printing or a bridge like QZ Tray, the browser will show its print dialog.
- Silent printing is a workstation configuration concern, not an application-only feature.
- PDF download uses HTTP `Content-Disposition: attachment` and never triggers `window.print()`.
