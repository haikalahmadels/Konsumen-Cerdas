"""Uji instrumen tes (PRD §10): validitas butir point-biserial dan reliabilitas KR-20.

Pakai:  python research/instrumen.py research/uji_coba.csv
Uji:    python research/instrumen.py --self-test

CSV: satu baris per peserta uji coba. Kolom pertama `peserta` (pakai kode, bukan nama), lalu satu kolom per
butir soal (`S1`, `S2`, ...) berisi 1 (benar) atau 0 (salah).

- Tingkat kesukaran p = proporsi peserta yang menjawab benar.
- Validitas: r point-biserial antara skor butir dan skor total, dibandingkan dengan r tabel
  (dua arah, α = 0,05, df = n − 2). Butir valid jika r hitung ≥ r tabel. Ditampilkan juga r terkoreksi
  (skor total tanpa butir itu sendiri), yang lebih ketat dan sama dengan "Corrected Item-Total Correlation" SPSS.
- Reliabilitas KR-20 = k/(k−1) · (1 − Σpq / s²), dengan s² varians sampel skor total dan pq memakai
  pembagi n − 1 juga, sehingga hasilnya sama dengan Cronbach's alpha SPSS. Target ≥ 0,70.
"""

import csv
import math
import sys


def mean(xs):
    return sum(xs) / len(xs)


def var(xs):  # sample variance (n − 1), as SPSS
    m = mean(xs)
    return sum((x - m) ** 2 for x in xs) / (len(xs) - 1)


def pearson(xs, ys):
    mx, my = mean(xs), mean(ys)
    sxy = sum((x - mx) * (y - my) for x, y in zip(xs, ys))
    sxx = sum((x - mx) ** 2 for x in xs)
    syy = sum((y - my) ** 2 for y in ys)
    return sxy / math.sqrt(sxx * syy) if sxx and syy else float('nan')  # nan: everyone gave the same answer


def t_cdf(t, df):
    """Student t CDF by Simpson integration of the density from 0 (accurate to ~1e-9 for |t| < 50)."""
    c = math.exp(math.lgamma((df + 1) / 2) - math.lgamma(df / 2)) / math.sqrt(df * math.pi)
    f = lambda x: c * (1 + x * x / df) ** (-(df + 1) / 2)
    n = 2000
    h = abs(t) / n
    area = h / 3 * (f(0) + f(abs(t)) + sum((4 if i % 2 else 2) * f(i * h) for i in range(1, n)))
    return 0.5 + math.copysign(area, t)


def r_table(n, alpha=0.05):
    """Critical r for a two-tailed test at alpha with df = n − 2: r = t / sqrt(df + t²)."""
    df = n - 2
    lo, hi = 0.0, 100.0
    for _ in range(80):  # bisection on the t quantile 1 − alpha/2
        mid = (lo + hi) / 2
        lo, hi = (mid, hi) if t_cdf(mid, df) < 1 - alpha / 2 else (lo, mid)
    t = (lo + hi) / 2
    return t / math.sqrt(df + t * t)


def kr20(items):
    """items: list of item columns (0/1). Equals Cronbach's alpha with n − 1 variances."""
    k = len(items)
    totals = [sum(col[i] for col in items) for i in range(len(items[0]))]
    s2 = var(totals)
    return k / (k - 1) * (1 - sum(var(col) for col in items) / s2) if s2 else float('nan')


def read(path):
    with open(path, newline='', encoding='utf-8-sig') as f:
        rows = list(csv.reader(f))
    header, data = rows[0], [r for r in rows[1:] if any(c.strip() for c in r)]
    if not header or header[0].strip().lower() != 'peserta' or len(header) < 3:
        raise SystemExit('Header CSV harus: peserta,S1,S2,... (minimal 2 butir).')
    if len(data) < 5:
        raise SystemExit(f'Hanya {len(data)} peserta. Uji coba butuh 15–20 orang (PRD §10).')
    names = [h.strip() for h in header[1:]]
    cols = [[] for _ in names]
    for r in data:
        if len(r) != len(header):
            raise SystemExit(f'Baris peserta "{r[0]}" punya {len(r) - 1} jawaban, seharusnya {len(names)}.')
        for j, v in enumerate(r[1:]):
            if v.strip() not in ('0', '1'):
                raise SystemExit(f'Peserta "{r[0]}" butir {names[j]}: "{v}" harus 1 (benar) atau 0 (salah).')
            cols[j].append(int(v))
    return names, cols


def run(path):
    names, cols = read(path)
    n = len(cols[0])
    totals = [sum(c[i] for c in cols) for i in range(n)]
    rt = r_table(n)
    print(f'{n} peserta, {len(names)} butir. r tabel (α = 0,05, dua arah, df = {n - 2}) = {rt:.3f}\n')
    print(f'{"Butir":<8}{"p":>6}{"r hitung":>10}{"r koreksi":>11}  Keputusan')
    valid = []
    for name, col in zip(names, cols):
        p = mean(col)
        r = pearson(col, totals)
        rc = pearson(col, [t - x for t, x in zip(totals, col)])
        ok = r >= rt
        if ok:
            valid.append(col)
        note = 'semua menjawab sama' if math.isnan(r) else ('valid' if ok else 'tidak valid')
        print(f'{name:<8}{p:>6.2f}{r:>10.3f}{rc:>11.3f}  {note}')
    alpha_all = kr20(cols)
    print(f'\nKR-20 semua butir: {alpha_all:.3f}  {"memenuhi" if alpha_all >= 0.70 else "di bawah"} target 0,70')
    if 1 < len(valid) < len(cols):
        a = kr20(valid)
        print(f'KR-20 tanpa butir tidak valid ({len(valid)} butir): {a:.3f}  {"memenuhi" if a >= 0.70 else "di bawah"} target 0,70')
    print('\nButir tidak valid sebaiknya direvisi bersama dosen, bukan langsung dibuang: instrumen final tetap butuh 18 soal (PRD §10).')


def self_test():
    # Known critical values (two-tailed, α = 0,05): t(df=10) = 2,228; r table n = 20 → 0,444; n = 30 → 0,361
    assert abs(t_cdf(2.228, 10) - 0.975) < 1e-4
    assert abs(r_table(20) - 0.444) < 1e-3 and abs(r_table(30) - 0.361) < 1e-3, (r_table(20), r_table(30))
    # KR-20 equals Cronbach's alpha computed the long way
    items = [[1, 1, 0, 1, 0, 1], [1, 0, 0, 1, 0, 1], [1, 1, 1, 1, 0, 0], [0, 1, 0, 1, 0, 1]]
    totals = [sum(c[i] for c in items) for i in range(6)]
    alpha = 4 / 3 * (1 - sum(var(c) for c in items) / var(totals))
    assert abs(kr20(items) - alpha) < 1e-12
    # Identical items are perfectly reliable; an item everyone answers the same way has no correlation
    assert abs(kr20([[1, 0, 1, 0, 1]] * 3) - 1) < 1e-12
    assert math.isnan(pearson([1, 1, 1, 1], [1, 2, 3, 4]))
    print('self-test OK')


if __name__ == '__main__':
    for stream in (sys.stdout, sys.stderr):  # Windows consoles default to cp1252
        stream.reconfigure(encoding='utf-8')
    if sys.argv[1:] == ['--self-test']:
        self_test()
    elif len(sys.argv) == 2:
        run(sys.argv[1])
    else:
        raise SystemExit(__doc__)
