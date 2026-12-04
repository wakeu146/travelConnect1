<?php

namespace App\Support;

use Giggsey\Locale\Locale;
use libphonenumber\NumberParseException;
use libphonenumber\PhoneNumberFormat;
use libphonenumber\PhoneNumberType;
use libphonenumber\PhoneNumberUtil;

class PhoneCountries
{
    /**
     * @var array<string, array{name: string, name_fr: string, dial_code: string}>
     */
    private const COUNTRIES = [
        'AF' => ['name' => 'Afghanistan', 'name_fr' => 'Afghanistan', 'dial_code' => '+93'],
        'AE' => ['name' => 'United Arab Emirates', 'name_fr' => 'Émirats arabes unis', 'dial_code' => '+971'],
        'AL' => ['name' => 'Albania', 'name_fr' => 'Albanie', 'dial_code' => '+355'],
        'AR' => ['name' => 'Argentina', 'name_fr' => 'Argentine', 'dial_code' => '+54'],
        'AT' => ['name' => 'Austria', 'name_fr' => 'Autriche', 'dial_code' => '+43'],
        'AU' => ['name' => 'Australia', 'name_fr' => 'Australie', 'dial_code' => '+61'],
        'AZ' => ['name' => 'Azerbaijan', 'name_fr' => 'Azerbaïdjan', 'dial_code' => '+994'],
        'BD' => ['name' => 'Bangladesh', 'name_fr' => 'Bangladesh', 'dial_code' => '+880'],
        'BE' => ['name' => 'Belgium', 'name_fr' => 'Belgique', 'dial_code' => '+32'],
        'BR' => ['name' => 'Brazil', 'name_fr' => 'Brésil', 'dial_code' => '+55'],
        'BF' => ['name' => 'Burkina Faso', 'name_fr' => 'Burkina Faso', 'dial_code' => '+226'],
        'BI' => ['name' => 'Burundi', 'name_fr' => 'Burundi', 'dial_code' => '+257'],
        'KH' => ['name' => 'Cambodia', 'name_fr' => 'Cambodge', 'dial_code' => '+855'],
        'CA' => ['name' => 'Canada', 'name_fr' => 'Canada', 'dial_code' => '+1'],
        'CV' => ['name' => 'Cabo Verde', 'name_fr' => 'Cap-Vert', 'dial_code' => '+238'],
        'CD' => ['name' => 'DR Congo', 'name_fr' => 'RD Congo', 'dial_code' => '+243'],
        'CF' => ['name' => 'Central African Republic', 'name_fr' => 'République centrafricaine', 'dial_code' => '+236'],
        'TD' => ['name' => 'Chad', 'name_fr' => 'Tchad', 'dial_code' => '+235'],
        'CH' => ['name' => 'Switzerland', 'name_fr' => 'Suisse', 'dial_code' => '+41'],
        'CI' => ['name' => 'Côte d’Ivoire', 'name_fr' => 'Côte d’Ivoire', 'dial_code' => '+225'],
        'CL' => ['name' => 'Chile', 'name_fr' => 'Chili', 'dial_code' => '+56'],
        'CM' => ['name' => 'Cameroon', 'name_fr' => 'Cameroun', 'dial_code' => '+237'],
        'CN' => ['name' => 'China', 'name_fr' => 'Chine', 'dial_code' => '+86'],
        'CO' => ['name' => 'Colombia', 'name_fr' => 'Colombie', 'dial_code' => '+57'],
        'CG' => ['name' => 'Republic of the Congo', 'name_fr' => 'République du Congo', 'dial_code' => '+242'],
        'KM' => ['name' => 'Comoros', 'name_fr' => 'Comores', 'dial_code' => '+269'],
        'DE' => ['name' => 'Germany', 'name_fr' => 'Allemagne', 'dial_code' => '+49'],
        'DJ' => ['name' => 'Djibouti', 'name_fr' => 'Djibouti', 'dial_code' => '+253'],
        'DK' => ['name' => 'Denmark', 'name_fr' => 'Danemark', 'dial_code' => '+45'],
        'EG' => ['name' => 'Egypt', 'name_fr' => 'Égypte', 'dial_code' => '+20'],
        'ES' => ['name' => 'Spain', 'name_fr' => 'Espagne', 'dial_code' => '+34'],
        'ET' => ['name' => 'Ethiopia', 'name_fr' => 'Éthiopie', 'dial_code' => '+251'],
        'FI' => ['name' => 'Finland', 'name_fr' => 'Finlande', 'dial_code' => '+358'],
        'FR' => ['name' => 'France', 'name_fr' => 'France', 'dial_code' => '+33'],
        'GB' => ['name' => 'United Kingdom', 'name_fr' => 'Royaume-Uni', 'dial_code' => '+44'],
        'GH' => ['name' => 'Ghana', 'name_fr' => 'Ghana', 'dial_code' => '+233'],
        'GM' => ['name' => 'Gambia', 'name_fr' => 'Gambie', 'dial_code' => '+220'],
        'GN' => ['name' => 'Guinea', 'name_fr' => 'Guinée', 'dial_code' => '+224'],
        'GW' => ['name' => 'Guinea-Bissau', 'name_fr' => 'Guinée-Bissau', 'dial_code' => '+245'],
        'GR' => ['name' => 'Greece', 'name_fr' => 'Grèce', 'dial_code' => '+30'],
        'GQ' => ['name' => 'Equatorial Guinea', 'name_fr' => 'Guinée équatoriale', 'dial_code' => '+240'],
        'GA' => ['name' => 'Gabon', 'name_fr' => 'Gabon', 'dial_code' => '+241'],
        'IS' => ['name' => 'Iceland', 'name_fr' => 'Islande', 'dial_code' => '+354'],
        'ID' => ['name' => 'Indonesia', 'name_fr' => 'Indonésie', 'dial_code' => '+62'],
        'IE' => ['name' => 'Ireland', 'name_fr' => 'Irlande', 'dial_code' => '+353'],
        'IN' => ['name' => 'India', 'name_fr' => 'Inde', 'dial_code' => '+91'],
        'IL' => ['name' => 'Israel', 'name_fr' => 'Israël', 'dial_code' => '+972'],
        'IT' => ['name' => 'Italy', 'name_fr' => 'Italie', 'dial_code' => '+39'],
        'JP' => ['name' => 'Japan', 'name_fr' => 'Japon', 'dial_code' => '+81'],
        'JO' => ['name' => 'Jordan', 'name_fr' => 'Jordanie', 'dial_code' => '+962'],
        'KE' => ['name' => 'Kenya', 'name_fr' => 'Kenya', 'dial_code' => '+254'],
        'KR' => ['name' => 'South Korea', 'name_fr' => 'Corée du Sud', 'dial_code' => '+82'],
        'LS' => ['name' => 'Lesotho', 'name_fr' => 'Lesotho', 'dial_code' => '+266'],
        'LR' => ['name' => 'Liberia', 'name_fr' => 'Libéria', 'dial_code' => '+231'],
        'LY' => ['name' => 'Libya', 'name_fr' => 'Libye', 'dial_code' => '+218'],
        'MG' => ['name' => 'Madagascar', 'name_fr' => 'Madagascar', 'dial_code' => '+261'],
        'MW' => ['name' => 'Malawi', 'name_fr' => 'Malawi', 'dial_code' => '+265'],
        'MA' => ['name' => 'Morocco', 'name_fr' => 'Maroc', 'dial_code' => '+212'],
        'MU' => ['name' => 'Mauritius', 'name_fr' => 'Maurice', 'dial_code' => '+230'],
        'MR' => ['name' => 'Mauritania', 'name_fr' => 'Mauritanie', 'dial_code' => '+222'],
        'MX' => ['name' => 'Mexico', 'name_fr' => 'Mexique', 'dial_code' => '+52'],
        'MY' => ['name' => 'Malaysia', 'name_fr' => 'Malaisie', 'dial_code' => '+60'],
        'MZ' => ['name' => 'Mozambique', 'name_fr' => 'Mozambique', 'dial_code' => '+258'],
        'NA' => ['name' => 'Namibia', 'name_fr' => 'Namibie', 'dial_code' => '+264'],
        'NG' => ['name' => 'Nigeria', 'name_fr' => 'Nigeria', 'dial_code' => '+234'],
        'NE' => ['name' => 'Niger', 'name_fr' => 'Niger', 'dial_code' => '+227'],
        'NL' => ['name' => 'Netherlands', 'name_fr' => 'Pays-Bas', 'dial_code' => '+31'],
        'NO' => ['name' => 'Norway', 'name_fr' => 'Norvège', 'dial_code' => '+47'],
        'NZ' => ['name' => 'New Zealand', 'name_fr' => 'Nouvelle-Zélande', 'dial_code' => '+64'],
        'PE' => ['name' => 'Peru', 'name_fr' => 'Pérou', 'dial_code' => '+51'],
        'PH' => ['name' => 'Philippines', 'name_fr' => 'Philippines', 'dial_code' => '+63'],
        'PK' => ['name' => 'Pakistan', 'name_fr' => 'Pakistan', 'dial_code' => '+92'],
        'PL' => ['name' => 'Poland', 'name_fr' => 'Pologne', 'dial_code' => '+48'],
        'PT' => ['name' => 'Portugal', 'name_fr' => 'Portugal', 'dial_code' => '+351'],
        'RU' => ['name' => 'Russia', 'name_fr' => 'Russie', 'dial_code' => '+7'],
        'RW' => ['name' => 'Rwanda', 'name_fr' => 'Rwanda', 'dial_code' => '+250'],
        'SA' => ['name' => 'Saudi Arabia', 'name_fr' => 'Arabie saoudite', 'dial_code' => '+966'],
        'ST' => ['name' => 'São Tomé and Príncipe', 'name_fr' => 'Sao Tomé-et-Principe', 'dial_code' => '+239'],
        'SC' => ['name' => 'Seychelles', 'name_fr' => 'Seychelles', 'dial_code' => '+248'],
        'SE' => ['name' => 'Sweden', 'name_fr' => 'Suède', 'dial_code' => '+46'],
        'SG' => ['name' => 'Singapore', 'name_fr' => 'Singapour', 'dial_code' => '+65'],
        'SN' => ['name' => 'Senegal', 'name_fr' => 'Sénégal', 'dial_code' => '+221'],
        'SL' => ['name' => 'Sierra Leone', 'name_fr' => 'Sierra Leone', 'dial_code' => '+232'],
        'SO' => ['name' => 'Somalia', 'name_fr' => 'Somalie', 'dial_code' => '+252'],
        'SS' => ['name' => 'South Sudan', 'name_fr' => 'Soudan du Sud', 'dial_code' => '+211'],
        'SD' => ['name' => 'Sudan', 'name_fr' => 'Soudan', 'dial_code' => '+249'],
        'SZ' => ['name' => 'Eswatini', 'name_fr' => 'Eswatini', 'dial_code' => '+268'],
        'TH' => ['name' => 'Thailand', 'name_fr' => 'Thaïlande', 'dial_code' => '+66'],
        'TG' => ['name' => 'Togo', 'name_fr' => 'Togo', 'dial_code' => '+228'],
        'TN' => ['name' => 'Tunisia', 'name_fr' => 'Tunisie', 'dial_code' => '+216'],
        'TR' => ['name' => 'Türkiye', 'name_fr' => 'Türkiye', 'dial_code' => '+90'],
        'TZ' => ['name' => 'Tanzania', 'name_fr' => 'Tanzanie', 'dial_code' => '+255'],
        'TW' => ['name' => 'Taiwan', 'name_fr' => 'Taïwan', 'dial_code' => '+886'],
        'UG' => ['name' => 'Uganda', 'name_fr' => 'Ouganda', 'dial_code' => '+256'],
        'UA' => ['name' => 'Ukraine', 'name_fr' => 'Ukraine', 'dial_code' => '+380'],
        'US' => ['name' => 'United States', 'name_fr' => 'États-Unis', 'dial_code' => '+1'],
        'VN' => ['name' => 'Vietnam', 'name_fr' => 'Viêt Nam', 'dial_code' => '+84'],
        'ZA' => ['name' => 'South Africa', 'name_fr' => 'Afrique du Sud', 'dial_code' => '+27'],
        'ZM' => ['name' => 'Zambia', 'name_fr' => 'Zambie', 'dial_code' => '+260'],
        'ZW' => ['name' => 'Zimbabwe', 'name_fr' => 'Zimbabwe', 'dial_code' => '+263'],
    ];

