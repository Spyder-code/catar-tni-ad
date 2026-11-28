<?php

namespace App\Http\Controllers;

use App\Http\Requests\CalonRequest;
use App\Models\Calon;
use App\Models\Pokok;
use App\Models\Setting;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class CalonVerificationController extends Controller
{
    public function show(Request $request, Calon $calon)
    {
        $this->authorizeCalon($request, $calon);
        $calon->load(['pokok', 'pendidikan', 'wali', 't2020', 't2019']);
        $pokok = $calon->pokok;
        abort_unless($pokok, 404);
        return view('calon.formulir', [
            'calon' => $calon, 'pokok' => $pokok, 'setting' => Setting::find(1),
            'pendidikan' => $calon->pendidikan, 'wali' => $calon->wali,
            'nilai' => $calon->t2020, 'nilai2019' => $calon->t2019,
            'status' => 1, 'adminReview' => true,
        ]);
    }

    public function update(CalonRequest $request, Calon $calon)
    {
        $this->authorizeCalon($request, $calon);
        $this->save($request, $calon);
        $calon->refresh();

        return redirect()->route('calon.verify.show', $calon->id)->with([
            'success' => 'Data calon berhasil diperbarui.',
            'updated_popup' => [
                'nama' => $calon->nama,
                'no_animo' => $calon->no_animo ?? $calon->pokok?->no_animo,
                'no_validasi' => $calon->no_online,
            ],
        ]);
    }

    public function submit(CalonRequest $request, Calon $calon)
    {
        $this->authorizeCalon($request, $calon);
        $assignedNumber = null;
        $alreadyValidated = false;
        $type = null;

        DB::transaction(function () use ($request, $calon, &$assignedNumber, &$alreadyValidated, &$type) {
            $calon = Calon::whereKey($calon->id)->lockForUpdate()->firstOrFail();
            $pokok = Pokok::whereKey($calon->id)->lockForUpdate()->firstOrFail();
            $this->save($request, $calon);
            $type = strtoupper((string) $pokok->jenis_pendaftaran) === 'CATA' || str_starts_with(strtoupper((string) $pokok->no_animo), 'TA') ? 'TA' : 'BA';

            if ($calon->no_online && preg_match('~^082\.\d{5}/(?:BA|TA)$~', $calon->no_online)) {
                $assignedNumber = $calon->no_online;
                $alreadyValidated = true;
                $now = now();
                $pokok->update([
                    'no_online' => $calon->no_online,
                    'tanggal_validasi' => $pokok->tanggal_validasi ?: $now->format('d-m-Y'),
                    'validated_by' => $calon->validated_by ?: $request->user()->id,
                    'validated_at' => $calon->validated_at ?: $now,
                ]);
                if (!$calon->validated_by) {
                    $calon->update([
                        'validated_by' => $request->user()->id,
                        'validated_at' => $now,
                    ]);
                }
                return;
            }
            $counter = DB::table('validation_counters')->where('type', $type)->lockForUpdate()->first();
            if (!$counter) {
                throw ValidationException::withMessages(['calon.no_online' => 'Counter validasi belum tersedia. Jalankan migrasi database.']);
            }
            $existing = DB::table('pokok')->where('no_online', 'like', '082.%/' . $type)->pluck('no_online')
                ->merge(DB::table('calon')->where('no_online', 'like', '082.%/' . $type)->pluck('no_online'));
            $used = $existing->filter(fn ($number) => preg_match('~^082\.(\d{5})/' . $type . '$~', $number))
                ->mapWithKeys(fn ($number) => [(int) substr($number, 4, 5) => true]);
            $next = 1;
            while ($used->has($next) && $next <= 99999) {
                $next++;
            }
            if ($next > 99999) {
                throw ValidationException::withMessages(['calon.no_online' => 'Nomor validasi ' . $type . ' sudah habis.']);
            }
            $number = sprintf('082.%05d/%s', $next, $type);
            $now = now();
            DB::table('validation_counters')->where('type', $type)->update(['last_number' => max($counter->last_number, $next)]);
            $calon->update([
                'no_online' => $number,
                'validated_by' => $request->user()->id,
                'validated_at' => $now,
            ]);
            $pokok->update([
                'no_online' => $number,
                'tanggal_validasi' => $now->format('d-m-Y'),
                'validated_by' => $request->user()->id,
                'validated_at' => $now,
            ]);
            $assignedNumber = $number;
        }, 5);

        $msg = $alreadyValidated
            ? "Calon sudah tervalidasi sebelumnya dengan nomor {$assignedNumber}. Data berhasil diperbarui."
            : "Calon berhasil divalidasi dengan nomor validasi {$assignedNumber}.";

        $calon->refresh();
        $isTamtama = $type === 'TA'
            || str_ends_with((string) $assignedNumber, '/TA')
            || (isset($calon->pokok?->jenis_pendaftaran) && str_contains(strtoupper((string) $calon->pokok->jenis_pendaftaran), 'CATA'))
            || (isset($calon->pokok?->jenis_pendaftaran) && str_contains(strtoupper((string) $calon->pokok->jenis_pendaftaran), 'TAMTAMA'));
        $sumber = $isTamtama ? 'TAMTAMA' : 'BINTARA';

        return redirect()->route('pokok')->with([
            'success' => $msg,
            'validated_popup' => [
                'no_validasi' => $assignedNumber,
                'nama' => $calon->nama,
                'sumber' => $sumber,
            ],
        ]);
    }

    public function cancel(Request $request, Calon $calon)
    {
        $this->authorizeCalon($request, $calon);
        $request->validate(['persetujuan' => 'accepted']);

        $setting = Setting::find(1);
        if ($setting && $setting->isBatalValidasiExpired()) {
            return redirect()->back(fallback: route('calon'))->with('danger', 'Batas waktu pembatalan validasi telah berakhir.');
        }

        DB::transaction(function () use ($calon) {
            $calon = Calon::whereKey($calon->id)->lockForUpdate()->firstOrFail();
            $pokok = Pokok::whereKey($calon->id)->lockForUpdate()->firstOrFail();
            if (!preg_match('~^082\.\d{5}/(BA|TA)$~', (string) $calon->no_online, $matches)) {
                throw ValidationException::withMessages(['persetujuan' => 'Calon ini belum memiliki nomor validasi.']);
            }
            DB::table('validation_counters')->where('type', $matches[1])->lockForUpdate()->first();
            $calon->update([
                'no_online' => null,
                'validated_by' => null,
                'validated_at' => null,
            ]);
            $pokok->update([
                'no_online' => null,
                'tanggal_validasi' => null,
                'validated_by' => null,
                'validated_at' => null,
            ]);
        }, 5);

        return redirect()->back(fallback: route('calon'))->with('success', 'Validasi dibatalkan. Calon perlu diverifikasi kembali.');
    }

    private function save(CalonRequest $request, Calon $calon): void
    {
        $data = $request->validated();
        $personal = array_intersect_key($request->input('calon', []), array_flip($calon->getFillable()));
        unset($personal['no_online']);
        $date = strtotime($personal['tgl_lahir']);
        $personal += ['l_hri' => date('d', $date), 'l_bln' => date('m', $date), 'l_thn' => date('Y', $date)];
        $calon->update($personal);

        if ($calon->pokok) {
            $pokokUpdates = [];
            if (isset($personal['nama'])) $pokokUpdates['nama'] = $personal['nama'];
            if (isset($personal['ktp'])) $pokokUpdates['nik'] = $personal['ktp'];
            if (isset($personal['tem_lahir'])) $pokokUpdates['tem_lahir'] = $personal['tem_lahir'];
            if (isset($personal['tgl_lahir'])) $pokokUpdates['tgl_lahir'] = $personal['tgl_lahir'];
            if (isset($personal['agama'])) $pokokUpdates['agama'] = $personal['agama'];
            if (isset($personal['suku'])) $pokokUpdates['suku'] = $personal['suku'];
            if (isset($personal['tb'])) $pokokUpdates['tb'] = $personal['tb'];
            if (isset($personal['bb'])) $pokokUpdates['bb'] = $personal['bb'];
            if (!empty($pokokUpdates)) {
                $calon->pokok->update($pokokUpdates);
            }
        }

        foreach (['pendidikan' => 'pendidikan', 'wali' => 'wali', 'nilai' => 't2020', 'nilai2019' => 't2019'] as $input => $relation) {
            if ($request->has($input)) {
                $model = $calon->{$relation}()->getRelated();
                $values = array_intersect_key($request->input($input, []), array_flip($model->getFillable()));
                unset($values['calon_id']);
                $calon->{$relation}()->updateOrCreate(['calon_id' => $calon->id], $values);
            }
        }
    }

    private function authorizeCalon(Request $request, Calon $calon): void
    {
        $user = $request->user();
        abort_unless(
            $user && (
                $user->isSuperadmin() ||
                $user->role === 'admin'
            ),
            403
        );
    }
}
