<?php

namespace App\Services;

use App\Models\Animal;
use chillerlan\QRCode\Common\EccLevel;
use chillerlan\QRCode\QRCode;
use chillerlan\QRCode\QROptions;

class QrCodeService
{
    public function animalScanUrl(Animal $animal): string
    {
        return route('animals.qr-scan', ['tagNo' => $animal->tag_no]);
    }

    /**
     * Render a crisp SVG data URI for an animal's QR tag (no GD extension required).
     */
    public function animalQrDataUri(Animal $animal): string
    {
        return $this->svgDataUri($this->animalScanUrl($animal));
    }

    public function svgDataUri(string $payload): string
    {
        $options = new QROptions([
            'eccLevel' => EccLevel::M,
            'outputBase64' => true,
            'addQuietzone' => true,
            'quietzoneSize' => 2,
        ]);

        return (string) (new QRCode($options))->render($payload);
    }
}
