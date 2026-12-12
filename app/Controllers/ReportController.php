<?php
namespace App\Controllers;

use App\Services\PdfService;

class ReportController extends Controller
{
    /** P22 */
    public function monthlyForm(): void
    {
        $this->admin();
        $form = $this->session->takeForm();
        $this->render('admin/reports', [
            'title' => 'Monthly report',
            'month' => $form['old']['month'] ?? date('Y-m', strtotime('first day of last month')),
            'errors' => $form['errors'],
        ]);
    }

    /** UC-21, REQ-32 */
    public function monthly(): void
    {
        $admin = $this->admin();
        $month = $this->input('month');
        if (!preg_match('/^\d{4}-(0[1-9]|1[0-2])$/', $month)) {
            $this->backWithErrors('/admin/reports', ['month' => $month], ['month' => 'Choose a month']);
        }
        PdfService::download($admin->generateMonthlyReport($month), 'bookloop-report-' . $month . '.pdf');
    }
}
