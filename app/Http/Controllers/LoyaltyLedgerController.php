<?php

namespace App\Http\Controllers;

use App\Models\Booking;
use App\Models\LoyaltyTransaction;
use App\User;
use Illuminate\Http\Request;

class LoyaltyLedgerController extends Controller
{
    public function index(Request $request, $userId)
    {
        $transactions = LoyaltyTransaction::where('user_id', (int) $userId)
            ->orderBy('created_at', 'desc')
            ->get();

        $result = [];

        foreach ($transactions as $transaction) {
            $row = $transaction->toArray();

            if ($transaction->booking_id) {
                $booking = Booking::find($transaction->booking_id);
                $row['venue_name'] = $booking ? $booking->venue_name : null;
                $row['sport'] = $booking ? $booking->sport : null;
            } else {
                $row['venue_name'] = null;
                $row['sport'] = null;
            }

            $result[] = $row;
        }

        return response()->json(['data' => $result]);
    }

    public function redeem(Request $request)
    {
        $userId = $request->input('user_id');
        $points = $request->input('points');
        $bookingId = $request->input('booking_id');
        $reference = $request->input('reference');

        if (!$userId) {
            return response()->json(['error' => 'user_id is required'], 422);
        }

        if (!$points || !is_numeric($points) || $points <= 0) {
            return response()->json(['error' => 'points must be a positive number'], 422);
        }

        $user = User::find($userId);

        if (!$user) {
            return response()->json(['error' => 'user not found'], 404);
        }

        $earned = LoyaltyTransaction::where('user_id', $userId)
            ->where('type', 'earn')
            ->where('expired', false)
            ->get()
            ->sum('points');

        $redeemed = LoyaltyTransaction::where('user_id', $userId)
            ->where('type', 'redeem')
            ->get()
            ->sum('points');

        $balance = $earned - $redeemed;

        if ($points > $balance) {
            return response()->json([
                'error' => 'insufficient points',
                'balance' => $balance,
                'requested' => $points,
            ], 422);
        }

        if ($bookingId) {
            $booking = Booking::find($bookingId);

            if (!$booking) {
                return response()->json(['error' => 'booking not found'], 404);
            }

            if ($booking->amount && $points > ($booking->amount * 10)) {
                return response()->json(['error' => 'points exceed booking value'], 422);
            }
        }

        $transaction = new LoyaltyTransaction();
        $transaction->user_id = $userId;
        $transaction->type = 'redeem';
        $transaction->points = $points;
        $transaction->booking_id = $bookingId;
        $transaction->reference = $reference ?: uniqid('rdm_');
        $transaction->note = 'Redeemed against booking ' . $bookingId;
        $transaction->expired = false;
        $transaction->save();

        return response()->json([
            'message' => 'points redeemed',
            'user_id' => $userId,
            'points_redeemed' => $points,
            'new_balance' => $balance - $points,
            'transaction_id' => $transaction->_id,
            'reference' => $transaction->reference,
        ]);
    }

    public function expireOldPoints()
    {
        $users = User::all();
        $cutoff = now()->subYear();
        $expiredCount = 0;

        foreach ($users as $user) {
            $earned = LoyaltyTransaction::where('user_id', $user->id)
                ->where('type', 'earn')
                ->where('expired', false)
                ->where('created_at', '<', $cutoff)
                ->get();

            foreach ($earned as $transaction) {
                $transaction->expired = true;
                $transaction->save();
                $expiredCount++;
            }
        }

        return response()->json(['expired_transactions' => $expiredCount]);
    }

    public function reverse(Request $request, $transactionId)
    {
        if ($request->header('X-Admin-Token') != 'sportshub-admin-2019') {
            return response()->json(['error' => 'unauthorized'], 401);
        }

        $transaction = LoyaltyTransaction::find($transactionId);

        if (!$transaction) {
            return response()->json(['error' => 'transaction not found'], 404);
        }

        $reversal = new LoyaltyTransaction();
        $reversal->user_id = $transaction->user_id;
        $reversal->type = $transaction->type === 'earn' ? 'redeem' : 'earn';
        $reversal->points = $transaction->points;
        $reversal->booking_id = $transaction->booking_id;
        $reversal->reference = 'reversal_of_' . $transactionId;
        $reversal->note = 'Reversal of transaction ' . $transactionId;
        $reversal->expired = false;
        $reversal->save();

        return response()->json(['message' => 'transaction reversed', 'reversal_id' => $reversal->_id]);
    }
}
