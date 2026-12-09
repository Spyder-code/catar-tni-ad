<?php

namespace App\Http\Controllers;

use App\Http\Requests\CalonRequest;
use App\Models\Calon;
use App\Models\Pokok;
use App\Models\Setting;
use App\Models\User;
use App\Support\Age;
use App\Support\BirthDate;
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

        $validatorKodim = $this->resolveValidatorKodimLabel($calon, $pokok);
        $isValidated = $this->isAlreadyValidated($calon, $pokok) || $request->query('from') === 'hasil-validasi';
        $setting = Setting::find(1);
        $sourceType = $this->resolveValidationType($pokok);
        $isValidationBlocked = $setting ? !$setting->canValidateSource($sourceType) : false;
        $validationBlockedMessage = $isValidationBlocked ? $setting->validationBlockedMessage($sourceType) : null;

        return view('calon.formulir', [
            'calon' => $calon, 'pokok' => $pokok, 'setting' => $setting,
            'pendidikan' => $calon->pendidikan, 'wali' => $calon->wali,
            'nilai' => $calon->t2020, 'nilai2019' => $calon->t2019,
            'status' => 1, 'adminReview' => true,
            'validatorKodim' => $validatorKodim,
            'isValidated' => $isValidated,
            'isValidationBlocked' => $isValidationBlocked,
            'validationBlockedMessage' => $validationBlockedMessage,
        ]);
    }

    public function update(CalonRequest $request, Calon $calon)
    {
        $this->authorizeCalon($request, $calon);
        $this->save($request, $calon);
        $calon->refresh();

        $redirectParams = ['calon' => $calon->id];
        if ($request->input('from') === 'hasil-validasi' || $request->query('from') === 'hasil-validasi') {
            $redirectParams['from'] = 'hasil-validasi';
        }

        return redirect()->route('calon.verify.show', $redirectParams)->with([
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
        $existingNumber = null;
        $validatorKodim = null;
        $blockedMessage = null;

        $pokokMeta = Pokok::select(['id', 'jenis_pendaftaran', 'no_animo', 'no_online'])->findOrFail($calon->id);
        $sourceType = $this->resolveValidationType($pokokMeta);
        $setting = Setting::find(1);
        $type = $setting ? $setting->resolveTargetValidationType($sourceType) : $sourceType;

        DB::transaction(function () use ($request, $calon, $setting, $sourceType, $type, &$assignedNumber, &$alreadyValidated, &$existingNumber, &$validatorKodim, &$blockedMessage) {
            $calon = Calon::whereKey($calon->id)->lockForUpdate()->firstOrFail();
            $pokok = Pokok::whereKey($calon->id)->lockForUpdate()->firstOrFail();

            if ($this->isAlreadyValidated($calon, $pokok)) {
                $alreadyValidated = true;
                $existingNumber = $this->resolveExistingValidationNumber($calon, $pokok) ?: $calon->no_online ?: $pokok->no_online;
                $validatorKodim = $this->resolveValidatorKodimLabel($calon, $pokok);
                return;
            }

            if ($setting && !$setting->canValidateSource($sourceType)) {
                $blockedMessage = $setting->validationBlockedMessage($sourceType);
                return;
            }

            // Kunci counter terlebih dahulu sebelum membaca/menulis tabel calon & pokok
            // agar validasi bersamaan untuk tipe yang sama terurut tanpa snapshot basi.
            $counter = DB::table('validation_counters')->where('type', $type)->lockForUpdate()->first();
            if (!$counter) {
                throw ValidationException::withMessages(['calon.no_online' => 'Counter validasi belum tersedia. Jalankan migrasi database.']);
            }

            $this->save($request, $calon);

            $existing = $this->resolveExistingValidationNumber($calon, $pokok, $type);
            if ($existing !== null) {
                $assignedNumber = $existing;
                $now = now();
                $pokok->update([
                    'no_online' => $existing,
                    'tanggal_validasi' => $pokok->tanggal_validasi ?: $now->format('d-m-Y'),
                    'validated_by' => $pokok->validated_by ?: ($calon->validated_by ?: $request->user()->id),
                    'validated_at' => $pokok->validated_at ?: ($calon->validated_at ?: $now),
                ]);
                $calon->update([
                    'no_online' => $existing,
                    'validated_by' => $calon->validated_by ?: $request->user()->id,
                    'validated_at' => $calon->validated_at ?: $now,
                ]);
                return;
            }

            // Gunakan lockForUpdate() pada pembacaan existing agar InnoDB melakukan current read
            // (bukan snapshot REPEATABLE READ) sehingga nomor yang baru dikomit tidak terpakai ulang.
            $existing = DB::table('pokok')->where('no_online', 'like', '082.%/' . $type)->lockForUpdate()->pluck('no_online')
                ->merge(DB::table('calon')->where('no_online', 'like', '082.%/' . $type)->lockForUpdate()->pluck('no_online'));
            $used = $existing->filter(fn ($number) => preg_match('~^082\.(\d{5})/' . $type . '$~', (string) $number))
                ->mapWithKeys(fn ($number) => [(int) substr((string) $number, 4, 5) => true]);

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

        if ($blockedMessage !== null) {
            return redirect()->back(fallback: route('calon.verify.show', $calon->id))->with('danger', $blockedMessage);
        }

        if ($alreadyValidated) {
            return redirect()->back(fallback: route('calon.verify.show', $calon->id))->with([
                'danger' => "Data calon ini sudah divalidasi oleh {$validatorKodim} dengan nomor validasi {$existingNumber}.",
                'already_validated_popup' => [
                    'no_validasi' => $existingNumber,
                    'nama' => $calon->nama,
                    'kodim' => $validatorKodim,
                    'message' => "Data calon ini sudah divalidasi oleh {$validatorKodim}.",
                ],
            ]);
        }

        $msg = "Calon berhasil divalidasi dengan nomor validasi {$assignedNumber}.";

        $calon->refresh();
        $isTamtama = str_ends_with(strtoupper((string) $assignedNumber), '/TA') || $type === 'TA';
        $sumber = $isTamtama ? 'TAMTAMA' : 'BINTARA';

        return redirect()->back(fallback: route('calon.verify.show', $calon->id))->with([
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
        if (!$request->user()?->canBatalValidasi()) {
            return redirect()->back(fallback: route('calon'))->with('danger', 'Anda tidak memiliki izin untuk membatalkan validasi.');
        }

        $request->validate(['persetujuan' => 'accepted']);

        $setting = Setting::find(1);
        if ($setting && $setting->isBatalValidasiExpired()) {
            return redirect()->back(fallback: route('calon'))->with('danger', 'Batas waktu pembatalan validasi telah berakhir.');
        }

        $type = str_ends_with(strtoupper((string) $calon->no_online), '/TA')
            ? 'TA'
            : (str_ends_with(strtoupper((string) $calon->no_online), '/BA')
                ? 'BA'
                : $this->resolveValidationType($calon->pokok ?? Pokok::find($calon->id)));

        DB::transaction(function () use ($calon, $type) {
            // Samakan urutan penguncian dengan submit() (validation_counters -> calon -> pokok)
            // untuk mencegah deadlock saat submit() dan cancel() berjalan bersamaan.
            DB::table('validation_counters')->where('type', $type)->lockForUpdate()->first();
            $calon = Calon::whereKey($calon->id)->lockForUpdate()->firstOrFail();
            $pokok = Pokok::whereKey($calon->id)->lockForUpdate()->firstOrFail();
            if (!preg_match('~^082\.\d{5}/(BA|TA)$~', (string) $calon->no_online)) {
                throw ValidationException::withMessages(['persetujuan' => 'Calon ini belum memiliki nomor validasi.']);
            }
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

    private function resolveValidationType(?Pokok $pokok): string
    {
        if (!$pokok) {
            return 'BA';
        }

        return $pokok->resolveSourceType();
    }

    private function resolveExistingValidationNumber(Calon $calon, Pokok $pokok, ?string $targetType = null): ?string
    {
        $pattern = $targetType
            ? '~^082\.\d{5}/' . preg_quote($targetType, '~') . '$~'
            : '~^082\.\d{5}/(?:BA|TA)$~';

        if ($calon->no_online && preg_match($pattern, $calon->no_online)) {
            return $calon->no_online;
        }

        if ($pokok->no_online && preg_match($pattern, $pokok->no_online)) {
            $conflictInCalon = Calon::where('no_online', $pokok->no_online)
                ->where('id', '!=', $calon->id)
                ->exists();

            if (!$conflictInCalon) {
                return $pokok->no_online;
            }
        }

        return null;
    }

    public function isAlreadyValidated(Calon $calon, ?Pokok $pokok = null): bool
    {
        if ($calon->no_online && preg_match('~^082\.\d+/(?:BA|TA)$~i', trim((string) $calon->no_online))) {
            return true;
        }

        $pokok = $pokok ?? $calon->pokok ?? Pokok::find($calon->id);
        if ($pokok && preg_match('~^082\.\d+/(?:BA|TA)$~i', trim((string) $pokok->no_online))) {
            if ($pokok->validated_at !== null || $pokok->validated_by !== null || !empty($pokok->tanggal_validasi)) {
                return true;
            }
        }

        return false;
    }

    public function resolveValidatorKodimLabel(Calon $calon, ?Pokok $pokok = null): string
    {
        $pokok = $pokok ?? $calon->pokok ?? Pokok::find($calon->id);

        $kodim = null;
        $validatorId = $calon->validated_by ?: $pokok?->validated_by;
        if ($validatorId) {
            $validator = User::find($validatorId);
            if ($validator && !empty($validator->kodim)) {
                $kodim = $validator->kodim;
            }
        }

        if (!$kodim && $pokok && !empty($pokok->kodim)) {
            $kodim = $pokok->kodim;
        }

        if ($kodim) {
            return preg_match('~^kodim\b~i', trim($kodim)) ? trim($kodim) : 'Kodim ' . trim($kodim);
        }

        return 'Kodim terkait';
    }

    private function save(CalonRequest $request, Calon $calon): void
    {
        $data = $request->validated();
        $personal = array_intersect_key($request->input('calon', []), array_flip($calon->getFillable()));
        unset($personal['no_online']);
        $personal['kab'] = $request->resolvedKab();
        $birthDate = BirthDate::parse($personal['tgl_lahir'] ?? null);
        if ($birthDate) {
            $personal['tgl_lahir'] = $birthDate->format('d-m-Y');
            $personal += ['l_hri' => $birthDate->format('d'), 'l_bln' => $birthDate->format('m'), 'l_thn' => $birthDate->format('Y')];
        }

        // Umur selalu dihitung ulang di server berdasarkan tanggal lahir dan DIK pada setting.
        $setting = Setting::find(1);
        $personal['dik'] = $setting?->dik;
        $age = Age::between($birthDate, $setting?->dik);
        if ($age) {
            $personal['u_thn'] = (string) $age['years'];
            $personal['u_bln'] = (string) $age['months'];
            $personal['u_hri'] = (string) $age['days'];
            $personal['umr'] = Age::label($age);
            $personal['ket_umr'] = Age::requirementLabel($birthDate, $setting);
        }

        $calon->update($personal);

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