    /**
     * @var array<string, array{name: string, name_fr: string, dial_code: string}>|null
     */
    private static ?array $countries = null;

    /**
     * @return array<string, array{name: string, name_fr: string, dial_code: string}>
     */
    public static function all(): array
    {
        if (self::$countries !== null) {
            return self::$countries;
        }

        $phoneNumberUtil = self::phoneNumberUtil();
        $countries = self::COUNTRIES;

        foreach ($phoneNumberUtil->getSupportedRegions() as $countryCode) {
            $callingCode = $phoneNumberUtil->getCountryCodeForRegion($countryCode);
            if ($callingCode === 0) {
                continue;
            }

            if (! isset($countries[$countryCode])) {
                $englishName = Locale::getDisplayRegion('en_'.$countryCode, 'en');
                $frenchName = Locale::getDisplayRegion('en_'.$countryCode, 'fr');
                $englishName = $englishName !== '' ? $englishName : $countryCode;
                $frenchName = $frenchName !== '' ? $frenchName : $englishName;

                $countries[$countryCode] = [
                    'name' => $englishName,
                    'name_fr' => $frenchName,
                    'dial_code' => '',
                ];
            }

            $countries[$countryCode]['dial_code'] = '+'.$callingCode;
        }

        return self::$countries = $countries;
    }

