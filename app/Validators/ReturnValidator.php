<?php

declare(strict_types=1);

namespace App\Validators;

use App\Core\Validator;
use App\Exceptions\ValidationException;

final class ReturnValidator
{
    public function validate(array $input): array
    {
        $cond = trim((string) ($input['book_condition'] ?? ''));
        $notes = trim((string) ($input['condition_notes'] ?? ''));
        $circRaw = (string) ($input['is_circulatable'] ?? '1');
        $repRaw = trim((string) ($input['replacement_amount'] ?? '0'));

        $v = new Validator();
        $v->inList('book_condition', $cond, ['good', 'damaged', 'lost'], 'Kondisi buku');
        if (in_array($cond, ['damaged', 'lost'], true)) {
            $v->required('condition_notes', $notes, 'Catatan kondisi');
        }
        $v->maxLen('condition_notes', $notes, 1000, 'Catatan kondisi');
        if ($repRaw !== '' && !ctype_digit($repRaw)) {
            $v->addError('replacement_amount', 'Biaya penggantian harus berupa bilangan bulat rupiah.');
        }
        $replacement = ($repRaw === '' || !ctype_digit($repRaw)) ? 0 : (int) $repRaw;
        $v->intRange('replacement_amount', $replacement, 0, 100000000, 'Biaya penggantian');
        if ($cond === 'good' && $replacement > 0) {
            $v->addError('replacement_amount', 'Biaya penggantian hanya berlaku untuk buku rusak atau hilang.');
        }
        if ($v->fails()) {
            throw new ValidationException($v->errors());
        }
        $circ = match ($cond) {
            'good' => 1,
            'lost' => 0,
            default => $circRaw === '1' ? 1 : 0,
        };
        return [
            'book_condition' => $cond,
            'is_circulatable' => $circ,
            'replacement_amount' => $replacement,
            'condition_notes' => $notes !== '' ? $notes : null,
        ];
    }
}
