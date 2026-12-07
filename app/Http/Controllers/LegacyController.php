<?php

namespace App\Http\Controllers;

use App\Models\Referral;
use App\Models\WalletAddress;
use App\Models\Deposit;
use Illuminate\Support\Facades\Auth;

class LegacyController extends Controller
{
    public function account()
    {
        $investor = Auth::guard('investor')->user();
        return view('dashboard.index.account', compact('investor'));
    }

    public function deposit()
    {
        $investor = Auth::guard('investor')->user();
        $wallets = WalletAddress::latest('id')->get();
        $deposits = Deposit::where('Investor_id', $investor->Investor_id)->latest('id')->limit(5)->get();
        return view('dashboard.wallet.deposit', compact('investor', 'wallets', 'deposits'));
    }

    public function referral()
    {
        $investor = Auth::guard('investor')->user();
        $referrals = Referral::where('Refferer', $investor->Investor_id)->get();

        return view('dashboard.index.referral', compact('investor', 'referrals'));
    }
}