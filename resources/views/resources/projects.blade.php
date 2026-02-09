@extends('layout.layout')

@php
    $title = 'Projects';

    // Keep page JS in a nowdoc to avoid PHP/Blade interpolation issues.
    $script = <<<'HTML'
<script>
// ---------- CORE FUNCTIONS ----------
function generateNumericJobKey() {
  // Generate a numeric job key based on current task count
  const container = document.getElementById('edit-work-plan-tasks');
  const taskCount = container ? container.querySelectorAll('.edit-work-plan-task').length : 0;
  const jobNumber = (taskCount + 1).toString().padStart(3, '0');
  return `Job-${jobNumber}`;
}

function getEditMinDate() {
  // Return today's date as minimum selectable date for edit form
  return new Date().toISOString().split('T')[0];
}

function getEditSuggestedStartDate(taskIndex) {
  // Get suggested start date based on previous task's end date for edit form
  const container = document.getElementById('edit-work-plan-tasks');
  const tasks = container.querySelectorAll('.edit-work-plan-task');
  
  if (taskIndex === 0) {
    // First task - use today's date
    return new Date().toISOString().split('T')[0];
  }
  
  // Get previous task's end date
  const previousTask = tasks[taskIndex - 1];
  if (previousTask) {
    const previousEndDate = previousTask.querySelector('input[name*="[end_date]"]')?.value;
    if (previousEndDate) {
      // Set start date to day after previous task's end date
      const nextDay = new Date(previousEndDate);
      nextDay.setDate(nextDay.getDate() + 1);
      return nextDay.toISOString().split('T')[0];
    }
  }
  
  // Fallback to today's date
  return new Date().toISOString().split('T')[0];
}

function updateEditEndDate(taskIndex) {
  // Calculate end date based on start date and required hours for edit form
  const container = document.getElementById('edit-work-plan-tasks');
  const tasks = container.querySelectorAll('.edit-work-plan-task');
  const currentTask = tasks[taskIndex];
  
  if (!currentTask) return;
  
  const startDateInput = currentTask.querySelector('input[name*="[start_date]"]');
  const endDateInput = currentTask.querySelector('input[name*="[end_date]"]');
  const hoursInput = currentTask.querySelector('input[name*="[required_hours]"]');
  
  if (startDateInput && endDateInput) {
    // Update end date min to be same as start date
    endDateInput.min = startDateInput.value;
    
    if (hoursInput && startDateInput.value && hoursInput.value) {
      const startDate = new Date(startDateInput.value);
      const hours = parseFloat(hoursInput.value);
      
      // Calculate working days (assuming 8 hours per day)
      const workingDays = Math.ceil(hours / 8);
      
      // Calculate end date
      const endDate = new Date(startDate);
      endDate.setDate(endDate.getDate() + workingDays - 1);
      
      endDateInput.value = endDate.toISOString().split('T')[0];
      
      // Update next task's start date if it exists
      updateEditNextTaskStartDate(taskIndex);
    }
  }
}

function updateEditNextTaskStartDate(taskIndex) {
  // Update the start date of the next task based on current task's end date for edit form
  const container = document.getElementById('edit-work-plan-tasks');
  const tasks = container.querySelectorAll('.edit-work-plan-task');
  const currentTask = tasks[taskIndex];
  const nextTask = tasks[taskIndex + 1];
  
  if (!currentTask || !nextTask) return;
  
  const currentEndDate = currentTask.querySelector('input[name*="[end_date]"]')?.value;
  const nextStartDate = nextTask.querySelector('input[name*="[start_date]"]');
  const nextEndDate = nextTask.querySelector('input[name*="[end_date]"]');
  
  if (currentEndDate && nextStartDate) {
    // Set next task's start date to day after current task's end date
    const nextDay = new Date(currentEndDate);
    nextDay.setDate(nextDay.getDate() + 1);
    const nextDayString = nextDay.toISOString().split('T')[0];
    
    nextStartDate.value = nextDayString;
    nextStartDate.min = nextDayString;
    
    // Update next task's end date min to be same as start date
    if (nextEndDate) {
      nextEndDate.min = nextDayString;
    }
    
    // Recursively update subsequent tasks
    updateEditNextTaskStartDate(taskIndex + 1);
  }
}

function toggleServiceSections(form) {
  if (!form) return;
  const serviceId = form.querySelector('select[name="service_id"]')?.value || "";

  // hide all sub-service sections
  form.querySelectorAll("[data-service-section]").forEach(sec => {
    sec.classList.add("d-none");
    sec.removeAttribute("data-active");
  });

  // show the selected service section
  if (serviceId) {
    const active = form.querySelector(`[data-service-section="${serviceId}"]`);
    if (active) {
      active.classList.remove("d-none");
      active.setAttribute("data-active", "1");
    }
  }
}

function addSubService(serviceId) {
  const container = document.getElementById(`sub-services-${serviceId}`);
  if (!container) return;

  const subServiceCount = container.querySelectorAll('.sub-service-item').length;
  const subServiceHtml = `
    <div class="sub-service-item border rounded p-3 mb-3">
      <div class="row">
        <div class="col-md-4">
          <label class="form-label fw-semibold text-primary-light text-sm mb-2">Sub Service Name</label>
          <input type="text" class="form-control" name="sub_services[${serviceId}][${subServiceCount}][name]" placeholder="e.g., Frontend Development">
        </div>
        <div class="col-md-3">
          <label class="form-label fw-semibold text-primary-light text-sm mb-2">Hours</label>
          <input type="number" class="form-control" name="sub_services[${serviceId}][${subServiceCount}][hours]" placeholder="80" min="1">
        </div>
        <div class="col-md-4">
          <label class="form-label fw-semibold text-primary-light text-sm mb-2">Technologies</label>
          <input type="text" class="form-control" name="sub_services[${serviceId}][${subServiceCount}][technologies]" placeholder="e.g., Laravel Blade, Vue.js">
        </div>
        <div class="col-md-1 d-flex align-items-end">
          <button type="button" class="btn btn-danger btn-sm" onclick="removeSubService(this)">
            <iconify-icon icon="mdi:delete"></iconify-icon>
          </button>
        </div>
      </div>
    </div>
  `;

  container.insertAdjacentHTML('beforeend', subServiceHtml);
}

function removeSubService(button) {
  button.closest('.sub-service-item')?.remove();
}

function addEquipment(serviceId) {
  const container = document.getElementById(`equipments-${serviceId}`);
  if (!container) return;

  const equipmentCount = container.querySelectorAll('.equipment-item').length;
  const equipmentHtml = `
    <div class="equipment-item border rounded p-3 mb-3">
      <div class="row">
        <div class="col-md-6">
          <label class="form-label fw-semibold text-primary-light text-sm mb-2">Equipment Name</label>
          <input type="text" class="form-control" name="equipments[${serviceId}][${equipmentCount}][name]" placeholder="e.g., Development Server">
        </div>
        <div class="col-md-3">
          <label class="form-label fw-semibold text-primary-light text-sm mb-2">Quantity</label>
          <input type="number" class="form-control" name="equipments[${serviceId}][${equipmentCount}][quantity]" placeholder="1" min="1">
        </div>
        <div class="col-md-2">
          <label class="form-label fw-semibold text-primary-light text-sm mb-2">Daily Rate</label>
          <input type="number" class="form-control" name="equipments[${serviceId}][${equipmentCount}][daily_rate]" placeholder="50" min="0" step="0.01">
        </div>
        <div class="col-md-1 d-flex align-items-end">
          <button type="button" class="btn btn-danger btn-sm" onclick="removeEquipment(this)">
            <iconify-icon icon="mdi:delete"></iconify-icon>
          </button>
        </div>
      </div>
    </div>
  `;

  container.insertAdjacentHTML('beforeend', equipmentHtml);
}

function removeEquipment(button) {
  button.closest('.equipment-item')?.remove();
}

