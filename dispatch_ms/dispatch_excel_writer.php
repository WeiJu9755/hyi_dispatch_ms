<?php

/** Use the same PHPExcel 1.8.1 and Excel5 output as the existing supplier report. */
function writeDispatchExcel(string $template, string $output, array $dispatch, array $details, ?string $supervisionTemplate = null): void
{
    if (!class_exists('PHPExcel_IOFactory', false)) {
        require_once '/website/os/PHPExcel-1.8.1/Classes/PHPExcel.php';
    }

    $reader = PHPExcel_IOFactory::createReader('Excel2007');
    $reader->setReadDataOnly(false);
    $workbook = $reader->load($template);
    $baseSheet = $workbook->getActiveSheet();
    $templateSheet = clone $baseSheet;
    $pages = array_chunk($details, 7);
    if (!$pages) {
        $pages = [[]];
    }

    foreach ($pages as $index => $pageDetails) {
        if ($index === 0) {
            $sheet = $baseSheet;
            $sheet->setTitle('施工日誌1');
        } else {
            $sheet = clone $templateSheet;
            $sheet->setTitle('施工日誌' . ($index + 1));
            $workbook->addSheet($sheet);
        }
        fillDispatchSheet($sheet, $dispatch, $pageDetails);
    }

    if ($supervisionTemplate !== null) {
        $supervisionWorkbook = $reader->load($supervisionTemplate);
        $supervisionSheet = $supervisionWorkbook->getSheetByName('監造報表');
        if ($supervisionSheet === null) {
            throw new RuntimeException('監造報表範本缺少「監造報表」分頁');
        }
        // Import the registered source sheet once so PHPExcel can rebind its
        // parent and translate style indexes before cloning additional pages.
        $supervisionSheet->setTitle('監造報表1');
        $workbook->addExternalSheet($supervisionSheet);
        $supervisionTemplateSheet = clone $supervisionSheet;
        foreach ($pages as $index => $pageDetails) {
            if ($index === 0) {
                $sheet = $supervisionSheet;
            } else {
                $sheet = clone $supervisionTemplateSheet;
                $sheet->setTitle('監造報表' . ($index + 1));
                $workbook->addSheet($sheet);
            }
            fillSupervisionSheet($sheet, $dispatch, $pageDetails);
        }
        $supervisionWorkbook->disconnectWorksheets();
    }

    $workbook->setActiveSheetIndex(0);
    $writer = PHPExcel_IOFactory::createWriter($workbook, 'Excel5');
    $writer->save($output);
    $workbook->disconnectWorksheets();
}

