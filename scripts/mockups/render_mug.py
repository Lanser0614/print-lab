"""Render a white ceramic mug mockup (front: handle right, back: handle left)."""
import sys
import cairocffi as cairo
import numpy as np
from PIL import Image, ImageFilter

S = 1254
BG = (247, 247, 247)


def lin(ctx, x0, y0, x1, y1, stops):
    g = cairo.LinearGradient(x0, y0, x1, y1)
    for off, rgb, a in stops:
        g.add_color_stop_rgba(off, rgb[0] / 255, rgb[1] / 255, rgb[2] / 255, a)
    return g


def ellipse_path(ctx, cx, cy, rx, ry):
    ctx.save()
    ctx.translate(cx, cy)
    ctx.scale(rx, ry)
    ctx.new_sub_path()
    ctx.arc(0, 0, 1, 0, 2 * np.pi)
    ctx.restore()


def render(handle_right: bool, out: str) -> None:
    L, R = 0.24 * S, 0.76 * S
    T, B = 0.205 * S, 0.775 * S
    cx, rx = (L + R) / 2, (R - L) / 2
    ry_top, ry_bot = 0.042 * S, 0.048 * S

    # Background with a soft floor gradient and a blurred contact shadow.
    base = Image.new('RGB', (S, S), BG)
    grad = np.linspace(0, 1, S)[:, None]
    arr = np.asarray(base, dtype=np.float32)
    arr -= (grad ** 3 * 10)[:, :, None]
    shadow = Image.new('L', (S, S), 0)
    from PIL import ImageDraw
    d = ImageDraw.Draw(shadow)
    sx = 0.02 * S if handle_right else -0.02 * S
    d.ellipse([L - 0.01 * S + sx, B - 0.01 * S, R + 0.05 * S + sx, B + 0.075 * S], fill=120)
    shadow = shadow.filter(ImageFilter.GaussianBlur(0.03 * S))
    tight = Image.new('L', (S, S), 0)
    ImageDraw.Draw(tight).ellipse([L + 0.02 * S, B + 0.01 * S, R - 0.01 * S, B + 0.055 * S], fill=150)
    tight = tight.filter(ImageFilter.GaussianBlur(0.008 * S))
    sh = np.maximum(np.asarray(shadow, np.float32), np.asarray(tight, np.float32)) / 255.0
    arr = arr * (1 - 0.35 * sh[:, :, None])
    bg_img = Image.fromarray(np.clip(arr, 0, 255).astype(np.uint8))

    surface = cairo.ImageSurface(cairo.FORMAT_ARGB32, S, S)
    ctx = cairo.Context(surface)
    ctx.set_antialias(cairo.ANTIALIAS_BEST)

    # Light comes from the upper left in both views, like a studio shot.
    light = [
        (0.00, (196, 198, 202), 1), (0.06, (226, 228, 231), 1), (0.22, (250, 250, 251), 1),
        (0.34, (255, 255, 255), 1), (0.55, (246, 247, 248), 1), (0.82, (228, 230, 233), 1),
        (0.95, (210, 212, 216), 1), (1.00, (190, 192, 196), 1),
    ]

    # Handle (drawn first so the body covers its joints).
    hx = R if handle_right else L
    direction = 1 if handle_right else -1
    top_y, bot_y = T + 0.12 * S, B - 0.17 * S
    reach = 0.135 * S
    ctx.save()
    ctx.move_to(hx - direction * 0.02 * S, top_y)
    ctx.curve_to(hx + direction * reach * 1.25, top_y - 0.02 * S,
                 hx + direction * reach * 1.25, bot_y + 0.02 * S,
                 hx - direction * 0.02 * S, bot_y)
    ctx.set_line_cap(cairo.LINE_CAP_ROUND)
    path = ctx.copy_path()
    ctx.set_line_width(0.058 * S + 4.4)
    ctx.set_source_rgba(0.70, 0.71, 0.73, 0.75)
    ctx.stroke()
    ctx.append_path(path)
    ctx.set_line_width(0.058 * S)
    x0, x1 = (hx, hx + reach) if handle_right else (hx, hx - reach)
    ctx.set_source(lin(ctx, x0, 0, x1, 0, [(0, (235, 236, 238), 1), (0.55, (250, 250, 251), 1), (1, (205, 207, 211), 1)]))
    ctx.stroke()
    # Inner edge of the handle, slightly shaded.
    ctx.new_path()
    ctx.append_path(path)
    ctx.set_line_width(0.012 * S)
    ctx.translate(-direction * 0.016 * S, 0)
    ctx.set_source_rgba(0.75, 0.76, 0.78, 0.45)
    ctx.stroke()
    ctx.restore()

    # Body: straight sides, elliptical bottom edge.
    def body_path():
        ctx.new_path()
        ctx.move_to(L, T)
        ctx.line_to(L, B)
        ctx.save()
        ctx.translate(cx, B)
        ctx.scale(rx, ry_bot)
        ctx.arc_negative(0, 0, 1, np.pi, 0)
        ctx.restore()
        ctx.line_to(R, T)
        ctx.save()
        ctx.translate(cx, T)
        ctx.scale(rx, ry_top)
        ctx.arc(0, 0, 1, 0, np.pi)
        ctx.restore()
        ctx.close_path()

    body_path()
    ctx.set_source(lin(ctx, L, 0, R, 0, light))
    ctx.fill_preserve()
    ctx.set_source(lin(ctx, 0, T, 0, B + ry_bot, [(0, (255, 255, 255), 0.0), (0.75, (0, 0, 0), 0.0), (1, (0, 0, 0), 0.07)]))
    ctx.fill_preserve()
    ctx.set_source_rgba(0.70, 0.71, 0.73, 0.55)
    ctx.set_line_width(2.2)
    ctx.stroke()

    # Soft vertical specular band.
    hl = L + (R - L) * 0.27
    ctx.save()
    body_path()
    ctx.clip()
    ctx.rectangle(hl - 0.05 * S, T, 0.1 * S, B - T + ry_bot)
    ctx.set_source(lin(ctx, hl - 0.05 * S, 0, hl + 0.05 * S, 0, [(0, (255, 255, 255), 0), (0.5, (255, 255, 255), 0.65), (1, (255, 255, 255), 0)]))
    ctx.fill()
    ctx.restore()

    # Rim and opening.
    ellipse_path(ctx, cx, T, rx, ry_top)
    ctx.set_source(lin(ctx, L, 0, R, 0, [(0, (226, 228, 231), 1), (0.35, (255, 255, 255), 1), (1, (222, 224, 227), 1)]))
    ctx.fill_preserve()
    ctx.set_source_rgba(0.70, 0.71, 0.73, 0.55)
    ctx.set_line_width(2.2)
    ctx.stroke()
    inner_rx, inner_ry = rx - 0.016 * S, ry_top - 0.0075 * S
    ellipse_path(ctx, cx, T + 0.002 * S, inner_rx, inner_ry)
    ctx.set_source(lin(ctx, 0, T - inner_ry, 0, T + inner_ry, [(0, (184, 186, 190), 1), (0.6, (214, 216, 219), 1), (1, (236, 237, 239), 1)]))
    ctx.fill()

    surface.flush()
    buf = np.frombuffer(surface.get_data(), np.uint8).reshape(S, S, 4)
    rgba = buf[:, :, [2, 1, 0, 3]].copy()  # cairo stores premultiplied BGRA
    a = rgba[:, :, 3:4].astype(np.float32) / 255.0
    fg = rgba[:, :, :3].astype(np.float32)
    bgf = np.asarray(bg_img, np.float32)
    outa = fg + bgf * (1 - a)
    Image.fromarray(np.clip(outa, 0, 255).astype(np.uint8)).save(out)


if __name__ == '__main__':
    target = sys.argv[1]
    render(True, f'{target}/white-front.png')
    render(False, f'{target}/white-back.png')
