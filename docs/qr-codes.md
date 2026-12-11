# QR codes for trolleys

A QR code stuck on a trolley opens **that trolley's page** on the phone. It is the easiest first-time entry: no typing, no searching. Trolley pages are public read-only content, so the visitor sees the shelves and items immediately; a second tap offers to install the app, and the visited data is then available offline.

## Link format

```
https://YOUR-SITE/trolleys/?trolley=<ID>
```

- `<ID>` is the trolley's WordPress post ID: open the trolley in the admin and read `post=<ID>` in the address bar.
- If you renamed page slugs with the *Clean URLs* tool, use the real address of your Trolleys page (open it in the browser and copy the address).

## Generating codes

Any QR generator works. To make a labelled PNG for many trolleys at once, use the helper script:

```bash
pip install "qrcode[pil]"
python scripts/make-qr.py --base https://hospital.example.org/trolleys/ --ids 12 15 18 --out qr/
```

It writes `trolley-12.png`, … with the trolley number printed under each code.

## Printing tips

- At least **3 × 3 cm**, with a white border (quiet zone) of about 4 modules.
- Print black on white, matte; laminate or use a sticker that survives disinfecting wipes.
- Stick it where it is easy to scan: the front panel or top, not on a curved or reflective surface.
- Print the short URL or trolley name under the code as a fallback.
- Test with two or three different phones before printing a batch.
- Never put patient information on the label.

## Optional: first-time install flow

1. Scan the code on the trolley.
2. Browse the trolley (works without login).
3. Choose **Add to Home screen** (Android: *Install app*).
4. Sign up from the app; a supervisor approves the request in Telegram or Bale ([guide](n8n-approvals.md)).
