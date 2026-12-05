<?php

namespace App\Http\Controllers;

use App\Models\AuditLog;
use App\Models\Code;
use App\Models\CodeBatch;
use App\Models\GenerationPreview;
use App\Models\RevelationRequest;
use App\Models\Sale;
use App\Models\SecurityPassword;
use App\Models\User;
use App\Services\AuditService;
use App\Services\CodeGeneratorService;
use App\Services\QrCodeService;
use App\Services\SaleService;
use App\Services\SodiumEncryptionService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\Rule;
use Illuminate\View\View;
use RuntimeException;
use ZipArchive;

class AdminController extends Controller
{
    public function __construct(
        private readonly AuditService $audit,
        private readonly CodeGeneratorService $generator,
        private readonly SaleService $sales,
        private readonly SodiumEncryptionService $encryption,
        private readonly QrCodeService $qrCodes,
    ) {}

    public function dashboard(): View
    {
        $dailySales = Sale::query()
            ->selectRaw('DATE(sold_at) as sales_day, COUNT(*) as total')
            ->whereDate('sold_at', '>=', now()->subDays(6)->toDateString())
            ->groupBy('sales_day')
            ->pluck('total', 'sales_day');
        $weeklySales = collect(range(6, 0))->map(fn (int $daysAgo) => [
            'label' => now()->subDays($daysAgo)->format('D d/m'),
            'count' => (int) $dailySales->get(now()->subDays($daysAgo)->toDateString(), 0),
        ]);

        return view('admin.dashboard', [
            'usersCount' => User::count(),
            'codesCount' => Code::count(),
            'availableCount' => Code::where('status', 'available')->count(),
            'soldCount' => Code::where('status', 'sold')->count(),
            'revokedCount' => Code::where('status', 'revoked')->count(),
            'todaySales' => Sale::whereDate('sold_at', today())->count(),
            'weeklySales' => $weeklySales,
            'maximumDailySales' => max(1, $weeklySales->max('count')),
            'recentSales' => Sale::with(['code', 'seller'])->latest('sold_at')->limit(8)->get(),
            'recentActivity' => AuditLog::with('user')->latest('created_at')->limit(8)->get(),
            'securityConfigured' => SecurityPassword::count() === 3,
        ]);
    }

    public function codes(Request $request): View
    {
        $filters = $request->validate([
            'status' => ['nullable', Rule::in(['available', 'sold', 'revoked'])],
            'reference' => ['nullable', 'string', 'max:64'],
            'seller' => ['nullable', 'integer', 'exists:users,id'],
            'from' => ['nullable', 'date'],
            'to' => ['nullable', 'date', 'after_or_equal:from'],
        ]);
        $query = Code::query()->with(['batch', 'sale.seller']);

        if (! empty($filters['status'])) {
            $query->where('status', $filters['status']);
        }
        if (! empty($filters['reference'])) {
            $query->where('reference', 'like', '%'.$filters['reference'].'%');
        }
        if (! empty($filters['seller'])) {
            $query->whereHas('sale', fn ($sales) => $sales->where('seller_id', $filters['seller']));
        }
        if (! empty($filters['from'])) {
            $query->whereDate('generated_at', '>=', $filters['from']);
        }
        if (! empty($filters['to'])) {
            $query->whereDate('generated_at', '<=', $filters['to']);
        }

        return view('admin.codes', [
            'codes' => $query->latest('generated_at')->paginate(20)->withQueryString(),
            'sellers' => User::where('role', 'vendeur')->orderBy('name')->get(),
            'batches' => CodeBatch::with('generator')->latest()->limit(8)->get(),
        ]);
    }

