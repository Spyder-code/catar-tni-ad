/**
 * Perhitungan umur calon pada tanggal DIK (TMT pendidikan).
 *
 * Konvensi yang dipakai aplikasi (sama dengan formula umur lama): bila tanggal
 * acuan lebih kecil dari tanggal lahir, hari meminjam 31 hari.
 */

function parseDateValue(value) {
    if (value instanceof Date) {
        return isNaN(value.getTime())
            ? null
            : new Date(value.getFullYear(), value.getMonth(), value.getDate());
    }

    if (value === null || value === undefined) {
        return null;
    }

    var text = String(value).trim();
    if (text === '' || text === '-') {
        return null;
    }

    // Y-m-d
    var match = text.match(/^(\d{4})-(\d{1,2})-(\d{1,2})$/);
    if (match) {
        return new Date(+match[1], +match[2] - 1, +match[3]);
    }

    // d-m-Y atau d/m/Y
    match = text.match(/^(\d{1,2})[\/\-](\d{1,2})[\/\-](\d{4})$/);
    if (match) {
        return new Date(+match[3], +match[2] - 1, +match[1]);
    }

    var parsed = new Date(text);
    return isNaN(parsed.getTime())
        ? null
        : new Date(parsed.getFullYear(), parsed.getMonth(), parsed.getDate());
}

function calculateAge(lahir, dik) {
    var dob = parseDateValue(lahir);
    var reference = parseDateValue(dik);

    if (!dob || !reference || reference.getTime() < dob.getTime()) {
        return null;
    }

    var years = reference.getFullYear() - dob.getFullYear();
    var months = reference.getMonth() - dob.getMonth();
    var days = reference.getDate() - dob.getDate();

    if (months < 0) {
        years--;
        months += 12;
    }

    if (days < 0) {
        months--;
        days += 31;

        if (months < 0) {
            months = 11;
            years--;
        }
    }

    return { years: years, months: months, days: days };
}

function ageLabel(age) {
    return age.years + ' Tahun, ' + age.months + ' Bulan, ' + age.days + ' Hari';
}

/**
 * @returns {[string|null, {years:number, months:number, days:number}|null]}
 */
function ageCalculator(lahir, dik) {
    var age = calculateAge(lahir, dik);

    if (!age) {
        return [null, null];
    }

    return [ageLabel(age), age];
}