// ---------- WORK PLAN FUNCTIONS ----------
function addWorkPlanTask() {
  const container = document.getElementById('work-plan-tasks');
  if (!container) return;

  const taskCount = container.querySelectorAll('.work-plan-task').length;
  const taskHtml = `
    <div class="work-plan-task border rounded p-3 mb-3">
      <div class="row">
        <div class="col-md-3">
          <label class="form-label fw-semibold text-primary-light text-sm mb-2">Task Name</label>
          <input type="text" class="form-control" name="work_plan[${taskCount}][task_name]" placeholder="e.g., Project Kick-Off Meeting" required>
        </div>
        <div class="col-md-2">
          <label class="form-label fw-semibold text-primary-light text-sm mb-2">Required Hours</label>
          <input type="number" class="form-control" name="work_plan[${taskCount}][required_hours]" placeholder="8" min="0" step="0.5" required>
        </div>
        <div class="col-md-2">
          <label class="form-label fw-semibold text-primary-light text-sm mb-2">Start Date</label>
          <input type="date" class="form-control" name="work_plan[${taskCount}][start_date]">
        </div>
        <div class="col-md-2">
          <label class="form-label fw-semibold text-primary-light text-sm mb-2">End Date</label>
          <input type="date" class="form-control" name="work_plan[${taskCount}][end_date]">
        </div>
        <div class="col-md-2">
          <label class="form-label fw-semibold text-primary-light text-sm mb-2">Predecessors</label>
          <input type="text" class="form-control" name="work_plan[${taskCount}][predecessors]" placeholder="e.g., 2">
        </div>
        <div class="col-md-1 d-flex align-items-end">
          <button type="button" class="btn btn-danger btn-sm" onclick="removeWorkPlanTask(this)">
            <iconify-icon icon="mdi:delete"></iconify-icon>
          </button>
        </div>
      </div>
      <div class="row mt-2">
        <div class="col-md-2">
          <label class="form-label fw-semibold text-primary-light text-sm mb-2">Job Name</label>
          <input type="text" class="form-control" name="work_plan[${taskCount}][job_name]" placeholder="e.g., Task ${taskCount + 1}" required>
        </div>
        <div class="col-md-10">
          <label class="form-label fw-semibold text-primary-light text-sm mb-2">Notes</label>
          <input type="text" class="form-control" name="work_plan[${taskCount}][notes]" placeholder="Additional task notes...">
        </div>
      </div>
    </div>
  `;

  container.insertAdjacentHTML('beforeend', taskHtml);
}

function removeWorkPlanTask(button) {
  button.closest('.work-plan-task')?.remove();
}

function addEditWorkPlanTask() {
  const container = document.getElementById('edit-work-plan-tasks');
  if (!container) return;

  const taskCount = container.querySelectorAll('.edit-work-plan-task').length;
  const suggestedStartDate = getEditSuggestedStartDate(taskCount);
  
  const taskHtml = `
    <div class="edit-work-plan-task border rounded p-3 mb-3">
      <div class="row">
        <div class="col-md-3">
          <label class="form-label fw-semibold text-primary-light text-sm mb-2">Task Name</label>
          <input type="text" class="form-control" name="work_plan[${taskCount}][task_name]" placeholder="e.g., Project Kick-Off Meeting" required>
        </div>
        <div class="col-md-2">
          <label class="form-label fw-semibold text-primary-light text-sm mb-2">Required Hours</label>
          <input type="number" class="form-control" name="work_plan[${taskCount}][required_hours]" placeholder="8" min="0" step="0.5" required onchange="updateEditEndDate(${taskCount})">
        </div>
        <div class="col-md-2">
          <label class="form-label fw-semibold text-primary-light text-sm mb-2">Start Date</label>
          <input type="date" class="form-control" name="work_plan[${taskCount}][start_date]" value="${suggestedStartDate}" min="${getEditMinDate()}" onchange="updateEditEndDate(${taskCount})">
        </div>
        <div class="col-md-2">
          <label class="form-label fw-semibold text-primary-light text-sm mb-2">End Date</label>
          <input type="date" class="form-control" name="work_plan[${taskCount}][end_date]" min="${suggestedStartDate}" onchange="updateEditNextTaskStartDate(${taskCount})">
        </div>
        <div class="col-md-2">
          <label class="form-label fw-semibold text-primary-light text-sm mb-2">Predecessors</label>
          <input type="text" class="form-control" name="work_plan[${taskCount}][predecessors]" placeholder="e.g., 2">
        </div>
        <div class="col-md-1 d-flex align-items-end">
          <button type="button" class="btn btn-danger btn-sm" onclick="removeEditWorkPlanTask(this)">
            <iconify-icon icon="mdi:delete"></iconify-icon>
          </button>
        </div>
      </div>
      <div class="row mt-2">
        <div class="col-md-2">
          <label class="form-label fw-semibold text-primary-light text-sm mb-2">Job Name</label>
          <input type="text" class="form-control" name="work_plan[${taskCount}][job_name]" value="${generateNumericJobKey()}" readonly style="background-color: #f8f9fa; cursor: not-allowed;">
        </div>
        <div class="col-md-10">
          <label class="form-label fw-semibold text-primary-light text-sm mb-2">Notes</label>
          <input type="text" class="form-control" name="work_plan[${taskCount}][notes]" placeholder="Additional task notes...">
        </div>
      </div>
    </div>
  `;

  container.insertAdjacentHTML('beforeend', taskHtml);
}

function removeEditWorkPlanTask(button) {
  button.closest('.edit-work-plan-task')?.remove();
}

// ---------- WIRING ----------
document.addEventListener("change", (e) => {
  if (e.target.matches('select[name="service_id"]')) {
    const form = e.target.closest("form");
    toggleServiceSections(form);
  }
});

document.addEventListener("DOMContentLoaded", () => {
  const editForm = document.getElementById("editProjectForm");

  if (editForm) toggleServiceSections(editForm);

  // Select All checkbox for the table
  const selectAll = document.getElementById('selectAll');
  if (selectAll) {
    selectAll.addEventListener('change', () => {
      document.querySelectorAll('tbody input[type="checkbox"]').forEach(cb => cb.checked = selectAll.checked);
    });
  }
});

// Ensure correct init when Bootstrap shows a modal
document.addEventListener("shown.bs.modal", (e) => {
  const form = e.target.querySelector("form");
  if (form) toggleServiceSections(form);
});

// ---------- QUOTE GENERATION ----------

function generateQuote(projectId, excludePricing = false) {
  // Show loading state
  const button = event.target.closest('button');
  const originalContent = button.innerHTML;
  button.innerHTML = '<iconify-icon icon="lucide:loader-2" class="animate-spin"></iconify-icon>';
  button.disabled = true;
  
  // Build URL with exclude_pricing parameter
  let url = APP_URL + '/dashboard/projects/' + projectId + '/quote';
  if (excludePricing) {
    url += '?exclude_pricing=1';
  }
  
  // Make API call to generate quote
  fetch(url)
    .then(response => response.json())
    .then(data => {
      if (data.success) {
        // Show success message
        const message = excludePricing 
          ? 'Quote generated successfully (pricing excluded)!' 
          : 'Quote generated successfully!';
        showNotification(message, 'success');
        
        // Open quote download URL in new window
        if (data.download_url) {
          window.open(data.download_url, '_blank');
        }
      } else {
        showNotification(data.message || 'Error generating quote', 'error');
      }
    })
    .catch(error => {
      console.error('Error generating quote:', error);
      showNotification('Error generating quote. Please try again.', 'error');
    })
    .finally(() => {
      // Restore button state
      button.innerHTML = originalContent;
      button.disabled = false;
    });
}

