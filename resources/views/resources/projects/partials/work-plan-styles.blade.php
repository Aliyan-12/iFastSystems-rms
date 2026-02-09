{{-- Common Work Plan Styles --}}
<style>
/* Equipment checkboxes */
.equipment-checkboxes {
    max-height: 150px;
    overflow-y: auto;
    border: 1px solid #e9ecef;
    border-radius: 6px;
    padding: 8px;
    background-color: #f8f9fa;
}

.equipment-checkboxes .form-check {
    margin-bottom: 4px;
}

.equipment-checkboxes .form-check-input {
    margin-top: 0.2rem;
}

.equipment-checkboxes .form-check-label {
    font-size: 0.875rem;
    margin-left: 0.5rem;
}

/* Assigned users display */
.assigned-users-display {
    max-height: 300px;
    overflow-y: auto;
    border: 1px solid #e9ecef;
    border-radius: 6px;
    padding: 8px;
    background-color: #f8f9fa;
    min-height: 100px;
}

.assigned-users-checkboxes .form-check {
    margin-bottom: 4px;
}

.assigned-users-checkboxes .form-check-input {
    margin-top: 0.2rem;
}

.assigned-users-checkboxes .form-check-label {
    font-size: 0.875rem;
    margin-left: 0.5rem;
}

.assigned-users-checkboxes .form-check {
    border: 1px solid #e9ecef !important;
    border-radius: 6px;
    padding: 8px;
    margin-bottom: 8px;
    background-color: #ffffff;
    transition: all 0.2s ease;
}

.assigned-users-checkboxes .form-check:hover {
    border-color: #007bff !important;
    box-shadow: 0 2px 4px rgba(0, 123, 255, 0.1);
}

.assigned-users-checkboxes .form-check-input:checked+.form-check-label {
    color: #007bff;
}

.assigned-users-checkboxes .badge {
    font-size: 0.75rem;
    padding: 0.25rem 0.5rem;
}

/* User card styling */
.user-card {
    background-color: #ffffff;
    border: 1px solid #e9ecef;
    border-radius: 6px;
    transition: all 0.2s ease;
    margin-bottom: 8px;
    padding: 8px;
}

.user-card:hover {
    border-color: #007bff;
    box-shadow: 0 2px 4px rgba(0, 123, 255, 0.1);
    transform: translateY(-1px);
}

.user-card .form-check-input:checked+.form-check-label {
    color: #007bff;
}

.user-card .form-check-input:checked+.form-check-label .fw-medium {
    color: #007bff;
    font-weight: 600;
}

/* Skill badges container */
.skill-badges-container {
    display: flex;
    flex-wrap: wrap;
    gap: 2px;
    max-height: 60px;
    overflow-y: auto;
}

.skill-badges-container .badge {
    font-size: 0.65rem;
    padding: 0.15rem 0.3rem;
    border-radius: 3px;
    line-height: 1.2;
}

/* User equipment checkboxes */
.user-equipment-checkboxes {
    max-height: 120px;
    overflow-y: auto;
    border: 1px solid #e9ecef;
    border-radius: 4px;
    padding: 6px;
    background-color: #f8f9fa;
    margin-top: 4px;
}

.user-equipment-checkboxes .form-check {
    margin-bottom: 2px;
}

.user-equipment-checkboxes .form-check-input {
    margin-top: 0.1rem;
}

.user-equipment-checkboxes .form-check-label {
    font-size: 0.8rem;
    margin-left: 0.3rem;
}

/* Locked task styles */
.work-plan-task.locked,
.edit-work-plan-task.locked {
    background-color: #f8f9fa;
    border-color: #28a745;
    position: relative;
}

.work-plan-task.locked .task-content,
.edit-work-plan-task.locked .task-content {
    opacity: 0.7;
    pointer-events: none;
}

.work-plan-task.locked .lock-indicator,
.edit-work-plan-task.locked .lock-indicator {
    position: absolute;
    top: 10px;
    right: 10px;
    background-color: #28a745;
    color: white;
    padding: 4px 8px;
    border-radius: 4px;
    font-size: 0.75rem;
    font-weight: bold;
}

.work-plan-task.locked .unlock-btn,
.edit-work-plan-task.locked .unlock-btn {
    position: absolute;
    top: 10px;
    right: 80px;
    background-color: #6c757d;
    color: white;
    border: none;
    padding: 4px 8px;
    border-radius: 4px;
    font-size: 0.75rem;
    cursor: pointer;
}

.work-plan-task.locked .unlock-btn:hover,
.edit-work-plan-task.locked .unlock-btn:hover {
    background-color: #5a6268;
}

/* Nearby resources highlighting */
.user-card.border-success {
    border-color: #28a745 !important;
    background-color: rgba(40, 167, 69, 0.15) !important;
    box-shadow: 0 2px 8px rgba(40, 167, 69, 0.2);
}

.user-card.bg-light-success {
    background-color: rgba(40, 167, 69, 0.1) !important;
}

/* Distance badge highlighting */
.badge.bg-success {
    background-color: #28a745 !important;
    font-weight: 600;
    box-shadow: 0 1px 3px rgba(40, 167, 69, 0.3);
}

.badge.bg-warning {
    background-color: #ffc107 !important;
    font-weight: 600;
    box-shadow: 0 1px 3px rgba(255, 193, 7, 0.3);
}

.badge.bg-info {
    background-color: #17a2b8 !important;
    font-weight: 600;
    box-shadow: 0 1px 3px rgba(23, 162, 184, 0.3);
}

.badge.bg-danger {
    background-color: #dc3545 !important;
    font-weight: 600;
    box-shadow: 0 1px 3px rgba(220, 53, 69, 0.3);
}

.badge.bg-secondary {
    background-color: #6c757d !important;
    font-weight: 600;
    box-shadow: 0 1px 3px rgba(108, 117, 125, 0.3);
}
</style>





