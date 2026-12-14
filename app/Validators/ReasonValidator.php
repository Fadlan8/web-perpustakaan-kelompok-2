<?php

declare(strict_types=1);

namespace App\Validators;

use App\Core\Validator;
use App\Exceptions\ValidationException;

final class ReasonValidator
{
    public static function validate(string $raw, string $field, string $label): string
    {
        $reason = trim($raw);
        $v = new Validator();
        $v->required($field, $reason, $label);
        $v->maxLen($field, $reason, 500, $label);
        if ($v->fails()) {
            throw new ValidationException($v->errors());
        }
        return $reason;
    }
}
