<table>
    <thead>
        <tr>
            <th>NO</th>
            <th>NO DAFTAR</th>
            <th>NAMA</th>
            <th>TEMPAT TANGGAL LAHIR</th>
            <th>SUDAH EKG</th>
            <th>SUDAH MASUK PUSAT</th>
            <th>TGL EKG AWAL</th>
            <th>TGL EKG PELAKSANAAN</th>
            <th>KETERANGAN</th>
            <th>TGL SUBMIT</th>
        </tr>
    </thead>
    <tbody>
        @foreach ($data as $index => $item)
            @php
                $ttl = trim(($item->tem_lahir ? $item->tem_lahir . ', ' : '') . \App\Support\BirthDate::formatDisplay($item->tgl_lahir));
            @endphp
            <tr>
                <td>{{ $index + 1 }}</td>
                <td style="mso-number-format:'\@';">{{ $item->no_online }}</td>
                <td>{{ $item->nama }}</td>
                <td>{{ $ttl }}</td>
                <td>{{ $item->sudah_ekg ?: '-' }}</td>
                <td>{{ $item->sudah_masuk_pusat ?: '-' }}</td>
                <td>{{ $item->tanggal_ekg_awal?->format('d-m-Y') ?? '-' }}</td>
                <td>{{ $item->tanggal_ekg_pelaksanaan?->format('d-m-Y') ?? '-' }}</td>
                <td>{{ $item->keterangan_ekg }}</td>
                <td>{{ $item->created_at?->format('d-m-Y H:i') ?? '-' }}</td>
            </tr>
        @endforeach
    </tbody>
</table>