// ---------- NOTIFICATION SYSTEM ----------
function showNotification(message, type = 'info') {
  // Create notification element
  const alertClass = type === 'error' ? 'danger' : (type === 'warning' ? 'warning' : type);
  const iconClass = type === 'error' ? 'danger' : (type === 'success' ? 'success' : (type === 'warning' ? 'warning' : 'info'));
  const iconName = type === 'success' ? 'lucide:check-circle' : (type === 'error' ? 'lucide:x-circle' : (type === 'warning' ? 'lucide:alert-triangle' : 'lucide:info'));
  
  const notification = document.createElement('div');
  notification.className = `alert alert-${alertClass} position-fixed`;
  notification.style.cssText = `
    top: 20px;
    right: 20px;
    z-index: 9999;
    min-width: 300px;
    max-width: 500px;
    box-shadow: 0 4px 12px rgba(0, 0, 0, 0.15);
    border-radius: 8px;
    padding: 16px 20px;
    margin-bottom: 10px;
    animation: slideInRight 0.3s ease-out;
    white-space: pre-line;
  `;
  
  notification.innerHTML = `
    <div class="d-flex align-items-start gap-2">
      <iconify-icon icon="${iconName}" 
                    class="text-${iconClass}" style="font-size: 20px; flex-shrink: 0; margin-top: 2px;"></iconify-icon>
      <div style="flex: 1;">
        <span>${message}</span>
      </div>
      <button type="button" class="btn-close ms-auto" onclick="this.parentElement.parentElement.remove()" style="flex-shrink: 0;"></button>
    </div>
  `;
  
  // Add to page
  document.body.appendChild(notification);
  
  // Auto remove after longer time for warnings (10 seconds) or errors (8 seconds)
  const autoRemoveTime = type === 'warning' ? 10000 : (type === 'error' ? 8000 : 5000);
  setTimeout(() => {
    if (notification.parentElement) {
      notification.style.animation = 'slideOutRight 0.3s ease-in';
      setTimeout(() => notification.remove(), 300);
    }
  }, autoRemoveTime);
}

// Add CSS animations
const style = document.createElement('style');
style.textContent = `
  @keyframes slideInRight {
    from {
      transform: translateX(100%);
      opacity: 0;
    }
    to {
      transform: translateX(0);
      opacity: 1;
    }
  }
  
  @keyframes slideOutRight {
    from {
      transform: translateX(0);
      opacity: 1;
    }
    to {
      transform: translateX(100%);
      opacity: 0;
    }
  }
  
  .animate-spin {
    animation: spin 1s linear infinite;
  }
  
  @keyframes spin {
    from {
      transform: rotate(0deg);
    }
    to {
      transform: rotate(360deg);
    }
  }
`;
document.head.appendChild(style);

// ---------- EDIT MODAL PREFILL ----------
document.addEventListener("click", (e) => {
  const btn = e.target.closest('[data-bs-target="#editProjectModal"][data-update-url]');
  if (!btn) return;

  const form = document.getElementById("editProjectqForm");
  if (!form) return;

  // reset & set action
  form.reset();
  form.action = btn.getAttribute("data-update-url");

  // fill basic fields
  const projectName = btn.getAttribute("data-name") || "";
  const country     = btn.getAttribute("data-country") || "";
  const startDate   = btn.getAttribute("data-start-date") || "";
  const endDate     = btn.getAttribute("data-end-date") || "";
  const budget      = btn.getAttribute("data-budget") || "";
  const status      = btn.getAttribute("data-status") || "planned";
  const workPlan    = btn.getAttribute("data-work-plan") || "";
  const workPlanNotes = btn.getAttribute("data-work-plan-notes") || "";

  const nameField       = form.querySelector("#edit_project_name");
  const countryField    = form.querySelector("#edit_country");
  const startDateField  = form.querySelector("#edit_start_date");
  const endDateField    = form.querySelector("#edit_end_date");
  const budgetField     = form.querySelector("#edit_budget");
  const workPlanNotesField = form.querySelector("#edit_work_plan_notes");

  if (nameField)      nameField.value = projectName;
  if (countryField)   countryField.value = country;
  if (startDateField) startDateField.value = startDate;
  if (endDateField)   endDateField.value = endDate;
  if (budgetField)    budgetField.value = budget;
  if (workPlanNotesField) workPlanNotesField.value = workPlanNotes;

  // set status radio
  const statusField = form.querySelector(`#edit_status_${status}`);
  if (statusField) statusField.checked = true;

  // Load work plan tasks if available
  if (workPlan) {
    try {
      const workPlanData = JSON.parse(workPlan);
      const container = document.getElementById('edit-work-plan-tasks');
      if (container && Array.isArray(workPlanData)) {
        container.innerHTML = '';
        workPlanData.forEach((task, index) => {
          addEditWorkPlanTask();
          const taskElement = container.querySelector(`.edit-work-plan-task:last-child`);
          if (taskElement) {
            taskElement.querySelector('input[name*="[task_name]"]').value = task.task_name || '';
            taskElement.querySelector('input[name*="[required_hours]"]').value = task.required_hours || '';
            taskElement.querySelector('input[name*="[start_date]"]').value = task.start_date || '';
            taskElement.querySelector('input[name*="[end_date]"]').value = task.end_date || '';
            taskElement.querySelector('input[name*="[predecessors]"]').value = task.predecessors || '';
            taskElement.querySelector('input[name*="[job_name]"]').value = task.job_name || `Job-${(index + 1).toString().padStart(3, '0')}`;
            taskElement.querySelector('input[name*="[notes]"]').value = task.notes || '';
          }
        });
      }
    } catch (e) {
      console.error('Error parsing work plan data:', e);
    }
  }
});
</script>
HTML;
@endphp

@push('scripts')
<script>
// Get app URL from environment
const APP_URL = @json(config('app.url'));

// Start Project (for Resource Manager)
window.startProject = function(projectId) {
    if (!confirm('Are you sure you want to start this project?')) {
        return;
    }
    
    fetch(APP_URL + '/dashboard/projects/' + projectId + '/start', {
        method: 'POST',
        headers: {
            'Content-Type': 'application/json',
            'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]').getAttribute('content'),
            'X-Requested-With': 'XMLHttpRequest'
        }
    })
    .then(function(response) {
        return response.json();
    })
    .then(function(data) {
        if (data.success) {
            if (typeof showNotification === 'function') {
                showNotification('Project started successfully!', 'success');
            }
            setTimeout(function() {
                window.location.reload();
            }, 1000);
        } else {
            if (typeof showNotification === 'function') {
                showNotification(data.message || 'Failed to start project', 'error');
            }
        }
    })
    .catch(function(error) {
        console.error('Error:', error);
        if (typeof showNotification === 'function') {
            showNotification('Failed to start project', 'error');
        }
    });
};

// Finish Project (Mark as Completed)
window.finishProject = function(projectId) {
    if (!confirm('Are you sure you want to mark this project as finished?')) {
        return;
    }
    
    fetch(APP_URL + '/dashboard/projects/' + projectId + '/finish', {
        method: 'POST',
        headers: {
            'Content-Type': 'application/json',
            'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]').getAttribute('content'),
            'X-Requested-With': 'XMLHttpRequest'
        }
    })
    .then(function(response) {
        return response.json();
    })
    .then(function(data) {
        if (data.success) {
            if (typeof showNotification === 'function') {
                showNotification('Project marked as finished successfully!', 'success');
            }
            setTimeout(function() {
                window.location.reload();
            }, 1000);
        } else {
            if (typeof showNotification === 'function') {
                showNotification(data.message || 'Failed to mark project as finished', 'error');
            }
        }
    })
    .catch(function(error) {
        console.error('Error:', error);
        if (typeof showNotification === 'function') {
            showNotification('Failed to mark project as finished', 'error');
        }
    });
};