    public function createPreview(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'quantity' => ['required', 'integer', 'min:1', 'max:'.config('qr-security.generation_limit')],
        ]);
        $preview = $this->generator->preview($request->user(), $data['quantity']);
        $this->audit->record($request, 'generation_preview_created', 'generation_preview', null, ['quantity' => $data['quantity']]);

        return redirect()->route('admin.preview', $preview);
    }

    public function preview(GenerationPreview $preview): View|RedirectResponse
    {
        abort_unless($preview->created_by === auth()->id(), 403);
        if ($preview->confirmed_at || $preview->expires_at->isPast()) {
            return redirect()->route('admin.codes')->withErrors(['preview' => 'Cet aperçu a expiré ou a déjà été validé.']);
        }

        return view('admin.preview', [
            'preview' => $preview,
            'images' => $this->generator->previewImages($preview),
        ]);
    }

    public function confirmPreview(Request $request, GenerationPreview $preview): RedirectResponse
    {
        try {
            $batch = $this->generator->confirm($preview, $request->user());
        } catch (RuntimeException $exception) {
            return redirect()->route('admin.codes')->withErrors(['preview' => $exception->getMessage()]);
        }

        $this->audit->record($request, 'codes_generated', 'code_batch', $batch->id, ['quantity' => $batch->quantity]);

        return redirect()->route('admin.codes')->with('success', "Génération {$batch->reference} validée.");
    }

    public function downloadBatch(Request $request, CodeBatch $batch)
    {
        $batch->load('codes');
        abort_if($batch->codes->isEmpty(), 404);
        $path = tempnam(storage_path('app'), 'qr-zip-');
        if ($path === false) {
            throw new RuntimeException('Impossible de préparer l’archive ZIP.');
        }

        $zip = new ZipArchive;
        if ($zip->open($path, ZipArchive::OVERWRITE) !== true) {
            @unlink($path);
            throw new RuntimeException('Impossible de créer l’archive ZIP.');
        }

        try {
            foreach ($batch->codes as $index => $code) {
                $token = $this->encryption->decryptToken($code->token_encrypted);
                $zip->addFromString(sprintf('QR_%05d.png', $index + 1), $this->qrCodes->png($token));
            }
            $zip->close();
            $this->audit->record($request, 'batch_downloaded', 'code_batch', $batch->id, ['quantity' => $batch->quantity]);

            return response()->download($path, $batch->reference.'.zip')->deleteFileAfterSend(true);
        } catch (\Throwable $exception) {
            $zip->close();
            @unlink($path);
            throw $exception;
        }
    }

    public function scan(Request $request): View|RedirectResponse
    {
        $data = $request->validate([
            'token' => ['nullable', 'string', 'max:128', 'required_without:reference'],
            'reference' => ['nullable', 'string', 'max:64', 'required_without:token'],
        ]);
        $code = isset($data['token'])
            ? $this->sales->findByToken($data['token'])
            : Code::where('reference', $data['reference'])->first();

        if (! $code) {
            return back()->withErrors(['scan' => 'Code introuvable.']);
        }

        return redirect()->route('admin.code', $code);
    }

    public function showCode(Code $code): View
    {
        $code->load(['batch', 'sale.seller']);

        return view('admin.code', compact('code'));
    }

    public function revoke(Request $request, Code $code): RedirectResponse
    {
        $data = $request->validate(['reason' => ['required', 'string', 'min:4', 'max:1000']]);

        $updated = DB::transaction(function () use ($code, $data) {
            $locked = Code::query()->lockForUpdate()->findOrFail($code->id);
            if ($locked->status === 'revoked') {
                return false;
            }
            $locked->update([
                'status' => 'revoked',
                'revoked_at' => now(),
                'revocation_reason' => $data['reason'],
            ]);

            return true;
        });

        if (! $updated) {
            return back()->withErrors(['revoke' => 'Ce code est déjà révoqué.']);
        }

        $this->audit->record($request, 'code_revoked', 'code', $code->id);

        return back()->with('success', 'Code révoqué.');
    }

    public function users(): View
    {
        return view('admin.users', ['users' => User::withCount('sales')->orderBy('name')->paginate(20)]);
    }

    public function createUser(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'username' => ['required', 'string', 'max:80', 'alpha_dash', 'unique:users,username'],
            'name' => ['required', 'string', 'max:255'],
            'promotion' => ['nullable', 'string', 'max:100'],
            'password' => ['required', 'string', 'min:12', 'confirmed'],
        ]);
        $user = User::create($data + ['role' => 'vendeur', 'is_active' => true]);
        $this->audit->record($request, 'seller_created', 'user', $user->id);

        return back()->with('success', 'Compte vendeur créé.');
    }

    public function updateUser(Request $request, User $user): RedirectResponse
    {
        $data = $request->validate([
            'username' => ['required', 'string', 'max:80', 'alpha_dash', Rule::unique('users')->ignore($user->id)],
            'name' => ['required', 'string', 'max:255'],
            'promotion' => ['nullable', 'string', 'max:100'],
        ]);
        $user->update($data);
        $this->audit->record($request, 'user_updated', 'user', $user->id);

        return back()->with('success', 'Informations du compte mises à jour.');
    }

    public function toggleUser(Request $request, User $user): RedirectResponse
    {
        abort_if($user->id === $request->user()->id, 422, 'Vous ne pouvez pas désactiver votre propre compte.');

        if ($user->is_active && $user->isAdmin() && User::where('role', 'admin')->where('is_active', true)->count() <= 1) {
            return back()->withErrors(['user' => 'Le dernier administrateur actif ne peut pas être désactivé.']);
        }

        $user->update(['is_active' => ! $user->is_active]);
        $this->audit->record($request, 'user_status_changed', 'user', $user->id, ['is_active' => $user->is_active]);

        return back()->with('success', 'État du compte modifié.');
    }

    public function resetUserPassword(Request $request, User $user): RedirectResponse
    {
        $data = $request->validate(['password' => ['required', 'string', 'min:12', 'confirmed']]);
        $user->update(['password' => $data['password']]);
        $this->audit->record($request, 'user_password_reset', 'user', $user->id);

        return back()->with('success', 'Mot de passe remplacé.');
    }

    public function security(): View
    {
        return view('admin.security', [
            'passwords' => SecurityPassword::orderBy('slot_number')->get(),
            'configured' => SecurityPassword::count() === 3,
        ]);
    }

    public function saveSecurityPasswords(Request $request): RedirectResponse
    {
        $validator = Validator::make($request->all(), [
            'current_password' => ['required', 'current_password'],
            'confirm_replacement' => ['accepted'],
            'slots' => ['required', 'array', 'size:3'],
            'slots.*.label' => ['required', 'string', 'max:100'],
            'slots.*.password' => ['required', 'string', 'min:12', 'max:255'],
            'slots.*.confirmation' => ['required', 'string', 'max:255'],
        ]);
        $validator->after(function (\Illuminate\Validation\Validator $validator) use ($request): void {
            foreach ((array) $request->input('slots', []) as $index => $slot) {
                if (
                    ! is_array($slot)
                    || ! is_string($slot['password'] ?? null)
                    || ! is_string($slot['confirmation'] ?? null)
                    || $validator->errors()->has("slots.{$index}.password")
                    || $validator->errors()->has("slots.{$index}.confirmation")
                ) {
                    continue;
                }

                if ($slot['password'] !== $slot['confirmation']) {
                    $validator->errors()->add("slots.{$index}.confirmation", 'La confirmation doit correspondre au mot de passe.');
                }
            }
        });
        if ($validator->fails()) {
            return back()->withErrors($validator);
        }

        $data = $validator->validated();
        $slots = array_values($data['slots']);
        $secrets = array_column($slots, 'password');
        if (count(array_unique($secrets)) !== 3) {
            return back()->withErrors(['slots' => 'Les trois mots de passe doivent être distincts.']);
        }

        DB::transaction(function () use ($slots) {
            foreach ($slots as $index => $slot) {
                SecurityPassword::updateOrCreate(
                    ['slot_number' => $index + 1],
                    [
                        'label' => $slot['label'],
                        'password_hash' => Hash::make($slot['password']),
                        'configured_at' => now(),
                    ],
                );
            }
            SecurityPassword::where('slot_number', '>', 3)->delete();
            RevelationRequest::where('status', 'pending')->update(['status' => 'cancelled']);
        });
        $this->audit->record($request, 'security_passwords_replaced', 'security_passwords');

        return redirect()->route('admin.security')->with('success', 'Les trois secrets de sécurité ont été configurés.');
    }

    public function scanPage(): View
    {
        return view('admin.scan');
    }

    public function auditLogs(): View
    {
        return view('admin.audit', ['logs' => AuditLog::with('user')->latest('created_at')->paginate(30)]);
    }
}
