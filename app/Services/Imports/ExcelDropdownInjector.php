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
     * Inject ECMA-376 compliant <conditionalFormatting> (with <dxfs> in xl/styles.xml)
     * and <dataValidations> (list & custom rules) into xl/worksheets/sheet{n}.xml.
     *
     * @param  array<int, array{
     *     sqref: string,
     *     formula: string,
     *     type?: 'list'|'custom',
     *     allowBlank?: bool,
     *     strict?: bool,
     *     promptTitle?: string,
     *     prompt?: string,
     *     errorTitle?: string,
     *     error?: string
     * }>  $validations
     * @param  array<int, array{
     *     sqref: string,
     *     rules: array<int, array{formula: string, bgColor: string, fontColor?: string}>
     * }>  $conditionalFormats
     */
    public static function inject(
        string $xlsxPath,
        array $validations,
        int $sheetNumber = 1,
        array $conditionalFormats = []
    ): void {
        if ($validations === [] && $conditionalFormats === []) {
            return;
        }

        $zip = new ZipArchive;
        if ($zip->open($xlsxPath) !== true) {
            throw new RuntimeException("Unable to open XLSX archive: {$xlsxPath}");
        }

        try {
            $dxfIndexMap = [];
            if ($conditionalFormats !== []) {
                $dxfIndexMap = self::injectDxfStyles($zip, $conditionalFormats);
            }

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

            // Remove existing <conditionalFormatting> and <dataValidations> if any
            foreach (['conditionalFormatting', 'dataValidations'] as $removeTag) {
                foreach (iterator_to_array($worksheet->getElementsByTagNameNS(self::SPREADSHEET_NS, $removeTag)) as $existing) {
                    $existing->parentNode?->removeChild($existing);
                }
            }

            // Per ECMA-376 CT_Worksheet sequence:
            // <mergeCells> -> <conditionalFormatting>* -> <dataValidations>? -> <hyperlinks> -> <pageMargins> -> <legacyDrawing>
            $anchorTags = ['hyperlinks', 'printOptions', 'pageMargins', 'pageSetup', 'headerFooter', 'legacyDrawing'];
            $insertBefore = null;
            foreach ($anchorTags as $tag) {
                $nodes = $worksheet->getElementsByTagNameNS(self::SPREADSHEET_NS, $tag);
                if ($nodes->length > 0) {
                    $insertBefore = $nodes->item(0);
                    break;
                }
            }

            // 1. Insert <conditionalFormatting> nodes BEFORE <dataValidations>
            $priority = 1;
            foreach ($conditionalFormats as $cfGroup) {
                $cfNode = $dom->createElementNS(self::SPREADSHEET_NS, 'conditionalFormatting');
                $cfNode->setAttribute('sqref', $cfGroup['sqref']);

                foreach ($cfGroup['rules'] as $rule) {
                    $styleKey = self::dxfStyleKey($rule['bgColor'], $rule['fontColor'] ?? null);
                    $dxfId = $dxfIndexMap[$styleKey] ?? 0;

                    $cfRule = $dom->createElementNS(self::SPREADSHEET_NS, 'cfRule');
                    $cfRule->setAttribute('type', 'expression');
                    $cfRule->setAttribute('dxfId', (string) $dxfId);
                    $cfRule->setAttribute('priority', (string) $priority++);

                    $formulaNode = $dom->createElementNS(self::SPREADSHEET_NS, 'formula');
                    $formulaNode->appendChild($dom->createTextNode($rule['formula']));
                    $cfRule->appendChild($formulaNode);

                    $cfNode->appendChild($cfRule);
                }

                if ($insertBefore !== null) {
                    $worksheet->insertBefore($cfNode, $insertBefore);
                } else {
                    $worksheet->appendChild($cfNode);
                }
            }

            // 2. Insert <dataValidations> node AFTER <conditionalFormatting> and BEFORE anchor
            if ($validations !== []) {
                $dvList = $dom->createElementNS(self::SPREADSHEET_NS, 'dataValidations');
                $dvList->setAttribute('count', (string) count($validations));

                foreach ($validations as $rule) {
                    $type = $rule['type'] ?? 'list';
                    $dv = $dom->createElementNS(self::SPREADSHEET_NS, 'dataValidation');
                    $dv->setAttribute('type', $type);
                    $dv->setAttribute('allowBlank', ($rule['allowBlank'] ?? true) ? '1' : '0');
                    // Note: In ECMA-376 OOXML, omitting showDropDown (or setting 0) DISPLAYS the dropdown arrow.
                    $dv->setAttribute('showInputMessage', '1');

                    $strict = $rule['strict'] ?? true;
                    $dv->setAttribute('showErrorMessage', $strict ? '1' : '0');
                    if (! $strict) {
                        $dv->setAttribute('errorStyle', 'information');
                    } else {
                        $dv->setAttribute('errorTitle', $rule['errorTitle'] ?? 'Pilihan Tidak Valid');
                        $dv->setAttribute(
                            'error',
                            $rule['error'] ?? 'Pilih nilai yang tersedia dari daftar dropdown (Panduan & Master Data).'
                        );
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

                if ($insertBefore !== null) {
                    $worksheet->insertBefore($dvList, $insertBefore);
                } else {
                    $worksheet->appendChild($dvList);
                }
            }

            $updatedXml = $dom->saveXML();
            if ($updatedXml !== false) {
                $zip->addFromString($entryName, $updatedXml);
            }
        } finally {
            $zip->close();
        }
    }

    /**
     * @param  array<int, array{
     *     sqref: string,
     *     rules: array<int, array{formula: string, bgColor: string, fontColor?: string}>
     * }>  $conditionalFormats
     * @return array<string, int>
     */
    private static function injectDxfStyles(ZipArchive $zip, array $conditionalFormats): array
    {
        $stylesXml = $zip->getFromName('xl/styles.xml');
        if ($stylesXml === false) {
            return [];
        }

        $dom = new DOMDocument('1.0', 'UTF-8');
        $dom->preserveWhiteSpace = true;
        $dom->formatOutput = false;
        $dom->loadXML($stylesXml);

        /** @var DOMElement|null $styleSheet */
        $styleSheet = $dom->documentElement;
        if ($styleSheet === null) {
            return [];
        }

        // Collect unique dxf definitions
        $uniqueStyles = [];
        foreach ($conditionalFormats as $cfGroup) {
            foreach ($cfGroup['rules'] as $rule) {
                $key = self::dxfStyleKey($rule['bgColor'], $rule['fontColor'] ?? null);
                if (! isset($uniqueStyles[$key])) {
                    $uniqueStyles[$key] = [
                        'bgColor' => strtoupper(ltrim($rule['bgColor'], '#')),
                        'fontColor' => isset($rule['fontColor']) ? strtoupper(ltrim($rule['fontColor'], '#')) : null,
                    ];
                }
            }
        }

        // Find or create <dxfs> right after <cellStyles>
        $existingDxfs = $styleSheet->getElementsByTagNameNS(self::SPREADSHEET_NS, 'dxfs');
        if ($existingDxfs->length > 0) {
            /** @var DOMElement $dxfsNode */
            $dxfsNode = $existingDxfs->item(0);
            $startIndex = $dxfsNode->getElementsByTagNameNS(self::SPREADSHEET_NS, 'dxf')->length;
        } else {
            $dxfsNode = $dom->createElementNS(self::SPREADSHEET_NS, 'dxfs');
            $startIndex = 0;

            // Per ECMA-376 CT_Stylesheet, <dxfs> comes after <cellStyles> and before <tableStyles>/<colors>/<extLst>
            $anchor = null;
            foreach (['tableStyles', 'colors', 'extLst'] as $tag) {
                $nodes = $styleSheet->getElementsByTagNameNS(self::SPREADSHEET_NS, $tag);
                if ($nodes->length > 0) {
                    $anchor = $nodes->item(0);
                    break;
                }
            }

            if ($anchor !== null) {
                $styleSheet->insertBefore($dxfsNode, $anchor);
            } else {
                $styleSheet->appendChild($dxfsNode);
            }
        }

        $indexMap = [];
        $currentIndex = $startIndex;

        foreach ($uniqueStyles as $key => $def) {
            $dxf = $dom->createElementNS(self::SPREADSHEET_NS, 'dxf');

            if ($def['fontColor'] !== null) {
                $font = $dom->createElementNS(self::SPREADSHEET_NS, 'font');
                $color = $dom->createElementNS(self::SPREADSHEET_NS, 'color');
                $color->setAttribute('rgb', 'FF'.$def['fontColor']);
                $font->appendChild($color);
                $dxf->appendChild($font);
            }

            $fill = $dom->createElementNS(self::SPREADSHEET_NS, 'fill');
            $patternFill = $dom->createElementNS(self::SPREADSHEET_NS, 'patternFill');
            $patternFill->setAttribute('patternType', 'solid');
            // In OOXML <dxf> solid patternFill, <bgColor> sets the cell highlight background color.
            $bgColor = $dom->createElementNS(self::SPREADSHEET_NS, 'bgColor');
            $bgColor->setAttribute('rgb', 'FF'.$def['bgColor']);
            $patternFill->appendChild($bgColor);
            $fill->appendChild($patternFill);
            $dxf->appendChild($fill);

            $dxfsNode->appendChild($dxf);
            $indexMap[$key] = $currentIndex++;
        }

        $dxfsNode->setAttribute('count', (string) $currentIndex);

        $updatedStyles = $dom->saveXML();
        if ($updatedStyles !== false) {
            $zip->addFromString('xl/styles.xml', $updatedStyles);
        }

        return $indexMap;
    }

    private static function dxfStyleKey(string $bgColor, ?string $fontColor): string
    {
        return strtoupper(ltrim($bgColor, '#')).'|'.($fontColor !== null ? strtoupper(ltrim($fontColor, '#')) : '');
    }
}
