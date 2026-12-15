<?php

namespace App\Shop;

use App\Models\Order;
use Mpdf\Config\ConfigVariables;
use Mpdf\Config\FontVariables;
use Mpdf\Mpdf;

/** Official invoice of a paid order, right-to-left with Vazirmatn (mPDF joins Persian letters correctly). */
class InvoicePdf
{
    public function render(Order $order): string
    {
        $order->loadMissing('items', 'latestPayment', 'user');

        $fontDirs = (new ConfigVariables)->getDefaults()['fontDir'];
        $fontData = (new FontVariables)->getDefaults()['fontdata'];
        $mpdf = new Mpdf([
            'mode' => 'utf-8',
            'format' => 'A4',
            'directionality' => 'rtl',
            'tempDir' => storage_path('app/mpdf'),
            'fontDir' => [...$fontDirs, resource_path('fonts')],
            'fontdata' => $fontData + [
                'vazirmatn' => ['R' => 'Vazirmatn-Regular.ttf', 'B' => 'Vazirmatn-Bold.ttf', 'useOTL' => 0xFF, 'useKashida' => 75],
            ],
            'default_font' => 'vazirmatn',
            'margin_top' => 14, 'margin_bottom' => 14, 'margin_left' => 12, 'margin_right' => 12,
        ]);
        $mpdf->SetTitle("فاکتور {$order->code}");
        $mpdf->WriteHTML(view('invoices.order', ['order' => $order])->render());

        return $mpdf->Output('', 'S');
    }
}
