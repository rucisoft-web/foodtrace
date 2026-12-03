<?php

namespace App\Http\Controllers;

use App\Models\SapMessage;
use Illuminate\Http\Request;

class SapLogController extends Controller
{
    public function index(Request $r)
    {
        $code = auth()->user()->company->code;
        $messages = SapMessage::where('company_code', $code)
            ->when($r->status, fn ($q, $s) => $q->where('status', $s))
            ->when($r->direction, fn ($q, $s) => $q->where('direction', $s))
            ->latest('id')->paginate(30)->withQueryString();

        return view('sap.index', compact('messages', 'code'));
    }

    public function show(SapMessage $message)
    {
        abort_unless($message->company_code === auth()->user()->company->code, 404);

        return view('sap.show', compact('message'));
    }
}
