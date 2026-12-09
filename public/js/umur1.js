/**
 * Perhitungan umur calon pada tanggal DIK (TMT pendidikan).
 *
 * Selisih hari meminjam jumlah hari pada bulan yang sebenarnya (28/29/30/31),
 * bukan selalu 31 hari, sehingga hasilnya sama dengan PHP DateTime::diff /
 * tepat untuk tanggal lahir akhir bulan.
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

function daysInMonth(year, month) {
    // month 1-12; new Date(y, month, 0) = hari terakhir bulan ke-(month)
    var normalizedYear = year + Math.floor((month - 1) / 12);
    var normalizedMonth = ((month - 1) % 12 + 12) % 12 + 1;

    return new Date(normalizedYear, normalizedMonth, 0).getDate();
}

function calculateAge(lahir, dik) {
    var dob = parseDateValue(lahir);
    var reference = parseDateValue(dik);

    if (!dob || !reference) {
        return null;
    }

    var monthsTotal = (reference.getFullYear() - dob.getFullYear()) * 12
        + (reference.getMonth() - dob.getMonth());
    var days = reference.getDate() - dob.getDate();
    var month = reference.getMonth() + 1;
    var year = reference.getFullYear();

    while (days < 0) {
        monthsTotal--;
        month--;
        if (month <= 0) {
            month += 12;
            year--;
        }
        days += daysInMonth(year, month);
    }

    var years = Math.floor(monthsTotal / 12);
    var months = monthsTotal - (years * 12);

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