// Confirm & Finalize Project (for Resource Manager) - Step by step
window.confirmAndFinalizeProject = function(projectId) {
    // Show modal
    const modal = new bootstrap.Modal(document.getElementById('confirmFinalizeModal'));
    modal.show();
    
    // Reset modal state
    document.getElementById('tasksProgressList').innerHTML = '';
    document.getElementById('finalConfirmation').style.display = 'none';
    document.getElementById('finalizeBtn').style.display = 'none';
    document.getElementById('closeModalBtn').style.display = 'none';
    document.getElementById('cancelBtn').style.display = 'block';
    document.getElementById('mainSpinner').style.display = 'block';
    
    // Store project ID for finalization
    window.currentProjectId = projectId;
    
    // Get project work plan to check tasks
    fetch(APP_URL + '/dashboard/projects/' + projectId + '/work-plan', {
        method: 'GET',
        headers: {
            'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]').getAttribute('content'),
            'X-Requested-With': 'XMLHttpRequest'
        }
    })
    .then(response => response.json())
    .then(data => {
        if (data.success && data.project && data.project.work_plan) {
            checkTasksStepByStep(projectId, data.project.work_plan, 0);
        } else {
            showError('No work plan found for this project.');
        }
    })
    .catch(error => {
        console.error('Error:', error);
        showError('Failed to load project data.');
    });
};

// Check tasks step by step
function checkTasksStepByStep(projectId, workPlan, currentIndex) {
    const tasks = Array.isArray(workPlan) ? workPlan : [];
    const totalTasks = tasks.length;
    
    // Hide main spinner and "Checking resource availability..." message when first task starts
    if (currentIndex === 0) {
        const mainSpinnerContainer = document.querySelector('#progressContainer > .text-center.mb-24');
        if (mainSpinnerContainer) {
            mainSpinnerContainer.style.display = 'none';
        }
    }
    
    if (currentIndex >= totalTasks) {
        // All tasks checked - show final confirmation
        document.getElementById('mainSpinner').style.display = 'none';
        document.getElementById('finalConfirmation').style.display = 'block';
        document.getElementById('finalizeBtn').style.display = 'block';
        return;
    }
    
    const task = tasks[currentIndex];
    const taskName = task.task_name || 'Task ' + (currentIndex + 1);
    
    // Add task to progress list
    const progressList = document.getElementById('tasksProgressList');
    const taskItem = document.createElement('div');
    taskItem.className = 'd-flex align-items-center gap-16 mb-16 p-16 border rounded';
    taskItem.id = 'task-item-' + currentIndex;
    taskItem.innerHTML = `
        <div class="spinner-border spinner-border-sm text-primary" role="status" id="task-spinner-${currentIndex}">
            <span class="visually-hidden">Loading...</span>
        </div>
        <div class="flex-grow-1">
            <div class="fw-semibold">Task ${currentIndex + 1}: ${taskName}</div>
            <small class="text-muted" id="task-status-${currentIndex}">Checking availability...</small>
        </div>
    `;
    progressList.appendChild(taskItem);
    
    // Check task availability
    fetch(APP_URL + '/dashboard/projects/' + projectId + '/check-task-availability', {
        method: 'POST',
        headers: {
            'Content-Type': 'application/json',
            'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]').getAttribute('content'),
            'X-Requested-With': 'XMLHttpRequest'
        },
        body: JSON.stringify({
            task_index: currentIndex
        })
    })
    .then(response => response.json())
    .then(data => {
        const taskItemEl = document.getElementById('task-item-' + currentIndex);
        const taskSpinner = document.getElementById('task-spinner-' + currentIndex);
        const taskStatus = document.getElementById('task-status-' + currentIndex);
        
        if (data.success && data.is_available) {
            // Check if this task is managed by other Resource Manager
            if (data.skip_check && data.not_managed_by_you) {
                // Task assigned to other Resource Manager - skip silently
                taskSpinner.className = 'text-info';
                taskSpinner.innerHTML = '<iconify-icon icon="lucide:skip-forward" style="font-size: 24px;"></iconify-icon>';
                taskStatus.className = 'text-info';
                taskStatus.innerHTML = '<strong>⏭ Skipped</strong> - ' + (data.message || 'Task assigned to other Resource Manager\'s resources. Will be confirmed separately.');
                taskItemEl.classList.add('border-info', 'bg-light-info');
                
                // Check next task after a short delay
                setTimeout(function() {
                    checkTasksStepByStep(projectId, workPlan, currentIndex + 1);
                }, 500);
            } else {
                // Task confirmed for this Resource Manager's team
                taskSpinner.className = 'text-success';
                taskSpinner.innerHTML = '<iconify-icon icon="lucide:check-circle" style="font-size: 24px;"></iconify-icon>';
                taskStatus.className = 'text-success';
                taskStatus.innerHTML = '<strong>✓ Confirmed</strong> - ' + (data.user_name || 'Resource') + ' is available';
                taskItemEl.classList.add('border-success', 'bg-light-success');
                
                // Check next task after a short delay
                setTimeout(function() {
                    checkTasksStepByStep(projectId, workPlan, currentIndex + 1);
                }, 500);
            }
        } else {
            // Task failed
            taskSpinner.className = 'text-danger';
            taskSpinner.innerHTML = '<iconify-icon icon="lucide:x-circle" style="font-size: 24px;"></iconify-icon>';
            taskStatus.className = 'text-danger';
            
            let errorText = '<strong>✗ Not Available</strong> - ' + (data.reason || data.message || 'Resource unavailable');
            
            // Add next availability date if available
            if (data.next_availability_date) {
                try {
                    const dateObj = new Date(data.next_availability_date);
                    const formattedDate = dateObj.toLocaleDateString('en-US', { 
                        year: 'numeric', 
                        month: 'short', 
                        day: 'numeric' 
                    });
                    errorText += '<br><small class="text-danger mt-1"><strong>Next Available: ' + formattedDate + '</strong></small>';
                } catch (e) {
                    errorText += '<br><small class="text-danger mt-1"><strong>Next Available: ' + data.next_availability_date + '</strong></small>';
                }
            }
            
            taskStatus.innerHTML = errorText;
            taskItemEl.classList.add('border-danger', 'bg-light-danger');
            
            // Show error and stop
            document.getElementById('mainSpinner').style.display = 'none';
            document.getElementById('finalConfirmation').style.display = 'none';
            document.getElementById('finalizeBtn').style.display = 'none';
            document.getElementById('closeModalBtn').style.display = 'block';
            
            // Show error message
            const errorDiv = document.createElement('div');
            errorDiv.className = 'alert alert-danger mt-20';
            errorDiv.innerHTML = '<strong>Error:</strong> ' + (data.reason || data.message || 'Some resources are not available. Please reassign them before confirming.');
            progressList.appendChild(errorDiv);
        }
    })
    .catch(error => {
        console.error('Error checking task:', error);
        const taskItemEl = document.getElementById('task-item-' + currentIndex);
        const taskSpinner = document.getElementById('task-spinner-' + currentIndex);
        const taskStatus = document.getElementById('task-status-' + currentIndex);
        
        taskSpinner.className = 'text-danger';
        taskSpinner.innerHTML = '<iconify-icon icon="lucide:x-circle" style="font-size: 24px;"></iconify-icon>';
        taskStatus.className = 'text-danger';
        taskStatus.innerHTML = '<strong>✗ Error</strong> - Failed to check availability';
        taskItemEl.classList.add('border-danger', 'bg-light-danger');
        
        document.getElementById('mainSpinner').style.display = 'none';
        document.getElementById('closeModalBtn').style.display = 'block';
    });
}

