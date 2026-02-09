<?php

namespace App\Http\Controllers;

use App\Models\Service;
use App\Models\ServiceCategory;
use App\Models\Equipment;
use App\Models\Company;
use App\Models\ParentService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Validator;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Symfony\Component\HttpFoundation\StreamedResponse;

class ServiceController extends Controller
{
    public function index(Request $request)
    {
        try {
            $query = Service::with(['equipments', 'company', 'category', 'parentService'])
                ->withCount(['skills as approved_service_skills_count' => function ($q) {
                    $q->where('skill_type', 'service')
                      ->where('approval_status', 'approved');
                }])
                ->when(Auth::check() && Auth::user()->role !== 'super_admin', function ($q) {
                    $q->where('company_id', Auth::user()->company_id);
                });
    
            if ($request->filled('q')) {
                $q = $request->string('q')->toString();
                $query->where(function ($search) use ($q) {
                    $search->where('name', 'like', "%{$q}%")
                           ->orWhere('description', 'like', "%{$q}%");
                });
            }
    
            $services = $query->orderBy('created_at', 'desc')->paginate(10);
    
            $equipments = Equipment::active()
                ->when(Auth::check() && Auth::user()->role !== 'super_admin', function ($q) {
                    $q->where('company_id', Auth::user()->company_id);
                })
                ->get();

            $categories = ServiceCategory::where('is_active', true)
                ->when(Auth::check() && Auth::user()->role !== 'super_admin', function ($q) {
                    $q->where('company_id', Auth::user()->company_id);
                })
                ->orderBy('sort_order')->get();
            $parentServices = \App\Models\ParentService::where('is_active', true)
                ->when(Auth::check() && Auth::user()->role !== 'super_admin', function ($q) {
                    $q->where('company_id', Auth::user()->company_id);
                })
                ->orderBy('name')->get();
            $equipmentCategories = \App\Models\EquipmentCategory::where('is_active', true)
                ->when(Auth::check() && Auth::user()->role !== 'super_admin', function ($q) {
                    $q->where('company_id', Auth::user()->company_id);
                })
                ->orderBy('name')->get();
    
            return view('services.manage', compact('services', 'equipments', 'categories', 'parentServices', 'equipmentCategories'));
    
        } catch (\Exception $e) {
            return redirect()->back()->with('error', 'Failed to load services: ' . $e->getMessage());
        }
    }
    
    public function create()
    {
        try {
            $equipment = Equipment::active()
                ->when(Auth::check() && Auth::user()->role !== 'super_admin', function ($query) {
                    $query->where('company_id', Auth::user()->company_id);
                })
                ->get();

            // Return a view for creating a service with equipment list
            return view('services.create', compact('equipment'));

        } catch (\Exception $e) {
            return redirect()->back()->with('error', 'Failed to load equipment: ' . $e->getMessage());
        }
    }

    public function store(Request $request)
    {
        // Support both single and multiple sub-service creation
        $rules = [
            'category_id' => 'nullable|exists:service_categories,id',
            'parent_service_id' => 'nullable|exists:parent_services,id',
            'equipment_category_id' => 'nullable|exists:equipment_categories,id',
            'equipment_ids' => 'nullable|array',
            'equipment_ids.*' => 'nullable|exists:equipments,id',
            'is_active' => 'boolean',
        ];

        if ($request->has('services')) {
            $rules['services'] = 'required|array|min:1';
            $rules['services.*.name'] = 'required|string|max:255';
            $rules['services.*.description'] = 'nullable|string';
            $rules['services.*.planned_hours'] = 'nullable|integer|min:0';
            $rules['services.*.requires_multiple_resources'] = 'nullable|boolean';
        } else {
            $rules['name'] = 'required|string|max:255';
            $rules['description'] = 'nullable|string';
            $rules['planned_hours'] = 'nullable|integer|min:0';
            $rules['requires_multiple_resources'] = 'nullable|boolean';
        }

        $validator = Validator::make($request->all(), $rules);

        if ($validator->fails()) {
            return redirect()->back()->withErrors($validator)->withInput();
        }

        try {
            DB::beginTransaction();

            $companyId = Auth::user()->company_id ?? null;

            // Determine active flag once (applied to all created services)
            $isActive = $request->has('is_active')
                ? $request->boolean('is_active')
                : true;

            $servicesPayload = $request->has('services')
                ? $request->input('services', [])
                : [[
                    'name' => $request->name,
                    'description' => $request->description,
                    'planned_hours' => $request->planned_hours,
                    'requires_multiple_resources' => $request->boolean('requires_multiple_resources'),
                ]];

            foreach ($servicesPayload as $row) {
                $service = Service::create([
                    'name' => $row['name'],
                    'description' => $row['description'] ?? null,
                    'category_id' => $request->category_id ?: null,
                    'parent_service_id' => $request->parent_service_id ?: null,
                    'equipment_id' => null, // Keep for backward compatibility but set to null
                    'planned_hours' => $row['planned_hours'] ?? 0,
                    'requires_multiple_resources' => !empty($row['requires_multiple_resources']),
                    'is_active' => $isActive,
                    'company_id' => $companyId,
                ]);

                // Attach multiple equipment
                if ($request->has('equipment_ids') && is_array($request->equipment_ids)) {
                    $service->equipments()->attach($request->equipment_ids);
                }
            }

            DB::commit();

            return redirect()->back()->with('success', 'Service(s) created successfully.');
        } catch (\Exception $e) {
            DB::rollBack();
            return redirect()->back()->with('error', 'Failed to create service: ' . $e->getMessage())->withInput();
        }
    }


