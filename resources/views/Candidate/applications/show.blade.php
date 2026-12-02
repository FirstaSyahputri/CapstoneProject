
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Detail Lamaran - JobsKuy</title>

    <style>
        body {
            font-family: Arial, sans-serif;
            background: #f5f6fa;
            margin: 0;
            padding: 30px;
            color: #252525;
        }

        .container {
            max-width: 750px;
            margin: auto;
        }

        .card {
            background: white;
            padding: 25px;
            border-radius: 12px;
            border: 1px solid #e5e7eb;
        }

        h1 {
            margin-top: 0;
        }

        .info {
            padding: 14px 0;
            border-bottom: 1px solid #eee;
        }

        .label {
            color: #777;
            font-size: 13px;
            margin-bottom: 6px;
        }

        .value {
            font-weight: bold;
        }

        .status {
            display: inline-block;
            padding: 8px 14px;
            background: #e8efff;
            color: #3159b7;
            border-radius: 20px;
        }

        a {
            display: inline-block;
            margin-top: 20px;
            color: #3159b7;
            text-decoration: none;
        }
    </style>
</head>

<body>
<div class="container">

    <div class="card">
        <h1>Detail Lamaran</h1>

        <div class="info">
            <div class="label">Posisi Lowongan</div>
            <div class="value">
                {{ $application->jobListing?->title ?? '-' }}
            </div>
        </div>

        <div class="info">
            <div class="label">Status Lamaran</div>
            <span class="status">
                {{ $application->status }}
            </span>
        </div>

        <div class="info">
            <div class="label">Tanggal Lamaran</div>
            <div class="value">
                {{ $application->created_at?->format('d-m-Y H:i') ?? '-' }}
            </div>
        </div>

        @if ($application->interview_date)
            <div class="info">
                <div class="label">Tanggal Wawancara</div>
                <div class="value">
                    {{ $application->interview_date->format('d-m-Y') }}
                </div>
            </div>
        @endif

        @if ($application->interview_location)
            <div class="info">
                <div class="label">Lokasi Wawancara</div>
                <div class="value">
                    {{ $application->interview_location }}
                </div>
            </div>
        @endif

        @if ($application->rejection_note)
            <div class="info">
                <div class="label">Catatan Penolakan</div>
                <div class="value">
                    {{ $application->rejection_note }}
                </div>
            </div>
        @endif

        <a href="{{ route('candidate.notifikasi.index') }}">
            &larr; Kembali ke Notifikasi
        </a>
    </div>

</div>
</body>
</html>
