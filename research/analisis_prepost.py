"""Analisis pre-test vs post-test, N-gain, dan SUS (PRD §10).

Pakai:  python research/analisis_prepost.py research/evaluasi.csv
Uji:    python research/analisis_prepost.py --self-test

CSV: file dari halaman admin Data evaluasi -> Unduh CSV (kolom user_id, pre_score, post_score, n_gain,
sus_score, dan skor per kompetensi). Hanya peserta yang punya pre dan post yang dianalisis.

Langkah (α = 0,05):
1. Uji normalitas Shapiro-Wilk pada selisih (post − pre), algoritma Royston (1995) seperti SPSS, R, dan SciPy.
2. Selisih normal (p ≥ 0,05): paired t-test, efek Cohen's dz. Tidak normal: Wilcoxon signed-rank
   (pendekatan normal dengan koreksi ties, tanpa koreksi kontinuitas seperti SPSS), efek r = |Z| / √n.
3. N-gain Hake per peserta: ≥ 0,7 tinggi, 0,3–0,7 sedang, < 0,3 rendah.
4. SUS: rata-rata dibandingkan target 68.
"""

import csv
import math
import sys
from statistics import NormalDist

N = NormalDist()
ALPHA = 0.05
COMPETENCIES = (('toko_berisiko', 'Toko berisiko'), ('ulasan_palsu', 'Ulasan palsu'), ('hak_konsumen', 'Hak konsumen'), ('langkah_komplain', 'Langkah komplain'))


def mean(xs):
    return sum(xs) / len(xs)


def sd(xs):  # sample SD (n − 1)
    m = mean(xs)
    return math.sqrt(sum((x - m) ** 2 for x in xs) / (len(xs) - 1))


def t_cdf(t, df):
    """Student t CDF by Simpson integration of the density from 0 (same as instrumen.py)."""
    c = math.exp(math.lgamma((df + 1) / 2) - math.lgamma(df / 2)) / math.sqrt(df * math.pi)
    f = lambda x: c * (1 + x * x / df) ** (-(df + 1) / 2)
    n = 2000
    h = abs(t) / n
    area = h / 3 * (f(0) + f(abs(t)) + sum((4 if i % 2 else 2) * f(i * h) for i in range(1, n)))
    return 0.5 + math.copysign(area, t)


def poly(cs, x):
    return sum(c * x ** i for i, c in enumerate(cs))


def shapiro_wilk(xs):
    """W and p-value, Royston (1995) AS R94 approximation, valid for 4 <= n <= 5000."""
    x = sorted(xs)
    n = len(x)
    if n < 4:
        raise ValueError('Shapiro-Wilk butuh minimal 4 data.')
    if x[0] == x[-1]:
        raise ValueError('Semua selisih sama; uji normalitas tidak bisa dihitung.')
    m = [N.inv_cdf((i - 0.375) / (n + 0.25)) for i in range(1, n + 1)]
    mm = sum(v * v for v in m)
    u = 1 / math.sqrt(n)
    a = [0.0] * n
    an = m[-1] / math.sqrt(mm) + poly((0, 0.221157, -0.147981, -2.071190, 4.434685, -2.706056), u)
    if n > 5:
        an1 = m[-2] / math.sqrt(mm) + poly((0, 0.042981, -0.293762, -1.752461, 5.682633, -3.582633), u)
        phi = (mm - 2 * m[-1] ** 2 - 2 * m[-2] ** 2) / (1 - 2 * an ** 2 - 2 * an1 ** 2)
        a[-1], a[-2], a[0], a[1] = an, an1, -an, -an1
        for i in range(2, n - 2):
            a[i] = m[i] / math.sqrt(phi)
    else:
        phi = (mm - 2 * m[-1] ** 2) / (1 - 2 * an ** 2)
        a[-1], a[0] = an, -an
        for i in range(1, n - 1):
            a[i] = m[i] / math.sqrt(phi)
    xbar = mean(x)
    w = sum(ai * xi for ai, xi in zip(a, x)) ** 2 / sum((xi - xbar) ** 2 for xi in x)
    w = min(w, 1.0)
    if w >= 1.0:
        return w, 1.0
    if n <= 11:
        gamma = 0.459 * n - 2.273
        mu = poly((0.5440, -0.39978, 0.025054, -0.0006714), n)
        sigma = math.exp(poly((1.3822, -0.77857, 0.062767, -0.0020322), n))
        y = -math.log(gamma - math.log(1 - w))
    else:
        ln = math.log(n)
        mu = poly((-1.5861, -0.31082, -0.083751, 0.0038915), ln)
        sigma = math.exp(poly((-0.4803, -0.082676, 0.0030302), ln))
        y = math.log(1 - w)
    return w, 1 - N.cdf((y - mu) / sigma)


