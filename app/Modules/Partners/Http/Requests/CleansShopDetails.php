<?php

declare(strict_types=1);

namespace App\Modules\Partners\Http\Requests;

use App\Support\Phone\IndianPhone;
use Illuminate\Support\Str;

/** Shop name, phone and email: our staff and the vendor edit the same three fields. */
trait CleansShopDetails
{
    protected function prepareForValidation(): void
    {
        $clean = [];
        if (is_string($this->input('shop_name'))) {
            $clean['shop_name'] = Str::squish($this->input('shop_name'));
        }
        if (is_string($this->input('contact_email'))) {
            $clean['contact_email'] = mb_strtolower(trim($this->input('contact_email')));
        }
        if (is_string($this->input('contact_phone'))) {
            $clean['contact_phone'] = IndianPhone::normalise($this->input('contact_phone')) ?? $this->input('contact_phone');
        }

        $this->merge($clean);
    }
}
