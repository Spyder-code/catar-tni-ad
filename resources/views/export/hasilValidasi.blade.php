<table>
    <thead>
        <tr>
            <th>NO</th>
            <th>TANGGAL VALIDASI</th>
            <th>NO.DAFTAR_1</th>
            <th>NO. DAFTAR_2</th>
            <th>KOREM</th>
            <th>SUMBER PENDAFTARAN</th>
            <th>J/K</th>
            <th>NAMA LENGKAP</th>
            <th>TEMPAT_LHR</th>
            <th>TGL_LHR</th>
            <th>TB</th>
            <th>BB</th>
            <th>HASIL ASPEK MIN VALIDASI</th>
            <th>KET HASIL ASPEK MIN</th>
            <th>AGAMA</th>
            <th>SUKU</th>
            <th>DIKUM</th>
            <th>JURUSAN</th>
            <th>THN_LULUS</th>
            <th>RATA2 NUAN/ RATA2 RAPORT</th>
            <th>ASAL_SEKOLAH</th>
            <th>ALAMAT_SEKOLAH</th>
            <th>PRESTASI MINIMAL TK. PROVINSI 3 TAHUN TERKAHIR</th>
            <th>NAMA ORANG TUA</th>
            <th>PEKERJAAN ORANG TUA</th>
            <th>PANGKAT / GOLONGAN</th>
            <th>JABATAN</th>
            <th>KESATUAN / KANTOR</th>
            <th>NAMA_WALI</th>
            <th>PEKERJAAN_WALI</th>
            <th>PANGKAT/GOLONGAN_WALI</th>
            <th>JABATAN_WALI</th>
            <th>KESATUAN_WALI</th>
            <th>KODIM</th>
            <th>TMT _ DIK</th>
            <th>USIA</th>
            <th>NO. HP CALON</th>
            <th>NO. HP ORTU</th>
            <th>E_MAIL CALON AKTIF</th>
            <th>ALAMAT _ CALON</th>
            <th>ALAMAT _ ORTU</th>
            <th>ALAMAT _ WALI</th>
            <th>NIK</th>
            <th>NO. KK</th>
            <th>NO. BPJS</th>
            <th>NO.NISN SD</th>
            <th>NO.NISN SMP</th>
            <th>NO.NISN SMA</th>
            <th>NAMA KAKEK DARI AYAH</th>
            <th>NAMA NENEK DARI AYAH</th>
            <th>ALAMAT KAKEK DARI AYAH</th>
            <th>ALAMAT KAKEK DARI AYAH SEBELUMNYA</th>
            <th>ALAMAT NENEK DARI AYAH</th>
            <th>ALAMAT NENEK DARI AYAH SEBELUMNYA</th>
            <th>NAMA KAKEK DARI IBU</th>
            <th>NAMA NENEK DARI IBU</th>
            <th>ALAMAT KAKEK DARI IBU</th>
            <th>ALAMAT KAKEK DARI IBU SEBELUMNYA</th>
            <th>ALAMAT NENEK DARI IBU</th>
            <th>ALAMAT NENEK DARI IBU SEBELUMNYA</th>
            <th>DAFTAR KE</th>
            <th>MOTIFASI</th>
            <th>HOBY</th>
            <th>KEAHLIAN</th>
            <th>PERNAH PEKERJA DIMANA ?</th>
            <th>INSTAGRAM</th>
            <th>FACEBOOK</th>
            <th>TIK-TOK</th>
            <th>TWITTER</th>
            <th>HAL KHUSUS</th>
        </tr>
    </thead>
    <tbody>
        @foreach ($data as $index => $item)
            @php
                $tglVal = $item->validated_at
                    ? date('d-m-Y', strtotime($item->validated_at))
                    : ($item->pokok?->tanggal_validasi ? date('d-m-Y', strtotime($item->pokok->tanggal_validasi)) : date('d-m-Y'));
                $noDaftar1 = $item->no_online ?: ($item->pokok?->no_online ?: '-');
                $noDaftar2 = explode('/', (string) $noDaftar1)[0];

                $tglLahir = $item->tgl_lahir
                    ? date('d-m-Y', strtotime($item->tgl_lahir))
                    : ($item->pokok?->tgl_lahir ? date('d-m-Y', strtotime($item->pokok->tgl_lahir)) : '-');

                $dikum = $item->dik ?: ($item->pokok?->jenis_sekolah ?: null);
                if (!$dikum && $item->pendidikan) {
                    $namaSma = strtoupper($item->pendidikan->sma ?? ($item->pendidikan->nama_sma ?? ''));
                    if (str_contains($namaSma, 'SMK')) $dikum = 'SMK';
                    elseif (str_contains($namaSma, 'MAN') || str_contains($namaSma, 'MA ')) $dikum = 'MA';
                    elseif ($item->pendidikan->sma) $dikum = 'SMA';
                }
                $dikum = strtoupper($dikum ?: 'SMA');

                $tmtDik = $setting?->dik ?: $item->dik;
                $tmtDikFormatted = $tmtDik ? date('d-m-Y', strtotime($tmtDik)) : '-';

                if ($item->u_thn !== null && $item->u_thn !== '') {
                    $usia = trim("{$item->u_thn} TAHUN " . ($item->u_bln ?: 0) . " BULAN " . ($item->u_hri ?: 0) . " HARI");
                } elseif ($item->umr) {
                    $usia = strtoupper($item->umr);
                } else {
                    $usia = '-';
                }

                $partsCalon = [];
                if ($item->dsn) $partsCalon[] = 'DSN ' . $item->dsn;
                elseif ($item->alamat) $partsCalon[] = $item->alamat;
                if ($item->rt || $item->rw) $partsCalon[] = 'RT/RW ' . ($item->rt ?: '00') . '/' . ($item->rw ?: '00');
                if ($item->ds) $partsCalon[] = 'DS ' . $item->ds;
                if ($item->kec) $partsCalon[] = 'KEC ' . $item->kec;
                if ($item->kab) $partsCalon[] = 'KAB ' . $item->kab;
                $alamatCalon = implode(' ', array_filter($partsCalon));
                if (!$alamatCalon && $item->pokok?->alamat_c) {
                    $alamatCalon = $item->pokok->alamat_c;
                }
                $alamatCalon = strtoupper($alamatCalon ?: ($item->alamat ?: '-'));

                $alamatOrtu = strtoupper($item->wali?->o_alamat ?: ($item->pokok?->alamat_o ?: $alamatCalon));

                if (strtoupper((string) $item->pernah_kerja) === 'YA') {
                    $pernahKerja = 'YA ' . trim(($item->tempat_kerja ?: '') . ' ' . ($item->lama_kerja ?: ''));
                } elseif ($item->pernah_kerja && !in_array(strtoupper($item->pernah_kerja), ['BELUM', 'TIDAK', 'TIDAK PERNAH', '-'])) {
                    $pernahKerja = strtoupper($item->pernah_kerja);
                } else {
                    $pernahKerja = 'TIDAK - -';
                }

                $rataNilai = $item->pendidikan?->rata ?: ($item->t2020?->rata_akhir ?: ($item->pendidikan?->jumlah_nuan ?: '0'));
            @endphp
            <tr>
                <td>{{ $index + 1 }}</td>
                <td style="mso-number-format:'\@';">TGL. {{ $tglVal }}</td>
                <td style="mso-number-format:'\@';">{{ $noDaftar1 }}</td>
                <td style="mso-number-format:'\@';">{{ $noDaftar2 }}</td>
                <td>KOREM 082/CPYJ</td>
                <td>{{ strtoupper($item->pokok?->jalur_pendaftaran ?: 'REGULER') }}</td>
                <td>PRIA</td>
                <td>{{ strtoupper($item->nama ?: ($item->pokok?->nama ?: '-')) }}</td>
                <td>{{ strtoupper($item->tem_lahir ?: ($item->pokok?->tem_lahir ?: '-')) }}</td>
                <td style="mso-number-format:'\@';">{{ $tglLahir }}</td>
                <td>{{ $item->tb ?: ($item->pokok?->tb ?: '-') }}</td>
                <td>{{ $item->bb ?: ($item->pokok?->bb ?: '-') }}</td>
                <td>MS</td>
                <td>{{ ($item->aspek_tl && $item->aspek_tl !== '-') ? $item->aspek_tl : '' }}</td>
                <td>{{ strtoupper($item->agama ?: ($item->pokok?->agama ?: '-')) }}</td>
                <td>{{ strtoupper($item->suku ?: ($item->pokok?->suku ?: '-')) }}</td>
                <td>{{ $dikum }}</td>
                <td>{{ strtoupper($item->pendidikan?->jur ?: ($item->pokok?->jur ?: '-')) }}</td>
                <td>{{ $item->pendidikan?->l_sma ?: ($item->pokok?->th_lulus ?: '-') }}</td>
                <td>{{ $rataNilai }}</td>
                <td>{{ strtoupper($item->pendidikan?->nama_sma ?: ($item->pendidikan?->sma ?: ($item->pokok?->nama_sekolah ?: '-'))) }}</td>
                <td>{{ strtoupper($item->pendidikan?->almt_sma ?: ($item->pendidikan?->kab_sma ?: '-')) }}</td>
                <td>{{ $item->prestasi_provinsi ?: '0' }}</td>
                <td>{{ strtoupper($item->wali?->ayah ?: ($item->pokok?->ortu1 ?: '-')) }}</td>
                <td>{{ strtoupper($item->wali?->a_kerja ?: ($item->pokok?->kerja ?: '-')) }}</td>
                <td>{{ strtoupper($item->wali?->a_pkt ?: '-') }}</td>
                <td>{{ strtoupper($item->wali?->a_jab ?: '-') }}</td>
                <td>{{ strtoupper($item->wali?->a_sat ?: '-') }}</td>
                <td>{{ strtoupper($item->wali?->wali_ayah ?: ($item->pokok?->wali1 ?: '-')) }}</td>
                <td>{{ strtoupper($item->wali?->wa_kerja ?: '-') }}</td>
                <td>{{ strtoupper($item->wali?->wa_pkt ?: '-') }}</td>
                <td>{{ strtoupper($item->wali?->wa_jab ?: '-') }}</td>
                <td>{{ strtoupper($item->wali?->wa_sat ?: '-') }}</td>
                <td>{{ strtoupper($item->pokok?->kodim ?: '-') }}</td>
                <td style="mso-number-format:'\@';">{{ $tmtDikFormatted }}</td>
                <td>{{ $usia }}</td>
                <td style="mso-number-format:'\@';">{{ $item->telp ?: ($item->pokok?->no_telp_wa ?: '-') }}</td>
                <td style="mso-number-format:'\@';">{{ $item->wali?->o_telp ?: ($item->pokok?->no_hp_ortu ?: '-') }}</td>
                <td>{{ strtoupper($item->email ?: ($item->pokok?->email ?: '-')) }}</td>
                <td>{{ $alamatCalon }}</td>
                <td>{{ $alamatOrtu }}</td>
                <td>{{ strtoupper($item->wali?->w_alamat ?: '-') }}</td>
                <td style="mso-number-format:'\@';">{{ $item->ktp ?: ($item->pokok?->nik ?: '-') }}</td>
                <td style="mso-number-format:'\@';">{{ $item->no_kk ?: '-' }}</td>
                <td style="mso-number-format:'\@';">{{ $item->bpjs ?: '-' }}</td>
                <td style="mso-number-format:'\@';">{{ $item->pendidikan?->nisnsd ?: '-' }}</td>
                <td style="mso-number-format:'\@';">{{ $item->pendidikan?->nisnsmp ?: '-' }}</td>
                <td style="mso-number-format:'\@';">{{ $item->pendidikan?->nisnsma ?: '-' }}</td>
                <td>{{ strtoupper($item->wali?->a_kakek ?: '-') }}</td>
                <td>{{ strtoupper($item->wali?->a_nenek ?: '-') }}</td>
                <td>{{ strtoupper($item->wali?->a_kakek_almt_skr ?: '-') }}</td>
                <td>{{ strtoupper($item->wali?->a_kakek_almt_sblm ?: '-') }}</td>
                <td>{{ strtoupper($item->wali?->a_nenek_almt_skr ?: '-') }}</td>
                <td>{{ strtoupper($item->wali?->a_nenek_almt_sblm ?: '-') }}</td>
                <td>{{ strtoupper($item->wali?->i_kakek ?: '-') }}</td>
                <td>{{ strtoupper($item->wali?->i_nenek ?: '-') }}</td>
                <td>{{ strtoupper($item->wali?->i_kakek_almt_skr ?: '-') }}</td>
                <td>{{ strtoupper($item->wali?->i_kakek_almt_sblm ?: '-') }}</td>
                <td>{{ strtoupper($item->wali?->i_nenek_almt_skr ?: '-') }}</td>
                <td>{{ strtoupper($item->wali?->i_nenek_almt_sblm ?: '-') }}</td>
                <td>{{ $item->daftar_ke ?: '1' }}</td>
                <td>{{ strtoupper($item->motifasi ?: '-') }}</td>
                <td>{{ strtoupper($item->hobi ?: '-') }}</td>
                <td>{{ strtoupper($item->keahlian ?: '0') }}</td>
                <td>{{ $pernahKerja }}</td>
                <td>{{ $item->inst ?: '-' }}</td>
                <td>{{ $item->face ?: '-' }}</td>
                <td>{{ $item->tiktok ?: '-' }}</td>
                <td>{{ $item->twiter ?: '-' }}</td>
                <td>-</td>
            </tr>
        @endforeach
    </tbody>
</table>