    /**
     * @return array{name: string, name_fr: string, dial_code: string}|null
     */
    public static function find(string $countryCode): ?array
    {
        return self::all()[strtoupper($countryCode)] ?? null;
    }

    public static function countryForNumber(?string $phone): string
    {
        if ($phone === null || ! str_starts_with(trim($phone), '+')) {
            return 'CM';
        }

        try {
            $number = self::phoneNumberUtil()->parse(trim($phone));
        } catch (NumberParseException) {
            return 'CM';
        }

        $regionCode = self::phoneNumberUtil()->getRegionCodeForNumber($number);

        return $regionCode !== null && isset(self::all()[$regionCode])
            ? $regionCode
            : 'CM';
    }

    public static function nationalNumber(?string $phone, string $countryCode): string
    {
        if ($phone === null || ! str_starts_with(trim($phone), '+')) {
            return '';
        }

        if (self::find($countryCode) === null) {
            return '';
        }

        try {
            $number = self::phoneNumberUtil()->parse(trim($phone));
        } catch (NumberParseException) {
            return '';
        }

        if (self::phoneNumberUtil()->getRegionCodeForNumber($number) !== strtoupper($countryCode)) {
            return '';
        }

        return self::phoneNumberUtil()->format($number, PhoneNumberFormat::NATIONAL);
    }

