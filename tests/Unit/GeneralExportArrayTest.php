<?php

declare(strict_types=1);

use App\Exports\GeneralExportArray;
use Maatwebsite\Excel\Excel;

test('GeneralExportArray sanitizes formula injection payloads', function () {
    $export = new GeneralExportArray(
        ['Date', 'Staff No', 'Status'],
        [
            ['01/01/2026', '=CMD()', 'Normal'],
            ['01/01/2026', '+1+1', 'Normal'],
            ['01/01/2026', '-2+3', 'Late'],
            ['01/01/2026', '@SUM(A1:A2)', 'Normal'],
            ['01/01/2026', "\t=1+1", 'Normal'],
            ['01/01/2026', "\r=1+1", 'Normal'],
            ['01/01/2026', 'MY2026IT0001', 'Normal'],
        ],
        'report.xlsx',
        Excel::XLSX
    );

    $rows = $export->array();

    expect($rows[0][1])->toBe("'=CMD()");
    expect($rows[1][1])->toBe("'+1+1");
    expect($rows[2][1])->toBe("'-2+3");
    expect($rows[3][1])->toBe("'@SUM(A1:A2)");
    expect($rows[4][1])->toBe("'\t=1+1");
    expect($rows[5][1])->toBe("'\r=1+1");
    expect($rows[6][1])->toBe('MY2026IT0001');
});
