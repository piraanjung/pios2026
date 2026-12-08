<?php

namespace App\Http\Controllers\KeptKaya;

use App\Http\Controllers\Controller;
use App\Models\KeptKaya\KpUserWastePreference;
use App\Models\KpPointTransfer;
use App\Models\User;
use App\Services\RecycleWalletService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;

class PointController extends Controller
{
    public function create($pref_id, RecycleWalletService $walletService)
    {
        $userPref = KpUserWastePreference::findOrFail($pref_id);
        $orgId = (int) ($userPref->org_id_fk ?: $walletService->resolveOrgId());
        $wallet = $walletService->getWalletSummary((int) $userPref->user_id, $orgId);
        $recycleTotalPoints = $wallet['points'];

        return view('keptkayas.transfer_points', compact('recycleTotalPoints', 'pref_id'));
    }

    public function transfer(Request $request, RecycleWalletService $walletService)
    {
        $request->validate([
            'receiver_phone' => 'required',
            'amount'         => 'required|integer|min:1',
            'pref_id'        => 'nullable|integer',
        ]);

        $sender = Auth::user();
        $senderId = (int) $sender->id;
        $orgId = $walletService->resolveOrgId($sender);
        $amount = (int) $request->amount;
        $prefId = $request->input('pref_id')
            ?? KpUserWastePreference::where('user_id', $senderId)->value('id');

        $receiver = User::where('org_id_fk', $orgId)
            ->where('phone', $request->receiver_phone)
            ->where('id', '!=', $senderId)
            ->first();

        if (!$receiver) {
            if ((string) $sender->phone === (string) $request->receiver_phone) {
                return back()->with('error', 'ไม่สามารถโอนให้ตัวเองได้');
            }
            return back()->with('error', 'ไม่พบผู้รับในองค์กรเดียวกัน');
        }

        try {
            DB::transaction(function () use ($senderId, $receiver, $orgId, $amount, $request, $walletService) {
                $transfer = KpPointTransfer::create([
                    'sender_id'   => $senderId,
                    'receiver_id' => $receiver->id,
                    'amount'      => $amount,
                    'note'        => $request->note,
                ]);

                $walletService->transferPoints(
                    $senderId,
                    (int) $receiver->id,
                    $orgId,
                    (float) $amount,
                    (int) $transfer->id,
                    $senderId,
                    $request->note ?: "โอนแต้มให้ {$receiver->firstname}"
                );
            });

            $receiverDisplay = trim(($receiver->name ?? '') ?: (($receiver->firstname ?? '') . ' ' . ($receiver->lastname ?? '')));
            return redirect()->route('keptkayas.transfer_points', ['pref_id' => $prefId])
                ->with('success', "โอนแต้มให้ {$receiverDisplay} สำเร็จ!");
        } catch (\Throwable $e) {
            return back()->withInput()->with('error', $e->getMessage());
        }
    }
}
