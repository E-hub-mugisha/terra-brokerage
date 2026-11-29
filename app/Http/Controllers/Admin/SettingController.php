<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Setting;
use Illuminate\Http\Request;

class SettingController extends Controller
{
    public const FIELDS = [
        'General' => [
            'site_name' => ['Platform name', 'text', 'Terra Brokerage'],
            'site_tagline' => ['Tagline (footer)', 'textarea', 'Trusted real-estate brokerage connecting buyers, sellers, agents and independent partners across Rwanda.'],
            'company_email' => ['Contact email', 'email', 'info@terra.rw'],
            'company_phone' => ['Contact phone', 'text', '+250 788 000 000'],
            'company_address' => ['Office address', 'text', 'KG 7 Ave, Kigali, Rwanda'],
            'currency' => ['Currency code', 'text', 'RWF'],
        ],
        'Commissions' => [
            'default_commission' => ['Default listing commission (%)', 'number', '5'],
            'default_agent_share' => ['Default in-house agent share of commission (%)', 'number', '40'],
            'partner_platform_fee' => ['Fallback partner platform fee (%)', 'number', '20'],
            'referral_commission' => ['Partner referral commission (% of deal commission)', 'number', '10'],
        ],
        'Buyer tools' => [
            'mortgage_rate' => ['Default mortgage interest rate shown in the calculator (%)', 'number', '16'],
        ],
        'Payments' => [
            'payment_instructions' => ['Subscription payment instructions', 'textarea', 'MoMo Pay 123456 · Bank of Kigali 0001-2345678-90 (Terra Brokerage Ltd)'],
        ],
    ];

    public function index()
    {
        return view('admin.settings', ['groups' => self::FIELDS]);
    }

    public function update(Request $request)
    {
        $rules = [];
        foreach (self::FIELDS as $fields) {
            foreach ($fields as $key => [$label, $type]) {
                $rules[$key] = $type === 'number' ? ['sometimes', 'required', 'numeric', 'between:0,100'] : ['nullable', 'string', 'max:500'];
            }
        }
        foreach ($request->validate($rules) as $key => $value) {
            Setting::put($key, $value);
        }

        return back()->with('success', 'Settings saved.');
    }
}
