<?php

namespace App\Http\Controllers\Other\QrCode;

use App\Http\Controllers\Controller;
use App\Models\PayrollExtraction\tEmployee;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use SimpleSoftwareIO\QrCode\Facades\QrCode;
use Illuminate\Support\Facades\Validator;

class QrCodeController extends Controller
{
    public function generateQrCode(Request $request)
    {
        $validate = Validator::make($request->all(), $this->rules(), $this->message());

        if ($validate->fails()) {
            return response()->json(['message' => $validate->errors()->first()], 400);
        }

        $vcard = "BEGIN:VCARD\n";
        $vcard .= "VERSION:3.0\n";
        $vcard .= "N:{$request->lname};{$request->fname}\n";
        $vcard .= "FN:{$request->fname} {$request->lname}\n";
        $vcard .= "ORG:{$request->company}\n";
        $vcard .= "TITLE:{$request->title}\n";
        $vcard .= "ADR:;;;;;;\n";
        $vcard .= "TEL;WORK;VOICE:{$request->phone1}\n";
        $vcard .= "TEL;CELL:{$request->phone2}\n";
        $vcard .= "TEL;FAX:\n";
        $vcard .= "EMAIL;WORK;INTERNET:{$request->email}\n";
        $vcard .= "URL:{$request->website}\n";
        $vcard .= "END:VCARD";

        // Generate the QR code and save it as a PNG file
        $fileName = 'qr_codes/' . Str::random(10) . '.png';
        $path = storage_path('app/public/' . $fileName);

        QrCode::format('png')->size(300)->generate($vcard, $path);
        $qrcode = QrCode::format('png')->size(300)->generate($vcard);
        $base64Image = base64_encode($qrcode);

        return response()->json([
            'url' => asset('storage/' . $fileName),
            'image' => 'data:image/png;base64,' . $base64Image,
        ], 200);
    }

    public function getEmpData($empid)
    {
        $empData = tEmployee::where('EmpID', $empid)
            ->select(
                DB::raw('RTRIM(Lname) as Lname'),
                DB::raw('RTRIM(Fname) as Fname'),
                DB::raw('RTRIM(HTelno) as HTelno'),
                DB::raw('RTRIM(Email) as Email'),
                DB::raw('RTRIM(Positn) as Positn'),
                DB::raw('RTRIM(Division) as Division'),
            )
            ->first();

        if ($empData) {
            return response()->json(['message' => 'Success', 'data' => $empData], 200);
        }

        return response()->json(['message' => 'No record found.'], 400);
    }

    public function rules()
    {
        return [
            'fname' => 'required|max:150',
            'phone1' => 'required|max:11',
        ];
    }

    public function message()
    {
        return [
            'fname.required' => "First Name is required.",
            'phone1.required' => "Phone number is required.",
        ];
    }
}
