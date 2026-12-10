<?php

namespace App\Domain\Incorporation\Controllers\Web\F05;

use App\Domain\Incorporation\Models\Order;
use App\Domain\Incorporation\Models\OrderAttachment;
use App\Domain\Incorporation\Models\Sourcing;
use App\Domain\Incorporation\Requests\F05\AcknowledgeOrderRequest;
use App\Domain\Incorporation\Requests\F05\AddLinesToOrderRequest;
use App\Domain\Incorporation\Requests\F05\StoreOrderRequest;
use App\Domain\Incorporation\Requests\F05\UpdateOrderRequest;
use App\Domain\Incorporation\Services\OrderService;
use App\Domain\Incorporation\Services\OrderVersionService;
use App\Http\Controllers\Controller;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Storage;
use Illuminate\View\View;

/**
 * F05 - Lettre de commande.
 */
class OrderController extends Controller
{
    public function __construct(
        protected OrderService $orderService,
        protected OrderVersionService $versionService,
    ) {
    }

    public function index(Request $request): View
    {
        $status = $request->query('status');
        $query = Order::query()->with('creator')->withCount('lines');
        if ($status && in_array($status, Order::STATUSES, true)) {
            $query->where('status', $status);
        }
        $orders = $query->orderByDesc('created_at')->paginate(20)->withQueryString();

        return view('f05.index', compact('orders', 'status'));
    }

    public function create(): View
    {
        // RG-F05-01 : sourcings valides groupes par dealer (meme dealer = meme commande)
        $validatedSourcings = Sourcing::with(['programLine', 'retainedOffer'])
            ->where('status', 'validated')
            ->whereDoesntHave('programLine.orderLine')
            ->get()
            ->groupBy('dealer_id');

        return view('f05.create', compact('validatedSourcings'));
    }

    public function store(StoreOrderRequest $request): RedirectResponse
    {
        $data = $request->validated();
        $sourcingIds = $data['sourcing_ids'];
        unset($data['sourcing_ids']);

        try {
            $order = $this->orderService->create($data, $sourcingIds);
            // Generer version initiale
            $this->versionService->createInitial($order);
            return redirect()
                ->route('f05.show', $order)
                ->with('success', 'Commande ' . $order->order_number . ' creee en brouillon.');
        } catch (\Throwable $e) {
            return back()->withInput()->with('error', $e->getMessage());
        }
    }

    public function show(Order $order): View
    {
        $order->load(['lines.programLine', 'versions' => fn ($q) => $q->orderBy('version_number'), 'attachments', 'financing', 'creator']);
        return view('f05.show', compact('order'));
    }

    public function edit(Order $order): View
    {
        abort_if($order->status !== 'draft', 403, 'Commande non modifiable.');
        $order->load('lines');
        return view('f05.edit', compact('order'));
    }

    public function update(UpdateOrderRequest $request, Order $order): RedirectResponse
    {
        if (!in_array($order->status, ['draft', 'sent'], true)) {
            return back()->with('error', 'Commande non modifiable dans ce statut.');
        }

        $data = $request->validated();
        $motif = $data['modification_motif'] ?? null;
        unset($data['modification_motif']);

        $order->update($data);
        $order = $this->orderService->recomputeTotals($order);

        // Si deja envoyee, creer une version modificatrice
        if ($order->status === 'sent') {
            if (!$motif) {
                return back()->with('error', 'Un motif est obligatoire pour modifier une commande envoyee (RG-F05-04).');
            }
            try {
                $this->versionService->createModificatrice($order, $motif);
            } catch (\Throwable $e) {
                return back()->with('error', $e->getMessage());
            }
        }

        return redirect()->route('f05.show', $order)->with('success', 'Commande mise a jour.');
    }

    public function addLines(AddLinesToOrderRequest $request, Order $order): RedirectResponse
    {
        try {
            $this->orderService->addSourcings($order, $request->validated()['sourcing_ids']);
            return redirect()->route('f05.show', $order)->with('success', 'Lignes ajoutees.');
        } catch (\Throwable $e) {
            return back()->with('error', $e->getMessage());
        }
    }

