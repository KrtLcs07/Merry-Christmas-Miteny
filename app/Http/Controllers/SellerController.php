<?php

namespace App\Http\Controllers;

use App\Models\Code;
use App\Models\Sale;
use App\Services\AuditService;
use App\Services\SaleService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\Validator;
use Illuminate\Support\Str;
use Illuminate\View\View;
use RuntimeException;

class SellerController extends Controller
{
    public function __construct(
        private readonly SaleService $sales,
        private readonly AuditService $audit,
    ) {}

    public function dashboard(Request $request): View
    {
        $seller = $request->user();

        return view('seller.dashboard', [
            'todaySales' => Sale::where('seller_id', $seller->id)->whereDate('sold_at', today())->count(),
            'totalSales' => Sale::where('seller_id', $seller->id)->count(),
        ]);
    }

    public function salePage(): View
    {
        return view('seller.sale');
    }

    public function scan(Request $request): RedirectResponse
    {
        $data = $request->validate(['token' => ['required', 'string', 'max:128']]);
        $code = $this->sales->findByToken($data['token']);
        if (! $code || $code->status !== 'available') {
            return back()->withErrors(['scan' => 'Code introuvable, déjà vendu ou révoqué.']);
        }

        return redirect()->route('seller.confirm', $code);
    }

    public function confirmPage(Code $code): View|RedirectResponse
    {
        if ($code->status !== 'available') {
            return redirect()->route('seller.sale')->withErrors(['sale' => 'Ce code n’est plus disponible.']);
        }

        return view('seller.confirm', ['code' => $code, 'submissionKey' => (string) Str::uuid()]);
    }

    public function sell(Request $request, Code $code): RedirectResponse|Response
    {
        $validator = Validator::make($request->all(), [
            'etu' => ['required', 'string', 'min:1', 'max:100'],
            'submission_key' => ['required', 'uuid'],
            'confirm' => ['accepted'],
        ]);
        if ($validator->fails()) {
            return redirect()->route('seller.confirm', $code)->withErrors($validator);
        }
        $data = $validator->validated();

        try {
            $sale = $this->sales->sell($code, $request->user(), trim($data['etu']), $data['submission_key']);
        } catch (RuntimeException $exception) {
            return redirect()->route('seller.sale')->withErrors(['sale' => $exception->getMessage()]);
        }

        $this->audit->record($request, 'code_sold', 'sale', $sale->id, ['code_id' => $code->id]);

        return response()->view('seller.result', ['sale' => $sale->load('code')])
            ->header('Cache-Control', 'no-store, private, max-age=0')
            ->header('Referrer-Policy', 'no-referrer');
    }

    public function sales(Request $request): View
    {
        return view('seller.sales', [
            'sales' => Sale::with('code')
                ->where('seller_id', $request->user()->id)
                ->latest('sold_at')
                ->paginate(25),
        ]);
    }
}