    public function edit(Service $service)
    {
        try {
            $equipment = Equipment::active()
                ->when(Auth::check() && Auth::user()->role !== 'super_admin', function ($query) {
                    $query->where('company_id', Auth::user()->company_id);
                })
                ->get();

            $service->load(['equipment', 'company']);

            // Return a view for editing service with service data and equipment list
            return view('services.edit', compact('service', 'equipment'));
            
        } catch (\Exception $e) {
            return redirect()->back()->with('error', 'Failed to load service data: ' . $e->getMessage());
        }
    }

    public function update(Request $request, Service $service)
    {
        $validator = Validator::make($request->all(), [
            'name' => 'required|string|max:255',
            'description' => 'nullable|string',
            'equipment_category_id' => 'nullable|exists:equipment_categories,id',
            'equipment_ids' => 'nullable|array',
            'equipment_ids.*' => 'nullable|exists:equipments,id',
            'planned_hours' => 'nullable|integer|min:0',
            'requires_multiple_resources' => 'nullable|boolean',
            'is_active' => 'boolean'
        ]);

        if ($validator->fails()) {
            return redirect()->back()->withErrors($validator)->withInput();
        }

        try {
            DB::beginTransaction();

            $service->update([
                'name' => $request->name,
                'description' => $request->description,
                'equipment_id' => null, // Keep for backward compatibility but set to null
                'planned_hours' => $request->planned_hours ?: 0,
                'requires_multiple_resources' => $request->boolean('requires_multiple_resources'),
                'is_active' => $request->boolean('is_active')
            ]);

            // Sync multiple equipment (this will remove old and add new)
            if ($request->has('equipment_ids')) {
                $service->equipments()->sync($request->equipment_ids);
            } else {
                // If no equipment_ids provided, remove all equipment
                $service->equipments()->detach();
            }

            DB::commit();

            return redirect()->back()->with('success', 'Service updated successfully.');
        } catch (\Exception $e) {
            DB::rollBack();
            return redirect()->back()->with('error', 'Failed to update service: ' . $e->getMessage())->withInput();
        }
    }

    public function destroy(Service $service)
    {
        try {
            DB::beginTransaction();

            if ($service->projectServices()->count() > 0) {
                return redirect()->back()->with('error', 'Cannot delete service. It is being used in one or more projects.');
            }

            $service->delete();

            DB::commit();

            return redirect()->back()->with('success', 'Service deleted successfully.');
        } catch (\Exception $e) {
            DB::rollBack();
            return redirect()->back()->with('error', 'Failed to delete service: ' . $e->getMessage());
        }
    }

    public function toggleStatus(Service $service)
    {
        try {
            $service->update(['is_active' => !$service->is_active]);

            return redirect()->back()->with('success', 'Service status updated successfully.');
        } catch (\Exception $e) {
            return redirect()->back()->with('error', 'Failed to update service status: ' . $e->getMessage());
        }
    }

