<?php

// Small PHPExcel stand-ins verify mapping and seven-item pagination without
// relying on the web server's /website/os installation in local tests.
class PHPExcel_Cell_DataType
{
    public const TYPE_STRING = 's';
}

class PHPExcel_Shared_Date
{
    public static function stringToExcel($date)
    {
        return (strtotime($date . ' UTC') - strtotime('1899-12-30 UTC')) / 86400;
    }
}

class PHPExcel_Worksheet_PageSetup
{
    public const PAPERSIZE_A4 = 9;
    public const ORIENTATION_PORTRAIT = 'portrait';

    public $printArea;
    public $paperSize;
    public $orientation;
    public $fitToPage;
    public $fitToWidth;
    public $fitToHeight;
    public $horizontalCentered;
    public function setPrintArea($value) { $this->printArea = $value; }
    public function setPaperSize($value) { $this->paperSize = $value; }
    public function setOrientation($value) { $this->orientation = $value; }
    public function setFitToPage($value) { $this->fitToPage = $value; }
    public function setFitToWidth($value) { $this->fitToWidth = $value; }
    public function setFitToHeight($value) { $this->fitToHeight = $value; }
    public function setHorizontalCentered($value) { $this->horizontalCentered = $value; }
}

class TestPageMargins
{
    public $left;
    public $right;
    public $top;
    public $bottom;
    public function setLeft($value) { $this->left = $value; }
    public function setRight($value) { $this->right = $value; }
    public function setTop($value) { $this->top = $value; }
    public function setBottom($value) { $this->bottom = $value; }
}

class TestSheet
{
    public $title = '';
    public $cells = ['B2' => '範本工作編號', 'A18' => '營造業專業工作特定施工項目', 'A28' => '本日施工項目記錄'];
    public $columns = [];
    public $styles = [];
    public $rows = [];
    public $merges = ['A37:J37', 'A38:J38', 'A39:J39', 'A40:J40', 'A41:J41', 'A42:J42'];
    public $pageSetup;
    public $pageMargins;

    public function __construct()
    {
        for ($row = 37; $row <= 42; $row++) {
            $this->cells['A' . $row] = '註' . ($row - 36) . '：' . str_repeat('完整註文', 12);
        }
    }
    public function mergeCells($range) { $this->merges[] = $range; }
    public function unmergeCells($range) { $this->merges = array_values(array_diff($this->merges, [$range])); }

    public function __clone()
    {
        $this->pageSetup = $this->pageSetup ? clone $this->pageSetup : null;
        $this->pageMargins = $this->pageMargins ? clone $this->pageMargins : null;
        foreach ($this->styles as $key => $style) {
            $this->styles[$key] = clone $style;
        }
        foreach ($this->rows as $key => $row) {
            $this->rows[$key] = clone $row;
        }
    }
    public function setTitle($title) { $this->title = $title; }
    public function getPageSetup()
    {
        if (!$this->pageSetup) {
            $this->pageSetup = new PHPExcel_Worksheet_PageSetup();
        }
        return $this->pageSetup;
    }
    public function getPageMargins()
    {
        if (!$this->pageMargins) {
            $this->pageMargins = new TestPageMargins();
        }
        return $this->pageMargins;
    }
    public function getColumnDimension($column)
    {
        if (!isset($this->columns[$column])) {
            $this->columns[$column] = new TestColumnDimension();
        }
        return $this->columns[$column];
    }
    public function getStyle($address)
    {
        if (!isset($this->styles[$address])) {
            $this->styles[$address] = new TestStyle();
        }
        return $this->styles[$address];
    }
    public function getRowDimension($row)
    {
        if (!isset($this->rows[$row])) {
            $this->rows[$row] = new TestRowDimension();
        }
        return $this->rows[$row];
    }
    public function getCell($address) { return new TestCell($this->cells[$address] ?? ''); }
    public function setCellValue($address, $value) { $this->cells[$address] = $value; }
    public function setCellValueExplicit($address, $value, $type) { $this->cells[$address] = $value; }
}

class TestCell
{
    private $value;
    public function __construct($value) { $this->value = $value; }
    public function getValue() { return $this->value; }
}

