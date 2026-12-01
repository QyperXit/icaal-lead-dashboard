<?php

use App\Rules\UkPostcode;
use App\Support\Postcode;

it('normalises postcodes to upper case with one space', function (string $input, string $expected) {
    expect(Postcode::normalise($input))->toBe($expected);
})->with([
    ['so14 3jx', 'SO14 3JX'],
    ['SO143JX', 'SO14 3JX'],
    [' ls2   7dj ', 'LS2 7DJ'],
    ['w1a0ax', 'W1A 0AX'],
]);

it('accepts valid UK postcodes and rejects others', function (string $postcode, bool $valid) {
    $failed = false;
    (new UkPostcode)->validate('postcode', $postcode, function () use (&$failed) {
        $failed = true;
    });

    expect($failed)->toBe(! $valid);
})->with([
    ['SO14 3JX', true],
    ['W1A 0AX', true],
    ['EC1A 1BB', true],
    ['12345', false],
    ['SO14', false],
    ['NOT A POSTCODE', false],
]);
