<table>
    <thead>
        <tr>
            <th colspan="5" style="text-align: center; font-weight: bold; font-size: 13pt;">
                REKAPITULASI ANIMO VALIDASI / DAFTAR ULANG
            </th>
        </tr>
        <tr>
            <th colspan="5" style="text-align: center; font-weight: bold; font-size: 11pt;">
                {{ $tanggalLabel }}
            </th>
        </tr>
        <tr></tr>
        <tr style="background-color: #1e293b; color: #ffffff; font-weight: bold;">
            <th style="border: 1px solid #000000; text-align: center; font-weight: bold;">NO</th>
            <th style="border: 1px solid #000000; text-align: left; font-weight: bold;">WILAYAH</th>
            <th style="border: 1px solid #000000; text-align: center; font-weight: bold;">CABA</th>
            <th style="border: 1px solid #000000; text-align: center; font-weight: bold;">CATA</th>
            <th style="border: 1px solid #000000; text-align: center; font-weight: bold;">JUMLAH</th>
        </tr>
    </thead>
    <tbody>
        @foreach ($rows as $index => $row)
            <tr>
                <td style="border: 1px solid #000000; text-align: center;">{{ $index + 1 }}</td>
                <td style="border: 1px solid #000000; text-align: left;">{{ $row['wilayah'] }}</td>
                <td style="border: 1px solid #000000; text-align: center;">{{ $row['caba'] }}</td>
                <td style="border: 1px solid #000000; text-align: center;">{{ $row['cata'] }}</td>
                <td style="border: 1px solid #000000; text-align: center; font-weight: bold;">{{ $row['caba'] + $row['cata'] }}</td>
            </tr>
        @endforeach
    </tbody>
    <tfoot>
        <tr style="background-color: #e2e8f0; font-weight: bold;">
            <td colspan="2" style="border: 1px solid #000000; text-align: right; font-weight: bold;">TOTAL</td>
            <td style="border: 1px solid #000000; text-align: center; font-weight: bold;">{{ $validasiTotals['caba'] }}</td>
            <td style="border: 1px solid #000000; text-align: center; font-weight: bold;">{{ $validasiTotals['cata'] }}</td>
            <td style="border: 1px solid #000000; text-align: center; font-weight: bold;">{{ $validasiTotals['total'] }}</td>
        </tr>
        <tr style="background-color: #0f172a; color: #ffffff; font-weight: bold;">
            <td colspan="2" style="border: 1px solid #000000; text-align: right; font-weight: bold;">TOTAL JUMLAH</td>
            <td colspan="3" style="border: 1px solid #000000; text-align: center; font-weight: bold;">{{ $validasiTotals['total'] }}</td>
        </tr>
        <tr></tr>
        <tr style="background-color: #1b4332; color: #ffffff; font-weight: bold;">
            <th colspan="5" style="border: 1px solid #000000; text-align: left; font-weight: bold;">
                SELURUH DATA POKOK (TERVALIDASI &amp; BELUM TERVALIDASI)
            </th>
        </tr>
        <tr style="background-color: #e2e8f0; font-weight: bold;">
            <th colspan="2" style="border: 1px solid #000000; text-align: center; font-weight: bold;">KATEGORI</th>
            <th style="border: 1px solid #000000; text-align: center; font-weight: bold;">CABA</th>
            <th style="border: 1px solid #000000; text-align: center; font-weight: bold;">CATA</th>
            <th style="border: 1px solid #000000; text-align: center; font-weight: bold;">TOTAL</th>
        </tr>
        <tr>
            <td colspan="2" style="border: 1px solid #000000; text-align: left;">DATA POKOK</td>
            <td style="border: 1px solid #000000; text-align: center; font-weight: bold;">{{ $pokokTotals['caba'] }}</td>
            <td style="border: 1px solid #000000; text-align: center; font-weight: bold;">{{ $pokokTotals['cata'] }}</td>
            <td style="border: 1px solid #000000; text-align: center; font-weight: bold;">{{ $pokokTotals['total'] }}</td>
        </tr>
    </tfoot>
</table>
