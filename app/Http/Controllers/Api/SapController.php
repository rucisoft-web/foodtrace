<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\SapMessage;
use App\Services\SapImporter;
use Illuminate\Http\Request;

class SapController extends Controller
{
    public function documents(Request $request, SapImporter $importer)
    {
        $payload = $request->json()->all();
        if ($payload === [] || ! array_is_list($payload)) {
            // Terima juga satu objek tunggal.
            $payload = $payload === [] ? [] : [$payload];
        }
        if ($payload === []) {
            return response()->json(['message' => 'Body JSON kosong. Kirim array dokumen SO/PO.'], 422);
        }
        $results = $importer->import($request->attributes->get('company_code'), $payload);
        $hasError = collect($results)->contains(fn ($r) => $r['result'] === 'error');

        return response()->json(['results' => $results], $hasError ? 207 : 200);
    }

    public function outbox(Request $request, string $type)
    {
        $messages = SapMessage::where('company_code', $request->attributes->get('company_code'))
            ->where('direction', 'OUT')->where('doc_type', $type)->where('status', 'pending')
            ->orderBy('id')->limit(100)->get(['id', 'doc_key', 'payload', 'created_at']);

        return response()->json(['data' => $messages]);
    }

    public function ack(Request $request, SapMessage $message)
    {
        abort_unless($message->company_code === $request->attributes->get('company_code') && $message->direction === 'OUT', 404);
        $ok = $request->boolean('success', true);
        $message->update([
            'status' => $ok ? 'ok' : 'error',
            'message' => $request->input('message', $ok ? 'Diterima SAP' : 'Ditolak SAP'),
            'attempts' => $message->attempts + 1,
        ]);

        return response()->json(['id' => $message->id, 'status' => $message->status]);
    }
}
