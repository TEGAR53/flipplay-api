<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Daftar Media FlipPlay</title>
    <style>
        * {
            box-sizing: border-box;
        }
        body {
            margin: 0;
            padding: 40px 20px;
            font-family: -apple-system, BlinkMacSystemFont, "Segoe UI", Roboto, "Helvetica Neue", Arial, sans-serif;
            background-color: #f3f4f6;
            color: #1f2937;
        }
        .container {
            max-width: 1000px;
            margin: 0 auto;
            background-color: #ffffff;
            border-radius: 10px;
            box-shadow: 0 2px 10px rgba(0, 0, 0, 0.06);
            padding: 28px 32px;
        }
        h1 {
            margin: 0 0 20px 0;
            font-size: 20px;
            font-weight: 700;
            color: #111827;
        }
        .table-wrapper {
            overflow-x: auto;
        }
        table {
            width: 100%;
            border-collapse: collapse;
            font-size: 13px;
        }
        thead th {
            text-align: left;
            padding: 12px 14px;
            font-size: 11px;
            font-weight: 700;
            text-transform: uppercase;
            letter-spacing: 0.04em;
            color: #6b7280;
            background-color: #f9fafb;
            border-bottom: 1px solid #e5e7eb;
        }
        tbody td {
            padding: 12px 14px;
            border-bottom: 1px solid #f1f5f9;
            vertical-align: middle;
        }
        tbody tr:last-child td {
            border-bottom: none;
        }
        .text-muted {
            color: #6b7280;
        }
        .text-italic {
            color: #9ca3af;
            font-style: italic;
        }
        .badge {
            display: inline-block;
            padding: 4px 10px;
            border-radius: 9999px;
            font-size: 11px;
            font-weight: 600;
        }
        .badge-completed {
            background-color: #dcfce7;
            color: #166534;
        }
        .badge-ongoing {
            background-color: #fef9c3;
            color: #854d0e;
        }
        .badge-default {
            background-color: #e0e7ff;
            color: #3730a3;
        }
        .btn-file {
            display: inline-block;
            padding: 6px 12px;
            background-color: #2563eb;
            color: #ffffff;
            text-decoration: none;
            border-radius: 6px;
            font-size: 12px;
            font-weight: 500;
        }
        .btn-file:hover {
            background-color: #1d4ed8;
        }
    </style>
</head>
<body>
    <div class="container">
        <h1>Daftar Media FlipPlay</h1>

        <div class="table-wrapper">
            <table>
                <thead>
                    <tr>
                        <th>ID</th>
                        <th>JUDUL MEDIA</th>
                        <th>TIPE</th>
                        <th>CREATOR</th>
                        <th>STATUS</th>
                        <th>KOLEKTOR</th>
                        <th>FILE</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse ($media as $item)
                        @php
                            $statusLower = strtolower($item->status ?? '');
                            $badgeClass = match ($statusLower) {
                                'completed', 'masterpiece' => 'badge-completed',
                                'ongoing' => 'badge-ongoing',
                                default => 'badge-default',
                            };
                            $collectors = $item->users->pluck('username')->implode(', ');
                        @endphp
                        <tr>
                            <td class="text-muted">{{ $item->id }}</td>
                            <td>{{ $item->title }}</td>
                            <td class="text-muted">{{ $item->type }} ({{ $item->genre }})</td>
                            <td class="text-muted">{{ $item->creator ?? '-' }}</td>
                            <td>
                                <span class="badge {{ $badgeClass }}">
                                    {{ $item->status ?? 'Completed' }}
                                </span>
                            </td>
                            <td class="text-muted">{{ $collectors !== '' ? $collectors : '-' }}</td>
                            <td>
                                @if ($item->thumbnail)
                                    <a href="{{ url('storage/' . ltrim($item->thumbnail, '/')) }}"
                                       target="_blank"
                                       class="btn-file">
                                        Buka File
                                    </a>
                                @else
                                    <span class="text-italic">Tidak ada</span>
                                @endif
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="7" class="text-italic">Belum ada data media.</td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>
</body>
</html>
