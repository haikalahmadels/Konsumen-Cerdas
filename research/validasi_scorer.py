"""Validasi risk scorer dengan kasus berlabel (PRD §7.5 poin 4): confusion matrix, akurasi, presisi, recall.

Pakai:  python research/validasi_scorer.py research/validasi.csv
Uji:    python research/validasi_scorer.py --self-test

CSV: satu baris per kasus (target 40: 20 bermasalah, 20 terpercaya).
- `kasus`    kode kasus, misalnya K01 (jangan tulis nama toko asli kalau file ini dibagikan)
- `label`    kenyataannya: `bermasalah` atau `terpercaya` (ditentukan dulu dari bukti, sebelum dinilai aplikasi)
- `kategori` hasil Cek Toko untuk kasus itu: `rendah`, `sedang`, atau `tinggi` (setelah aturan red flag)

Kelas positif = bermasalah. Dua ambang dilaporkan:
- Utama: Sedang atau Tinggi dihitung "terdeteksi bermasalah", karena pesan Sedang sudah meminta pengguna waspada.
- Ketat: hanya Tinggi yang dihitung terdeteksi.
"""

import csv
import sys

LABELS = ('bermasalah', 'terpercaya')
CATEGORIES = ('rendah', 'sedang', 'tinggi')
THRESHOLDS = {
    'Utama (Sedang + Tinggi = bermasalah)': {'sedang', 'tinggi'},
    'Ketat (hanya Tinggi = bermasalah)': {'tinggi'},
}


def read(path):
    with open(path, newline='', encoding='utf-8-sig') as f:
        rows = list(csv.DictReader(f))
    cases = []
    for i, r in enumerate(rows, start=2):  # line 1 is the header
        label, cat = (r.get('label') or '').strip().lower(), (r.get('kategori') or '').strip().lower()
        if label not in LABELS or cat not in CATEGORIES:
            sys.exit(f'Baris {i}: label harus {"/".join(LABELS)} dan kategori harus {"/".join(CATEGORIES)}.')
        cases.append(((r.get('kasus') or f'baris {i}').strip(), label, cat))
    if not cases:
        sys.exit('CSV kosong.')
    return cases


def confusion(cases, positive):
    m = {'tp': 0, 'fn': 0, 'fp': 0, 'tn': 0}
    for _, label, cat in cases:
        flagged = cat in positive
        if label == 'bermasalah':
            m['tp' if flagged else 'fn'] += 1
        else:
            m['fp' if flagged else 'tn'] += 1
    return m


def metrics(m):
    div = lambda a, b: a / b if b else float('nan')  # nan: no case in that row/column
    precision = div(m['tp'], m['tp'] + m['fp'])
    recall = div(m['tp'], m['tp'] + m['fn'])
    return {
        'akurasi': div(m['tp'] + m['tn'], sum(m.values())),
        'presisi': precision,
        'recall (sensitivitas)': recall,
        'spesifisitas': div(m['tn'], m['tn'] + m['fp']),
        'F1': div(2 * precision * recall, precision + recall),
    }


def pct(x):
    return '-' if x != x else f'{x * 100:.1f}%'.replace('.', ',')


def run(path):
    cases = read(path)
    n_bad = sum(1 for c in cases if c[1] == 'bermasalah')
    print(f'{len(cases)} kasus: {n_bad} bermasalah, {len(cases) - n_bad} terpercaya.')
    if (n_bad, len(cases) - n_bad) != (20, 20):
        print('Catatan: PRD §7.5 meminta 20 bermasalah dan 20 terpercaya.')
    print('Sebaran kategori:', ', '.join(f'{c} {sum(1 for x in cases if x[2] == c)}' for c in CATEGORIES))
    for name, positive in THRESHOLDS.items():
        m = confusion(cases, positive)
        print(f'\n{name}')
        print('                        Prediksi bermasalah  Prediksi aman')
        print(f'  Bermasalah (nyata)    {m["tp"]:>19}  {m["fn"]:>13}')
        print(f'  Terpercaya (nyata)    {m["fp"]:>19}  {m["tn"]:>13}')
        for k, v in metrics(m).items():
            print(f'  {k:<22}{pct(v)}')
        missed = [c[0] for c in cases if c[1] == 'bermasalah' and c[2] not in positive]
        false_alarm = [c[0] for c in cases if c[1] == 'terpercaya' and c[2] in positive]
        if missed:
            print('  Lolos (bermasalah tapi dinilai aman):', ', '.join(missed))
        if false_alarm:
            print('  Alarm palsu (terpercaya tapi ditandai):', ', '.join(false_alarm))


def self_test():
    cases = [('A', 'bermasalah', 'tinggi')] * 12 + [('B', 'bermasalah', 'sedang')] * 6 + [('C', 'bermasalah', 'rendah')] * 2 \
        + [('D', 'terpercaya', 'rendah')] * 17 + [('E', 'terpercaya', 'sedang')] * 3
    m = confusion(cases, THRESHOLDS['Utama (Sedang + Tinggi = bermasalah)'])
    assert m == {'tp': 18, 'fn': 2, 'fp': 3, 'tn': 17}, m
    r = metrics(m)
    assert abs(r['akurasi'] - 35 / 40) < 1e-12 and abs(r['presisi'] - 18 / 21) < 1e-12
    assert abs(r['recall (sensitivitas)'] - 0.9) < 1e-12 and abs(r['spesifisitas'] - 0.85) < 1e-12
    assert abs(r['F1'] - 2 * (18 / 21) * 0.9 / (18 / 21 + 0.9)) < 1e-12
    strict = confusion(cases, THRESHOLDS['Ketat (hanya Tinggi = bermasalah)'])
    assert strict == {'tp': 12, 'fn': 8, 'fp': 0, 'tn': 20}, strict
    assert metrics({'tp': 0, 'fn': 0, 'fp': 0, 'tn': 5})['presisi'] != metrics({'tp': 0, 'fn': 0, 'fp': 0, 'tn': 5})['presisi']  # nan
    print('Self-test lulus.')


if __name__ == '__main__':
    if sys.argv[1:] == ['--self-test']:
        self_test()
    elif len(sys.argv) == 2:
        run(sys.argv[1])
    else:
        sys.exit(__doc__)
