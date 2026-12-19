#!/usr/bin/env python3
"""Generate the GitHub social preview (1280x640) for LMS Kampus Mini.

Usage:
    pip install -r scripts/requirements.txt
    python3 scripts/make_social_preview.py

Output: docs/social-preview.png
"""

from pathlib import Path

from PIL import Image, ImageDraw, ImageFont

ROOT = Path(__file__).resolve().parent.parent
OUTPUT = ROOT / "docs" / "social-preview.png"

WIDTH, HEIGHT = 1280, 640

NAVY = (18, 58, 95)
TEAL = (13, 128, 128)
AMBER = (217, 144, 32)
CORAL = (201, 76, 58)
INK = (30, 41, 59)
MUTED = (100, 116, 139)
BG = (247, 250, 252)
CARD_BG = (255, 255, 255)
CARD_BORDER = (203, 220, 232)

FONT_CANDIDATES_BOLD = [
    "/usr/share/fonts/truetype/dejavu/DejaVuSans-Bold.ttf",
    "/usr/share/fonts/truetype/liberation/LiberationSans-Bold.ttf",
    "/usr/share/fonts/truetype/noto/NotoSans-Bold.ttf",
]
FONT_CANDIDATES_REGULAR = [
    "/usr/share/fonts/truetype/dejavu/DejaVuSans.ttf",
    "/usr/share/fonts/truetype/liberation/LiberationSans-Regular.ttf",
    "/usr/share/fonts/truetype/noto/NotoSans-Regular.ttf",
]


def load_font(candidates, size):
    for path in candidates:
        if Path(path).exists():
            return ImageFont.truetype(path, size)
    return ImageFont.load_default()


def fit_font(draw, candidates, text, max_width, start_size, min_size=14):
    """Shrink the font until the text fits within max_width."""
    size = start_size
    while size > min_size:
        font = load_font(candidates, size)
        if draw.textlength(text, font=font) <= max_width:
            return font
        size -= 2
    return load_font(candidates, min_size)


def main():
    img = Image.new("RGB", (WIDTH, HEIGHT), BG)
    draw = ImageDraw.Draw(img)

    # Top accent bar: teal / coral / amber segments.
    draw.rectangle([0, 0, 640, 14], fill=TEAL)
    draw.rectangle([640, 0, 1024, 14], fill=CORAL)
    draw.rectangle([1024, 0, WIDTH, 14], fill=AMBER)

    margin = 64
    content_width = WIDTH - 2 * margin

    # Eyebrow.
    eyebrow = "LEARNING MANAGEMENT SYSTEM  •  LARAVEL 13 + BREEZE + TAILWIND"
    font = fit_font(draw, FONT_CANDIDATES_BOLD, eyebrow, content_width, 25)
    draw.text((margin, 58), eyebrow, font=font, fill=TEAL)

    # Title.
    title = "LMS Kampus Mini"
    font = fit_font(draw, FONT_CANDIDATES_BOLD, title, content_width, 92)
    draw.text((margin, 102), title, font=font, fill=NAVY)

    # Subtitle.
    subtitle = "Learning Management System untuk Mahasiswa"
    font = fit_font(draw, FONT_CANDIDATES_BOLD, subtitle, content_width, 40)
    draw.text((margin, 216), subtitle, font=font, fill=INK)

    # Feature line.
    features = "Materi  •  Tugas  •  Quiz acak per mahasiswa  •  Absensi  •  Rekap Nilai"
    font = fit_font(draw, FONT_CANDIDATES_REGULAR, features, content_width, 29)
    draw.text((margin, 278), features, font=font, fill=MUTED)

    # KPI cards.
    cards = [
        ("3", "Kelas", "35 mahasiswa / kelas", TEAL),
        ("2", "Dosen", "1 admin kampus", NAVY),
        ("105", "Mahasiswa", "data demo fiktif", AMBER),
        ("8", "Tipe Soal Quiz", "acak di setiap nomor", CORAL),
    ]
    card_top = 348
    card_height = 150
    gap = 24
    card_width = (content_width - gap * (len(cards) - 1)) // len(cards)
    for i, (value, label, sub, color) in enumerate(cards):
        x0 = margin + i * (card_width + gap)
        x1 = x0 + card_width
        y1 = card_top + card_height
        draw.rounded_rectangle(
            [x0, card_top, x1, y1], radius=18, fill=CARD_BG, outline=color, width=3
        )
        inner = card_width - 36
        font = fit_font(draw, FONT_CANDIDATES_BOLD, value, inner, 58)
        draw.text((x0 + 18, card_top + 16), value, font=font, fill=color)
        font = fit_font(draw, FONT_CANDIDATES_BOLD, label, inner, 25)
        draw.text((x0 + 18, card_top + 88), label, font=font, fill=NAVY)
        font = fit_font(draw, FONT_CANDIDATES_REGULAR, sub, inner, 20)
        draw.text((x0 + 18, card_top + 118), sub, font=font, fill=MUTED)

    # Footer: author left, shuffle note right.
    author = "Ralphi Adam Subekti"
    font = fit_font(draw, FONT_CANDIDATES_BOLD, author, 420, 28)
    draw.text((margin, 552), author, font=font, fill=NAVY)

    note = "Nomor soal berbeda-beda untuk tiap mahasiswa"
    font = fit_font(draw, FONT_CANDIDATES_REGULAR, note, 640, 24)
    note_width = draw.textlength(note, font=font)
    draw.text((WIDTH - margin - note_width, 556), note, font=font, fill=MUTED)

    OUTPUT.parent.mkdir(parents=True, exist_ok=True)
    img.save(OUTPUT, "PNG")
    print(f"Wrote {OUTPUT} ({img.width}x{img.height})")


if __name__ == "__main__":
    main()
