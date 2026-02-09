<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use App\Models\EmailSetting;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Validator;

class EmailController extends Controller
{
    /**
     * Display a listing of the resource.
     */
    public function index()
    {
        $emailSetting = EmailSetting::where('company_id', auth()->user()->company_id ?? null)->first();

        return view('email.index', compact('emailSetting'));
    }

    /**
     * Show the form for creating a new resource.
     */
   
    /**
     * Store a newly created resource in storage.
     */
    public function store(Request $request)
    {
        try {
            // Password is required only when creating new, optional when updating
            $passwordRule = $request->filled('id') ? 'nullable|string|max:255' : 'required|string|max:255';
            
            $request->validate([
                'smtp_host' => 'required|string|max:255',
                'smtp_port' => 'required|integer|min:1|max:65535',
                'smtp_encryption' => 'nullable|in:ssl,tls',
                'smtp_username' => 'required|string|max:255',
                'smtp_password' => $passwordRule,
                'from_address' => 'required|email|max:255',
                'from_name' => 'required|string|max:255',
                'is_active' => 'nullable|boolean',
                'id' => 'nullable|exists:email_settings,id'  // Used for update
            ]);

    
            $data = [
                'company_id' => auth()->user()->company_id ?? null,
                'smtp_host' => $request->smtp_host,
                'smtp_port' => $request->smtp_port,
                'smtp_encryption' => $request->smtp_encryption ?? '',
                'smtp_username' => $request->smtp_username,
                'from_address' => $request->from_address,
                'from_name' => $request->from_name,
                'is_active' => $request->has('is_active') ? true : false,
            ];

            if ($request->filled('smtp_password')) {
                $data['smtp_password'] = $request->smtp_password;
            }
    
            if ($request->filled('id')) {
                // Update existing record
                $emailSetting = EmailSetting::where('company_id', auth()->user()->company_id ?? null)
                    ->findOrFail($request->id);
                
                // If this is being set to active, deactivate others for the same company
                if ($data['is_active']) {
                    EmailSetting::where('company_id', auth()->user()->company_id)
                        ->where('id', '!=', $emailSetting->id)
                        ->update(['is_active' => false]);
                }

                $emailSetting->update($data);
                $message = 'Email setting updated successfully.';
            } else {
                // Password is required when creating new record (handled by validation)
                $data['smtp_password'] = $request->smtp_password;
                
                // If this is being set to active, deactivate others for the same company
                if ($data['is_active']) {
                    EmailSetting::where('company_id', auth()->user()->company_id)
                        ->update(['is_active' => false]);
                }

                // Create new record
                EmailSetting::create($data);
                $message = 'Email setting created successfully.';
            }
    
            return redirect()->route('email.index')->with('success', $message);
        } catch (\Exception $e) {
            return redirect()->back()
                ->withInput()
                ->with('error', 'Something went wrong: ' . $e->getMessage());
        }
    }
    

}