<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Http\Requests\ComplaintLetterRequest;
use App\Services\ComplaintLetterService;
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Response;

// Stateless: letters are built from the request and never stored or logged (PRD F6, ERD §4.7).
class ComplaintLetterController extends Controller
{
    public function preview(ComplaintLetterRequest $request, ComplaintLetterService $svc): JsonResponse
    {
        return response()->json(['data' => $svc->render($request->template(), $request->formData())]);
    }

    public function pdf(ComplaintLetterRequest $request, ComplaintLetterService $svc): Response
    {
        $form = $request->formData();
        $order = trim(preg_replace('/[^A-Za-z0-9-]+/', '-', $form['nomor_pesanan'] ?? ''), '-');
        $name = $order === '' ? 'surat-komplain.pdf' : 'surat-komplain-'.substr($order, 0, 60).'.pdf';

        return Pdf::loadView('pdf.complaint-letter', $svc->render($request->template(), $form))->setPaper('a4')->download($name);
    }
}