/** Map the shared dispatch data to the supervision template's distinct layout. */
function fillSupervisionSheet($sheet, array $dispatch, array $details): void
{
    $sheet->getColumnDimension('J')->setWidth(24);
    $setup = $sheet->getPageSetup();
    $setup->setPrintArea('A1:J34');
    $setup->setPaperSize(PHPExcel_Worksheet_PageSetup::PAPERSIZE_A4);
    $setup->setOrientation(PHPExcel_Worksheet_PageSetup::ORIENTATION_PORTRAIT);
    $setup->setFitToPage(true);
    $setup->setFitToWidth(1);
    $setup->setFitToHeight(1);
    $setup->setHorizontalCentered(true);
    $margins = $sheet->getPageMargins();
    $margins->setLeft(0.3);
    $margins->setRight(0.3);
    $margins->setTop(0.4);
    $margins->setBottom(0.4);

    $sheet->mergeCells('C2:D2');
    $sheet->mergeCells('H2:J2');
    // Flatten template rich text so Excel5 uses the cell font for every character.
    $sheet->setCellValueExplicit('G2', (string)$sheet->getCell('G2')->getValue(), PHPExcel_Cell_DataType::TYPE_STRING);
    $sheet->getStyle('G2')->setFont(clone $sheet->getStyle('G1')->getFont());
    // $sheet->getStyle('G2:J2')->setAlignment(clone $sheet->getStyle('G1')->getAlignment());
    foreach ([
        'C1' => (string)$dispatch['contract_id'],
        'C2' => '',
        'C4' => (string)$dispatch['contract_caption'],
        'J6' => '原契約：$' . number_format((float)$dispatch['total_contract_amount']) . '元',
    ] as $address => $text) {
        $sheet->setCellValueExplicit($address, $text, PHPExcel_Cell_DataType::TYPE_STRING);
        $sheet->getStyle($address)->getAlignment()->setWrapText(true);
    }
    foreach (['C1', 'C2'] as $address) {
        $sheet->getStyle($address)->getNumberFormat()->setFormatCode('@');
    }
    $sheet->setCellValue('C5', $dispatch['work_days'] === null ? '' : (int)$dispatch['work_days']);
    $sheet->getStyle('C5')->getNumberFormat()->setFormatCode('0"天"');
    foreach (['H2' => 'dispatch_date', 'E5' => 'start_date', 'G5' => 'end_date'] as $address => $key) {
        $date = (string)($dispatch[$key] ?? '');
        $sheet->setCellValue($address, $date === '' ? '' : PHPExcel_Shared_Date::stringToExcel($date));
        $sheet->getStyle($address)->getNumberFormat()->setFormatCode('yyyy/mm/dd');
        $sheet->getStyle($address)->getAlignment()->setWrapText(false);
    }
    dispatchSetRowHeight($sheet, 1, (string)$dispatch['contract_id'], 19);
    dispatchSetRowHeight($sheet, 4, (string)$dispatch['contract_caption'], 80);
    dispatchSetRowHeight($sheet, 6, (string)$sheet->getCell('J6')->getValue(), 26);

    // The supervision report lists quantity and unit, without the log's
    // contract/cumulative quantities. Replace all source lookup formulas.
    for ($index = 0; $index < 7; $index++) {
        $row = 9 + $index;
        foreach (range('A', 'J') as $column) {
            $sheet->setCellValueExplicit($column . $row, '', PHPExcel_Cell_DataType::TYPE_STRING);
        }
        $sheet->mergeCells('A' . $row . ':F' . $row);
        $sheet->mergeCells('H' . $row . ':J' . $row);
        $item = $details[$index] ?? null;
        $name = $item ? trim($item['seq'] . ' ' . $item['work_project']) : '';
        $qty = $item && $item['actual_qty'] !== null ? (float)$item['actual_qty'] : null;
        $sheet->setCellValueExplicit('A' . $row, $name, PHPExcel_Cell_DataType::TYPE_STRING);
        $sheet->setCellValue('G' . $row, $qty === null ? '' : ($qty == 0 ? '施工中' : $qty));
        $sheet->setCellValueExplicit('H' . $row, $item ? (string)($item['unit'] ?? '') : '', PHPExcel_Cell_DataType::TYPE_STRING);
        $sheet->getStyle('A' . $row . ':J' . $row)->getAlignment()->setWrapText(true);
        $sheet->getStyle('A' . $row)->getAlignment()->setHorizontal('left');
        $sheet->getStyle('G' . $row)->getAlignment()->setHorizontal('right');
        $sheet->getStyle('H' . $row)->getAlignment()->setHorizontal('left');
        dispatchSetRowHeight($sheet, $row, $name, 55);
        dispatchSetRowHeight($sheet, $row, $item ? (string)($item['unit'] ?? '') : '', 30);
    }
    // Keep the required headings, signature area and full instructions.
    foreach ([8, 16, 22, 27, 34] as $row) {
        $sheet->getStyle('A' . $row)->getAlignment()->setWrapText(true);
        dispatchSetRowHeight($sheet, $row, (string)$sheet->getCell('A' . $row)->getValue(), 100);
    }
}

