<?php

namespace App\Http\Controllers;

use App\Models\CampaignSend;
use Illuminate\Http\Response;

class CampaignOpenController extends Controller
{
    public function pixel(string $token): Response
    {
        CampaignSend::where('open_token', $token)
            ->whereNull('opened_at')
            ->update(['opened_at' => now()]);

        return response(base64_decode('R0lGODlhAQABAAD/ACwAAAAAAQABAAACADs=', true), 200, [
            'Content-Type' => 'image/gif',
            'Cache-Control' => 'no-store, no-cache, must-revalidate, max-age=0',
            'Pragma' => 'no-cache',
            'Expires' => '0',
            'X-Content-Type-Options' => 'nosniff',
        ]);
    }
}
