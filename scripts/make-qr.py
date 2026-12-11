#!/usr/bin/env python3
"""Make printable QR code PNGs that open a PinoMed trolley page.

  pip install "qrcode[pil]"
  python scripts/make-qr.py --base https://hospital.example.org/trolleys/ --ids 12 15 18 --out qr/
"""
import argparse
import os
import sys

try:
    import qrcode
    from PIL import Image, ImageDraw, ImageFont
except ImportError:
    sys.exit('Install the dependency first:  pip install "qrcode[pil]"')


def main():
    ap = argparse.ArgumentParser(description=__doc__, formatter_class=argparse.RawDescriptionHelpFormatter)
    ap.add_argument('--base', required=True, help='Address of the Trolleys page, e.g. https://site/trolleys/')
    ap.add_argument('--ids', required=True, nargs='+', type=int, help='Trolley post IDs')
    ap.add_argument('--out', default='qr', help='Output folder (default: qr)')
    ap.add_argument('--box', type=int, default=12, help='Pixels per QR module (default: 12)')
    a = ap.parse_args()

    if not a.base.startswith('https://'):
        print('Warning: use https:// so the installed app and offline mode work.', file=sys.stderr)
    os.makedirs(a.out, exist_ok=True)
    sep = '&' if '?' in a.base else '?'
    for tid in a.ids:
        url = f'{a.base}{sep}trolley={tid}'
        qr = qrcode.QRCode(error_correction=qrcode.constants.ERROR_CORRECT_Q, box_size=a.box, border=4)
        qr.add_data(url)
        qr.make(fit=True)
        img = qr.make_image(fill_color='black', back_color='white').convert('RGB')
        w, h = img.size
        canvas = Image.new('RGB', (w, h + 48), 'white')
        canvas.paste(img, (0, 0))
        label = f'Trolley {tid}'
        d = ImageDraw.Draw(canvas)
        font = ImageFont.load_default()
        tw = d.textlength(label, font=font)
        d.text(((w - tw) / 2, h + 14), label, fill='black', font=font)
        path = os.path.join(a.out, f'trolley-{tid}.png')
        canvas.save(path)
        print(path, '->', url)


if __name__ == '__main__':
    main()