// Proceed with finalization
function proceedWithFinalization() {
    const projectId = window.currentProjectId;
    if (!projectId) {
        showError('Project ID not found.');
        return;
    }
    
    // Disable button
    const finalizeBtn = document.getElementById('finalizeBtn');
    finalizeBtn.disabled = true;
    finalizeBtn.innerHTML = '<span class="spinner-border spinner-border-sm me-2"></span>Finalizing...';
    
    // Finalize project
    fetch(APP_URL + '/dashboard/projects/' + projectId + '/start', {
        method: 'POST',
        headers: {
            'Content-Type': 'application/json',
            'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]').getAttribute('content'),
            'X-Requested-With': 'XMLHttpRequest'
        }
    })
    .then(response => response.json())
    .then(data => {
        if (data.success) {
            // Show success message
            const progressList = document.getElementById('tasksProgressList');
            const successDiv = document.createElement('div');
            successDiv.className = 'alert alert-success mt-20';
            successDiv.innerHTML = '<strong>✓ Success!</strong> ' + (data.message || 'Project confirmed and finalized successfully!');
            progressList.appendChild(successDiv);
            
            // Hide buttons and show close button
            document.getElementById('finalizeBtn').style.display = 'none';
            document.getElementById('cancelBtn').style.display = 'none';
            document.getElementById('closeModalBtn').style.display = 'block';
            
            // Reload page after 2 seconds
            setTimeout(function() {
                window.location.reload();
            }, 2000);
        } else {
            showError(data.message || 'Failed to finalize project.');
            finalizeBtn.disabled = false;
            finalizeBtn.innerHTML = '<iconify-icon icon="lucide:check-circle"></iconify-icon> Finalize Project';
        }
    })
    .catch(error => {
        console.error('Error:', error);
        showError('An error occurred while finalizing the project.');
        finalizeBtn.disabled = false;
        finalizeBtn.innerHTML = '<iconify-icon icon="lucide:check-circle"></iconify-icon> Finalize Project';
    });
}

// Show error
function showError(message) {
    const progressList = document.getElementById('tasksProgressList');
    const errorDiv = document.createElement('div');
    errorDiv.className = 'alert alert-danger mt-20';
    errorDiv.innerHTML = '<strong>Error:</strong> ' + message;
    progressList.appendChild(errorDiv);
    document.getElementById('mainSpinner').style.display = 'none';
    document.getElementById('closeModalBtn').style.display = 'block';
}
</script>
@endpush

@section('content')
<div class="card h-100 p-0 radius-12">

  {{-- Header --}}
  <div class="card-header border-bottom bg-base py-16 px-24 d-flex align-items-center flex-wrap gap-3 justify-content-between">
    <div class="d-flex align-items-center flex-wrap gap-3">
      <div class="d-flex align-items-center" style="gap: 0;">
        <form class="navbar-search" method="GET" action="{{ route('projects.index') }}" id="searchForm">
          <input type="text" class="bg-base h-40-px w-auto" name="q" value="{{ request('q') }}" placeholder="Search projects">
          <iconify-icon icon="ion:search-outline" class="icon"></iconify-icon>
        </form>
        <button type="submit" form="searchForm" class="btn btn-sm btn-primary d-flex align-items-center justify-content-center" style="width: 40px; height: 40px; margin-left: -1px;" title="Search">
          <iconify-icon icon="ion:search-outline" class="icon"></iconify-icon>
        </button>
      </div>
      <a href="{{ route('projects.index') }}" class="btn btn-sm btn-outline-secondary d-flex align-items-center gap-1" style="width: auto; height: 40px;" title="Clear Filter">
        <iconify-icon icon="mdi:filter-off" class="icon"></iconify-icon>
        <span>Clear Filter</span>
      </a>
      
      {{-- Project Manager Filter - Only for Admin, RM, RM Head, and PM Head - NOT for Project Managers --}}
      @if(auth()->user()->hasRole('admin') || auth()->user()->hasRole('Resource Manager') || auth()->user()->hasRole('RM Head') || auth()->user()->hasRole('Project Manager Head'))
      <form method="GET" action="{{ route('projects.index') }}" class="d-flex align-items-center gap-2">
        @if(request('q'))
          <input type="hidden" name="q" value="{{ request('q') }}">
        @endif
        <select name="project_manager_id" class="form-select form-select-sm h-40-px" onchange="this.form.submit()" style="min-width: 200px;">
          <option value="">All Project Managers</option>
          @foreach($projectManagers ?? [] as $pm)
            <option value="{{ $pm->id }}" {{ request('project_manager_id') == $pm->id ? 'selected' : '' }}>
              {{ $pm->name }} ({{ $pm->email }})
            </option>
          @endforeach
        </select>
        @if(request('project_manager_id'))
          <a href="{{ route('projects.index', array_filter(['q' => request('q')])) }}" class="btn btn-sm btn-outline-secondary" title="Clear filter">
            <iconify-icon icon="mdi:close"></iconify-icon>
          </a>
        @endif
      </form>
      @endif
    </div>

    <div class="d-flex align-items-center gap-12">
      {{-- Auth User Avatar: image → initials → default --}}
      @php
          $auth = Auth::user();
          $authHasImage = $auth?->profile_image;
          $authInitials = trim((string) ($auth?->initials ?? ''));
      @endphp

      @if ($authHasImage)
        <img
          src="{{ asset('storage/' . $auth->profile_image) }}"
          alt="User image"
          class="w-40-px h-40-px object-fit-cover rounded-circle border border-neutral-200">
      @elseif ($authInitials !== '')
        <div
          class="w-40-px h-40-px rounded-circle d-flex align-items-center justify-content-center bg-primary-100 text-primary-700 fw-semibold border border-neutral-200"
          style="user-select:none;">
          {{ $authInitials }}
        </div>
      @else
        <img
          src="{{ asset('assets/images/user.png') }}"
          alt="Default user"
          class="w-40-px h-40-px object-fit-cover rounded-circle border border-neutral-200">
      @endif
      @if(auth()->user()->hasRole('Project Manager') || (auth()->user()->hasRole('admin') && auth()->user()->type !== 'partner'))
      <a href="{{ route('projects.create') }}" class="btn btn-primary text-sm btn-sm px-12 py-12 radius-8 d-flex align-items-center gap-2">
        <iconify-icon icon="ic:baseline-plus" class="icon text-xl line-height-1"></iconify-icon>
        Add New Project
      </a>
      @endif
    </div>
  </div>

  {{-- Body --}}
  <div class="card-body p-24">
    {{-- Alerts --}}
    @if (session('success'))
      <div class="alert alert-success mb-16">{{ session('success') }}</div>
    @endif
    @if ($errors->any())
      <div class="alert alert-danger mb-16">
        <ul class="mb-0">
          @foreach ($errors->all() as $error)
            <li>{{ $error }}</li>
          @endforeach
        </ul>
      </div>
    @endif

    {{-- Booking Type Color Legend --}}
    <div class="d-flex align-items-center gap-3 mb-16 p-3 bg-light rounded flex-wrap">
      <small class="fw-semibold text-primary-light">Color Indicators:</small>
      <div class="d-flex align-items-center gap-2">
        <span class="d-inline-block bg-info rounded-circle" style="width: 14px; height: 14px; min-width: 14px;"></span>
        <small class="text-muted">Soft Booking (Opportunity, Quote, Negotiation)</small>
      </div>
      <div class="d-flex align-items-center gap-2">
        <span class="d-inline-block bg-danger rounded-circle" style="width: 14px; height: 14px; min-width: 14px;"></span>
        <small class="text-muted">Hard Booking - Probability > 60%</small>
      </div>
      <div class="d-flex align-items-center gap-2">
        <span class="d-inline-block bg-success rounded-circle" style="width: 14px; height: 14px; min-width: 14px;"></span>
        <small class="text-muted">Hard Booking - Close Win</small>
      </div>
    </div>

