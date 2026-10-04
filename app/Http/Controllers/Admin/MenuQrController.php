<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use Illuminate\Http\Response;
use Illuminate\View\View;
use SimpleSoftwareIO\QrCode\Facades\QrCode;

class MenuQrController extends Controller
{
    public function show(): View
    {
        return view('admin.menu-qr', [
            'svg' => $this->svg(),
            'url' => $this->url(),
        ]);
    }

    public function download(): Response
    {
        return response($this->svg(), 200, [
            'Content-Type' => 'image/svg+xml; charset=UTF-8',
            'Content-Disposition' => 'attachment; filename="finjan-menu-qr.svg"',
            'Cache-Control' => 'private, max-age=86400',
        ]);
    }

    private function url(): string
    {
        return 'https://finjan.cafe/menu';
    }

    private function svg(): string
    {
        $size = 720;
        $qr = (string) QrCode::size($size)->margin(1)->errorCorrection('H')
            ->color(15, 30, 74)
            ->generate($this->url());

        $logo = public_path('images/brand/mark-gold.png');
        if (! is_readable($logo)) {
            return $qr;
        }

        $badge = $size * 0.22;
        $img = $badge * 0.62;
        $href = 'data:image/png;base64,'.base64_encode((string) file_get_contents($logo));
        $overlay = sprintf(
            '<circle cx="%1$d" cy="%1$d" r="%2$.1f" fill="#ffffff"/>'
            .'<image href="%3$s" x="%4$.1f" y="%4$.1f" width="%5$.1f" height="%5$.1f" preserveAspectRatio="xMidYMid meet"/>',
            intdiv($size, 2),
            $badge / 2,
            $href,
            ($size - $img) / 2,
            $img
        );

        return str_replace('</svg>', $overlay.'</svg>', preg_replace('/^<\?xml[^>]*>\s*/', '', $qr));
    }
}
