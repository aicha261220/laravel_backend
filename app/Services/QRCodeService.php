<?php

namespace App\Services;

use SimpleSoftwareIO\QrCode\Facades\QrCode;

class QRCodeService
{
    public function generer($data)
    {
        $contenu = json_encode($data);

        return QrCode::format('svg')
            ->size(150)
            ->generate($contenu);
    }

    public function genererPourURL($url)
    {
        return QrCode::format('svg')
            ->size(150)
            ->generate($url);
    }
}