    public static function isValidNationalNumber(string $countryCode, string $number): bool
    {
        $countryCode = strtoupper($countryCode);
        if (self::find($countryCode) === null || trim($number) === '') {
            return false;
        }

        try {
            $parsedNumber = self::phoneNumberUtil()->parse($number, $countryCode);
        } catch (NumberParseException) {
            return false;
        }

        return self::phoneNumberUtil()->isValidNumberForRegion($parsedNumber, $countryCode);
    }

    public static function exampleNumber(string $countryCode): string
    {
        $countryCode = strtoupper($countryCode);
        if (self::find($countryCode) === null) {
            return '';
        }

        $phoneNumberUtil = self::phoneNumberUtil();
        $example = $phoneNumberUtil->getExampleNumberForType($countryCode, PhoneNumberType::MOBILE)
            ?? $phoneNumberUtil->getExampleNumberForType($countryCode, PhoneNumberType::FIXED_LINE)
            ?? $phoneNumberUtil->getExampleNumberForType($countryCode, PhoneNumberType::FIXED_LINE_OR_MOBILE);

        return $example === null
            ? ''
            : $phoneNumberUtil->format($example, PhoneNumberFormat::NATIONAL);
    }

    public static function format(string $countryCode, string $number): ?string
    {
        $countryCode = strtoupper($countryCode);
        if (self::find($countryCode) === null || trim($number) === '') {
            return null;
        }

        try {
            $parsedNumber = self::phoneNumberUtil()->parse($number, $countryCode);
        } catch (NumberParseException) {
            return null;
        }

        return ! self::phoneNumberUtil()->isValidNumberForRegion($parsedNumber, $countryCode)
            ? null
            : self::phoneNumberUtil()->format($parsedNumber, PhoneNumberFormat::E164);
    }

    private static function phoneNumberUtil(): PhoneNumberUtil
    {
        return PhoneNumberUtil::getInstance();
    }
}
