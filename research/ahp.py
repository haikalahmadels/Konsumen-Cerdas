"""AHP untuk bobot risk scorer (PRD §7.5).

Pakai:  python research/ahp.py research/ahp_jawaban.csv
Uji:    python research/ahp.py --self-test

CSV: satu baris per pakar. Kolom pertama `pakar`, lalu 15 kolom pasangan `I1-I2` ... `I5-I6`.
Nilai skala Saaty 1–9 atau kebalikannya (`3`, `1/5`): nilai > 1 berarti indikator kiri lebih penting.

Langkah: rata-rata geometrik jawaban semua pakar per pasangan → matriks gabungan → bobot (eigenvector
utama, power iteration) → λmax, CI = (λmax − n)/(n − 1), CR = CI / RI dengan RI(6) = 1,24. Bobot
dibulatkan ke 4 desimal dengan jumlah tepat 1 supaya bisa langsung diisi di halaman admin "Bobot AHP".
"""

import csv
import math
import sys
from fractions import Fraction
from itertools import combinations

CODES = ['I1', 'I2', 'I3', 'I4', 'I5', 'I6']
NAMES = {
    'I1': 'Usia akun/toko', 'I2': 'Kejelasan kontak & alamat', 'I3': 'Pola ulasan',
    'I4': 'Metode pembayaran', 'I5': 'Kewajaran harga', 'I6': 'Ajakan transaksi di luar platform',
}
PAIRS = [f'{a}-{b}' for a, b in combinations(CODES, 2)]
RI = {3: 0.58, 4: 0.90, 5: 1.12, 6: 1.24, 7: 1.32}  # Saaty random index
SAATY = {Fraction(n) for n in range(1, 10)} | {Fraction(1, n) for n in range(2, 10)}


def parse(value: str, where: str) -> float:
    try:
        f = Fraction(value.strip().replace(',', '.'))
    except (ValueError, ZeroDivisionError):
        raise SystemExit(f'{where}: "{value}" bukan angka skala Saaty.')
    if f not in SAATY:
        raise SystemExit(f'{where}: {value} di luar skala Saaty (1–9 atau 1/2–1/9).')
    return float(f)


def matrix(answers: dict) -> list:
    n = len(CODES)
    m = [[1.0] * n for _ in range(n)]
    for pair, v in answers.items():
        a, b = (CODES.index(c) for c in pair.split('-'))
        m[a][b], m[b][a] = v, 1 / v
    return m


def weights_and_cr(m: list) -> tuple:
    n = len(m)
    w = [1 / n] * n
    for _ in range(1000):  # power iteration converges fast on positive reciprocal matrices
        nxt = [sum(m[i][j] * w[j] for j in range(n)) for i in range(n)]
        s = sum(nxt)
        nxt = [x / s for x in nxt]
        done = max(abs(x - y) for x, y in zip(nxt, w)) < 1e-12
        w = nxt
        if done:
            break
    lam = sum(sum(m[i][j] * w[j] for j in range(n)) / w[i] for i in range(n)) / n
    ci = (lam - n) / (n - 1)
    return w, lam, ci, ci / RI[n]


def round_to_one(w: list, places: int = 4) -> list:
    """Largest remainder: every weight has `places` decimals and they sum to exactly 1."""
    unit = 10 ** places
    raw = [x * unit for x in w]
    base = [math.floor(x) for x in raw]
    for i in sorted(range(len(w)), key=lambda i: raw[i] - base[i], reverse=True)[: unit - sum(base)]:
        base[i] += 1
    return [b / unit for b in base]


def read(path: str) -> dict:
    with open(path, newline='', encoding='utf-8-sig') as f:
        rows = list(csv.DictReader(f))
    if not rows:
        raise SystemExit('CSV kosong.')
    missing = [p for p in PAIRS if p not in rows[0]]
    if 'pakar' not in rows[0] or missing:
        raise SystemExit(f'Header CSV harus: pakar,{",".join(PAIRS)}. Kurang: {", ".join(missing) or "pakar"}')
    return {r['pakar'].strip() or f'pakar {i + 1}': {p: parse(r[p], f'{r["pakar"]} {p}') for p in PAIRS} for i, r in enumerate(rows)}


def run(path: str) -> None:
    experts = read(path)
    print(f'{len(experts)} pakar\n\nCR per pakar (cek konsistensi masing-masing):')
    for name, ans in experts.items():
        cr = weights_and_cr(matrix(ans))[3]
        print(f'  {name:<20} CR = {cr:.4f}  {"OK" if cr < 0.10 else "TIDAK KONSISTEN, minta pakar meninjau ulang"}')

    merged = {p: math.prod(e[p] for e in experts.values()) ** (1 / len(experts)) for p in PAIRS}
    w, lam, ci, cr = weights_and_cr(matrix(merged))
    final = round_to_one(w)
    print(f'\nMatriks gabungan (rata-rata geometrik): λmax = {lam:.4f}, CI = {ci:.4f}, CR = {cr:.4f}')
    print('DITERIMA (CR < 0,10)' if cr < 0.10 else 'DITOLAK: CR ≥ 0,10. Tinjau ulang jawaban pakar yang tidak konsisten.')
    print('\nBobot untuk halaman admin "Bobot AHP":')
    for code, x in zip(CODES, final):
        print(f'  {code}  {NAMES[code]:<34} {x:.4f}')
    print(f'  Jumlah {sum(final):.4f}   CR untuk diisi: {round(cr, 4)}')


def self_test() -> None:
    # A perfectly consistent matrix built from known weights must give those weights back and CR = 0.
    true = [0.15, 0.15, 0.20, 0.25, 0.15, 0.10]
    w, lam, ci, cr = weights_and_cr([[a / b for b in true] for a in true])
    assert all(abs(x - y) < 1e-9 for x, y in zip(w, true)), w
    assert abs(lam - 6) < 1e-9 and abs(cr) < 1e-9, (lam, cr)
    # Geometric mean of 3 and 1/3 is 1: two opposite experts cancel out.
    assert abs(math.prod([3, 1 / 3]) ** 0.5 - 1) < 1e-12
    # An inconsistent judgement (A>B, B>C, but C>A strongly) must push CR over 0.10.
    m = matrix({p: 1.0 for p in PAIRS} | {'I1-I2': 5.0, 'I2-I3': 5.0, 'I1-I3': 1 / 5})
    assert weights_and_cr(m)[3] > 0.10
    # Rounding keeps 4 decimals and sums to exactly 1 even when naive rounding would not.
    r = round_to_one([1 / 6] * 6)
    assert sum(round(x * 10000) for x in r) == 10000 and all(len(f'{x:.4f}') == 6 for x in r), r
    assert parse('1/3', 't') == 1 / 3 and parse('7', 't') == 7.0
    print('self-test OK')


if __name__ == '__main__':
    for stream in (sys.stdout, sys.stderr):  # Windows consoles default to cp1252, which has no λ or ≥
        stream.reconfigure(encoding='utf-8')
    if sys.argv[1:] == ['--self-test']:
        self_test()
    elif len(sys.argv) == 2:
        run(sys.argv[1])
    else:
        raise SystemExit(__doc__)