@isset($projects)
<div class="d-flex flex-column gap-3">
  {{-- List Header --}}
  <div class="d-none d-xl-flex align-items-center px-16 py-8 bg-neutral-50 border border-neutral-200 radius-12 mb-2 text-secondary-light text-xs fw-bold text-uppercase letter-spacing-1">
    <div class="d-flex align-items-center justify-content-center" style="flex: 0 0 40px;">
       <div class="form-check style-check">
        <input class="form-check-input radius-4 border border-neutral-400" type="checkbox" id="checkAll">
      </div>
    </div>
    <div class="col-4 ps-0">Project Details</div>
    <div class="col-1">Priority</div>
    <div class="col-2">Completion</div>
    <div class="col-2">Resources</div>
    <div class="col-1">Status</div>
    <div class="col-auto ms-auto text-end" style="min-width: 100px;">Actions</div>
  </div>

  @forelse($projects as $project)
  @php
    // --- Logic for Priority ---
    // Deriving priority from budget as a visual proxy for demo
    $budget = $project->budget ?? 0;
    $priority = 'Medium';
    $priorityClass = 'bg-warning-focus text-warning-600';
    
    if($budget > 50000) {
        $priority = 'High';
        $priorityClass = 'bg-danger-focus text-danger-600';
    } elseif($budget < 10000) {
        $priority = 'Low';
        $priorityClass = 'bg-success-focus text-success-600';
    }

    // --- Logic for Completion ---
    // Calculate progress based on actual task completion
    $status = $project->status ?? 'planned';
    $progress = 0;
    
    // Get work plan tasks
    $workPlan = $project->work_plan ?? [];
    $totalTasks = 0;
    $completedTasks = 0;
    
    if (is_array($workPlan) && !empty($workPlan)) {
        $totalTasks = count($workPlan);
        
        // Count completed tasks
        foreach ($workPlan as $task) {
            $taskStatus = $task['status'] ?? 'todo';
            if ($taskStatus === 'completed') {
                $completedTasks++;
            }
        }
        
        // Calculate progress percentage
        if ($totalTasks > 0) {
            $progress = round(($completedTasks / $totalTasks) * 100);
        }
    }
    
    // If project status is completed, show 100%
    if ($status === 'completed') {
        $progress = 100;
    } elseif ($status === 'planned' && $totalTasks === 0) {
        // If project is planned but has no tasks yet, show 0%
        $progress = 0;
    } elseif ($status === 'in_progress' && $totalTasks === 0) {
        // If project is in progress but has no tasks, show minimal progress
        $progress = 5;
    }
    
    // Check pending/unassigned
    $hasPending = $project->has_pending_requests ?? false;
    $hasUnassigned = $project->has_unassigned_tasks ?? false;
  @endphp

  <div class="project-card-row card-hover d-flex flex-column flex-xl-row align-items-xl-center p-12 radius-12 bg-white border border-neutral-200 transition-all-300 gap-3 gap-xl-0">
    
    {{-- Checkbox (Desktop) --}}
    <div class="d-none d-xl-flex flex-shrink-0 align-items-center justify-content-center" style="flex: 0 0 40px;">
      <div class="form-check style-check">
        <input class="form-check-input radius-4 border border-neutral-400" type="checkbox" name="ids[]" value="{{ $project->id }}">
      </div>
    </div>

    {{-- Project Info --}}
    <div class="col-xl-4 d-flex align-items-start gap-12 ps-0" style="min-width: 0;">
        <div class="d-flex flex-column" style="min-width: 0;">
             <div class="d-flex align-items-center gap-2 mb-1">
                {{-- Mobile ID & Stage Indicator --}}
                <span class="d-xl-none text-secondary-light text-xs me-2">#{{ ($projects->currentPage() - 1) * $projects->perPage() + $loop->iteration }}</span>
                
                @php
                    $stage = $project->stage ?? null;
                    $stageClass = 'bg-secondary-main';
                    if (in_array($stage, ['opportunity', 'quote', 'negotiation'])) $stageClass = 'bg-info-main';
                    elseif ($stage === 'probability_above_60') $stageClass = 'bg-danger-main';
                    elseif ($stage === 'close_win') $stageClass = 'bg-success-main';
                @endphp
                <span class="w-8-px h-8-px rounded-circle {{ $stageClass }} flex-shrink-0" title="Stage: {{ ucfirst(str_replace('_', ' ', $stage)) }}"></span>
                
                <a href="{{ route('projects.show', $project->id) }}" class="text-primary-900 hover-text-primary fw-bold text-sm text-decoration-none text-truncate">
                    {{ $project->name }}
                </a>
             </div>
             
             <div class="d-flex align-items-center flex-wrap gap-2 text-xs text-secondary-light">
                 <span class="d-flex align-items-center gap-1">
                     <iconify-icon icon="lucide:building-2" class="text-neutral-400"></iconify-icon>
                     {{ $project->company->name ?? 'N/A' }}
                 </span>
                 <span class="text-neutral-300">|</span>
                 <span class="d-flex align-items-center gap-1">
                     <iconify-icon icon="lucide:calendar" class="text-neutral-400"></iconify-icon>
                     {{ $project->end_date ? \Carbon\Carbon::parse($project->end_date)->format('M d, Y') : 'No Deadline' }}
                 </span>
             </div>

             @if($hasPending || $hasUnassigned)
             <div class="d-flex gap-2 mt-2">
                 @if($hasPending)
                    <span class="badge bg-danger-focus text-danger-600 border border-danger-200 py-1 px-4 text-2xs fw-medium rounded-pill">
                        <iconify-icon icon="lucide:alert-circle" class="me-1"></iconify-icon> Pending Req
                    </span>
                 @endif
                 @if($hasUnassigned)
                    <span class="badge bg-warning-focus text-warning-600 border border-warning-200 py-1 px-4 text-2xs fw-medium rounded-pill">
                        <iconify-icon icon="lucide:user-x" class="me-1"></iconify-icon> Unassigned
                    </span>
                 @endif
             </div>
             @endif
        </div>
    </div>

    {{-- Priority --}}
    <div class="col-xl-1 d-flex align-items-center mb-2 mb-xl-0">
        <span class="d-xl-none me-2 text-xs text-secondary-light fw-medium">Priority:</span>
        <span class="badge {{ $priorityClass }} border border-transparent radius-4 px-8 py-2 text-xs fw-semibold" style="font-size: 0.7rem;">
            {{ $priority }}
        </span>
    </div>

    {{-- Completion --}}
    <div class="col-xl-2 pe-xl-4 mb-2 mb-xl-0">
        <div class="d-flex align-items-center justify-content-between mb-1">
            <span class="text-xs fw-medium text-secondary-light" style="font-size: 0.7rem;">Progress</span>
            <span class="text-xs fw-bold text-primary-600" style="font-size: 0.7rem;">{{ $progress }}%</span>
        </div>
        <div class="progress h-4-px bg-neutral-100 radius-pill w-100">
            @php
                $progressBarColor = 'bg-primary-600';
                if($progress == 100) $progressBarColor = 'bg-success-600';
                elseif($progress < 20 && $status == 'in_progress') $progressBarColor = 'bg-warning-500';
            @endphp
            <div class="progress-bar {{ $progressBarColor }} radius-pill" role="progressbar" style="width: {{ $progress }}%" aria-valuenow="{{ $progress }}" aria-valuemin="0" aria-valuemax="100"></div>
        </div>
    </div>

    {{-- Resources --}}
    <div class="col-xl-2 d-flex align-items-center gap-3 mb-2 mb-xl-0">
         @if($project->projectManager)
            <div class="d-flex align-items-center gap-2">
                @if($project->projectManager->profile_image)
                    <img src="{{ asset('storage/' . $project->projectManager->profile_image) }}" class="w-24-px h-24-px rounded-circle object-fit-cover border border-white shadow-sm" title="PM: {{ $project->projectManager->name }}">
                @else
                    <div class="w-24-px h-24-px rounded-circle bg-primary-100 text-primary-600 d-flex align-items-center justify-content-center fw-bold border border-white shadow-sm text-xs" title="PM: {{ $project->projectManager->name }}">
                        {{ substr($project->projectManager->name, 0, 1) }}
                    </div>
                @endif
                <div class="d-flex flex-column line-height-1">
                    <span class="text-xs fw-semibold text-primary-900 text-truncate" style="max-width: 100px;">{{ $project->projectManager->name }}</span>
                    <span class="text-2xs text-secondary-light">Manager</span>
                </div>
            </div>
         @else
            <span class="text-secondary-light text-sm fst-italic">Unassigned</span>
         @endif
    </div>

    {{-- Status --}}
    <div class="col-xl-1 mb-2 mb-xl-0">
          @php
             // Check if project is delayed (end date passed and not completed)
             $isProjectDelayed = false;
             if (!empty($project->end_date) && $status !== 'completed') {
                 $endDate = \Carbon\Carbon::parse($project->end_date)->endOfDay();
                 $now = \Carbon\Carbon::now();
                 if ($now->gt($endDate)) {
                     $isProjectDelayed = true;
                 }
             }
             
             // Status display logic
             if ($isProjectDelayed) {
                 $statusText = 'Delayed';
                 $statusBadgeClass = 'bg-danger-focus text-danger-600 border-danger-200';
             } else {
                 $statusText = ucfirst(str_replace('_', ' ', $status));
                 $statusBadgeClass = match($status) {
                   'planned'     => 'bg-neutral-100 text-neutral-600',
                   'in_progress' => 'bg-info-focus text-info-600',
                   'completed'   => 'bg-success-focus text-success-600',
                   default       => 'bg-neutral-100 text-neutral-600',
                 };
             }
          @endphp
          <span class="badge {{ $statusBadgeClass }} radius-4 px-8 py-2 text-xs fw-bold border border-transparent d-inline-flex" style="font-size: 0.7rem;">
              {{ $statusText }}
          </span>
    </div>

    {{-- Actions --}}
    <div class="col-auto ms-auto d-flex align-items-center gap-2 justify-content-end" style="min-width: 100px;">
        <a href="{{ route('projects.show', $project->id) }}"
            class="action-btn w-32-px h-32-px rounded-circle bg-neutral-100 text-neutral-500 d-flex align-items-center justify-content-center hover-bg-primary-600 hover-text-white transition-all-200"
            title="View Details">
            <iconify-icon icon="lucide:chevron-right" class="text-lg"></iconify-icon>
        </a>
        
        <div class="dropdown">
             <button class="action-btn w-32-px h-32-px rounded-circle bg-white border border-neutral-200 text-neutral-500 d-flex align-items-center justify-content-center hover-bg-neutral-50 transition-all-200"
                    type="button" data-bs-toggle="dropdown" aria-expanded="false">
                <iconify-icon icon="lucide:more-horizontal"></iconify-icon>
             </button>
            <ul class="dropdown-menu dropdown-menu-end shadow-lg border-0 radius-8 p-1">
              @php
                    $isCloseWinStage = ($project->stage ?? null) === 'close_win';
                    $isResourceManager = auth()->user()->hasRole('Resource Manager');
                    $isPmOrAdmin = auth()->user()->hasRole('Project Manager') || (auth()->user()->hasRole('admin') && auth()->user()->type !== 'partner');
                    
                    // Check if current Resource Manager has already confirmed
                    $confirmedRMs = $project->confirmed_resource_managers ?? [];
                    $currentRMHasConfirmed = in_array(auth()->id(), $confirmedRMs);
                    
                    // Show Confirm & Finalize button if:
                    // 1. User is Resource Manager
                    // 2. Project is planned OR (in_progress but this RM hasn't confirmed yet)
                    // 3. Current RM hasn't confirmed yet
                    $showConfirmButton = $isResourceManager && 
                                       ($status === 'planned' || ($status === 'in_progress' && !$currentRMHasConfirmed)) &&
                                       !$currentRMHasConfirmed;
              @endphp

              {{-- Edit button logic: Show for Admin, PM, and RM. Hide if close_win stage. Disable if completed status. --}}
              @php
                $canEdit = $isPmOrAdmin || $isResourceManager;
                $hideEdit = $isCloseWinStage;
                $disableEdit = ($status === 'completed');
              @endphp

              @if($canEdit && !$hideEdit)
              <li>
                @if($disableEdit)
                  <span class="dropdown-item radius-4 py-8 px-16 text-sm text-secondary-light opacity-50 cursor-not-allowed d-flex align-items-center gap-2" title="Completed projects cannot be edited">
                      <iconify-icon icon="lucide:edit-3" class="text-base"></iconify-icon> Edit Project
                  </span>
                @else
                  <a href="{{ route('projects.edit', $project->id) }}" class="dropdown-item radius-4 py-8 px-16 text-sm text-secondary-light hover-bg-primary-50 hover-text-primary-600 d-flex align-items-center gap-2">
                      <iconify-icon icon="lucide:edit-3" class="text-base"></iconify-icon> Edit Project
                  </a>
                @endif
              </li>
              @endif

              @if($isPmOrAdmin)
              <li>
                 <form method="POST" action="{{ route('projects.duplicate', $project->id) }}" onsubmit="return confirm('Duplicate this project? This will create a copy with \'Planned\' status.')">
                      @csrf
                      <button type="submit" class="dropdown-item radius-4 py-8 px-16 text-sm text-secondary-light hover-bg-primary-50 hover-text-primary-600 d-flex align-items-center gap-2">
                        <iconify-icon icon="lucide:copy" class="text-base"></iconify-icon> Duplicate Project
                      </button>
                 </form>
              </li>
              @endif
              
              @if($showConfirmButton)
              <li>
                  <button type="button" onclick="confirmAndFinalizeProject({{ $project->id }})" class="dropdown-item radius-4 py-8 px-16 text-sm text-secondary-light hover-bg-success-50 hover-text-success-600 d-flex align-items-center gap-2">
                     <iconify-icon icon="lucide:check-circle" class="text-base"></iconify-icon> Confirm & Finalize
                  </button>
              </li>
              @endif

              @if($status === 'in_progress' && $isPmOrAdmin)
              <li>
                  <button type="button" onclick="finishProject({{ $project->id }})" class="dropdown-item radius-4 py-8 px-16 text-sm text-secondary-light hover-bg-success-50 hover-text-success-600 d-flex align-items-center gap-2">
                     <iconify-icon icon="lucide:check-circle-2" class="text-base"></iconify-icon> Mark as Finish
                  </button>
              </li>
              @endif

              <li>
                 <form method="POST" action="{{ route('projects.destroy', $project->id) }}" onsubmit="return confirm('Delete this project?')">
                      @csrf @method('DELETE')
                      <button type="submit" class="dropdown-item radius-4 py-8 px-16 text-sm text-secondary-light hover-bg-danger-50 hover-text-danger-600 d-flex align-items-center gap-2">
                        <iconify-icon icon="lucide:trash-2" class="text-base"></iconify-icon> Delete
                      </button>
                 </form>
              </li>
            </ul>
        </div>
    </div>

  </div>
  @empty
    <div class="text-center py-60">
        <div class="bg-neutral-50 w-80-px h-80-px rounded-circle d-flex align-items-center justify-content-center mx-auto mb-24">
            <iconify-icon icon="lucide:folder-open" class="text-neutral-400 text-5xl"></iconify-icon>
        </div>
        <h6 class="text-neutral-800 fw-bold mb-12">No Projects Found</h6>
        <p class="text-neutral-500 mb-24">Get started by creating a new project to track your work.</p>
        @if(auth()->user()->hasRole('Project Manager') || (auth()->user()->hasRole('admin') && auth()->user()->type !== 'partner'))
          <a href="{{ route('projects.create') }}" class="btn btn-primary px-24 py-12 radius-8">
             <iconify-icon icon="lucide:plus" class="me-2"></iconify-icon> Create Project
          </a>
        @endif
    </div>
  @endforelse