def paired_t(d):
    n = len(d)
    s = sd(d)
    if s == 0:
        raise ValueError('Semua selisih sama; t-test tidak bisa dihitung.')
    t = mean(d) / (s / math.sqrt(n))
    return t, n - 1, 2 * (1 - t_cdf(abs(t), n - 1)), mean(d) / s


def wilcoxon(d):
    """Signed-rank on non-zero differences; returns W+, W-, Z, p (two-tailed), r, n used."""
    nz = [v for v in d if v != 0]
    n = len(nz)
    if n == 0:
        raise ValueError('Semua selisih nol; uji Wilcoxon tidak bisa dihitung.')
    order = sorted(range(n), key=lambda i: abs(nz[i]))
    ranks = [0.0] * n
    tie_term = 0
    i = 0
    while i < n:  # average ranks for ties
        j = i
        while j + 1 < n and abs(nz[order[j + 1]]) == abs(nz[order[i]]):
            j += 1
        for k in range(i, j + 1):
            ranks[order[k]] = (i + j) / 2 + 1
        t = j - i + 1
        tie_term += t ** 3 - t
        i = j + 1
    w_plus = sum(r for r, v in zip(ranks, nz) if v > 0)
    w_minus = n * (n + 1) / 2 - w_plus
    var = n * (n + 1) * (2 * n + 1) / 24 - tie_term / 48
    z = (w_plus - n * (n + 1) / 4) / math.sqrt(var)
    return w_plus, w_minus, z, 2 * (1 - N.cdf(abs(z))), abs(z) / math.sqrt(n), n


def num(s):
    s = (s or '').strip()
    return float(s) if s else None


def read(path):
    with open(path, newline='', encoding='utf-8-sig') as f:
        rows = list(csv.DictReader(f))
    if not rows or 'pre_score' not in rows[0] or 'post_score' not in rows[0]:
        sys.exit('CSV harus punya kolom pre_score dan post_score (unduh dari admin Data evaluasi).')
    return rows


def fmt(x, dp=2):
    return f'{x:.{dp}f}'.replace('.', ',')


def p_text(p):
    return 'p < 0,001' if p < 0.001 else f'p = {fmt(p, 3)}'


def describe(label, xs):
    print(f'  {label:<12} n = {len(xs)}, rata-rata {fmt(mean(xs))}, SD {fmt(sd(xs)) if len(xs) > 1 else "-"}, min {fmt(min(xs))}, maks {fmt(max(xs))}')


def compare(pre, post, title):
    d = [b - a for a, b in zip(pre, post)]
    print(f'\n{title}')
    describe('Pre-test', pre)
    describe('Post-test', post)
    describe('Selisih', d)
    try:
        w, p = shapiro_wilk(d)
    except ValueError as e:
        print(f'  {e}')
        return
    normal = p >= ALPHA
    print(f'  Shapiro-Wilk selisih: W = {fmt(w, 4)}, {p_text(p)} -> {"normal" if normal else "tidak normal"}')
    if normal:
        t, df, pt, dz = paired_t(d)
        print(f'  Paired t-test: t({df}) = {fmt(t, 3)}, {p_text(pt)}, Cohen dz = {fmt(dz)}')
        sig = pt < ALPHA
    else:
        wp, wm, z, pw, r, used = wilcoxon(d)
        print(f'  Wilcoxon signed-rank: W+ = {fmt(wp, 1)}, W- = {fmt(wm, 1)}, Z = {fmt(z, 3)}, {p_text(pw)}, r = {fmt(r)} (n tanpa selisih nol = {used})')
        sig = pw < ALPHA
    direction = 'naik' if mean(d) > 0 else 'turun'
    print(f'  Kesimpulan: skor {direction} {"signifikan" if sig else "tidak signifikan"} pada alpha = 0,05.')


