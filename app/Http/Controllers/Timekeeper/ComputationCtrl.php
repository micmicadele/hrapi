<?php

namespace App\Http\Controllers\Timekeeper;

use App\Http\Controllers\Controller;
use Barryvdh\DomPDF\Facade\Pdf;
use Carbon\Carbon;
use Illuminate\Http\Request;

class ComputationCtrl extends Controller
{

    // other codes

    // temporary
    public function printTimekeeper($id)
    {
        $currentDate = Carbon::now();
        $formattedDate = $currentDate->format('Y-m-d');

        $head = [
            'empid' => '1462',
            'empname' => 'MARCELINO, KERBY LAMAYO',
            'date' => $formattedDate,
            'division' => 'Eternal Gardens - Head Office',
            'payfreq' => 'Monthly',
            'month' => 'JAN',
        ];
        $body = [];

        // return ['head' => $head, 'body' => $body];
        $pdf = Pdf::loadView('TimeKeeper.print_tk', ['head' => (object)$head, 'body' => $body])->setPaper('legal', 'portrait');
        return $pdf->stream('collection-receipt_' . $formattedDate . ".pdf"); // ->download if postman
    }
}
