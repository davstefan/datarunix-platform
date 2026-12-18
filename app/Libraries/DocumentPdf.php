<?php

namespace App\Libraries;

/**
 * PDF of a contract document (mPDF), from the HTML of a template with its variables filled in.
 *
 * Every generated document also keeps a snapshot (same name as the PDF, .json): the exact HTML that was turned into
 * the PDF. Online signing renders the snapshot again with the client's signature in its place, so the signed PDF
 * holds exactly the text the client saw.
 */
class DocumentPdf
{
    /** Where the client's signature goes (BENEFICIAR block); empty in the unsigned PDF. */
    public const CLIENT_SIGNATURE_MARK = '%%CLIENT_SIGNATURE%%';

    /**
     * A dictionary text in the document's language. Works in the admin and on the public signing page
     * (the admin language helper cannot be loaded next to the site's language helper).
     */
    public static function text(string $key, string $lang): string
    {
        static $cache = [];
        $column = ($lang === 'en') ? 'english' : 'romanian';
        if (!isset($cache[$column])) {
            $cache[$column] = [];
            foreach (db_connect('default')->table('dictionaries')->select('parameter, ' . $column . ' AS text')->get()->getResultArray() as $row) {
                $cache[$column][$row['parameter']] = (string)$row['text'];
            }
        }
        return $cache[$column][$key] ?? $key;
    }

    public static function templatesPath(): string
    {
        return APPPATH . 'Libraries/Documents/templates/';
    }

    /** PDF bytes. Footer: provider | contract number (or $numberLabel + number: invoices) | page. */
    public static function render(string $body, string $company, string $contractNumber, string $lang, ?string $numberLabel = null): string
    {
        $tmp = WRITEPATH . 'cache/mpdf';
        if (!is_dir($tmp)) {
            mkdir($tmp, 0750, true);
        }
        $mpdf = new \Mpdf\Mpdf([
            'mode' => 'utf-8',
            'format' => 'A4',
            'tempDir' => $tmp,
            'default_font' => 'dejavusans',
            'margin_left' => 18,
            'margin_right' => 18,
            'margin_top' => 18,
            'margin_bottom' => 20,
            'margin_footer' => 8,
        ]);
        $mpdf->SetTitle(strip_tags($contractNumber));
        $mpdf->SetAuthor($company ?: 'DataRunix');
        $mpdf->defaultfooterline = 0;
        $mpdf->defaultfooterfontstyle = '';
        $mpdf->SetFooter(
            esc($company) . '|' . ($numberLabel !== null ? esc($numberLabel) : self::text('a-contract-number', $lang)) . ' ' . esc($contractNumber)
                . '|' . self::text('a-doc-page', $lang) . ' {PAGENO} / {nbpg}'
        );
        $css = (string)@file_get_contents(self::templatesPath() . '_style.css');
        $mpdf->WriteHTML($css, \Mpdf\HTMLParserMode::HEADER_CSS);
        $mpdf->WriteHTML(str_replace(self::CLIENT_SIGNATURE_MARK, '', $body), \Mpdf\HTMLParserMode::HTML_BODY);
        return $mpdf->Output('', \Mpdf\Output\Destination::STRING_RETURN);
    }

    /** The snapshot file of a document's PDF file name. */
    public static function snapshotName(string $pdfFile): string
    {
        return preg_replace('/\.pdf$/i', '', $pdfFile) . '.json';
    }

    public static function saveSnapshot(string $pdfPath, string $html, string $company, string $contractNumber, string $lang): bool
    {
        $json = json_encode(
            ['html' => $html, 'company' => $company, 'number' => $contractNumber, 'lang' => $lang],
            JSON_UNESCAPED_UNICODE | JSON_INVALID_UTF8_SUBSTITUTE
        );
        if ($json === false || file_put_contents(self::snapshotName($pdfPath), $json) === false) {
            log_message('error', '[DocumentPdf] snapshot not saved for ' . basename($pdfPath) . ': ' . json_last_error_msg());
            return false;
        }
        return true;
    }

    /** ['html', 'company', 'number', 'lang'] or null (documents generated before the snapshots). */
    public static function loadSnapshot(string $pdfPath): ?array
    {
        $file = self::snapshotName($pdfPath);
        $data = is_file($file) ? json_decode((string)file_get_contents($file), true) : null;
        return is_array($data) && isset($data['html']) ? $data : null;
    }
}