class TestStyle
{
    public $alignment;
    public $font;
    public $numberFormat;
    public function __construct() { $this->alignment = new TestAlignment(); }
    public function __clone() { $this->alignment = clone $this->alignment; }
    public function getAlignment() { return $this->alignment; }
    public function setAlignment($alignment) { $this->alignment = $alignment; }
    public function getFont()
    {
        if (!$this->font) {
            $this->font = (object)['name' => '標楷體', 'size' => 10];
        }
        return $this->font;
    }
    public function setFont($font) { $this->font = $font; }
    public function getNumberFormat()
    {
        if (!$this->numberFormat) {
            $this->numberFormat = new TestNumberFormat();
        }
        return $this->numberFormat;
    }
}

class TestNumberFormat
{
    public $formatCode;
    public function setFormatCode($code) { $this->formatCode = $code; }
}

class TestAlignment
{
    public $wrapText;
    public $horizontal;
    public $vertical;
    public function setWrapText($value) { $this->wrapText = $value; }
    public function setHorizontal($value) { $this->horizontal = $value; }
    public function setVertical($value) { $this->vertical = $value; }
}

class TestRowDimension
{
    public $height = -1;
    public function getRowHeight() { return $this->height; }
    public function setRowHeight($value) { $this->height = $value; }
}

class TestColumnDimension
{
    public $width;
    public function setWidth($width) { $this->width = $width; }
}

class TestWorkbook
{
    public $sheets;
    public $activeIndex;

    public function __construct() { $this->sheets = [new TestSheet()]; }
    public function getActiveSheet() { return $this->sheets[0]; }
    public function getSheetByName($name)
    {
        foreach ($this->sheets as $sheet) {
            if ($sheet->title === $name) {
                return $sheet;
            }
        }
        return null;
    }
    public function addExternalSheet($sheet) { $this->addSheet($sheet); }
    public function addSheet($sheet)
    {
        foreach ($this->sheets as $existing) {
            assert($existing->title !== $sheet->title);
        }
        $this->sheets[] = $sheet;
    }
    public function setActiveSheetIndex($index) { $this->activeIndex = $index; }
    public function disconnectWorksheets() {}
}

class TestReader
{
    public function setReadDataOnly($value) {}
    public function load($template)
    {
        $workbook = new TestWorkbook();
        if ($template === 'supervision.xlsx') {
            $sheet = $workbook->sheets[0];
            $sheet->title = '監造報表';
            $sheet->cells = [
                'C2' => '範本工作編號',
                'G2' => '填報日期：',
                'A8' => '一、工作進行情況',
                'A16' => '二、監督依照設計圖說施工',
                'A22' => '三、查核材料規格及品質',
                'A27' => '四、其他約定監造事項',
                'A31' => '監造單位簽章',
                'A34' => str_repeat('完整監造註文', 120),
            ];
            $sheet->merges = ['E1:F2', 'A34:J34'];
            for ($row = 9; $row <= 15; $row++) {
                foreach (range('A', 'J') as $column) {
                    $sheet->cells[$column . $row] = '=OLD_LOOKUP()';
                }
            }
        }
        return $workbook;
    }
}

class TestWriter
{
    private $workbook;

    public function __construct($workbook) { $this->workbook = $workbook; }
    public function save($path)
    {
        assert($this->workbook->activeIndex === 0);
        file_put_contents($path, serialize($this->workbook->sheets));
    }
}

class PHPExcel_IOFactory
{
    public static function createReader($format)
    {
        assert($format === 'Excel2007');
        return new TestReader();
    }

    public static function createWriter($workbook, $format)
    {
        assert($format === 'Excel5');
        return new TestWriter($workbook);
    }
}

require_once __DIR__ . '/../dispatch_ms/dispatch_excel_writer.php';

$dispatch = [
    'dispatch_id' => 'D20260924001',
    'dispatch_date' => '2026-09-24',
    'contract_id' => 'C100',
    'contract_caption' => '測試工程',
    'start_date' => '2026-09-01',
    'end_date' => '2026-09-30',
    'work_days' => 29,
    'total_contract_amount' => 1234567,
    'employee_count' => 6,
    'safety_employee_count' => 1,
];
$details = [];
for ($i = 1; $i <= 15; $i++) {
    $details[] = [
        'seq' => (string)$i,
        'work_project' => '項目' . $i,
        'unit' => '式',
        'contracts_qty' => 10,
        'actual_qty' => $i,
        'cumulative_qty' => $i * ($i + 1) / 2,
        'remark' => '備註' . $i,
    ];
}
$details[0]['work_project'] = str_repeat('長', 40);
$details[0]['remark'] = str_repeat('備', 30);
$details[0]['actual_qty'] = 0;
$details[1]['actual_qty'] = '0.00';
$details[2]['actual_qty'] = null;
$details[7]['actual_qty'] = 0;

