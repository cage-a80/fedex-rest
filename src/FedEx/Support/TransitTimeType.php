<?php

namespace CageA80\FedEx\Support;

class TransitTimeType
{
    public const string EIGHTEEN_DAYS = 'EIGHTEEN_DAYS';
    public const string EIGHT_DAYS = 'EIGHT_DAYS';
    public const string ELEVEN_DAYS = 'ELEVEN_DAYS';
    public const string FIFTEEN_DAYS = 'FIFTEEN_DAYS';
    public const string FIVE_DAYS = 'FIVE_DAYS';
    public const string FOURTEEN_DAYS = 'FOURTEEN_DAYS';
    public const string FOUR_DAYS = 'FOUR_DAYS';
    public const string NINETEEN_DAYS = 'NINETEEN_DAYS';
    public const string NINE_DAYS = 'NINE_DAYS';
    public const string ONE_DAY = 'ONE_DAY';
    public const string SEVENTEEN_DAYS = 'SEVENTEEN_DAYS';
    public const string SEVEN_DAYS = 'SEVEN_DAYS';
    public const string SIXTEEN_DAYS = 'SIXTEEN_DAYS';
    public const string SIX_DAYS = 'SIX_DAYS';
    public const string TEN_DAYS = 'TEN_DAYS';
    public const string THIRTEEN_DAYS = 'THIRTEEN_DAYS';
    public const string THREE_DAYS = 'THREE_DAYS';
    public const string TWELVE_DAYS = 'TWELVE_DAYS';
    public const string TWENTY_DAYS = 'TWENTY_DAYS';
    public const string TWO_DAYS = 'TWO_DAYS';
    public const string UNKNOWN = 'UNKNOWN';

    public static function toNumber($transitTimeType)
    {
        $list = [
            TransitTimeType::EIGHTEEN_DAYS => 18,
            TransitTimeType::EIGHT_DAYS => 8,
            TransitTimeType::ELEVEN_DAYS => 11,
            TransitTimeType::FIFTEEN_DAYS => 15,
            TransitTimeType::FIVE_DAYS => 5,
            TransitTimeType::FOURTEEN_DAYS => 14,
            TransitTimeType::FOUR_DAYS => 4,
            TransitTimeType::NINETEEN_DAYS => 19,
            TransitTimeType::NINE_DAYS => 9,
            TransitTimeType::ONE_DAY => 1,
            TransitTimeType::SEVENTEEN_DAYS => 17,
            TransitTimeType::SEVEN_DAYS => 7,
            TransitTimeType::SIXTEEN_DAYS => 16,
            TransitTimeType::SIX_DAYS => 6,
            TransitTimeType::TEN_DAYS => 10,
            TransitTimeType::THIRTEEN_DAYS => 13,
            TransitTimeType::THREE_DAYS => 3,
            TransitTimeType::TWELVE_DAYS => 12,
            TransitTimeType::TWENTY_DAYS => 20,
            TransitTimeType::TWO_DAYS => 2,
            TransitTimeType::UNKNOWN => null,
        ];

        return is_null($transitTimeType) ? null : ($list[$transitTimeType] ?? null);
    }
}
