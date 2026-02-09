<?php

namespace App\Http\Controllers;

use App\Models\Site;
use App\Models\Country;
use App\Models\City;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;

class SiteController extends Controller
{
    public function bulkImport(Request $request)
    {
        $request->validate([
            'sites' => 'required|array',
            'sites.*.name' => 'required|string|max:255',
        ]);

        try {
            DB::beginTransaction();
            
            $importedCount = 0;
            $skippedCount = 0;
            
            foreach ($request->sites as $row) {
                // Check if site with same name already exists for this company
                $exists = Site::where('company_id', Auth::user()->company_id)
                    ->where('name', $row['name'])
                    ->exists();
                    
                if ($exists) {
                    $skippedCount++;
                    continue;
                }

                Site::create([
                    'company_id' => Auth::user()->company_id,
                    'name' => $row['name'],
                    'address' => $row['address'] ?? null,
                    'city' => $row['city'] ?? null,
                    'country' => $row['country'] ?? null,
                    'notes' => $row['notes'] ?? null,
                    'latitude' => $row['latitude'] ?? null,
                    'longitude' => $row['longitude'] ?? null,
                    // Default to active unless specified as inactive
                    'is_active' => isset($row['status']) && strtolower($row['status']) === 'inactive' ? 0 : 1,
                ]);
                
                $importedCount++;
            }
            
            DB::commit();
            
            return response()->json([
                'success' => true,
                'imported_count' => $importedCount,
                'skipped_count' => $skippedCount
            ]);
            
        } catch (\Exception $e) {
            DB::rollBack();
            return response()->json([
                'success' => false, 
                'message' => 'Import failed: ' . $e->getMessage()
            ], 500);
        }
    }

    public function index(Request $request)
    {
        try {
            $query = Site::with('company');

            if (!Auth::user()->hasRole('super_admin')) {
                $query->where('company_id', Auth::user()->company_id);
            }

            if ($request->filled('q')) {
                $searchTerm = $request->q;
                $query->where(function ($q) use ($searchTerm) {
                    $q->where('name', 'like', "%{$searchTerm}%")
                        ->orWhere('city', 'like', "%{$searchTerm}%")
                        ->orWhere('country', 'like', "%{$searchTerm}%")
                        ->orWhere('address', 'like', "%{$searchTerm}%");
                });
            }

            if ($request->has('status') && $request->status !== '') {
                $query->where('is_active', $request->status === 'active' ? 1 : 0);
            }

            $sites = $query->orderBy('name')->paginate(10);
            $countries = Country::active()->orderBy('name')->get();

            // If AJAX (used by the search/filter), return JSON payload
            if ($request->ajax()) {
                return response()->json([
                    'success' => true,
                    'sites' => $sites->through(fn ($s) => [
                        'id'         => $s->id,
                        'name'       => $s->name,
                        'address'    => $s->address,
                        'city'       => $s->city,
                        'country'    => $s->country,
                        'latitude'   => $s->latitude,
                        'longitude'  => $s->longitude,
                        'notes'      => $s->notes,
                        'is_active'  => (bool) $s->is_active,
                        'attachments'=> $s->attachments ?? [],
                        'edit_url'   => route('sites.edit', $s),
                        'toggle_status_url' => route('sites.toggle-status', $s),
                    ]),
                    'pagination' => [
                        'total'         => $sites->total(),
                        'from'          => $sites->firstItem(),
                        'to'            => $sites->lastItem(),
                        'current_page'  => $sites->currentPage(),
                        'last_page'     => $sites->lastPage(),
                    ],
                ]);
            }

            return view('sites.manage', compact('sites', 'countries'));
        } catch (\Exception $e) {
            if ($request->ajax()) {
                return response()->json(['success' => false, 'message' => 'Error fetching sites: ' . $e->getMessage()], 500);
            }
            return redirect()->back()->with('error', 'Error fetching sites: ' . $e->getMessage());
        }
    }

