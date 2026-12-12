const countryNames = new Intl.DisplayNames(['en'], { type: 'region' });

/** 'AE' → 'United Arab Emirates' */
export function countryName(code) {
    return countryNames.of(code);
}

/** Full years since a birthday written as '1990-05-20'. */
export function calculateAge(birthday) {
    const [year, month, day] = birthday.split('-').map(Number);
    const today = new Date();
    const thisMonth = today.getMonth() + 1; // getMonth() counts from 0

    const hadBirthdayThisYear = thisMonth > month || (thisMonth === month && today.getDate() >= day);

    return today.getFullYear() - year - (hadBirthdayThisYear ? 0 : 1);
}
