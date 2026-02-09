@extends('layout.layout')

@php
$title = 'How to Use - System Guide';
$subTitle = 'Complete guide for all user roles';
@endphp

@section('content')

<div class="card h-100 p-0 radius-12">
    <div class="card-header border-bottom bg-base py-16 px-24">
        <div class="d-flex align-items-center justify-content-between">
            <div>
                <h5 class="mb-0">📚 System User Guide</h5>
                <p class="text-muted mb-0">Complete workflow and functionality guide for all roles</p>
            </div>
        </div>
    </div>

    <div class="card-body p-24">
        {{-- Role Hierarchy Overview --}}
        <div class="mb-24">
            <h4 class="fw-bold text-primary mb-16">👥 Role Hierarchy & Flow</h4>
            <div class="row">
                <div class="col-12">
                    <div class="card border-0 shadow-sm mb-16" style="background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);">
                        <div class="card-body p-20 text-white">
                            <div class="d-flex align-items-center justify-content-between flex-wrap gap-3">
                                <div>
                                    <h5 class="text-white mb-2">System Flow Overview</h5>
                                    <p class="mb-0 text-white-50">Understanding the complete resource management workflow</p>
                                </div>
                                <div class="text-end">
                                    <div class="fs-2 fw-bold">Admin</div>
                                    <small class="text-white-50">↓</small>
                                    <div class="fs-4 fw-semibold">RM Head</div>
                                    <small class="text-white-50">↓</small>
                                    <div class="fs-5">Resource Manager</div>
                                    <small class="text-white-50">↓</small>
                                    <div class="fs-6">Team</div>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>

        {{-- Admin Role --}}
        <div class="mb-24">
            <div class="card border-0 shadow-sm radius-12 mb-16">
                <div class="card-header bg-primary text-white py-16 px-24 radius-12-top">
                    <div class="d-flex align-items-center gap-3">
                        <iconify-icon icon="mdi:account-star" class="fs-2"></iconify-icon>
                        <div>
                            <h5 class="mb-0 text-white">1. Admin Role</h5>
                            <small class="text-white-50">System Administrator - Full Access</small>
                        </div>
                    </div>
                </div>
                <div class="card-body p-24">
                    <div class="row">
                        <div class="col-md-6 mb-16">
                            <h6 class="fw-semibold text-primary mb-12">✅ What Admin Can Do:</h6>
                            <ul class="list-unstyled">
                                <li class="mb-8 d-flex align-items-start gap-2">
                                    <iconify-icon icon="mdi:check-circle" class="text-success mt-1"></iconify-icon>
                                    <div>
                                        <strong>Add RM Head:</strong> Create Resource Manager Head accounts
                                    </div>
                                </li>
                                <li class="mb-8 d-flex align-items-start gap-2">
                                    <iconify-icon icon="mdi:check-circle" class="text-success mt-1"></iconify-icon>
                                    <div>
                                        <strong>Add Project Manager:</strong> Create Project Manager accounts for project management
                                    </div>
                                </li>
                                <li class="mb-8 d-flex align-items-start gap-2">
                                    <iconify-icon icon="mdi:check-circle" class="text-success mt-1"></iconify-icon>
                                    <div>
                                        <strong>Manage Equipments:</strong> Add, edit, and manage equipment inventory
                                    </div>
                                </li>
                                <li class="mb-8 d-flex align-items-start gap-2">
                                    <iconify-icon icon="mdi:check-circle" class="text-success mt-1"></iconify-icon>
                                    <div>
                                        <strong>Manage Services:</strong> Create service categories, parent services, and sub-services
                                    </div>
                                </li>
                                <li class="mb-8 d-flex align-items-start gap-2">
                                    <iconify-icon icon="mdi:check-circle" class="text-success mt-1"></iconify-icon>
                                    <div>
                                        <strong>Manage Staff:</strong> Add staff members with different roles
                                    </div>
                                </li>
                                <li class="mb-8 d-flex align-items-start gap-2">
                                    <iconify-icon icon="mdi:check-circle" class="text-success mt-1"></iconify-icon>
                                    <div>
                                        <strong>Manage Teams:</strong> Create and manage teams
                                    </div>
                                </li>
                                <li class="mb-8 d-flex align-items-start gap-2">
                                    <iconify-icon icon="mdi:check-circle" class="text-success mt-1"></iconify-icon>
                                    <div>
                                        <strong>Manage Projects:</strong> Create, edit, and manage projects
                                    </div>
                                </li>
                                <li class="mb-8 d-flex align-items-start gap-2">
                                    <iconify-icon icon="mdi:check-circle" class="text-success mt-1"></iconify-icon>
                                    <div>
                                        <strong>Manage Sites/Locations:</strong> Add workstations and locations
                                    </div>
                                </li>
                                <li class="mb-8 d-flex align-items-start gap-2">
                                    <iconify-icon icon="mdi:check-circle" class="text-success mt-1"></iconify-icon>
                                    <div>
                                        <strong>Manage Partners:</strong> Add and manage partner companies
                                    </div>
                                </li>
                            </ul>
                        </div>
                        <div class="col-md-6 mb-16">
                            <h6 class="fw-semibold text-primary mb-12">🔄 Admin Workflow:</h6>
                            <div class="bg-light p-16 radius-8">
                                <ol class="mb-0">
                                    <li class="mb-8">Login as Admin</li>
                                    <li class="mb-8">Go to <strong>Resource → Staff</strong></li>
                                    <li class="mb-8">Click <strong>"Add New Staff Member"</strong></li>
                                    <li class="mb-8">Select Role: <strong>"RM Head"</strong> or <strong>"Project Manager"</strong></li>
                                    <li class="mb-8">Fill in details and create account</li>
                                    <li class="mb-8">Setup <strong>Equipments</strong> and <strong>Services</strong></li>
                                    <li class="mb-8">Create <strong>Projects</strong> and assign <strong>Project Manager</strong></li>
                                </ol>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>

        {{-- RM Head Role --}}
        <div class="mb-24">
            <div class="card border-0 shadow-sm radius-12 mb-16">
                <div class="card-header bg-info text-white py-16 px-24 radius-12-top">
                    <div class="d-flex align-items-center gap-3">
                        <iconify-icon icon="mdi:account-supervisor" class="fs-2"></iconify-icon>
                        <div>
                            <h5 class="mb-0 text-white">2. RM Head (Resource Manager Head)</h5>
                            <small class="text-white-50">Manages Resource Managers and Teams</small>
                        </div>
                    </div>
                </div>
                <div class="card-body p-24">
                    <div class="row">
                        <div class="col-md-6 mb-16">
                            <h6 class="fw-semibold text-primary mb-12">✅ What RM Head Can Do:</h6>
                            <ul class="list-unstyled">
                                <li class="mb-8 d-flex align-items-start gap-2">
                                    <iconify-icon icon="mdi:check-circle" class="text-success mt-1"></iconify-icon>
                                    <div>
                                        <strong>Add Resource Managers:</strong> Create Resource Manager accounts
                                    </div>
                                </li>
                                <li class="mb-8 d-flex align-items-start gap-2">
                                    <iconify-icon icon="mdi:check-circle" class="text-success mt-1"></iconify-icon>
                                    <div>
                                        <strong>Manage Teams:</strong> Create teams and assign Resource Managers to teams
                                    </div>
                                </li>
                                <li class="mb-8 d-flex align-items-start gap-2">
                                    <iconify-icon icon="mdi:check-circle" class="text-success mt-1"></iconify-icon>
                                    <div>
                                        <strong>View All Resources:</strong> See all staff members across all teams
                                    </div>
                                </li>
                                <li class="mb-8 d-flex align-items-start gap-2">
                                    <iconify-icon icon="mdi:check-circle" class="text-success mt-1"></iconify-icon>
                                    <div>
                                        <strong>View Projects:</strong> Monitor all projects in the system
                                    </div>
                                </li>
                                <li class="mb-8 d-flex align-items-start gap-2">
                                    <iconify-icon icon="mdi:check-circle" class="text-success mt-1"></iconify-icon>
                                    <div>
                                        <strong>Oversee Resource Allocation:</strong> High-level view of resource management
                                    </div>
                                </li>
                            </ul>
                        </div>
                        <div class="col-md-6 mb-16">
                            <h6 class="fw-semibold text-primary mb-12">🔄 RM Head Workflow:</h6>
                            <div class="bg-light p-16 radius-8">
                                <ol class="mb-0">
                                    <li class="mb-8">Login as RM Head</li>
                                    <li class="mb-8">Go to <strong>Resource Managers</strong></li>
                                    <li class="mb-8">Click <strong>"Add Resource Manager"</strong></li>
                                    <li class="mb-8">Fill Resource Manager details and create</li>
                                    <li class="mb-8">Go to <strong>Teams</strong></li>
                                    <li class="mb-8">Create new <strong>Team</strong> and assign a <strong>Resource Manager</strong> to it</li>
                                    <li class="mb-8">View <strong>All Resources</strong> to see all staff</li>
                                    <li class="mb-8">Monitor <strong>Projects</strong> for resource needs</li>
                                </ol>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>

        {{-- Resource Manager Role --}}
        <div class="mb-24">
            <div class="card border-0 shadow-sm radius-12 mb-16">
                <div class="card-header bg-success text-white py-16 px-24 radius-12-top">
                    <div class="d-flex align-items-center gap-3">
                        <iconify-icon icon="mdi:account-tie" class="fs-2"></iconify-icon>
                        <div>
                            <h5 class="mb-0 text-white">3. Resource Manager</h5>
                            <small class="text-white-50">Manages Teams and Team Members</small>
                        </div>
                    </div>
                </div>
                <div class="card-body p-24">
                    <div class="row">
                        <div class="col-md-6 mb-16">
                            <h6 class="fw-semibold text-primary mb-12">✅ What Resource Manager Can Do:</h6>
                            <ul class="list-unstyled">
                                <li class="mb-8 d-flex align-items-start gap-2">
                                    <iconify-icon icon="mdi:check-circle" class="text-success mt-1"></iconify-icon>
                                    <div>
                                        <strong>Manage Teams:</strong> Create teams and add team members (Staff/Team role users)
                                    </div>
                                </li>
                                <li class="mb-8 d-flex align-items-start gap-2">
                                    <iconify-icon icon="mdi:check-circle" class="text-success mt-1"></iconify-icon>
                                    <div>
                                        <strong>View Team Members:</strong> See all staff assigned to their teams
                                    </div>
                                </li>
                                <li class="mb-8 d-flex align-items-start gap-2">
                                    <iconify-icon icon="mdi:check-circle" class="text-success mt-1"></iconify-icon>
                                    <div>
                                        <strong>Approve Skills:</strong> Review and approve skills added by team members
                                    </div>
                                </li>
                                <li class="mb-8 d-flex align-items-start gap-2">
                                    <iconify-icon icon="mdi:check-circle" class="text-success mt-1"></iconify-icon>
                                    <div>
                                        <strong>Confirm Projects:</strong> Confirm and finalize projects when resources are available
                                    </div>
                                </li>
                                <li class="mb-8 d-flex align-items-start gap-2">
                                    <iconify-icon icon="mdi:check-circle" class="text-success mt-1"></iconify-icon>
                                    <div>
                                        <strong>View Projects:</strong> See projects assigned to their team members
                                    </div>
                                </li>
                                <li class="mb-8 d-flex align-items-start gap-2">
                                    <iconify-icon icon="mdi:check-circle" class="text-success mt-1"></iconify-icon>
                                    <div>
                                        <strong>Monitor Availability:</strong> Track team member availability and schedules
                                    </div>
                                </li>
                            </ul>
                        </div>
                        <div class="col-md-6 mb-16">
                            <h6 class="fw-semibold text-primary mb-12">🔄 Resource Manager Workflow:</h6>
                            <div class="bg-light p-16 radius-8">
                                <ol class="mb-0">
                                    <li class="mb-8">Login as Resource Manager</li>
                                    <li class="mb-8">Go to <strong>Manage Team → Teams</strong></li>
                                    <li class="mb-8">Create a new <strong>Team</strong> or select existing team</li>
                                    <li class="mb-8">Add <strong>Team Members</strong> (Staff with Team role)</li>
                                    <li class="mb-8">Go to <strong>Manage Team → Staff</strong> to view team members</li>
                                    <li class="mb-8">Review and <strong>Approve Skills</strong> added by team members</li>
                                    <li class="mb-8">Go to <strong>Projects</strong> and click <strong>"Confirm & Finalize"</strong> when resources are available</li>
                                    <li class="mb-8">Monitor project progress and resource utilization</li>
                                </ol>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>

        {{-- Project Manager Role --}}
        <div class="mb-24">
            <div class="card border-0 shadow-sm radius-12 mb-16">
                <div class="card-header bg-warning text-dark py-16 px-24 radius-12-top">
                    <div class="d-flex align-items-center gap-3">
                        <iconify-icon icon="mdi:briefcase-account" class="fs-2"></iconify-icon>
                        <div>
                            <h5 class="mb-0 text-dark">4. Project Manager</h5>
                            <small class="text-dark-50">Creates and Manages Projects</small>
                        </div>
                    </div>
                </div>
                <div class="card-body p-24">
                    <div class="row">
                        <div class="col-md-6 mb-16">
                            <h6 class="fw-semibold text-primary mb-12">✅ What Project Manager Can Do:</h6>
                            <ul class="list-unstyled">
                                <li class="mb-8 d-flex align-items-start gap-2">
                                    <iconify-icon icon="mdi:check-circle" class="text-success mt-1"></iconify-icon>
                                    <div>
                                        <strong>Create Projects:</strong> Create new projects with work plans
                                    </div>
                                </li>
                                <li class="mb-8 d-flex align-items-start gap-2">
                                    <iconify-icon icon="mdi:check-circle" class="text-success mt-1"></iconify-icon>
                                    <div>
                                        <strong>Define Work Plan:</strong> Add tasks with services, equipment, and resource requirements
                                    </div>
                                </li>
                                <li class="mb-8 d-flex align-items-start gap-2">
                                    <iconify-icon icon="mdi:check-circle" class="text-success mt-1"></iconify-icon>
                                    <div>
                                        <strong>Assign Resources:</strong> Assign team members (Staff/Team) to project tasks
                                    </div>
                                </li>
                                <li class="mb-8 d-flex align-items-start gap-2">
                                    <iconify-icon icon="mdi:check-circle" class="text-success mt-1"></iconify-icon>
                                    <div>
                                        <strong>Manage Budget:</strong> Set project budget, margins, and selling price
                                    </div>
                                </li>
                                <li class="mb-8 d-flex align-items-start gap-2">
                                    <iconify-icon icon="mdi:check-circle" class="text-success mt-1"></iconify-icon>
                                    <div>
                                        <strong>Edit Projects:</strong> Update project details, work plans, and assignments
                                    </div>
                                </li>
                                <li class="mb-8 d-flex align-items-start gap-2">
                                    <iconify-icon icon="mdi:check-circle" class="text-success mt-1"></iconify-icon>
                                    <div>
                                        <strong>View Project Status:</strong> Monitor project progress and completion
                                    </div>
                                </li>
                                <li class="mb-8 d-flex align-items-start gap-2">
                                    <iconify-icon icon="mdi:check-circle" class="text-success mt-1"></iconify-icon>
                                    <div>
                                        <strong>Manage Equipments & Services:</strong> Setup equipments and services for projects
                                    </div>
                                </li>
                            </ul>
                        </div>
                        <div class="col-md-6 mb-16">
                            <h6 class="fw-semibold text-primary mb-12">🔄 Project Manager Workflow:</h6>
                            <div class="bg-light p-16 radius-8">
                                <ol class="mb-0">
                                    <li class="mb-8">Login as Project Manager</li>
                                    <li class="mb-8">Setup <strong>Equipments</strong> and <strong>Services</strong> (if needed)</li>
                                    <li class="mb-8">Go to <strong>Projects</strong> and click <strong>"Add New Project"</strong></li>
                                    <li class="mb-8">Fill project details (name, dates, budget)</li>
                                    <li class="mb-8">Select <strong>Service Category</strong> and <strong>Sub-Services</strong></li>
                                    <li class="mb-8">Create <strong>Work Plan</strong> with tasks:
                                        <ul class="mt-2">
                                            <li>Select service for each task</li>
                                            <li>Select required equipment</li>
                                            <li>Assign resources (Staff/Team members)</li>
                                            <li>Set dates and hours</li>
                                        </ul>
                                    </li>
                                    <li class="mb-8">Review <strong>Budget</strong> and adjust margins</li>
                                    <li class="mb-8">Save project - Resource Manager will confirm when resources are available</li>
                                </ol>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>

        {{-- Team Role --}}
        <div class="mb-24">
            <div class="card border-0 shadow-sm radius-12 mb-16">
                <div class="card-header bg-secondary text-white py-16 px-24 radius-12-top">
                    <div class="d-flex align-items-center gap-3">
                        <iconify-icon icon="mdi:account-group" class="fs-2"></iconify-icon>
                        <div>
                            <h5 class="mb-0 text-white">5. Team (Staff Member)</h5>
                            <small class="text-white-50">Team Member - Assigned to Projects</small>
                        </div>
                    </div>
                </div>
                <div class="card-body p-24">
                    <div class="row">
                        <div class="col-md-6 mb-16">
                            <h6 class="fw-semibold text-primary mb-12">✅ What Team Member Can Do:</h6>
                            <ul class="list-unstyled">
                                <li class="mb-8 d-flex align-items-start gap-2">
                                    <iconify-icon icon="mdi:check-circle" class="text-success mt-1"></iconify-icon>
                                    <div>
                                        <strong>View Assigned Projects:</strong> See projects where they are assigned
                                    </div>
                                </li>
                                <li class="mb-8 d-flex align-items-start gap-2">
                                    <iconify-icon icon="mdi:check-circle" class="text-success mt-1"></iconify-icon>
                                    <div>
                                        <strong>View Tasks:</strong> See tasks assigned to them in projects
                                    </div>
                                </li>
                                <li class="mb-8 d-flex align-items-start gap-2">
                                    <iconify-icon icon="mdi:check-circle" class="text-success mt-1"></iconify-icon>
                                    <div>
                                        <strong>Complete Tasks:</strong> Mark tasks as completed when work is done
                                    </div>
                                </li>
                                <li class="mb-8 d-flex align-items-start gap-2">
                                    <iconify-icon icon="mdi:check-circle" class="text-success mt-1"></iconify-icon>
                                    <div>
                                        <strong>Manage Availability:</strong> Set weekly availability schedule
                                    </div>
                                </li>
                                <li class="mb-8 d-flex align-items-start gap-2">
                                    <iconify-icon icon="mdi:check-circle" class="text-success mt-1"></iconify-icon>
                                    <div>
                                        <strong>Add Skills:</strong> Add service and equipment skills (requires Resource Manager approval)
                                    </div>
                                </li>
                                <li class="mb-8 d-flex align-items-start gap-2">
                                    <iconify-icon icon="mdi:check-circle" class="text-success mt-1"></iconify-icon>
                                    <div>
                                        <strong>View Activity Calendar:</strong> See all assigned tasks and availability
                                    </div>
                                </li>
                                <li class="mb-8 d-flex align-items-start gap-2">
                                    <iconify-icon icon="mdi:check-circle" class="text-success mt-1"></iconify-icon>
                                    <div>
                                        <strong>Request Rescheduling:</strong> Request to reschedule tasks if needed
                                    </div>
                                </li>
                            </ul>
                        </div>
                        <div class="col-md-6 mb-16">
                            <h6 class="fw-semibold text-primary mb-12">🔄 Team Member Workflow:</h6>
                            <div class="bg-light p-16 radius-8">
                                <ol class="mb-0">
                                    <li class="mb-8">Login as Team member</li>
                                    <li class="mb-8">Go to <strong>Profile → Skills</strong> to add skills</li>
                                    <li class="mb-8">Wait for <strong>Resource Manager approval</strong> of skills</li>
                                    <li class="mb-8">Go to <strong>Profile → Time Slots</strong> to set availability</li>
                                    <li class="mb-8">Go to <strong>Projects</strong> to see assigned projects</li>
                                    <li class="mb-8">Click on project to view <strong>Task Details</strong></li>
                                    <li class="mb-8">Complete tasks by clicking <strong>"Mark as Completed"</strong></li>
                                    <li class="mb-8">View <strong>Activity Calendar</strong> for schedule overview</li>
                                </ol>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>

        {{-- Complete Flow Diagram --}}
        <div class="mb-24">
            <div class="card border-0 shadow-sm radius-12">
                <div class="card-header bg-gradient text-white py-16 px-24 radius-12-top" style="background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);">
                    <h5 class="mb-0 text-white">🔄 Complete System Flow</h5>
                </div>
                <div class="card-body p-24">
                    <div class="row">
                        <div class="col-12">
                            <div class="timeline-flow">
                                <div class="flow-step mb-20 p-16 border rounded bg-light">
                                    <div class="d-flex align-items-center gap-3 mb-8">
                                        <div class="badge bg-primary fs-6 px-12 py-8">Step 1</div>
                                        <h6 class="mb-0 fw-bold">Admin Setup</h6>
                                    </div>
                                    <p class="mb-0 text-muted">Admin creates RM Head and Project Manager accounts, sets up equipments and services.</p>
                                </div>

                                <div class="text-center mb-20">
                                    <iconify-icon icon="mdi:arrow-down" class="fs-1 text-primary"></iconify-icon>
                                </div>

                                <div class="flow-step mb-20 p-16 border rounded bg-light">
                                    <div class="d-flex align-items-center gap-3 mb-8">
                                        <div class="badge bg-info fs-6 px-12 py-8">Step 2</div>
                                        <h6 class="mb-0 fw-bold">RM Head Creates Resource Managers</h6>
                                    </div>
                                    <p class="mb-0 text-muted">RM Head creates Resource Manager accounts who will manage teams.</p>
                                </div>

                                <div class="text-center mb-20">
                                    <iconify-icon icon="mdi:arrow-down" class="fs-1 text-primary"></iconify-icon>
                                </div>

                                <div class="flow-step mb-20 p-16 border rounded bg-light">
                                    <div class="d-flex align-items-center gap-3 mb-8">
                                        <div class="badge bg-success fs-6 px-12 py-8">Step 3</div>
                                        <h6 class="mb-0 fw-bold">Resource Manager Creates Teams</h6>
                                    </div>
                                    <p class="mb-0 text-muted">Resource Manager creates teams and adds team members (Staff/Team role users).</p>
                                </div>

                                <div class="text-center mb-20">
                                    <iconify-icon icon="mdi:arrow-down" class="fs-1 text-primary"></iconify-icon>
                                </div>

                                <div class="flow-step mb-20 p-16 border rounded bg-light">
                                    <div class="d-flex align-items-center gap-3 mb-8">
                                        <div class="badge bg-warning fs-6 px-12 py-8">Step 4</div>
                                        <h6 class="mb-0 fw-bold">Project Manager Creates Project</h6>
                                    </div>
                                    <p class="mb-0 text-muted">Project Manager creates project, defines work plan with tasks, and assigns resources (team members).</p>
                                </div>

                                <div class="text-center mb-20">
                                    <iconify-icon icon="mdi:arrow-down" class="fs-1 text-primary"></iconify-icon>
                                </div>

                                <div class="flow-step mb-20 p-16 border rounded bg-light">
                                    <div class="d-flex align-items-center gap-3 mb-8">
                                        <div class="badge bg-secondary fs-6 px-12 py-8">Step 5</div>
                                        <h6 class="mb-0 fw-bold">Resource Manager Confirms Project</h6>
                                    </div>
                                    <p class="mb-0 text-muted">Resource Manager reviews project, checks resource availability, and confirms/finalizes the project.</p>
                                </div>

                                <div class="text-center mb-20">
                                    <iconify-icon icon="mdi:arrow-down" class="fs-1 text-primary"></iconify-icon>
                                </div>

                                <div class="flow-step mb-20 p-16 border rounded bg-light">
                                    <div class="d-flex align-items-center gap-3 mb-8">
                                        <div class="badge bg-dark fs-6 px-12 py-8">Step 6</div>
                                        <h6 class="mb-0 fw-bold">Team Members Complete Tasks</h6>
                                    </div>
                                    <p class="mb-0 text-muted">Team members work on assigned tasks and mark them as completed when done.</p>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>

        {{-- Key Features --}}
        <div class="mb-24">
            <div class="card border-0 shadow-sm radius-12">
                <div class="card-header bg-primary text-white py-16 px-24 radius-12-top">
                    <h5 class="mb-0 text-white">⭐ Key Features & Permissions</h5>
                </div>
                <div class="card-body p-24">
                    <div class="row">
                        <div class="col-md-6 mb-16">
                            <h6 class="fw-semibold text-primary mb-12">🔐 Access Control:</h6>
                            <ul class="list-unstyled">
                                <li class="mb-8">• <strong>Admin:</strong> Full system access</li>
                                <li class="mb-8">• <strong>RM Head:</strong> Can see all Resource Managers and Teams</li>
                                <li class="mb-8">• <strong>Resource Manager:</strong> Can only see their own teams and members</li>
                                <li class="mb-8">• <strong>Project Manager:</strong> Can create and manage projects</li>
                                <li class="mb-8">• <strong>Team:</strong> Can only see assigned projects and tasks</li>
                            </ul>
                        </div>
                        <div class="col-md-6 mb-16">
                            <h6 class="fw-semibold text-primary mb-12">📋 Important Notes:</h6>
                            <ul class="list-unstyled">
                                <li class="mb-8">• Skills added by Team members require Resource Manager approval</li>
                                <li class="mb-8">• Projects must be confirmed by Resource Manager before starting</li>
                                <li class="mb-8">• Resource availability is checked when assigning to projects</li>
                                <li class="mb-8">• Team members can set their weekly availability schedule</li>
                                <li class="mb-8">• Project Manager can only assign Project Manager in "Planned" status</li>
                            </ul>
                        </div>
                    </div>
                </div>
            </div>
        </div>

    </div>
</div>

@endsection