    public function create()
    {
        $countries = Country::active()->orderBy('name')->get();
        return view('sites.create', compact('countries'));
    }

    public function store(Request $request)
    {
        try {
            $validated = $request->validate([
                'name'          => 'required|string|max:255',
                'address'       => 'nullable|string|max:500',
                'city'          => 'nullable|string|max:100',
                'country'       => 'nullable|string|max:100',
                'latitude'      => 'nullable|numeric|between:-90,90',
                'longitude'     => 'nullable|numeric|between:-180,180',
                'notes'         => 'nullable|string|max:1000',
                'attachments.*' => 'nullable|file|mimes:jpg,jpeg,png,pdf,doc,docx,xls,xlsx|max:10240',
                'status'        => 'required|in:active,inactive',
            ]);

            DB::beginTransaction();

            $attachments = [];
            if ($request->hasFile('attachments')) {
                foreach ($request->file('attachments') as $file) {
                    $filename = time() . '_' . $file->getClientOriginalName();
                    $path = $file->storeAs('sites/attachments', $filename, 'public');
                    $attachments[] = [
                        'original_name' => $file->getClientOriginalName(),
                        'filename'      => $filename,
                        'path'          => $path,
                        'size'          => $file->getSize(),
                        'mime_type'     => $file->getMimeType(),
                    ];
                }
            }

            $site = Site::create([
                'company_id' => Auth::user()->company_id,
                'name'       => $validated['name'],
                'address'    => $validated['address'] ?? null,
                'city'       => $validated['city'] ?? null,
                'country'    => $validated['country'] ?? null,
                'latitude'   => $validated['latitude'] ?? null,
                'longitude'  => $validated['longitude'] ?? null,
                'notes'      => $validated['notes'] ?? null,
                'attachments'=> $attachments,
                'is_active'  => $validated['status'] === 'active' ? 1 : 0,
            ]);

            DB::commit();

            if ($request->ajax()) {
            return response()->json([
                'success' => true, 
                'site_id' => $site->id,
                'site_name' => $site->name,
                'site_details' => [
                    'country' => $site->country,
                    'city' => $site->city,
                    'address' => $site->address,
                    'latitude' => $site->latitude,
                    'longitude' => $site->longitude
                ],
                'message' => 'Site created successfully.'
            ]);
        }

            return redirect()->route('sites.index')->with('success', 'Site created successfully.');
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

        return view('sites.edit', compact('site', 'countries'));
    }

    public function update(Request $request, Site $site)
    {
        try {
            if (!Auth::user()->hasRole('super_admin') && $site->company_id !== Auth::user()->company_id) {
                return redirect()->back()->with('error', 'Unauthorized access.');
            }

            $validated = $request->validate([
                'name'          => 'required|string|max:255',
                'address'       => 'nullable|string|max:500',
                'city'          => 'nullable|string|max:100',
                'country'       => 'nullable|string|max:100',
                'latitude'      => 'nullable|numeric|between:-90,90',
                'longitude'     => 'nullable|numeric|between:-180,180',
                'notes'         => 'nullable|string|max:1000',
                'attachments.*' => 'nullable|file|mimes:jpg,jpeg,png,pdf,doc,docx,xls,xlsx|max:10240',
                'status'        => 'required|in:active,inactive',
            ]);

            DB::beginTransaction();

            $attachments = $site->attachments ?? [];
            if ($request->hasFile('attachments')) {
                foreach ($request->file('attachments') as $file) {
                    $filename = time() . '_' . $file->getClientOriginalName();
                    $path = $file->storeAs('sites/attachments', $filename, 'public');
                    $attachments[] = [
                        'original_name' => $file->getClientOriginalName(),
                        'filename'      => $filename,
                        'path'          => $path,
                        'size'          => $file->getSize(),
                        'mime_type'     => $file->getMimeType(),
                    ];
                }
            }

            $site->update([
                'name'       => $validated['name'],
                'address'    => $validated['address'] ?? null,
                'city'       => $validated['city'] ?? null,
                'country'    => $validated['country'] ?? null,
                'latitude'   => $validated['latitude'] ?? null,
                'longitude'  => $validated['longitude'] ?? null,
                'notes'      => $validated['notes'] ?? null,
                'attachments'=> $attachments,
                'is_active'  => $validated['status'] === 'active' ? 1 : 0,
            ]);

            DB::commit();

            if ($request->ajax()) {
                return response()->json(['success' => true, 'message' => 'Site updated successfully.']);
            }

            return redirect()->route('sites.index', $site)->with('success', 'Site updated successfully.');
        } catch (\Exception $e) {
            DB::rollBack();
            if ($request->ajax()) {
                return response()->json(['success' => false, 'message' => 'Error updating site: ' . $e->getMessage()], 422);
            }
            return redirect()->back()->with('error', 'Error updating site: ' . $e->getMessage())->withInput();
        }
    }

    public function destroy(Request $request, Site $site)
    {
        try {
            if (!Auth::user()->hasRole('super_admin') && $site->company_id !== Auth::user()->company_id) {
                return $request->ajax()
                    ? response()->json(['success' => false, 'message' => 'Unauthorized access.'], 403)
                    : redirect()->back()->with('error', 'Unauthorized access.');
            }

            DB::beginTransaction();

            $this->cleanupSiteFiles($site);
            $site->delete();

            DB::commit();

            if ($request->ajax()) {
                return response()->json(['success' => true, 'message' => 'Site deleted successfully.']);
            }

            return redirect()->route('sites.index')->with('success', 'Site deleted successfully.');
        } catch (\Exception $e) {
            DB::rollBack();
            if ($request->ajax()) {
                return response()->json(['success' => false, 'message' => 'Error deleting site: ' . $e->getMessage()], 500);
            }
            return redirect()->back()->with('error', 'Error deleting site: ' . $e->getMessage());
        }
    }

    public function toggleStatus(Request $request, Site $site)
    {
        try {
            if (!Auth::user()->hasRole('super_admin') && $site->company_id !== Auth::user()->company_id) {
                return redirect()->back()->with('error', 'Unauthorized access.');
            }

            $site->update(['is_active' => !$site->is_active]);

            if ($request->ajax()) {
                return response()->json(['success' => true, 'message' => 'Site status updated successfully.']);
            }

            return redirect()->back()->with('success', 'Site status updated successfully.');
        } catch (\Exception $e) {
            return $request->ajax()
                ? response()->json(['success' => false, 'message' => 'Error updating site status: ' . $e->getMessage()], 500)
                : redirect()->back()->with('error', 'Error updating site status: ' . $e->getMessage());
        }
    }

    public function deleteAttachment(Request $request, Site $site)
    {
        try {
            if (!Auth::user()->hasRole('super_admin') && $site->company_id !== Auth::user()->company_id) {
                return response()->json(['success' => false, 'message' => 'Unauthorized access.'], 403);
            }

            $request->validate([
                'filename' => 'required|string',
            ]);

            $filename = $request->input('filename');
            $attachments = $site->attachments ?? [];

            $updated = [];
            foreach ($attachments as $att) {
                if (($att['filename'] ?? null) === $filename) {
                    Storage::disk('public')->delete($att['path'] ?? '');
                    continue;
                }
                $updated[] = $att;
            }

            $site->update(['attachments' => array_values($updated)]);

            return response()->json(['success' => true, 'message' => 'Attachment deleted successfully.']);
        } catch (\Exception $e) {
            return response()->json(['success' => false, 'message' => 'Error deleting attachment: ' . $e->getMessage()], 500);
        }
    }

    private function cleanupSiteFiles(Site $site): void
    {
        if (!empty($site->attachments)) {
            foreach ($site->attachments as $att) {
                if (!empty($att['path'])) {
                    Storage::disk('public')->delete($att['path']);
                }
            }
        }
    }
}
