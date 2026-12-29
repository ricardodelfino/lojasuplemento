"""Logo provisorio da Loja Suplemento (etapa 1: com "Meu Mundo Fit" embaixo).

Texto convertido em curva (nao depende de fonte instalada no visitante), na
Montserrat Black Italic, no estilo do logo do Meu Mundo Fit (italico pesado,
azul + branco). Gera em theme/img/:
  logo-escuro.svg   para fundo escuro (cabecalho preto)
  logo-claro.svg    para fundo claro (e-mail, nota, documento)
  logo-so-loja-*.svg  etapa 2 (sem "Meu Mundo Fit"), pronto para quando trocar
  icone.svg         favicon / icone quadrado ("LS")
Uso: python scripts/logo/gerar-logo.py [caminho/da/Montserrat-BlackItalic.ttf]
"""
import sys, pathlib
from fontTools.ttLib import TTFont
from fontTools.pens.svgPathPen import SVGPathPen
from fontTools.pens.boundsPen import BoundsPen

FONTE = sys.argv[1] if len(sys.argv) > 1 else 'C:/Windows/Fonts/Montserrat-BlackItalic.ttf'
FONTE_MMF = FONTE.replace('BlackItalic', 'ExtraBoldItalic')
AZUL = '#00a1de'   # destaque do Meu Mundo Fit (theme_mods do Storefront)
TEXTO_ESCURO = '#232323'
SAIDA = pathlib.Path(__file__).resolve().parents[2] / 'theme' / 'img'


class Fonte:
    def __init__(self, caminho):
        self.f = TTFont(caminho)
        self.gs = self.f.getGlyphSet()
        self.cmap = self.f.getBestCmap()
        self.upm = self.f['head'].unitsPerEm
        self.hmtx = self.f['hmtx']
        self.kern = {}
        # kerning simples (GPOS par a par fica de fora: provisorio)

    def texto(self, s, x, y, tam, cor, track=0):
        """Devolve (svg, largura) do texto com a linha de base em y."""
        esc = tam / self.upm
        partes, cx = [], x
        for ch in s:
            g = self.cmap[ord(ch)]
            pen = SVGPathPen(self.gs)
            self.gs[g].draw(pen)
            d = pen.getCommands()
            if d:
                partes.append(f'<path transform="translate({cx:.2f} {y:.2f}) scale({esc:.5f} {-esc:.5f})" d="{d}"/>')
            cx += self.hmtx[g][0] * esc + track
        return f'<g fill="{cor}">' + ''.join(partes) + '</g>', cx - x - track


def svg(w, h, corpo, titulo):
    return (f'<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 {w:.0f} {h:.0f}" '
            f'width="{w:.0f}" height="{h:.0f}" role="img" aria-label="{titulo}">'
            f'<title>{titulo}</title>{corpo}</svg>\n')


def logo(claro, com_mmf):
    f = Fonte(FONTE)
    branco = TEXTO_ESCURO if claro else '#ffffff'
    T = 64
    a, wa = f.texto('LOJA', 6, T, T, AZUL, track=1)
    b, wb = f.texto('SUPLEMENTO', 6 + wa + 16, T, T, branco, track=1)
    w = 6 + wa + 16 + wb + 10
    corpo, h = a + b, T + 16
    if com_mmf:
        m = Fonte(FONTE_MMF)
        t2 = 36
        _, l1 = m.texto('MEU ', 0, 0, t2, AZUL)
        _, l2 = m.texto('MUNDO', 0, 0, t2, branco)
        _, l3 = m.texto('FIT', 0, 0, t2, AZUL)
        larg = l1 + l2 + l3
        x0 = w - larg - 10                      # alinhado a direita, sob "SUPLEMENTO"
        y2 = T + 46
        c1, _ = m.texto('MEU ', x0, y2, t2, AZUL)
        c2, _ = m.texto('MUNDO', x0 + l1, y2, t2, branco)
        c3, _ = m.texto('FIT', x0 + l1 + l2, y2, t2, AZUL)
        corpo += c1 + c2 + c3
        h = y2 + 10
    return svg(w, h, corpo, 'Loja Suplemento' + (' - Meu Mundo Fit' if com_mmf else ''))


def icone():
    f = Fonte(FONTE)
    T = 300
    l, wl = f.texto('L', 0, 0, T, AZUL)
    s, ws = f.texto('S', 0, 0, T, '#ffffff')
    x = (512 - (wl + ws - 10)) / 2
    l, _ = f.texto('L', x, 365, T, AZUL)
    s, _ = f.texto('S', x + wl - 10, 365, T, '#ffffff')
    return svg(512, 512, '<rect width="512" height="512" rx="96" fill="#000"/>' + l + s, 'Loja Suplemento')


SAIDA.mkdir(parents=True, exist_ok=True)
(SAIDA / 'logo-escuro.svg').write_text(logo(False, True), encoding='utf-8')
(SAIDA / 'logo-claro.svg').write_text(logo(True, True), encoding='utf-8')
(SAIDA / 'logo-so-loja-escuro.svg').write_text(logo(False, False), encoding='utf-8')
(SAIDA / 'logo-so-loja-claro.svg').write_text(logo(True, False), encoding='utf-8')
(SAIDA / 'icone.svg').write_text(icone(), encoding='utf-8')
print('ok', SAIDA)