</div>
@endisset

<style>
/* Additional Styles for New List */
.project-card-row:hover {
    transform: translateY(-2px);
    box-shadow: 0 8px 16px rgba(145, 158, 171, 0.16);
    border-color: transparent !important;
}
.action-btn:hover {
    transform: translateY(-2px);
}
.hover-text-primary:hover {
    color: var(--primary-600) !important;
}
</style>


    <div class="d-flex align-items-center justify-content-between flex-wrap gap-2 mt-24">
      <span>
        Showing
        @if(isset($projects) && $projects->count())
          {{ ($projects->currentPage() - 1) * $projects->perPage() + 1 }}
          to
          {{ ($projects->currentPage() - 1) * $projects->perPage() + $projects->count() }}
          of
          {{ $projects->total() }}
          entries
        @else
          0 entries
        @endif
      </span>
      @if(isset($projects) && method_exists($projects, 'links'))
        <x-pagination :paginator="$projects" />
      @endif
    </div>

  </div>
</div>


{{-- ===================== EDIT PROJECT MODAL ===================== --}}
<div class="modal fade" id="editProjectModal" tabindex="-1" aria-labelledby="editProjectLabel" aria-hidden="true">
  <div class="modal-dialog modal-lg modal-dialog-centered">
    <div class="modal-content radius-16 bg-base">
      <div class="modal-header py-16 px-24 border border-top-0 border-start-0 border-end-0">
        <h1 class="modal-title fs-5" id="editProjectLabel">Edit Project</h1>
        <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
      </div>

      <div class="modal-body p-24">
        <form id="editProjectForm" action="#" method="POST">
          @csrf
          @method('PUT')

          <div class="row">
            <div class="col-md-6 mb-20">
              <label class="form-label fw-semibold text-primary-light text-sm mb-8">Project Name</label>
              <input type="text" class="form-control radius-8" id="edit_project_name" name="name" placeholder="e.g., Website Development">
            </div>

            <div class="col-md-6 mb-20">
              <label class="form-label fw-semibold text-primary-light text-sm mb-8">Country</label>
              <input type="text" class="form-control radius-8" id="edit_country" name="country" placeholder="e.g., United States">
            </div>

            <div class="col-md-4 mb-20">
              <label class="form-label fw-semibold text-primary-light text-sm mb-8">Start Date</label>
              <input type="date" class="form-control radius-8" id="edit_start_date" name="start_date" min="<?php echo date('Y-m-d'); ?>">
            </div>

            <div class="col-md-4 mb-20">
              <label class="form-label fw-semibold text-primary-light text-sm mb-8">End Date</label>
              <input type="date" class="form-control radius-8" id="edit_end_date" name="end_date" min="<?php echo date('Y-m-d'); ?>">
            </div>

            <div class="col-md-4 mb-20">
              <label class="form-label fw-semibold text-primary-light text-sm mb-8">Budget ($)</label>
              <input type="number" class="form-control radius-8" id="edit_budget" name="budget" placeholder="10000" step="0.01" min="0">
            </div>

            {{-- Work Plan --}}
            <div class="col-12 mb-20">
              <h5 class="fw-semibold text-primary-light mb-3">Work Plan</h5>
            </div>

            <div class="col-12 mb-20">
              <div class="border rounded p-3">
                <div class="d-flex justify-content-between align-items-center mb-3">
                  <label class="form-label fw-semibold text-primary-light text-sm mb-0">Project Tasks</label>
                  <button type="button" class="btn btn-primary btn-sm" onclick="addEditWorkPlanTask()">
                    <iconify-icon icon="mdi:plus"></iconify-icon> Add Task
                  </button>
                </div>
                
                <div id="edit-work-plan-tasks">
                  <!-- Tasks will be added dynamically here -->
                </div>
                
                <div class="mt-3">
                  <label class="form-label fw-semibold text-primary-light text-sm mb-8">Work Plan Notes</label>
                  <textarea class="form-control radius-8" id="edit_work_plan_notes" name="work_plan_notes" rows="3" placeholder="Additional notes about the work plan..."></textarea>
                </div>
              </div>
            </div>

            {{-- Status --}}
            <div class="col-12 mb-20">
              <label class="form-label fw-semibold text-primary-light text-sm mb-8">Status</label>
              <div class="d-flex align-items-center flex-wrap gap-28">
                <div class="form-check checked-warning d-flex align-items-center gap-2">
                  <input class="form-check-input" type="radio" name="status" id="edit_status_planned" value="planned">
                  <label class="form-check-label line-height-1 fw-medium text-secondary-light text-sm d-flex align-items-center gap-1" for="edit_status_planned">
                    <span class="w-8-px h-8-px bg-warning-600 rounded-circle"></span> Planned
                  </label>
                </div>
                <div class="form-check checked-info d-flex align-items-center gap-2">
                  <input class="form-check-input" type="radio" name="status" id="edit_status_in_progress" value="in_progress">
                  <label class="form-check-label line-height-1 fw-medium text-secondary-light text-sm d-flex align-items-center gap-1" for="edit_status_in_progress">
                    <span class="w-8-px h-8-px bg-info-600 rounded-circle"></span> In Progress
                  </label>
                </div>
                <div class="form-check checked-success d-flex align-items-center gap-2">
                  <input class="form-check-input" type="radio" name="status" id="edit_status_completed" value="completed">
                  <label class="form-check-label line-height-1 fw-medium text-secondary-light text-sm d-flex align-items-center gap-1" for="edit_status_completed">
                    <span class="w-8-px h-8-px bg-success-600 rounded-circle"></span> Completed
                  </label>
                </div>
              </div>
            </div>

            <div class="d-flex align-items-center justify-content-center gap-3 mt-24">
              <button type="button" class="border border-danger-600 bg-hover-danger-200 text-danger-600 text-md px-40 py-11 radius-8" data-bs-dismiss="modal">Cancel</button>
              <button type="submit" class="btn btn-primary border border-primary-600 text-md px-48 py-12 radius-8">Save Changes</button>
            </div>

          </div>
        </form>
      </div>
    </div>
  </div>