foreach ([0 => 1, 7 => 1, 9 => 2, 15 => 3] as $count => $expectedPages) {
    $output = tempnam(sys_get_temp_dir(), 'dispatch_excel_test_');
    try {
        writeDispatchExcel('template.xlsx', $output, $dispatch, array_slice($details, 0, $count));
        $sheets = unserialize(file_get_contents($output));
        assert(count($sheets) === $expectedPages);
        foreach ($sheets as $page => $sheet) {
            assert($sheet->title === '施工日誌' . ($page + 1));
            assert(array_keys($sheet->columns) === ['J']);
            assert($sheet->pageSetup->printArea === 'A1:J42');
            assert($sheet->pageSetup->paperSize === PHPExcel_Worksheet_PageSetup::PAPERSIZE_A4);
            assert($sheet->pageSetup->orientation === PHPExcel_Worksheet_PageSetup::ORIENTATION_PORTRAIT);
            assert($sheet->pageSetup->fitToPage === true);
            assert($sheet->pageSetup->fitToWidth === 1);
            assert($sheet->pageSetup->fitToHeight === 1);
            assert($sheet->pageSetup->horizontalCentered === true);
            assert($sheet->pageMargins->left === 0.3);
            assert($sheet->pageMargins->right === 0.3);
            assert($sheet->pageMargins->top === 0.4);
            assert($sheet->pageMargins->bottom === 0.4);
            assert($sheet->cells['B1'] === 'C100');
            assert($sheet->cells['B2'] === '');
            assert($sheet->cells['G2'] === '填報日期：');
            foreach (['H2' => '2026-09-24', 'J5' => '2026-09-01', 'J6' => '2026-09-30'] as $address => $date) {
                assert($sheet->cells[$address] === PHPExcel_Shared_Date::stringToExcel($date));
                assert($sheet->styles[$address]->numberFormat->formatCode === 'yyyy/mm/dd');
            }
            assert($sheet->styles['G2:J2']->font == $sheet->styles['G1']->font);
            assert($sheet->styles['G2:J2']->font !== $sheet->styles['G1']->font);
            assert(in_array('B2:C2', $sheet->merges, true));
            assert(in_array('A37:J42', $sheet->merges, true));
            $expectedNotes = [];
            $notesHeight = 0;
            for ($noteRow = 37; $noteRow <= 42; $noteRow++) {
                $expectedNotes[] = '註' . ($noteRow - 36) . '：' . str_repeat('完整註文', 12);
                assert(!in_array('A' . $noteRow . ':J' . $noteRow, $sheet->merges, true));
                if ($noteRow > 37) {
                    assert($sheet->cells['A' . $noteRow] === '');
                }
                $notesHeight += $sheet->rows[$noteRow]->height;
            }
            assert($sheet->cells['A37'] === implode("\n", $expectedNotes));
            assert($notesHeight >= 182);
            assert($sheet->styles['A37:J42']->alignment->wrapText === true);
            assert($sheet->styles['A37:J42']->alignment->horizontal === 'left');
            assert($sheet->styles['A37:J42']->alignment->vertical === 'top');
            assert($sheet->cells['B5'] === '29天');
            assert($sheet->cells['I7'] === '原契約：1,234,567');
            assert($sheet->cells['C26'] === 6);
            assert($sheet->cells['C27'] === 1);
            assert($sheet->cells['A18'] === '營造業專業工作特定施工項目');
            assert($sheet->styles['B4']->alignment->wrapText === true);
            assert($sheet->styles['A11']->alignment->wrapText === true);
            assert($sheet->styles['I11']->alignment->wrapText === true);
            assert($sheet->styles['A28']->alignment->wrapText === true);
            if ($count > 0 && $page === 0) {
                assert($sheet->rows[11]->height > 17.5);
            }
            for ($row = 0; $row < 7; $row++) {
                $item = $details[$page * 7 + $row] ?? null;
                $expected = $page * 7 + $row < $count ? ($page * 7 + $row + 1) . ' ' . $item['work_project'] : '';
                assert($sheet->cells['A' . (11 + $row)] === $expected);
                $expectedActual = '';
                if ($page * 7 + $row < $count && $item['actual_qty'] !== null) {
                    $expectedActual = (float)$item['actual_qty'] == 0 ? '施工中' : (float)$item['actual_qty'];
                }
                assert($sheet->cells['F' . (11 + $row)] === $expectedActual);
                assert($sheet->cells['G' . (11 + $row)] === '');
                assert($sheet->cells['I' . (11 + $row)] === '');
            }
        }
        if ($expectedPages > 1) {
            assert($sheets[1]->rows[11]->height < $sheets[0]->rows[11]->height);
        }
    } finally {
        unlink($output);
    }
}
foreach ([0, 1, 7, 8, 9, 14, 15] as $count) {
    $output = tempnam(sys_get_temp_dir(), 'supervision_excel_test_');
    try {
        $input = array_slice($details, 0, $count);
        $pages = max(1, (int)ceil($count / 7));
        writeDispatchExcel('template.xlsx', $output, $dispatch, $input, 'supervision.xlsx');
        $sheets = unserialize(file_get_contents($output));
        assert(count($sheets) === $pages * 2);
        for ($page = 0; $page < $pages; $page++) {
            assert($sheets[$page]->title === '施工日誌' . ($page + 1));
            $sheet = $sheets[$pages + $page];
            assert($sheet->title === '監造報表' . ($page + 1));
            assert($sheet->cells['C1'] === $dispatch['contract_id']);
            assert($sheet->styles['C1']->numberFormat->formatCode === '@');
            assert($sheet->cells['C2'] === '');
            assert($sheet->cells['C4'] === $dispatch['contract_caption']);
            assert($sheet->cells['C5'] === 29);
            assert($sheet->cells['G2'] === '填報日期：');
            assert($sheet->styles['G2']->font == $sheet->styles['G1']->font);
            assert($sheet->styles['G2']->font !== $sheet->styles['G1']->font);
            assert($sheet->cells['H2'] === PHPExcel_Shared_Date::stringToExcel('2026-09-24'));
            assert($sheet->cells['E5'] === PHPExcel_Shared_Date::stringToExcel('2026-09-01'));
            assert($sheet->cells['G5'] === PHPExcel_Shared_Date::stringToExcel('2026-09-30'));
            foreach (['H2', 'E5', 'G5'] as $address) {
                assert($sheet->styles[$address]->numberFormat->formatCode === 'yyyy/mm/dd');
            }
            assert($sheet->styles['C5']->numberFormat->formatCode === '0"天"');
            assert($sheet->cells['J6'] === '原契約：$1,234,567元');
            assert($sheet->pageSetup->printArea === 'A1:J34');
            assert($sheet->pageSetup->fitToHeight === 1);
            assert($sheet->cells['A31'] === '監造單位簽章');
            assert($sheet->cells['A34'] === str_repeat('完整監造註文', 120));
            assert($sheet->rows[34]->height > 17.5);
            foreach (['A17', 'A23', 'A28', 'J5'] as $address) {
                assert(!isset($sheet->cells[$address]));
            }
            for ($index = 0; $index < 7; $index++) {
                $row = 9 + $index;
                $item = $input[$page * 7 + $index] ?? null;
                $qty = $item && $item['actual_qty'] !== null ? (float)$item['actual_qty'] : null;
                assert($sheet->cells['A' . $row] === ($item ? trim($item['seq'] . ' ' . $item['work_project']) : ''));
                assert($sheet->cells['G' . $row] === ($qty === null ? '' : ($qty == 0 ? '施工中' : $qty)));
                assert($sheet->cells['H' . $row] === ($item ? $item['unit'] : ''));
                assert($sheet->cells['F' . $row] === '');
                assert(in_array('A' . $row . ':F' . $row, $sheet->merges, true));
            }
        }
    } finally {
        unlink($output);
    }
}
$dispatch['work_days'] = null;
$dispatch['start_date'] = '';
$dispatch['end_date'] = null;
$sheet = new TestSheet();
fillSupervisionSheet($sheet, $dispatch, []);
assert($sheet->cells['C5'] === '');
assert($sheet->cells['E5'] === '');
assert($sheet->cells['G5'] === '');
$sheet = new TestSheet();
fillDispatchSheet($sheet, $dispatch, []);
assert($sheet->cells['J5'] === '');
assert($sheet->cells['J6'] === '');
echo "OK\n";
