<?php

declare(strict_types=1);

namespace App\Services\Imports;

use DOMDocument;
use DOMElement;
use RuntimeException;
use ZipArchive;

final class ExcelDropdownInjector
{
    private const string SPREADSHEET_NS = 'http://schemas.openxmlformats.org/spreadsheetml/2006/main';

    /**
     * Inject ECMA-376 compliant <dataValidations> list dropdowns into xl/worksheets/sheet{n}.xml.
     *
     * @param  array<int, array{sqref: string, formula: string, strict?: bool, promptTitle?: string, prompt?: string}>  $validations
     */
    public static function inject(string $xlsxPath, array $validations, int $sheetNumber = 1): void
    {
        if ($validations === []) {
            return;
        }

        $zip = new ZipArchive;
        if ($zip->open($xlsxPath) !== true) {
            throw new RuntimeException("Unable to open XLSX archive: {$xlsxPath}");
        }

        try {
            $entryName = "xl/worksheets/sheet{$sheetNumber}.xml";
            $xmlContent = $zip->getFromName($entryName);
            if ($xmlContent === false) {
                throw new RuntimeException("Worksheet XML not found in archive: {$entryName}");
            }

            $dom = new DOMDocument('1.0', 'UTF-8');
            $dom->preserveWhiteSpace = true;
            $dom->formatOutput = false;
            $dom->loadXML($xmlContent);

            /** @var DOMElement|null $worksheet */
            $worksheet = $dom->documentElement;
            if ($worksheet === null) {
                return;
            }

            // Remove existing <dataValidations> if any
            foreach (iterator_to_array($worksheet->getElementsByTagNameNS(self::SPREADSHEET_NS, 'dataValidations')) as $existing) {
                $existing->parentNode?->removeChild($existing);
            }

            $dvList = $dom->createElementNS(self::SPREADSHEET_NS, 'dataValidations');
            $dvList->setAttribute('count', (string) count($validations));

            foreach ($validations as $rule) {
                $dv = $dom->createElementNS(self::SPREADSHEET_NS, 'dataValidation');
                $dv->setAttribute('type', 'list');
                $dv->setAttribute('allowBlank', '1');
                // Note: In ECMA-376 OOXML, omitting showDropDown (or setting 0) DISPLAYS the dropdown arrow.
                $dv->setAttribute('showInputMessage', '1');

                $strict = $rule['strict'] ?? true;
                $dv->setAttribute('showErrorMessage', $strict ? '1' : '0');
                if (! $strict) {
                    $dv->setAttribute('errorStyle', 'information');
                } else {
                    $dv->setAttribute('errorTitle', 'Pilihan Tidak Valid');
                    $dv->setAttribute('error', 'Pilih nilai yang tersedia dari daftar dropdown (Panduan & Master Data).');
                }

                if (! empty($rule['promptTitle'])) {
                    $dv->setAttribute('promptTitle', $rule['promptTitle']);
                }
                if (! empty($rule['prompt'])) {
                    $dv->setAttribute('prompt', $rule['prompt']);
                }

                $dv->setAttribute('sqref', $rule['sqref']);

                $formula1 = $dom->createElementNS(self::SPREADSHEET_NS, 'formula1');
                $formula1->appendChild($dom->createTextNode($rule['formula']));
                $dv->appendChild($formula1);

                $dvList->appendChild($dv);
            }

            // Per ECMA-376 CT_Worksheet sequence, <dataValidations> must precede
            // <hyperlinks>, <printOptions>, <pageMargins>, <pageSetup>, <headerFooter>, <legacyDrawing>.
            $anchorTags = ['hyperlinks', 'printOptions', 'pageMargins', 'pageSetup', 'headerFooter', 'legacyDrawing'];
            $insertBefore = null;
            foreach ($anchorTags as $tag) {
                $nodes = $worksheet->getElementsByTagNameNS(self::SPREADSHEET_NS, $tag);
                if ($nodes->length > 0) {
                    $insertBefore = $nodes->item(0);
                    break;
                }
            }

            if ($insertBefore !== null) {
                $worksheet->insertBefore($dvList, $insertBefore);
            } else {
                $worksheet->appendChild($dvList);
            }

            $updatedXml = $dom->saveXML();
            if ($updatedXml !== false) {
                $zip->addFromString($entryName, $updatedXml);
            }
        } finally {
            $zip->close();
        }
    }
}