</div>

{{-- ===================== CONFIRM & FINALIZE PROGRESS MODAL ===================== --}}
<div class="modal fade" id="confirmFinalizeModal" tabindex="-1" aria-labelledby="confirmFinalizeLabel" aria-hidden="true" data-bs-backdrop="static" data-bs-keyboard="false">
  <div class="modal-dialog modal-lg modal-dialog-centered">
    <div class="modal-content radius-16 bg-base">
      <div class="modal-header py-16 px-24 border border-top-0 border-start-0 border-end-0">
        <h1 class="modal-title fs-5" id="confirmFinalizeLabel">
          <iconify-icon icon="lucide:check-circle" class="text-success"></iconify-icon>
          Confirm & Finalize Project
        </h1>
        <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close" id="closeModalBtn" style="display: none;"></button>
      </div>

      <div class="modal-body p-24">
        <div id="progressContainer">
          <div class="text-center mb-24">
            <div class="spinner-border text-primary" role="status" id="mainSpinner">
              <span class="visually-hidden">Loading...</span>
            </div>
            <p class="mt-16 text-secondary">Checking resource availability...</p>
          </div>
          
          <div id="tasksProgressList" class="mb-24">
            <!-- Task progress items will be added here -->
          </div>
          
          <div id="finalConfirmation" style="display: none;">
            <div class="alert alert-success mb-20">
              <iconify-icon icon="lucide:check-circle-2" style="font-size: 24px;"></iconify-icon>
              <strong>All tasks confirmed!</strong> All assigned resources are available.
            </div>
            <p class="text-secondary mb-20">Are you sure you want to finalize this project? This will:</p>
            <ul class="list-unstyled mb-20">
              <li class="mb-8">
                <iconify-icon icon="lucide:check" class="text-success"></iconify-icon>
                Set project status to <strong>In Progress</strong>
              </li>
              <li class="mb-8">
                <iconify-icon icon="lucide:check" class="text-success"></iconify-icon>
                Mark project as <strong>Confirmed</strong>
              </li>
              <li class="mb-8">
                <iconify-icon icon="lucide:check" class="text-success"></iconify-icon>
                Update stage to <strong>Close Win</strong>
              </li>
            </ul>
          </div>
        </div>
      </div>

      <div class="modal-footer py-16 px-24 border border-bottom-0 border-start-0 border-end-0">
        <button type="button" class="btn btn-secondary" data-bs-dismiss="modal" id="cancelBtn">Cancel</button>
        <button type="button" class="btn btn-success" id="finalizeBtn" style="display: none;" onclick="proceedWithFinalization()">
          <iconify-icon icon="lucide:check-circle"></iconify-icon>
          Finalize Project
        </button>
      </div>
    </div>
  </div>
</div>
@endsection