    public function getAll()
    {
        try {
            $services = Service::with(['equipments', 'company'])
                ->when(Auth::check() && Auth::user()->role !== 'super_admin', function ($query) {
                    $query->where('company_id', Auth::user()->company_id);
                })
                ->orderBy('created_at', 'desc')
                ->get();

            return response()->json([
                'success' => true,
                'services' => $services
            ]);
        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'message' => 'Failed to fetch services',
                'error' => $e->getMessage()
            ], 500);
        }
    }

    public function getEquipment()
    {
        try {
            $equipment = Equipment::active()
                ->when(Auth::check() && Auth::user()->role !== 'super_admin', function ($query) {
                    $query->where('company_id', Auth::user()->company_id);
                })
                ->orderBy('name')
                ->get();

            // Return a view showing equipment list or redirect back with equipment data if needed
            return view('equipment.index', compact('equipment'));

        } catch (\Exception $e) {
            return redirect()->back()->with('error', 'Failed to load equipment: ' . $e->getMessage());
        }
    }

    public function getByParentService($parentServiceId)
    {
        try {
            $user = Auth::user();
            $companyId = $user->company_id;
            
            // If user's company is a partner company, use owner company's ID
            if ($companyId) {
                $userCompany = Company::find($companyId);
                if ($userCompany && $userCompany->isPartnerCompany()) {
                    $companyId = $userCompany->parent_company_id;
                }
            }
            
            $servicesQuery = Service::with('equipments')
                ->where('parent_service_id', $parentServiceId)
                ->where('is_active', true);
            
            // Filter by company_id if user has one
            if ($companyId) {
                $servicesQuery->whereHas('category', function($q) use ($companyId) {
                    $q->where('company_id', $companyId)
                      ->where('is_active', true);
                });
            }
            
            $services = $servicesQuery->orderBy('name')->get();
            
            // Format services with equipment data
            $formattedServices = $services->map(function($service) {
                return [
                    'id' => $service->id,
                    'name' => $service->name,
                    'description' => $service->description,
                    'planned_hours' => $service->planned_hours,
                    'requires_multiple_resources' => $service->requires_multiple_resources,
                    'equipments' => $service->equipments->map(function($equipment) {
                        return [
                            'id' => $equipment->id,
                            'name' => $equipment->name,
                            'requires_multiple_resources' => $equipment->requires_multiple_resources
                        ];
                    })
                ];
            });
            
            return response()->json([
                'success' => true,
                'services' => $formattedServices
            ]);
        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'message' => 'Error loading services: ' . $e->getMessage()
            ], 500);
        }
    }

    /**
     * Download CSV template for bulk sub-service upload.
     */
    public function downloadTemplate(): StreamedResponse
    {
        $headers = [
            'Content-Type'        => 'text/csv; charset=UTF-8',
            'Content-Disposition' => 'attachment; filename="sub_services_template.csv"',
        ];

        return response()->streamDownload(function () {
            $handle = fopen('php://output', 'w');
            // No BOM — so first column is "category_name" not "ï»¿category_name"

            $columns = [
                'category_name',
                'parent_service_name',
                'sub_service_name',
                'description',
                'planned_hours',
                'requires_multiple_resources',
                'equipment_names',
                'is_active',
            ];
            fputcsv($handle, $columns);

            $sample = [
                'Electrical',
                'Installation',
                'Wiring',
                'Standard wiring for residential',
                '8',
                '0',
                'Drill,Cable',
                '1',
            ];
            fputcsv($handle, $sample);

            fclose($handle);
        }, 'sub_services_template.csv', $headers);
    }

    /**
     * Bulk create sub-services from uploaded CSV.
     */
    public function bulkStore(Request $request)
    {
        $validator = Validator::make($request->all(), [
            'file' => 'required|file|mimes:csv,txt|max:2048',
        ]);

        if ($validator->fails()) {
            return redirect()->back()
                ->withErrors($validator)
                ->with('error', 'Please upload a valid CSV file (max 2MB).');
        }

        $companyId = Auth::user()->company_id ?? null;
        $file = $request->file('file');

        try {
            $path = $file->getRealPath();
            $lines = file($path, FILE_IGNORE_NEW_LINES | FILE_SKIP_EMPTY_LINES);
            if (empty($lines)) {
                return redirect()->back()->with('error', 'CSV file is empty.');
            }
            $firstLine = preg_replace('/^\xEF\xBB\xBF/', '', $lines[0]);
            $firstLine = preg_replace('/^\x{FEFF}/u', '', $firstLine);
            $delimiter = (substr_count($firstLine, ';') > substr_count($firstLine, ',')) ? ';' : ',';
            $rows = array_map(function ($line) use ($delimiter) {
                return str_getcsv($line, $delimiter);
            }, $lines);

            $rawHeader = $rows[0];
            $header = array_values(array_map(function ($v) {
                $v = trim((string) $v);
                $v = preg_replace('/^\xEF\xBB\xBF/', '', $v);   // UTF-8 BOM
                $v = preg_replace('/^\x{FEFF}/u', '', $v);      // Unicode BOM
                $v = preg_replace('/\s+/', '_', $v);           // spaces to underscore
                return strtolower($v);
            }, $rawHeader));
            $dataRows = array_slice($rows, 1);

            $expected = ['category_name', 'parent_service_name', 'sub_service_name', 'description', 'planned_hours', 'requires_multiple_resources', 'equipment_names', 'is_active'];
            $missing = array_diff($expected, $header);
            if (!empty($missing)) {
                return redirect()->back()->with('error', 'Invalid template. Missing columns: ' . implode(', ', $missing) . '. Please use the download template.');
            }

            $created = 0;
            $errors = [];

            DB::beginTransaction();

            foreach ($dataRows as $index => $row) {
                $line = $index + 2;
                $row = array_pad($row, count($header), '');
                $assoc = array_combine($header, $row);
                if ($assoc === false) {
                    continue;
                }
                $assoc = array_map('trim', $assoc);
                $name = trim($assoc['sub_service_name'] ?? '');
                if ($name === '') {
                    continue;
                }

                $categoryName = trim($assoc['category_name'] ?? '');
                $parentName = trim($assoc['parent_service_name'] ?? '');
                $category = null;
                $parentServiceId = null;

                if ($categoryName !== '') {
                    $categoryQuery = ServiceCategory::where('name', $categoryName)->where('is_active', true);
                    if ($companyId) {
                        $categoryQuery->where('company_id', $companyId);
                    }
                    $category = $categoryQuery->first();
                    if (!$category) {
                        $errors[] = "Row {$line}: Category \"{$categoryName}\" not found or inactive.";
                        continue;
                    }
                }

                if ($parentName !== '') {
                    $parentQuery = ParentService::where('name', $parentName)->where('is_active', true);
                    if ($companyId) {
                        $parentQuery->where('company_id', $companyId);
                    }
                    if ($category) {
                        $parentQuery->where('category_id', $category->id);
                    }
                    $parent = $parentQuery->first();
                    if (!$parent) {
                        $errors[] = "Row {$line}: Parent service \"{$parentName}\" not found or inactive for this category.";
                        continue;
                    }
                    $parentServiceId = $parent->id;
                }

                $plannedHours = isset($assoc['planned_hours']) && trim((string)($assoc['planned_hours'] ?? '')) !== ''
                    ? (int) $assoc['planned_hours']
                    : 0;
                $requiresMultiple = in_array(strtolower(trim((string)($assoc['requires_multiple_resources'] ?? ''))), ['1', 'yes', 'true'], true);
                $isActive = !in_array(strtolower(trim((string)($assoc['is_active'] ?? '1'))), ['0', 'no', 'false'], true);

                $equipmentIds = [];
                $equipmentNames = trim((string)($assoc['equipment_names'] ?? ''));
                if ($equipmentNames !== '') {
                    $names = array_map('trim', explode(',', $equipmentNames));
                    $equipmentQuery = Equipment::active()->whereIn('name', $names);
                    if ($companyId) {
                        $equipmentQuery->where('company_id', $companyId);
                    }
                    $equipmentIds = $equipmentQuery->pluck('id')->toArray();
                }

                try {
                    $service = Service::create([
                        'name' => $name,
                        'description' => trim((string)($assoc['description'] ?? '')) ?: null,
                        'category_id' => $category ? $category->id : null,
                        'parent_service_id' => $parentServiceId,
                        'equipment_id' => null,
                        'planned_hours' => $plannedHours,
                        'requires_multiple_resources' => $requiresMultiple,
                        'is_active' => $isActive,
                        'company_id' => $companyId,
                    ]);
                    if (!empty($equipmentIds)) {
                        $service->equipments()->attach($equipmentIds);
                    }
                    $created++;
                } catch (\Exception $e) {
                    $errors[] = "Row {$line}: " . $e->getMessage();
                }
            }

            DB::commit();

            $message = "{$created} sub-service(s) created successfully.";
            if (!empty($errors)) {
                $message .= ' ' . count($errors) . ' row(s) skipped: ' . implode(' ', array_slice($errors, 0, 3));
                if (count($errors) > 3) {
                    $message .= ' ...';
                }
                return redirect()->back()->with('warning', $message)->with('bulk_errors', $errors);
            }

            return redirect()->back()->with('success', $message);
        } catch (\Exception $e) {
            DB::rollBack();
            return redirect()->back()->with('error', 'Bulk upload failed: ' . $e->getMessage());
        }
    }

}
