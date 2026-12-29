<?php

namespace App\Support;

/** Nigeria's 36 states and the FCT, with their ISO 3166-2 codes (used for Google's shipping data). */
class NigerianStates
{
    public const ALL = [
        'Abia' => 'AB', 'Adamawa' => 'AD', 'Akwa Ibom' => 'AK', 'Anambra' => 'AN', 'Bauchi' => 'BA',
        'Bayelsa' => 'BY', 'Benue' => 'BE', 'Borno' => 'BO', 'Cross River' => 'CR', 'Delta' => 'DE',
        'Ebonyi' => 'EB', 'Edo' => 'ED', 'Ekiti' => 'EK', 'Enugu' => 'EN', 'FCT (Abuja)' => 'FC',
        'Gombe' => 'GO', 'Imo' => 'IM', 'Jigawa' => 'JI', 'Kaduna' => 'KD', 'Kano' => 'KN',
        'Katsina' => 'KT', 'Kebbi' => 'KE', 'Kogi' => 'KO', 'Kwara' => 'KW', 'Lagos' => 'LA',
        'Nasarawa' => 'NA', 'Niger' => 'NI', 'Ogun' => 'OG', 'Ondo' => 'ON', 'Osun' => 'OS',
        'Oyo' => 'OY', 'Plateau' => 'PL', 'Rivers' => 'RI', 'Sokoto' => 'SO', 'Taraba' => 'TA',
        'Yobe' => 'YO', 'Zamfara' => 'ZA',
    ];

    /** @return string[] */
    public static function names(): array
    {
        return array_keys(self::ALL);
    }

    public static function code(string $name): ?string
    {
        return self::ALL[$name] ?? null;
    }
}
