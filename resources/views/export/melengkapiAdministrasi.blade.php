<table>
    <thead>
        <tr>
            <th>NO</th>
            <th>NO DAFTAR</th>
            <th>NAMA</th>
            <th>TEMPAT TANGGAL LAHIR</th>
            <th>SUDAH EKG</th>
            <th>SUDAH MASUK PUSAT</th>
            <th>TGL MASUK PUSAT</th>
            <th>LINK PDF</th>
            <th>KETERANGAN</th>
            <th>TGL SUBMIT</th>
        </tr>
    </thead>
    <tbody>
        @foreach ($data as $index => $item)
            @php
                $ttl = trim(($item->tem_lahir ? $item->tem_lahir . ', ' : '') . \App\Support\BirthDate::formatDisplay($item->tgl_lahir));
                $pdfUrl = route('monitoring.melengkapi-administrasi.file', $item->id);
            @endphp
            <tr>
                <td>{{ $index + 1 }}</td>
                <td style="mso-number-format:'\@';">{{ $item->no_online }}</td>
                <td>{{ $item->nama }}</td>
                <td>{{ $ttl }}</td>
                <td>{{ $item->sudah_ekg ?: '-' }}</td>
                <td>{{ $item->sudah_masuk_pusat ?: '-' }}</td>
                <td>{{ $item->tanggal_masuk_pusat?->format('d-m-Y') ?? '-' }}</td>
                <td><a href="{{ $pdfUrl }}">{{ $pdfUrl }}</a></td>
                <td>{{ $item->keterangan }}</td>
                <td>{{ $item->created_at?->format('d-m-Y H:i') ?? '-' }}</td>
            </tr>
        @endforeach
    </tbody>
</table>