def run(path):
    rows = read(path)
    paired = [r for r in rows if num(r.get('pre_score')) is not None and num(r.get('post_score')) is not None]
    print(f'{len(rows)} baris, {len(paired)} peserta punya pre-test dan post-test.')
    if len(paired) < 30:
        print('Catatan: PRD §10 menargetkan minimal 30 peserta.')
    if len(paired) < 4:
        sys.exit('Butuh minimal 4 peserta berpasangan untuk dianalisis.')
    compare([num(r['pre_score']) for r in paired], [num(r['post_score']) for r in paired], 'Skor total (0-100)')

    gains = [num(r.get('n_gain')) for r in paired if num(r.get('n_gain')) is not None]
    if gains:
        cats = {'tinggi': sum(g >= 0.7 for g in gains), 'sedang': sum(0.3 <= g < 0.7 for g in gains), 'rendah': sum(g < 0.3 for g in gains)}
        g = mean(gains)
        print(f'\nN-gain (Hake): rata-rata {fmt(g, 4)} -> {"tinggi" if g >= 0.7 else "sedang" if g >= 0.3 else "rendah"}')
        print('  ' + ', '.join(f'{k} {v} ({fmt(v / len(gains) * 100, 1)}%)' for k, v in cats.items()))

    for key, label in COMPETENCIES:
        pairs = [(num(r.get(f'pre_{key}')), num(r.get(f'post_{key}'))) for r in paired]
        pairs = [(a, b) for a, b in pairs if a is not None and b is not None]
        if len(pairs) >= 4:
            compare([a for a, _ in pairs], [b for _, b in pairs], f'Kompetensi: {label}')

    sus = [num(r.get('sus_score')) for r in rows if num(r.get('sus_score')) is not None]
    if sus:
        print(f'\nSUS: n = {len(sus)}, rata-rata {fmt(mean(sus), 1)}{", SD " + fmt(sd(sus), 1) if len(sus) > 1 else ""}, '
              f'{sum(s >= 68 for s in sus)} peserta >= 68 -> {"memenuhi" if mean(sus) >= 68 else "belum memenuhi"} target 68')


def self_test():
    # Shapiro & Wilk (1965) weights example; R shapiro.test gives W = 0.78881, p = 0.006704.
    w, p = shapiro_wilk([148, 154, 158, 160, 161, 162, 166, 170, 182, 195, 236])
    assert abs(w - 0.78881) < 5e-5 and abs(p - 0.006704) < 5e-5, (w, p)
    # n >= 12 branch (R: W = 0.96038 for 1:20); evenly spread values must not look non-normal.
    w, p = shapiro_wilk(list(range(1, 21)))
    assert abs(w - 0.96038) < 5e-5 and 0.5 < p < 0.6, (w, p)
    t, df, pt, dz = paired_t([1, 2, 3, 4, 5])  # t = 3 / (1.5811 / sqrt 5) = 4.2426, df 4, p = 0.01324
    assert df == 4 and abs(t - 4.242641) < 1e-5 and abs(pt - 0.013236) < 1e-5 and abs(dz - 1.897367) < 1e-5, (t, pt, dz)
    # ranks of |d| = 1, 2, 2, 3 -> 1, 2.5, 2.5, 4; W+ = 1 + 2.5 + 4 = 7.5 (the 0 is dropped)
    wp, wm, z, pw, r, used = wilcoxon([1, -2, 2, 3, 0])
    assert (wp, wm, used) == (7.5, 2.5, 4), (wp, wm, used)
    var = 4 * 5 * 9 / 24 - (2 ** 3 - 2) / 48
    assert abs(z - (7.5 - 5) / math.sqrt(var)) < 1e-12 and abs(pw - 2 * (1 - N.cdf(abs(z)))) < 1e-12
    print('Self-test lulus.')


if __name__ == '__main__':
    if sys.argv[1:] == ['--self-test']:
        self_test()
    elif len(sys.argv) == 2:
        run(sys.argv[1])
    else:
        sys.exit(__doc__)
