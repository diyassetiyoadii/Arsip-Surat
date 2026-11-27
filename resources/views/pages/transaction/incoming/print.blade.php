<!doctype html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport"
          content="width=device-width, user-scalable=no, initial-scale=1.0, maximum-scale=1.0, minimum-scale=1.0">
    <meta http-equiv="X-UA-Compatible" content="ie=edge">
    <title>Document</title>
    <style>
        body {
            margin: 0;
            padding: 0 20px;
            text-align: center;
            font-family: Arial, sans-serif;
        }

        h1, h2, h4, p {
            margin: 0;
        }

        hr {
            border: 1px solid black;
        }

        table {
            width: 100%;
            margin-top: 10px;
            border-collapse: collapse;
        }

        table, th, td {
            border: 1px solid black;
        }

        th, td {
            padding: 10px;
        }

        #filter-section {
            margin: 20px 0;
            text-align: left;
        }

        /* Kop surat */
        .kop-container {
            display: flex;
            align-items: center;
            margin-bottom: 5px;
        }

        .kop-logo {
            width: 80px;
            height: 80px;
            margin-right: 10px;
        }

        .kop-text {
            flex: 1;
            text-align: center;
        }

        /* Tanda tangan kiri-kanan */
        .signature-section {
            width: 100%;
            margin-top: 50px;
            display: flex;
            justify-content: space-between;
            text-align: center;
        }

        .signature-box {
            width: 45%;
        }

        .signature-space {
            height: 80px; /* Ruang untuk tanda tangan */
        }
    </style>
</head>
<body onload="window.print()">

<!-- Kop Surat -->
<div class="kop-container">
    <img src="{{ asset('assets/logo-undaan1.png') }}" width="70" height="90">
    <div class="kop-text">
        <h2>PEMERINTAH KABUPATEN KUDUS</h2>
        <h2>KECAMATAN UNDAAN</h2>
        <h1>DESA UNDAAN TENGAH</h1>
        <p>{{ $config['institution_address'] }}</p>
    </div>
</div>
<hr>

<h2>{{ $title }}</h2>

@if($since && $until && $filter)
    <div id="filter-section">
        {{ __('model.letter.' . $filter) }}: {{ "$since - $until" }}
        <br>
        Total: {{ count($data) }}
    </div>
@endif

<table>
    <thead>
    <tr>
        <th>{{ __('model.letter.agenda_number') }}</th>
        <th>{{ __('model.letter.reference_number') }}</th>
        <th>{{ __('model.letter.from') }}</th>
        <th>{{ __('model.letter.letter_date') }}</th>
        <th>{{ __('model.letter.description') }}</th>
        <th>{{ __('model.letter.note') }}</th>
    </tr>
    </thead>
    <tbody>
    @foreach($data as $letter)
        <tr>
            <td>{{ $letter->agenda_number }}</td>
            <td>{{ $letter->reference_number }}</td>
            <td>{{ $letter->from }}</td>
            <td>{{ $letter->formatted_letter_date }}</td>
            <td>{{ $letter->description }}</td>
            <td>{{ $letter->note }}</td>
        </tr>
    @endforeach
    </tbody>
</table>

<!-- Tanda Tangan Kiri - Kanan -->
<div class="signature-section">
    <div class="signature-box">
        <p>Kaur Umum & TU</p>
        <div class="signature-space"></div>
        <p><b>(__________________)</b></p>
        <p>MUFTHNUDDIN</p>
    </div>
    <div class="signature-box">
        <p>Mengetahui,</p>
        <p>Kepala Desa Undaan Tengah</p>
        <div class="signature-space"></div>
        <p><b>(__________________)</b></p>
        <p>DEDDY ARISANTO,S.E.</p>
    </div>
</div>

</body>
</html>
