# Check-in page, live updates, one-click WhatsApp, brown and gold theme

Date: 2026-12-17 · App: `laravel/`

## Intent
Reception works from the check-in page without refreshing it, and patients get WhatsApp messages without a paid API.

## Approaches considered for WhatsApp
- **One-click send (chosen):** the message is prepared, staff press Send in the clinic's own WhatsApp. No cost, no ban risk.
- Unofficial WhatsApp Web automation: automatic, but against WhatsApp's rules and needs an always-on server.
- Official WhatsApp API: automatic, but needs Meta setup and messages may cost money. Can be added later.

## Design
- **Check-in page:** search by token or name, counts, today's patients, last check-in, "WhatsApp to send".
- `POST /check-in {token}` checks in and returns JSON. `GET /check-in?token=` only prefills, so a refresh never checks anyone in.
- The signed QR link still checks in, then redirects to `/check-in`.
- A token that is skipped, completed or cancelled gives an error instead of "Checked in".
- **WhatsApp to send** also shows on the check-in page (whole clinic) and the doctor queue (that doctor's patients).
- **Live updates:** check-in, doctor queue, dashboard and patient token pages reload their data every 5 seconds and when the tab regains focus. Polling, not WebSockets: Vercel has no always-on worker.
- **Theme:** brown for actions, mustard gold for tokens, dark brown sidebar, cream pages. Green stays for success and WhatsApp, red for errors.

## Not included
A message to the patient on check-in, and camera scanning inside the page.
