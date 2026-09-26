<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Payment;
use App\Services\PaymentRecorder;
use Illuminate\Http\Request;

/**
 * Members report offline payments (bKash, bank transfer…) against a plan they
 * picked; staff check the reference and approve, which starts the plan.
 */
class PaymentController extends Controller
{
    public function index(Request $request)
    {
        $status = $request->input('status', 'pending');

        $payments = Payment::query()
            ->with(['user', 'subscription.package'])
            ->when($status !== 'all', fn ($query) => $query->where('status', $status))
            ->when($request->filled('q'), function ($query) use ($request) {
                $search = $request->string('q')->trim()->toString();

                $query->where(function ($query) use ($search) {
                    $query->where('transaction_id', 'like', "%{$search}%")
                        ->orWhereHas('user', fn ($query) => $query
                            ->where('name', 'like', "%{$search}%")
                            ->orWhere('email', 'like', "%{$search}%"));
                });
            })
            ->latest()
            ->paginate(20)
            ->withQueryString();

        return view('admin.payments.index', [
            'payments' => $payments,
            'status' => $status,
            'methods' => Payment::MANUAL_METHODS,
        ]);
    }

    public function approve(Payment $payment, PaymentRecorder $recorder)
    {
        if ($payment->status !== 'pending') {
            return back()->with('error', 'Only payments awaiting review can be approved.');
        }

        $recorder->approve($payment);

        return back()->with('status', 'Payment approved. The member’s plan is now active.');
    }

    public function reject(Payment $payment)
    {
        if ($payment->status !== 'pending') {
            return back()->with('error', 'Only payments awaiting review can be rejected.');
        }

        // The plan stays "awaiting payment", so the member can submit a
        // corrected transaction ID.
        $payment->forceFill(['status' => 'rejected', 'verified_at' => now()])->save();

        return back()->with('status', 'Payment rejected. The member can submit it again.');
    }
}
