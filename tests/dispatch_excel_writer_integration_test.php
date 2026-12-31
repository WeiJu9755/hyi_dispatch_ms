<?php

// Usage: php -d zend.assertions=1 -d assert.exception=1 this_file.php /path/to/PHPExcel.php
$bootstrap = $argv[1] ?? '/website/os/PHPExcel-1.8.1/Classes/PHPExcel.php';
if (!is_file($bootstrap)) {
    fwrite(STDERR, "請提供 PHPExcel.php 路徑以執行實際 Excel 匯出測試\n");
    exit(1);
}
require_once $bootstrap;
require_once __DIR__ . '/../dispatch_ms/dispatch_excel_writer.php';

$dispatch = [
    'contract_id' => '000100', 'dispatch_id' => 'D20260924001',
    'dispatch_date' => '2026-09-24', 'contract_caption' => '煤灰系統設備維修測試工程',
    'start_date' => '2026-09-01', 'end_date' => '2026-09-30', 'work_days' => 29,
    'total_contract_amount' => 1234567, 'employee_count' => 6, 'safety_employee_count' => 1,
];
$details = [];
for ($index = 0; $index < 15; $index++) {
    $details[] = [
        'seq' => $index + 1, 'work_project' => $index === 0 ? str_repeat('長施工項目', 12) : '維修項目' . ($index + 1),
        'unit' => 'EA', 'contracts_qty' => 10, 'actual_qty' => $index === 0 ? 0 : ($index === 1 ? null : $index + 1),
        'cumulative_qty' => 100, 'remark' => '施工備註',
    ];
}
$dir = __DIR__ . '/../dispatch_ms';
$template = PHPExcel_IOFactory::load($dir . '/監造報表範本.xlsx');
assert($template->getSheetCount() === 1);
assert($template->getActiveSheet()->getHighestColumn() === 'J');
$notes = $template->getActiveSheet()->getCell('A34')->getValue();
assert(strpos($notes, '6.') !== false);
foreach ([0, 7, 8, 15] as $count) {
    $output = tempnam(sys_get_temp_dir(), 'dispatch_integration_');
    try {
        writeDispatchExcel($dir . '/施工日誌20260924.xlsx', $output, $dispatch, array_slice($details, 0, $count), $dir . '/監造報表範本.xlsx');
        $book = PHPExcel_IOFactory::createReader('Excel5')->load($output);
        $pages = max(1, (int)ceil($count / 7));
        assert($book->getSheetCount() === $pages * 2);
        // PHPExcel 1.8.1's Excel5 reader treats the per-sheet WINDOW2 paged
        // flag as active; verify tab order rather than its read-back index.
        for ($page = 0; $page < $pages; $page++) {
            $log = $book->getSheet($page);
            $sheet = $book->getSheet($pages + $page);
            assert($log->getTitle() === '施工日誌' . ($page + 1));
            assert($sheet->getTitle() === '監造報表' . ($page + 1));
            assert($sheet->getCell('C1')->getValue() === '000100');
            assert($sheet->getCell('C1')->getFormattedValue() === '000100');
            assert(in_array($sheet->getCell('C2')->getValue(), [null, ''], true));
            assert(in_array($log->getCell('B2')->getValue(), [null, ''], true));
            assert($sheet->getCell('G2')->getDataType() === PHPExcel_Cell_DataType::TYPE_STRING);
            assert($sheet->getCell('G2')->getValue() === (string)$template->getActiveSheet()->getCell('G2')->getValue());
            assert($sheet->getStyle('G2')->getFont()->getName() === '標楷體');
            assert($sheet->getStyle('G2')->getFont()->getHashCode() === $sheet->getStyle('G1')->getFont()->getHashCode());
            assert($sheet->getCell('C4')->getValue() === $dispatch['contract_caption']);
            foreach (['H2' => '2026/09/24', 'E5' => '2026/09/01', 'G5' => '2026/09/30'] as $address => $date) {
                assert($sheet->getCell($address)->getFormattedValue() === $date);
            }
            foreach (['H2' => '2026/09/24', 'J5' => '2026/09/01', 'J6' => '2026/09/30'] as $address => $date) {
                assert($log->getCell($address)->getFormattedValue() === $date);
            }
            assert($sheet->getCell('C5')->getFormattedValue() === '29天');
            assert($sheet->getCell('A34')->getValue() === $notes);
            assert($sheet->getPageSetup()->getPrintArea() === 'A1:J34');
            assert(isset($sheet->getMergeCells()['C2:D2']));
            foreach (['A17', 'A23', 'A28', 'J5'] as $address) {
                assert(in_array($sheet->getCell($address)->getValue(), [null, ''], true));
            }
            assert($sheet->getCell('G1')->getValue() === '工作地點：');
            assert($sheet->getCell('A31')->getValue() === '監造單位簽章');
            assert($sheet->getStyle('E1')->getFont()->getBold());
            foreach ($sheet->getCellCollection() as $address) {
                assert($sheet->getCell($address)->getDataType() !== PHPExcel_Cell_DataType::TYPE_FORMULA);
            }
            for ($index = 0; $index < 7; $index++) {
                $itemIndex = $page * 7 + $index;
                $row = $index + 9;
                if ($itemIndex < $count) {
                    $item = $details[$itemIndex];
                    assert($sheet->getCell('A' . $row)->getValue() === trim($item['seq'] . ' ' . $item['work_project']));
                    assert($sheet->getCell('H' . $row)->getValue() === 'EA');
                    $actual = $sheet->getCell('G' . $row)->getValue();
                    if ($item['actual_qty'] === null) {
                        assert($actual === null || $actual === '');
                    } elseif ($item['actual_qty'] == 0) {
                        assert($actual === '施工中');
                    } else {
                        assert((float)$actual === (float)$item['actual_qty']);
                    }
                } else {
                    assert(in_array($sheet->getCell('A' . $row)->getValue(), [null, ''], true));
                }
            }
        }
        if ($count === 15 && isset($argv[2])) {
            $book->setActiveSheetIndex(0);
            PHPExcel_IOFactory::createWriter($book, 'Excel2007')->save($argv[2]);
        }
        $book->disconnectWorksheets();
    } finally {
        unlink($output);
    }
}
$template->disconnectWorksheets();
echo "OK: Excel5 export and read-back\n";