function fillDispatchSheet($sheet, array $dispatch, array $details): void
{
    // Widen the date column and print each log on A4 portrait.
    $sheet->getColumnDimension('J')->setWidth(15);
    $pageSetup = $sheet->getPageSetup();
    $pageSetup->setPrintArea('A1:J42');
    $pageSetup->setPaperSize(PHPExcel_Worksheet_PageSetup::PAPERSIZE_A4);
    $pageSetup->setOrientation(PHPExcel_Worksheet_PageSetup::ORIENTATION_PORTRAIT);
    $pageSetup->setFitToPage(true);
    $pageSetup->setFitToWidth(1);
    $pageSetup->setFitToHeight(1);
    $pageSetup->setHorizontalCentered(true);
    $margins = $sheet->getPageMargins();
    $margins->setLeft(0.3);
    $margins->setRight(0.3);
    $margins->setTop(0.4);
    $margins->setBottom(0.4);

    $sheet->mergeCells('B2:C2');
    $sheet->setCellValueExplicit('B1', (string)$dispatch['contract_id'], PHPExcel_Cell_DataType::TYPE_STRING);
    $sheet->setCellValueExplicit('B2', '', PHPExcel_Cell_DataType::TYPE_STRING);
    $sheet->setCellValueExplicit('G2', '填報日期：', PHPExcel_Cell_DataType::TYPE_STRING);
    $sheet->getStyle('G2:J2')->setFont(clone $sheet->getStyle('G1')->getFont());
    $sheet->setCellValue('B4', (string)$dispatch['contract_caption']);
    $sheet->setCellValue('B5', $dispatch['work_days'] === null ? '' : (int)$dispatch['work_days'] . '天');
    foreach (['H2' => 'dispatch_date', 'J5' => 'start_date', 'J6' => 'end_date'] as $address => $key) {
        $date = (string)($dispatch[$key] ?? '');
        $sheet->setCellValue($address, $date === '' ? '' : PHPExcel_Shared_Date::stringToExcel($date));
        $sheet->getStyle($address)->getNumberFormat()->setFormatCode('yyyy/mm/dd');
        $sheet->getStyle($address)->getAlignment()->setWrapText(false);
    }
    $sheet->setCellValue('I7', '原契約：' . number_format((float)$dispatch['total_contract_amount']));
    $sheet->setCellValue('C26', (int)$dispatch['employee_count']);
    $sheet->setCellValue('C27', (int)$dispatch['safety_employee_count']);

    foreach (['B1', 'B2', 'B4', 'I7'] as $address) {
        $sheet->getStyle($address)->getAlignment()->setWrapText(true);
    }
    dispatchSetRowHeight($sheet, 1, (string)$dispatch['contract_id'], 17);
    dispatchSetRowHeight($sheet, 4, (string)$dispatch['contract_caption'], 42);
    dispatchSetRowHeight($sheet, 7, '原契約：' . number_format((float)$dispatch['total_contract_amount']), 21);

    // Excel does not reliably auto-size merged rows, so allow enough height
    // for the fixed notes and the variable item/remark text.
    foreach ([9, 20, 24, 28, 29, 30, 31, 32, 33, 34] as $row) {
        $sheet->getStyle('A' . $row)->getAlignment()->setWrapText(true);
        dispatchSetRowHeight($sheet, $row, (string)$sheet->getCell('A' . $row)->getValue(), 90);
    }

    // Preserve every note before merging the six template rows into one block.
    $notes = [];
    $notesHeight = 0;
    for ($row = 37; $row <= 42; $row++) {
        $text = trim((string)$sheet->getCell('A' . $row)->getValue());
        if ($text !== '') {
            $notes[] = $text;
        }
        $height = $sheet->getRowDimension($row)->getRowHeight();
        $notesHeight += $height > 0 ? $height : 17.5;
        $sheet->unmergeCells('A' . $row . ':J' . $row);
        foreach (range('A', 'J') as $column) {
            $sheet->setCellValue($column . $row, '');
        }
    }
    $notesText = implode("\n", $notes);
    $sheet->mergeCells('A37:J42');
    $sheet->setCellValueExplicit('A37', $notesText, PHPExcel_Cell_DataType::TYPE_STRING);
    $alignment = $sheet->getStyle('A37:J42')->getAlignment();
    $alignment->setWrapText(true);
    $alignment->setHorizontal('left');
    $alignment->setVertical('top');
    dispatchSetRowHeight($sheet, 37, $notesText, 90);
    $notesHeight = max($notesHeight, $sheet->getRowDimension(37)->getRowHeight());
    for ($row = 37; $row <= 42; $row++) {
        $sheet->getRowDimension($row)->setRowHeight(ceil($notesHeight / 6));
    }

    // Replace all seven template formulas. Empty rows stay blank, and the
    // template's external workbook references are not carried into the report.
    for ($index = 0; $index < 7; $index++) {
        $row = 11 + $index;
        $item = $details[$index] ?? null;
        $sheet->setCellValue('A' . $row, $item ? trim($item['seq'] . ' ' . $item['work_project']) : '');
        $sheet->setCellValue('D' . $row, $item ? (string)($item['unit'] ?? '') : '');
        $sheet->setCellValue('E' . $row, $item && $item['contracts_qty'] !== null ? (float)$item['contracts_qty'] : '');
        $actualQty = $item && $item['actual_qty'] !== null ? (float)$item['actual_qty'] : null;
        $sheet->setCellValue('F' . $row, $actualQty === null ? '' : ($actualQty == 0 ? '施工中' : $actualQty));
        $sheet->setCellValue('G' . $row, '');
        $sheet->setCellValue('I' . $row, '');
        $sheet->getStyle('A' . $row)->getAlignment()->setWrapText(true);
        $sheet->getStyle('I' . $row)->getAlignment()->setWrapText(true);
        $name = $item ? trim($item['seq'] . ' ' . $item['work_project']) : '';
        dispatchSetRowHeight($sheet, $row, $name, 29);
    }
}

/** Estimate rows for CJK text; merged cells are not auto-sized by Excel. */
function dispatchSetRowHeight($sheet, int $row, string $text, int $lineWidth): void
{
    if ($text === '') {
        return;
    }
    $lines = 0;
    foreach (preg_split('/\R/u', $text) as $part) {
        preg_match_all('/./us', $part, $matches);
        $units = 0;
        foreach ($matches[0] as $character) {
            $units += strlen($character) > 1 ? 2 : 1;
        }
        $lines += max(1, (int)ceil($units / $lineWidth));
    }
    $dimension = $sheet->getRowDimension($row);
    $current = $dimension->getRowHeight();
    $dimension->setRowHeight(max($current > 0 ? $current : 17.5, $lines * 15 + 2));
}
