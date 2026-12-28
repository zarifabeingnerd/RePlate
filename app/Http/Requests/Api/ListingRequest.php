<?php

namespace App\Http\Requests\Api;

use App\Http\Requests\Donor\ListingRequest as WebListingRequest;
use Illuminate\Support\Carbon;
use Throwable;

/** Same rules as the web form; phones send dates with their own UTC offset. */
class ListingRequest extends WebListingRequest
{
    protected function prepareForValidation(): void
    {
        $this->merge(self::localDates($this->all()));
    }

    /** Convert offset dates to the application timezone the database uses. */
    public static function localDates(array $input): array
    {
        $out = [];
        foreach (['prepared_at', 'expires_at'] as $key) {
            if (! empty($input[$key]) && is_string($input[$key])) {
                try {
                    $out[$key] = Carbon::parse($input[$key])->setTimezone(config('app.timezone'))->toDateTimeString();
                } catch (Throwable) {
                    // Leave it: the date rule reports the problem.
                }
            }
        }

        return $out;
    }
}
