<?php

declare(strict_types=1);

use App\Helpers\Helper;
use Carbon\Carbon;

test('generateRandomString respects length and character sets', function () {
    $upper = Helper::generateRandomString(8, 'alphaUpper');
    expect($upper)->toHaveLength(8)->toMatch('/^[A-Z]+$/');

    $lower = Helper::generateRandomString(6, 'alphaLower');
    expect($lower)->toHaveLength(6)->toMatch('/^[a-z]+$/');

    $mixed = Helper::generateRandomString(12, 'mixed');
    expect($mixed)->toHaveLength(12)->toMatch('/^[0-9a-zA-Z]+$/');
});

test('generateRandomNumber returns numeric string of expected length', function () {
    $num = Helper::generateRandomNumber(6);
    expect($num)->toHaveLength(6)->toMatch('/^\d+$/');
});

test('formatDate handles null and valid dates', function () {
    expect(Helper::formatDate(null))->toBe('Date empty');
    expect(Helper::formatDate('2026-01-15 10:30:00', 'Asia/Kuala_Lumpur', 'Y-m-d H:i'))->toBe('2026-01-15 10:30');
});

test('gettextcolor returns dark for light backgrounds and white for dark backgrounds', function () {
    expect(Helper::gettextcolor('bg-yellow'))->toBe('text-dark');
    expect(Helper::gettextcolor('bg-navy'))->toBe('text-white');
});

test('generataPeopleNo formats with department and unit tags', function () {
    $year = Carbon::now()->format('Y');
    $code = Helper::generataPeopleNo('MY', 'IT', 'DEV');

    expect($code)->toStartWith("MY{$year}IT-DEV");
    expect(strlen($code))->toBe(strlen("MY{$year}IT-DEV") + 4);
});

test('countVal and convertToLabel transform grouped collections', function () {
    $input = [
        'Monday' => ['Normal' => [1, 2], 'Late' => [3]],
    ];

    expect(Helper::countVal($input))->toBe([['Normal' => 2, 'Late' => 1]]);
    expect(Helper::convertToLabel($input))->toBe(['Monday']);
    expect(Helper::countVal([]))->toBe([0]);
});
