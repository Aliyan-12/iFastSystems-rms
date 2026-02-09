<?php

namespace App\Http\Controllers;

use App\Models\Site;
use App\Models\Country;
use App\Models\City;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;

class SitesController extends Controller
{
    public function index(Request $request)
    {
        try {
            $query = Site::with(['company']);

            if (!Auth::user()->hasRole('super_admin')) {
                $query->where('company_id', Auth::user()->company_id);
            }

            if ($request->has('q') && !empty(trim($request->q))) {
                $searchTerm = trim($request->q);
                $query->where(function($q) use ($searchTerm) {
                    $q->whereRaw('LOWER(name) LIKE ?', ['%' . strtolower($searchTerm) . '%'])
                        ->orWhereRaw('LOWER(city) LIKE ?', ['%' . strtolower($searchTerm) . '%'])
                        ->orWhereRaw('LOWER(country) LIKE ?', ['%' . strtolower($searchTerm) . '%'])
                        ->orWhereRaw('LOWER(address) LIKE ?', ['%' . strtolower($searchTerm) . '%']);
                });
            }

            if ($request->has('status') && $request->status !== '') {
                $query->where('is_active', $request->status === 'active' ? 1 : 0);
            }

            $sites = $query->orderBy('name')->paginate(10);
            $countries = Country::active()->orderBy('name')->get();

            if ($request->ajax()) {
                $sitesData = $sites->getCollection()->map(function ($site) {
                    return [
                        'id' => $site->id,
                        'name' => $site->name,
                        'address' => $site->address ?? 'N/A',
                        'city' => $site->city ?? 'N/A',
                        'country' => $site->country ?? 'N/A',
                        'latitude' => $site->latitude,
                        'longitude' => $site->longitude,
                        'is_active' => (bool) $site->is_active,
                        'attachments' => $site->attachments ?? [],
                        'edit_url' => route('sites.edit', $site),
                    ];
                });
                
                return response()->json([
                    'success' => true,
                    'sites' => $sitesData->values()->all(), // Use values() to ensure it's a proper array
                    'countries' => $countries,
                    'pagination' => [
                        'from' => $sites->firstItem(),
                        'to' => $sites->lastItem(),
                        'total' => $sites->total(),
                        'current_page' => $sites->currentPage(),
                        'last_page' => $sites->lastPage(),
                        'per_page' => $sites->perPage(),
                    ]
                ], 200, [], JSON_UNESCAPED_SLASHES);
            }

            return view('sites.manage', compact('sites', 'countries'));
        } catch (\Exception $e) {
            if ($request->ajax()) {
                return response()->json(['success' => false, 'message' => 'Error fetching sites: ' . $e->getMessage()], 500);
            }
            return redirect()->back()->with('error', 'Error fetching sites: ' . $e->getMessage());
        }
    }

    public function store(Request $request)
    {
        try {
            $validated = $request->validate([
                'name' => 'required|string|max:255',
                'address' => 'nullable|string|max:500',
                'city_id' => 'nullable|exists:cities,id',
                'country_id' => 'nullable|exists:countries,id',
                'latitude' => 'nullable|numeric|between:-90,90',
                'longitude' => 'nullable|numeric|between:-180,180',
                'notes' => 'nullable|string|max:1000',
                'attachments.*' => 'nullable|file|mimes:jpg,jpeg,png,pdf,doc,docx,xls,xlsx|max:10240',
                'status' => 'required|in:active,inactive'
            ]);

            DB::beginTransaction();

            $attachments = [];
            if ($request->hasFile('attachments')) {
                foreach ($request->file('attachments') as $file) {
                    $filename = time() . '_' . $file->getClientOriginalName();
                    $path = $file->storeAs('sites/attachments', $filename, 'public');
                    $attachments[] = [
                        'original_name' => $file->getClientOriginalName(),
                        'filename' => $filename,
                        'path' => $path,
                        'size' => $file->getSize(),
                        'mime_type' => $file->getMimeType()
                    ];
                }
            }

            Site::create([
                'company_id' => Auth::user()->company_id,
                'name' => $validated['name'],
                'address' => $validated['address'] ?? null,
                'city_id' => $validated['city_id'] ?? null,
                'country_id' => $validated['country_id'] ?? null,
                'latitude' => $validated['latitude'] ?? null,
                'longitude' => $validated['longitude'] ?? null,
                'notes' => $validated['notes'] ?? null,
                'attachments' => $attachments,
                'is_active' => $validated['status'] === 'active' ? 1 : 0
            ]);

            DB::commit();

            if ($request->ajax()) {
                return response()->json(['success' => true, 'message' => 'Site created successfully.']);
            }

            return redirect()->back()->with('success', 'Site created successfully.');
        } catch (\Exception $e) {
            DB::rollBack();
            if ($request->ajax()) {
                return response()->json(['success' => false, 'message' => 'Error creating site: ' . $e->getMessage()], 422);
            }
            return redirect()->back()->with('error', 'Error creating site: ' . $e->getMessage())->withInput();
        }
    }

