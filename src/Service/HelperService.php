<?php

namespace App\Service;

class HelperService
{
    public function isValidRegex(string $pattern): bool
    {
        return @preg_match($pattern, '') !== false;
    }


}
