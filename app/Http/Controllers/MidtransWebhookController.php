<?php

namespace App\Http\Controllers;

use App\Models\Pembayaran;
use App\Services\MidtransService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;

class MidtransWebhookController extends Controller
{
    public function __invoke(Request $request, MidtransService $midtrans): JsonResponse
    {
        $data = $request->all();

        if (! $midtrans->signatureValid($data)) {
            return response()->json(['message' => 'Signature tidak valid'], 403);
        }

        if ($pembayaran = Pembayaran::where('order_id_midtrans', $data['order_id'] ?? null)->first()) {
            $midtrans->terapkanStatus($pembayaran, $data);
        } else {
            // Tagihan tidak dikenal (mis. barisnya sudah dihapus karena charge gagal).
            // Dicatat supaya kalau ternyata ada uang masuk, admin bisa menindaklanjuti.
            Log::warning('Notifikasi Midtrans untuk tagihan yang tidak dikenal', [
                'order_id' => $data['order_id'] ?? null,
                'transaction_status' => $data['transaction_status'] ?? null,
                'gross_amount' => $data['gross_amount'] ?? null,
            ]);
        }

        return response()->json(['message' => 'OK']);
    }
}