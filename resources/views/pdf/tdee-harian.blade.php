<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <title>Target Kalori &amp; Nutrisi Harian</title>
    <style>
        body { font-family: DejaVu Sans, sans-serif; font-size: 11px; color: #111111; }
        .header { border-bottom: 3px solid #111111; padding-bottom: 10px; margin-bottom: 16px; }
        .header h1 { margin: 0; font-size: 17px; }
        .meta { margin: 4px 0 0; font-size: 10px; color: #444444; }
        .box-yellow { background: #FFC400; border: 2px solid #111111; padding: 12px 14px; margin-bottom: 14px; }
        .section-title { font-size: 13px; font-weight: bold; margin: 14px 0 6px; border-left: 4px solid #FF7A00; padding-left: 8px; }
        table { width: 100%; border-collapse: collapse; margin-top: 6px; }
        th, td { border: 1px solid #111111; padding: 7px 9px; text-align: left; }
        th { background: #FFC400; font-weight: bold; }
        .highlight-protein { background: #FFF4CC; border: 2px solid #111111; padding: 10px 12px; margin-top: 10px; }
        .footer { margin-top: 18px; font-size: 10px; color: #555555; text-align: right; }
    </style>
</head>
<body>
    <div class="header">
        <h1>{{ $tentangKami->nama_gym ?? 'Lifeup Fitness' }} — Target Kalori &amp; Nutrisi Harian (PRO)</h1>
        <p class="meta">Dicetak: {{ now()->format('d/m/Y H:i') }} | Dokumen Eksklusif Member &amp; Trainer</p>
    </div>

    <div class="section-title" style="margin-top: 0;">Identitas {{ $identitas['peran'] }}</div>
    <table style="margin-bottom: 14px;">
        <tbody>
            <tr>
                <th style="width: 22%;">ID Anggota</th>
                <td style="width: 28%;"><strong>{{ $identitas['id'] }}</strong></td>
                <th style="width: 22%;">Nama Lengkap</th>
                <td><strong>{{ $identitas['nama'] }}</strong></td>
            </tr>
            <tr>
                <th>Status / Paket</th>
                <td>{{ $identitas['info_paket'] }}</td>
                <th>No HP / WA</th>
                <td>{{ $identitas['no_hp'] }}</td>
            </tr>
            @if (!empty($identitas['disusun_oleh']))
                <tr>
                    <th>Disusun oleh Trainer</th>
                    <td colspan="3"><strong>{{ $identitas['disusun_oleh'] }}</strong></td>
                </tr>
            @endif
        </tbody>
    </table>

    <div class="box-yellow">
        <div style="font-size: 10px; font-weight: bold; text-transform: uppercase;">Target Kalori Harian ({{ $goalLabel }})</div>
        <div style="font-size: 22px; font-weight: bold; margin-top: 2px;">{{ number_format($targetCalories, 0, ',', '.') }} kkal / hari</div>
        <div style="font-size: 11px; margin-top: 4px;">
            TDEE (Maintain): <strong>{{ number_format($tdee, 0, ',', '.') }} kkal</strong> &nbsp;|&nbsp;
            BMR: <strong>{{ number_format($bmr, 0, ',', '.') }} kkal</strong> &nbsp;|&nbsp;
            Cutting: <strong>{{ number_format($cutting, 0, ',', '.') }} kkal</strong> &nbsp;|&nbsp;
            Bulking: <strong>{{ number_format($bulking, 0, ',', '.') }} kkal</strong>
        </div>
    </div>

    <div class="section-title">Data Pengukuran</div>
    <table>
        <tbody>
            <tr>
                <th style="width: 28%;">Gender / Usia</th>
                <td>{{ $genderLabel }}, {{ $age }} tahun</td>
                <th style="width: 25%;">Tinggi / Berat</th>
                <td>{{ $height }} cm / {{ $weight }} kg</td>
            </tr>
            <tr>
                <th>Tingkat Aktivitas</th>
                <td colspan="3">{{ $activityLabel }}</td>
            </tr>
        </tbody>
    </table>

    <div class="section-title">Rincian Makronutrisi Harian ({{ $ratios['label'] }})</div>
    <table>
        <thead>
            <tr>
                <th>Makronutrisi</th>
                <th>Persentase</th>
                <th>Target Harian (Gram)</th>
                <th>Estimasi Kalori</th>
            </tr>
        </thead>
        <tbody>
            <tr>
                <td><strong>Protein</strong></td>
                <td>{{ $ratios['p'] }}%</td>
                <td><strong>{{ $proteinGram }} gram</strong></td>
                <td>{{ number_format($proteinGram * 4, 0, ',', '.') }} kkal</td>
            </tr>
            <tr>
                <td><strong>Karbohidrat</strong></td>
                <td>{{ $ratios['c'] }}%</td>
                <td><strong>{{ $carbsGram }} gram</strong></td>
                <td>{{ number_format($carbsGram * 4, 0, ',', '.') }} kkal</td>
            </tr>
            <tr>
                <td><strong>Lemak Sehat</strong></td>
                <td>{{ $ratios['f'] }}%</td>
                <td><strong>{{ $fatGram }} gram</strong></td>
                <td>{{ number_format($fatGram * 9, 0, ',', '.') }} kkal</td>
            </tr>
        </tbody>
    </table>

    <div class="highlight-protein">
        <strong>Rekomendasi Kebutuhan Protein Harian Berdasarkan Berat Badan ({{ $weight }} kg):</strong><br>
        Minimal (<strong>1,6 × BB</strong>): <strong>{{ $proteinMin }} gram/hari</strong> &nbsp;&mdash;&nbsp;
        Maksimal (<strong>2,6 × BB</strong>): <strong>{{ $proteinMax }} gram/hari</strong>
    </div>

    <div class="section-title">Analisis Tubuh &amp; Hidrasi</div>
    <table>
        <thead>
            <tr>
                <th>Indeks BMI</th>
                <th>Rentang Berat Ideal (BMI 18.5–24.9)</th>
                <th>Target Air Minum Harian</th>
            </tr>
        </thead>
        <tbody>
            <tr>
                <td><strong>{{ number_format($bmi, 1) }}</strong> ({{ $bmiLabel }})</td>
                <td><strong>{{ $idealMin }} – {{ $idealMax }} kg</strong></td>
                <td><strong>{{ $waterLiters }} Liter / hari</strong></td>
            </tr>
        </tbody>
    </table>

    <p class="footer">Dicetak melalui Kalkulator TDEE Pro — {{ $tentangKami->nama_gym ?? 'Lifeup Fitness' }}.</p>
</body>
</html>
