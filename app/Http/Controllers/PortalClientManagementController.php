<?php

namespace App\Http\Controllers;

use App\Models\PortalClient;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Auth;
use Illuminate\Validation\Rule;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Facades\Log;

class PortalClientManagementController extends Controller
{
    public function index()
    {
        $user = Auth::user();
        if (!$user->company_id) {
            abort(403, 'User does not belong to a company.');
        }

        $clients = PortalClient::where('company_id', $user->company_id)
            ->withCount('projects')
            ->latest()
            ->paginate(10);

        return view('resources.portal_clients.index', compact('clients'));
    }

    public function store(Request $request)
    {
        $request->validate([
            'name' => 'required|string|max:255',
            'email' => 'required|email|unique:portal_clients,email',
            'password' => 'required|string|min:8',
            'profile' => 'nullable|string',
            'profile_image' => 'nullable|image|mimes:jpeg,png,jpg,gif,svg|max:2048',
        ]);

        $imagePath = null;
        if ($request->hasFile('profile_image')) {
            $imagePath = $request->file('profile_image')->store('portal_clients', 'public');
        }

        $client = PortalClient::create([
            'company_id' => Auth::user()->company_id,
            'name' => $request->name,
            'email' => $request->email,
            'password' => Hash::make($request->password),
            'profile' => $request->profile,
            'profile_image' => $imagePath,
            'is_active' => true,
        ]);

        // Send credentials email
        try {
            \Mail::send('emails.client_credentials', [
                'clientName' => $client->name,
                'email' => $client->email,
                'password' => $request->password
            ], function($message) use ($client) {
                $message->to($client->email);
                $message->subject('Your Client Portal Credentials');
            });
        } catch (\Exception $e) {
            Log::error('Failed to send client credentials: ' . $e->getMessage());
        }

        return redirect()->route('portal-clients.index')->with('success', 'Client created successfully.');
    }

    public function update(Request $request, PortalClient $portalClient)
    {
        if ($portalClient->company_id !== Auth::user()->company_id) {
            abort(403);
        }

        $request->validate([
            'name' => 'required|string|max:255',
            'email' => ['required', 'email', Rule::unique('portal_clients')->ignore($portalClient->id)],
            'profile' => 'nullable|string',
            'password' => 'nullable|string|min:8',
            'profile_image' => 'nullable|image|mimes:jpeg,png,jpg,gif,svg|max:2048',
        ]);

        $data = [
            'name' => $request->name,
            'email' => $request->email,
            'profile' => $request->profile,
        ];

        if ($request->filled('password')) {
            $data['password'] = Hash::make($request->password);
        }

        if ($request->hasFile('profile_image')) {
            if ($portalClient->profile_image) {
                Storage::disk('public')->delete($portalClient->profile_image);
            }
            $data['profile_image'] = $request->file('profile_image')->store('portal_clients', 'public');
        }

        $portalClient->update($data);

        return redirect()->back()->with('success', 'Client updated successfully.');
    }

    public function destroy(PortalClient $portalClient)
    {
        if ($portalClient->company_id !== Auth::user()->company_id) {
            abort(403);
        }
        
        if ($portalClient->profile_image) {
            Storage::disk('public')->delete($portalClient->profile_image);
        }

        $portalClient->delete();
        return redirect()->back()->with('success', 'Client deleted successfully.');
    }

    public function import(Request $request)
    {
        $request->validate([
            'file' => 'required|file|mimes:csv,txt',
            'send_credentials' => 'nullable|boolean',
        ]);

        $file = $request->file('file');
        
        // Basic CSV parsing
        if (in_array($file->getClientOriginalExtension(), ['csv', 'txt'])) {
            $handle = fopen($file->getRealPath(), 'r');
            $header = fgetcsv($handle); // Assume first row is header
            
            if (!$header) {
                return redirect()->back()->with('error', 'The file appears to be empty.');
            }

            // Normalize header to lowercase and trim
            $header = array_map(function($h) { return strtolower(trim($h)); }, $header);
            
            // Find indices
            $nameIdx = array_search('name', $header);
            $emailIdx = array_search('email', $header);
            $profileIdx = array_search('profile', $header);
            
            if ($nameIdx === false || $emailIdx === false) {
                return redirect()->back()->with('error', 'CSV file must have "name" and "email" columns in the header row.');
            }
            
            $imported = 0;
            $skipped = 0;
            
            while (($row = fgetcsv($handle)) !== false) {
                // Ensure row has enough columns
                if (count($row) < count($header)) {
                    // Try to pad with nulls if just missing trailing empty columns
                   $row = array_pad($row, count($header), null);
                }
                
                $name = trim($row[$nameIdx] ?? '');
                $email = trim($row[$emailIdx] ?? '');
                $profile = $profileIdx !== false ? ($row[$profileIdx] ?? null) : null;
                
                if (empty($email) || empty($name)) continue;
                
                // Check duplicate
                if (PortalClient::where('email', $email)->exists()) {
                    $skipped++;
                    continue;
                }
                
                $password = '12345678';
                
                $client = PortalClient::create([
                    'company_id' => Auth::user()->company_id,
                    'name' => $name,
                    'email' => $email,
                    'password' => Hash::make($password),
                    'profile' => $profile,
                    'is_active' => true,
                ]);
                
                $imported++;
                
                if ($request->boolean('send_credentials')) {
                     try {
                        \Mail::send('emails.client_credentials', [
                            'clientName' => $client->name,
                            'email' => $client->email,
                            'password' => $password
                        ], function($message) use ($client) {
                            $message->to($client->email);
                            $message->subject('Your Client Portal Credentials');
                        });
                    } catch (\Exception $e) {
                        Log::error('Failed to send client credentials: ' . $e->getMessage());
                    }
                }
            }
            fclose($handle);
            
            return redirect()->back()->with('success', "Imported {$imported} clients. Skipped {$skipped} duplicates.");
        }
        
        return redirect()->back()->with('error', 'Only CSV files are currently supported for bulk import.');
    }
}
