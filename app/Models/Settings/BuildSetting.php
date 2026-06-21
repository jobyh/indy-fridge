<?php

namespace App\Models\Settings;

use Illuminate\Database\Eloquent\Casts\Attribute;
use Illuminate\Support\Carbon;

class BuildSetting extends Setting
{
    protected function value(): Attribute
    {
        return Attribute::make(
            get: fn ($value) => Carbon::parse(json_decode($value)),
        );
    }

    public function forHumans(): string
    {
        return 'List refreshed '.$this->value->timezone('Europe/London')->format('M jS  H:i');
    }
}
