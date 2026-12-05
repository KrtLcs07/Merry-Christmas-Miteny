<?php

namespace App\Http\Controllers;

use App\Models\RevelationApproval;
use App\Models\RevelationRequest;
use App\Models\Sale;
use App\Models\SecurityPassword;
use App\Services\AuditService;
use App\Services\SodiumEncryptionService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\View\View;

class RevelationController extends Controller
{
    public function __construct(
        private readonly SodiumEncryptionService $encryption,
        private readonly AuditService $audit,
    ) {}

    public function request(Request $request, Sale $sale): RedirectResponse
    {
        abort_unless(SecurityPassword::count() === 3, 422, 'Les trois mots de passe de sécurité doivent d’abord être configurés.');

        $revelation = RevelationRequest::create([
            'sale_id' => $sale->id,
            'requested_by' => $request->user()->id,
            'status' => 'pending',
            'expires_at' => now()->addMinutes(config('qr-security.revelation_minutes')),
        ]);
        $this->audit->record($request, 'revelation_requested', 'revelation_request', $revelation->id);

        return redirect()->route('admin.revelation', $revelation);
    }

    public function show(Request $request, RevelationRequest $revelation): View|RedirectResponse
    {
        abort_unless($revelation->requested_by === $request->user()->id, 403);
        if ($revelation->status !== 'pending') {
            return redirect()->route('admin.code', $revelation->sale->code_id)->withErrors(['revelation' => 'Cette demande n’est plus active.']);
        }
        if ($revelation->expires_at->isPast()) {
            $revelation->update(['status' => 'expired']);

            return redirect()->route('admin.code', $revelation->sale->code_id)->withErrors(['revelation' => 'La demande a expiré. Recommencez depuis le début.']);
        }

        $nextSlot = $revelation->approvals()->where('status', 'approved')->count() + 1;
        if ($nextSlot > 3) {
            return redirect()->route('admin.code', $revelation->sale->code_id);
        }

        $slot = SecurityPassword::where('slot_number', $nextSlot)->firstOrFail();

        return view('admin.revelation', compact('revelation', 'slot', 'nextSlot'));
    }

    public function cancel(Request $request, RevelationRequest $revelation): RedirectResponse
    {
        abort_unless($revelation->requested_by === $request->user()->id, 403);
        if ($revelation->status === 'pending') {
            $revelation->update(['status' => 'cancelled']);
            $this->audit->record($request, 'revelation_cancelled', 'revelation_request', $revelation->id);
        }

        return redirect()->route('admin.code', $revelation->sale->code_id);
    }

    public function validateSlot(Request $request, RevelationRequest $revelation): View|RedirectResponse|Response
    {
        abort_unless($revelation->requested_by === $request->user()->id, 403);
        $data = $request->validate(['password' => ['required', 'string', 'max:255']]);

        $limitKey = 'revelation-user:'.$request->user()->id;
        if (RateLimiter::tooManyAttempts($limitKey, 10)) {
            return back()->withErrors(['password' => 'Trop de tentatives. Réessayez plus tard.']);
        }

        $result = DB::transaction(function () use ($revelation, $data) {
            $locked = RevelationRequest::query()->lockForUpdate()->findOrFail($revelation->id);
            if ($locked->status !== 'pending' || $locked->expires_at->isPast()) {
                $locked->update(['status' => $locked->expires_at->isPast() ? 'expired' : $locked->status]);

                return ['state' => 'inactive', 'code_id' => $locked->sale->code_id];
            }

            $slotNumber = $locked->approvals()->where('status', 'approved')->count() + 1;
            $slot = SecurityPassword::where('slot_number', $slotNumber)->firstOrFail();
            if (! Hash::check($data['password'], $slot->password_hash)) {
                RevelationApproval::create([
                    'request_id' => $locked->id,
                    'slot_number' => $slotNumber,
                    'status' => 'rejected',
                    'validated_at' => now(),
                ]);
                $locked->update(['status' => 'rejected']);

                return ['state' => 'rejected', 'slot' => $slotNumber, 'code_id' => $locked->sale->code_id];
            }

            RevelationApproval::create([
                'request_id' => $locked->id,
                'slot_number' => $slotNumber,
                'status' => 'approved',
                'validated_at' => now(),
            ]);

            if ($slotNumber < 3) {
                return ['state' => 'accepted', 'slot' => $slotNumber];
            }

            $locked->update(['status' => 'approved', 'completed_at' => now()]);

            return [
                'state' => 'complete',
                'slot' => $slotNumber,
                'etu' => $this->encryption->decryptEtu($locked->sale->etu_encrypted),
                'code' => $locked->sale->code,
            ];
        });

        if ($result['state'] === 'inactive') {
            return redirect()->route('admin.code', $result['code_id'])
                ->withErrors(['revelation' => 'La demande a expiré ou est terminée.']);
        }

        if ($result['state'] === 'rejected') {
            $this->audit->record($request, 'revelation_password_rejected', 'revelation_request', $revelation->id, ['slot_number' => $result['slot']]);

            return redirect()->route('admin.code', $result['code_id'])
                ->withErrors(['revelation' => 'Validation incorrecte. La progression a été bloquée; créez une nouvelle demande.']);
        }

        $this->audit->record($request, 'revelation_password_accepted', 'revelation_request', $revelation->id, ['slot_number' => $result['slot']]);
        if ($result['state'] === 'accepted') {
            return redirect()->route('admin.revelation', $revelation);
        }

        $this->audit->record($request, 'etu_revealed', 'revelation_request', $revelation->id, ['sale_id' => $revelation->sale_id]);

        return response()->view('admin.revealed', ['etu' => $result['etu'], 'code' => $result['code']])
            ->header('Cache-Control', 'no-store, no-cache, must-revalidate, private')
            ->header('Pragma', 'no-cache')
            ->header('Referrer-Policy', 'no-referrer');
    }
}