    public function sendForm(Order $order): View
    {
        abort_if($order->status !== 'draft', 403, 'Commande non envoyable.');
        $order->load(['versions', 'lines']);
        return view('f05.send', compact('order'));
    }

    public function send(Request $request, Order $order): RedirectResponse
    {
        $validated = $request->validate([
            'sent_date' => ['required', 'date', 'before_or_equal:today'],
        ]);

        try {
            $this->orderService->markSent($order, $validated['sent_date']);
            return redirect()->route('f05.show', $order)->with('success', 'Commande marquee comme envoyee.');
        } catch (\Throwable $e) {
            return back()->with('error', $e->getMessage());
        }
    }

    public function ackForm(Order $order): View
    {
        abort_if($order->status !== 'sent', 403, 'La commande doit etre envoyee pour acter l\'accuse.');
        return view('f05.ack', compact('order'));
    }

    public function ack(AcknowledgeOrderRequest $request, Order $order): RedirectResponse
    {
        $data = $request->validated();
        try {
            // RG-F05-08 : enregistre d'abord la PJ (obligatoire via FormRequest), puis passe le statut.
            $path = $request->file('ack_attachment')->store(sprintf('orders/%s/attachments', $order->id), 'local');
            OrderAttachment::create([
                'order_id' => $order->id,
                'type' => 'accuse_reception',
                'file_path' => $path,
                'original_name' => $request->file('ack_attachment')->getClientOriginalName(),
                'size_bytes' => $request->file('ack_attachment')->getSize(),
                'uploaded_by' => Auth::id(),
                'uploaded_at' => now(),
            ]);

            $this->orderService->markAcknowledged($order, $data['ack_received_date']);

            return redirect()->route('f05.show', $order)->with('success', 'Accusé de réception enregistré avec pièce justificative (RG-F05-08).');
        } catch (\Throwable $e) {
            return back()->with('error', $e->getMessage());
        }
    }

    /**
     * BPMN P1-8 : le DLA soumet la pro forma à la DCGFL pour signature.
     */
    public function submitToDcgfl(Order $order): RedirectResponse
    {
        try {
            $this->orderService->submitToDcgfl($order);
            return redirect()->route('f05.show', $order)->with('success', 'Commande envoyée à la DCGFL pour signature de la pro forma.');
        } catch (\Throwable $e) {
            return back()->with('error', $e->getMessage());
        }
    }

    /**
     * BPMN P1-8 : la DCGFL signe la pro forma.
     */
    public function dcgflSign(Request $request, Order $order): RedirectResponse
    {
        $validated = $request->validate([
            'signed_at' => ['nullable', 'date', 'before_or_equal:today'],
        ]);
        try {
            $this->orderService->dcgflSign($order, $validated['signed_at'] ?? null);
            return redirect()->route('f05.show', $order)->with('success', 'Pro forma signée par la DCGFL. Le DLA peut maintenant envoyer la commande.');
        } catch (\Throwable $e) {
            return back()->with('error', $e->getMessage());
        }
    }

    public function cancel(Request $request, Order $order): RedirectResponse
    {
        $validated = $request->validate([
            'motif' => ['required', 'string', 'max:500'],
        ]);

        try {
            $this->orderService->cancel($order, $validated['motif']);
            return redirect()->route('f05.show', $order)->with('success', 'Commande annulee.');
        } catch (\Throwable $e) {
            return back()->with('error', $e->getMessage());
        }
    }

    public function preview(Order $order): View
    {
        $order->load(['lines.programLine']);
        $pdfGen = app(\App\Domain\Incorporation\Services\OrderPdfGenerator::class);
        $data = $pdfGen->buildViewData($order, $order->current_version);
        return view('f05.preview', $data);
    }

    public function downloadVersion(Order $order, string $versionId, string $kind = 'pdf')
    {
        $version = $order->versions()->findOrFail($versionId);
        $path = match ($kind) {
            'pdf' => $version->pdf_path,
            'word' => $version->word_path,
            'signed' => $version->signed_version_path,
            default => abort(404),
        };
        abort_unless($path && Storage::disk('local')->exists($path), 404);
        return Storage::disk('local')->download($path);
    }
}
