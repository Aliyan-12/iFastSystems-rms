<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use App\Models\Project;
use Illuminate\Support\Facades\Auth;

class PortalClientController extends Controller
{
    public function dashboard()
    {
        $client = Auth::guard('portal_client')->user();
        
        $projects = $client->projects()
            ->with(['projectManager'])
            ->orderBy('created_at', 'desc')
            ->paginate(10);

        return view('portal.dashboard', compact('projects'));
    }

    public function showProject(Project $project)
    {
        $client = Auth::guard('portal_client')->user();

        // Ensure the project belongs to the authenticated client
        if ($project->portal_client_id !== $client->id) {
            abort(403, 'Unauthorized access to this project.');
        }
        
        // Eager load necessary data
        $project->load(['projectManager']);

        return view('portal.project', compact('project'));
    }
}
