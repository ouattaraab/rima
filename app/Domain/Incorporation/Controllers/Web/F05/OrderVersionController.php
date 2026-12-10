<?php

namespace App\Domain\Incorporation\Controllers\Web\F05;

use App\Domain\Incorporation\Models\Order;
use App\Domain\Incorporation\Models\OrderVersion;
use App\Domain\Incorporation\Requests\F05\UploadSignedOrderRequest;
use App\Domain\Incorporation\Services\OrderVersionService;
use App\Http\Controllers\Controller;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

/**
 * F05 - Operations sur les versions (regen PDF/Word, upload signe, preview).
 */
class OrderVersionController extends Controller
{
    public function __construct(protected OrderVersionService $versionService)
    {
    }

    public function regenerate(Request $request, Order $order): RedirectResponse
    {
        $validated = $request->validate([
            'motif' => ['required', 'string', 'max:500'],
        ]);

        try {
            if ($order->status === 'draft') {
                // Simple regenerate PDF/Word sans creer de version modificatrice
                $version = $order->versions()->orderByDesc('version_number')->first();
                if (!$version) {
                    $this->versionService->createInitial($order);
                } else {
                    // Regenerer la v1 (idempotent)
                    $pdf = app(\App\Domain\Incorporation\Services\OrderPdfGenerator::class);
                    $word = app(\App\Domain\Incorporation\Services\OrderWordGenerator::class);
                    $version->update([
                        'pdf_path' => $pdf->generate($order, $version->version_number),
                        'word_path' => $word->generate($order, $version->version_number),
                    ]);
                }
            } else {
                $this->versionService->createModificatrice($order, $validated['motif']);
            }
            return back()->with('success', 'Version regeneree.');
        } catch (\Throwable $e) {
            return back()->with('error', $e->getMessage());
        }
    }

    public function uploadSignedForm(Order $order, OrderVersion $version): View
    {
        abort_unless($version->order_id === $order->id, 404);
        return view('f05.upload-signed', compact('order', 'version'));
    }

    public function uploadSigned(UploadSignedOrderRequest $request, Order $order, OrderVersion $version): RedirectResponse
    {
        abort_unless($version->order_id === $order->id, 404);

        $data = $request->validated();
        try {
            $this->versionService->attachSigned(
                $version,
                $request->file('signed_file'),
                $data['signed_by'],
                $data['signed_at'] ?? null,
            );
            return redirect()->route('f05.show', $order)->with('success', 'Version signee enregistree.');
        } catch (\Throwable $e) {
            return back()->with('error', $e->getMessage());
        }
    }
}
