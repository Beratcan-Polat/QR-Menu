<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Endroid\QrCode\QrCode;
use Endroid\QrCode\Writer\PngWriter;
use Endroid\QrCode\ErrorCorrectionLevel;
use App\Models\QrSetting;

class QrCodeController extends Controller
{
    public function index()
    {
        $menuUrl = $this->menuUrl();
        
        $result = $this->generateQrCode($menuUrl);

        $qrImage = $result->getDataUri();

        return view('admin.qr.index', compact('menuUrl', 'qrImage'));
    }

    public function update(Request $request)
    {
        $validated = $request->validate([
            'menu_url' => [
                'required',
                'string',
                'url:http,https',
                'max:2048'
            ]
        ], [
            'menu_url.required' => 'Menü bağlantısı zorunludur.',
            'menu_url.string' => 'Menü bağlantısı metin olmaslıdır.',
            'menu_url.max' => 'Menü bağlantısı en fazla 2048 karakter olabilir.',
        ]);

        QrSetting::updateOrCreate(
            ['id' => 1],
            ['menu_url' => $validated['menu_url']]
        );

        return redirect()->route('admin.qr.index')->with('success', 'Menü bağlantısı kaydedildi ve QR kodu güncellendi.');
        

    }

    public function download()
    {
        $result = $this->generateQrCode($this->menuUrl());

        return response($result->getString(), 200, [
            'Content-Type' => $result->getMimeType(),
            'Content-Disposition' => 'attachment; filename="qr-menu.png"'
        ]);
    }

    private function menuUrl()
    {
        $setting = QrSetting::find(1);

        if ($setting) {
            return $setting->menu_url;
        }

        return rtrim(config('app.url'), '/') . '/menu';
    }

    private function generateQrCode(string $menuUrl)
    {
        $qrCode = new QrCode(
            data: $menuUrl,
            errorCorrectionLevel: ErrorCorrectionLevel::Medium,
            size: 600,
            margin: 24,
        );

        $writer = new PngWriter();

        return $writer->write($qrCode);
    }
}