    public function edit(Site $site)
    {
        if (!Auth::user()->hasRole('super_admin') && $site->company_id !== Auth::user()->company_id) {
            abort(403, 'Unauthorized access.');
        }

        $countries = Country::active()->orderBy('name')->get();
        $cities = collect();
        
        // If site has a country, load its cities
        if ($site->country_id) {
            $cities = City::where('country_id', $site->country_id)
                ->where('is_active', true)
                ->orderBy('name')
                ->get();
        }

        return view('sites.edit', compact('site', 'countries', 'cities'));
    }

    public function update(Request $request, Site $site)
    {
        try {
            if (!Auth::user()->hasRole('super_admin') && $site->company_id !== Auth::user()->company_id) {
                return redirect()->back()->with('error', 'Unauthorized access.');
            }

            $validated = $request->validate([
                'name' => 'required|string|max:255',
                'address' => 'nullable|string|max:500',
                'city_id' => 'nullable|exists:cities,id',
                'country_id' => 'nullable|exists:countries,id',
                'latitude' => 'nullable|numeric|between:-90,90',
                'longitude' => 'nullable|numeric|between:-180,180',
                'notes' => 'nullable|string|max:1000',
                'attachments.*' => 'nullable|file|mimes:jpg,jpeg,png,pdf,doc,docx,xls,xlsx|max:10240',
                'status' => 'required|in:active,inactive'
            ]);

            DB::beginTransaction();

            $attachments = $site->attachments ?? [];
            if ($request->hasFile('attachments')) {
                foreach ($request->file('attachments') as $file) {
                    $filename = time() . '_' . $file->getClientOriginalName();
                    $path = $file->storeAs('sites/attachments', $filename, 'public');
                    $attachments[] = [
                        'original_name' => $file->getClientOriginalName(),
                        'filename' => $filename,
                        'path' => $path,
                        'size' => $file->getSize(),
                        'mime_type' => $file->getMimeType()
                    ];
                }
            }

            $site->update([
                'name' => $validated['name'],
                'address' => $validated['address'] ?? null,
                'city_id' => $validated['city_id'] ?? null,
                'country_id' => $validated['country_id'] ?? null,
                'latitude' => $validated['latitude'] ?? null,
                'longitude' => $validated['longitude'] ?? null,
                'notes' => $validated['notes'] ?? null,
                'attachments' => $attachments,
                'is_active' => $validated['status'] === 'active' ? 1 : 0
            ]);

            DB::commit();

            return redirect()->back()->with('success', 'Site updated successfully.');
        } catch (\Exception $e) {
            DB::rollBack();
            return redirect()->back()->with('error', 'Error updating site: ' . $e->getMessage())->withInput();
        }
    }

    public function destroy(Site $site)
    {
        try {
            if (!Auth::user()->hasRole('super_admin') && $site->company_id !== Auth::user()->company_id) {
                return redirect()->back()->with('error', 'Unauthorized access.');
            }

            DB::beginTransaction();

            $this->cleanupSiteFiles($site);

            $site->delete();

            DB::commit();

            return redirect()->back()->with('success', 'Site deleted successfully.');
        } catch (\Exception $e) {
            DB::rollBack();
            return redirect()->back()->with('error', 'Error deleting site: ' . $e->getMessage());
        }
    }

    public function toggleStatus(Site $site)
    {
        try {
            if (!Auth::user()->hasRole('super_admin') && $site->company_id !== Auth::user()->company_id) {
                return redirect()->back()->with('error', 'Unauthorized access.');
            }

            $site->update(['is_active' => !$site->is_active]);

            return redirect()->back()->with('success', 'Site status updated successfully.');
        } catch (\Exception $e) {
            return redirect()->back()->with('error', 'Error updating site status: ' . $e->getMessage());
        }
    }

    public function deleteAttachment(Site $site, Request $request)
    {
        try {
            if (!Auth::user()->hasRole('super_admin') && $site->company_id !== Auth::user()->company_id) {
                return redirect()->back()->with('error', 'Unauthorized access.');
            }

            $filename = $request->input('filename');
            $attachments = $site->attachments ?? [];

            $attachments = array_filter($attachments, function ($attachment) use ($filename) {
                if ($attachment['filename'] === $filename) {
                    Storage::disk('public')->delete($attachment['path']);
                    return false;
                }
                return true;
            });

            $site->update(['attachments' => array_values($attachments)]);

            return redirect()->back()->with('success', 'Attachment deleted successfully.');
        } catch (\Exception $e) {
            return redirect()->back()->with('error', 'Error deleting attachment: ' . $e->getMessage());
        }
    }

    public function getAll()
    {
        try {
            $query = Site::with('company')
                ->where('is_active', true); // Only return active sites

            if (!Auth::user()->hasRole('super_admin')) {
                $query->where('company_id', Auth::user()->company_id);
            }

            $sites = $query->orderBy('name')->get();

            return view('sites.list', compact('sites')); // Or wherever you're using this
        } catch (\Exception $e) {
            return redirect()->back()->with('error', 'Error fetching sites: ' . $e->getMessage());
        }
    }

    private function cleanupSiteFiles($site)
    {
        if ($site->attachments) {
            foreach ($site->attachments as $attachment) {
                Storage::disk('public')->delete($attachment['path']);
            }
        }
    }
}
