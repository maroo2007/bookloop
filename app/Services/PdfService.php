<?php
namespace App\Services;

use App\Core\View;
use Dompdf\Dompdf;
use Dompdf\Options;

/**
 * Wraps Dompdf: renders a template from app/Views/pdf to PDF bytes.
 */
class PdfService
{
    public function render(string $template, array $data): string
    {
        $view = new View();
        $view->setLayout('');
        $html = $view->capture($template, $data);

        $options = new Options();
        $options->set('isRemoteEnabled', false);
        $options->set('defaultFont', 'Helvetica');
        $options->setChroot(dirname(__DIR__, 2) . '/public');

        $dompdf = new Dompdf($options);
        $dompdf->loadHtml($html, 'UTF-8');
        $dompdf->setPaper('A4');
        $dompdf->render();
        return $dompdf->output();
    }

    /** Send PDF bytes to the browser as a download. */
    public static function download(string $pdf, string $filename): void
    {
        header('Content-Type: application/pdf');
        header('Content-Disposition: attachment; filename="' . $filename . '"');
        header('Content-Length: ' . strlen($pdf));
        echo $pdf;
    }
}
