<?php

namespace App\Services;

use App\Models\Order;
use Illuminate\Http\Response;
use Mpdf\Config\ConfigVariables;
use Mpdf\Config\FontVariables;
use Mpdf\Mpdf;

class InvoicePdf
{
    public function download(Order $order): Response
    {
        return response($this->render($order), 200, [
            'Content-Type' => 'application/pdf',
            'Content-Disposition' => 'attachment; filename="order-'.$order->number.'.pdf"',
            'Cache-Control' => 'private, no-store',
        ]);
    }

    /** Open Sans has no Bangla letters or ৳, so those parts get the Bangla font. */
    private function bangla(string $html): string
    {
        $letters = '[\x{0980}-\x{09FF}\x{0964}\x{0965}\x{200C}\x{200D}]+';

        return preg_replace("/{$letters}(?: {$letters})*/u", '<span style="font-family:hindsiliguri">$0</span>', $html);
    }

    public function render(Order $order): string
    {
        $order->loadMissing('items');
        $temp = storage_path('framework/cache/mpdf');
        if (! is_dir($temp)) {
            mkdir($temp, 0775, true);
        }

        $pdf = new Mpdf([
            'tempDir' => $temp,
            'format' => 'A4',
            'margin_left' => 0,
            'margin_right' => 0,
            'margin_top' => 0,
            'margin_bottom' => 14,
            'margin_footer' => 6,
            'fontDir' => array_merge((new ConfigVariables)->getDefaults()['fontDir'], [resource_path('fonts')]),
            'fontdata' => (new FontVariables)->getDefaults()['fontdata'] + [
                'opensans' => ['R' => 'OpenSans-Regular.ttf', 'B' => 'OpenSans-Bold.ttf'],
                'hindsiliguri' => ['R' => 'HindSiliguri-Regular.ttf', 'B' => 'HindSiliguri-Bold.ttf', 'useOTL' => 0xFF],
            ],
            'default_font' => 'opensans',
        ]);
        $pdf->SetTitle('Order '.$order->number);
        $pdf->SetAuthor(setting('site_name'));
        $pdf->SetHTMLFooter('<div style="text-align:center;font-size:8pt;color:#777">'.$this->bangla(e(setting('site_name'))).' · '.e(setting('phone')).' · Page {PAGENO} of {nbpg}</div>');
        $pdf->WriteHTML($this->bangla(view('pdf.invoice', compact('order'))->render()));

        return $pdf->Output('', 'S');
    }
}
