{{-- Common Work Plan JavaScript Functions --}}
<script>
// Base URL from environment
const APP_URL = '{{ config('app.url') }}';

// ============== COMMON UTILITY FUNCTIONS ==============

// Get badge class based on skill level
function getSkillLevelBadgeClass(level) {
    switch (level.toLowerCase()) {
        case 'beginner':
            return 'bg-warning text-dark';
        case 'intermediate':
            return 'bg-info text-white';
        case 'advanced':
            return 'bg-success text-white';
        default:
            return 'bg-secondary text-white';
    }
}

// Calculate distance between two coordinates using Haversine formula
function calculateDistance(lat1, lon1, lat2, lon2) {
    if (!lat1 || !lon1 || !lat2 || !lon2) {
        return null;
    }
    
    const R = 6371; // Earth's radius in kilometers
    const dLat = (lat2 - lat1) * Math.PI / 180;
    const dLon = (lon2 - lon1) * Math.PI / 180;
    const a = 
        Math.sin(dLat/2) * Math.sin(dLat/2) +
        Math.cos(lat1 * Math.PI / 180) * Math.cos(lat2 * Math.PI / 180) * 
        Math.sin(dLon/2) * Math.sin(dLon/2);
    const c = 2 * Math.atan2(Math.sqrt(a), Math.sqrt(1-a));
    const distance = R * c; // Distance in kilometers
    
    return distance;
}

// Get container ID based on form type (create or edit)
function getContainerId() {
    return document.getElementById('work-plan-tasks') ? 'work-plan-tasks' : 'edit-work-plan-tasks';
}

// Get task class name based on form type
function getTaskClassName() {
    return document.getElementById('work-plan-tasks') ? '.work-plan-task' : '.edit-work-plan-task';
}

// Get function prefix based on form type (empty for create, 'Edit' for edit)
function getFunctionPrefix() {
    return document.getElementById('work-plan-tasks') ? '' : 'Edit';
}

// ============== DISPLAY USERS FUNCTIONS ==============

// Display users in the specified container (common function)
function displayUsers(data, container, taskIndex, userType, workstationCountry, workstationCity, isEditForm = false) {
    const prefix = isEditForm ? 'edit_' : '';
    
    // Check if service OR equipment requires multiple resources
    let isMultipleSelection = false;
    
    // Get the current task
    const nearbyContainerId = getContainerId();
    const containerElement = document.getElementById(nearbyContainerId);
    const tasks = containerElement ? containerElement.querySelectorAll(getTaskClassName()) : [];
    const currentTask = tasks[taskIndex];
    
    // Check if service requires multiple resources
    let serviceRequiresMultiple = false;
    if (currentTask) {
        const taskNameSelect = currentTask.querySelector('select[name*="[task_name]"]');
        if (taskNameSelect && taskNameSelect.value) {
            const selectedOption = taskNameSelect.options[taskNameSelect.selectedIndex];
            if (selectedOption) {
                const serviceRequiresMultipleAttr = selectedOption.getAttribute('data-requires-multiple-resources');
                serviceRequiresMultiple = serviceRequiresMultipleAttr === '1' || serviceRequiresMultipleAttr === 'true';
            }
        }
    }
    
    // Check if any selected equipment requires multiple resources
    let equipmentRequiresMultiple = false;
    if (currentTask) {
        const selectedEquipmentCheckboxes = currentTask.querySelectorAll('input[name*="[equipment_ids][]"]:checked');
        selectedEquipmentCheckboxes.forEach(checkbox => {
            // Equipment data is stored in the equipment JSON, need to check from the service's equipment data
            // For now, we'll check if equipment has requires_multiple_resources in the equipment data
            const equipmentId = parseInt(checkbox.value);
            // Get equipment data from service's data-equipment attribute
            const taskNameSelect = currentTask.querySelector('select[name*="[task_name]"]');
            if (taskNameSelect && taskNameSelect.value) {
                const selectedOption = taskNameSelect.options[taskNameSelect.selectedIndex];
                if (selectedOption) {
                    const equipmentDataStr = selectedOption.getAttribute('data-equipment');
                    if (equipmentDataStr) {
                        try {
                            const equipmentData = JSON.parse(equipmentDataStr);
                            const equipment = equipmentData.find(eq => eq.id === equipmentId);
                            if (equipment && (equipment.requires_multiple_resources === true || equipment.requires_multiple_resources === 1)) {
                                equipmentRequiresMultiple = true;
                            }
                        } catch (e) {
                            console.error('Error parsing equipment data:', e);
                        }
                    }
                }
            }
        });
    }
    
    // Use checkboxes if service OR equipment requires multiple resources
    isMultipleSelection = serviceRequiresMultiple || equipmentRequiresMultiple;
    
    const userInputName = isMultipleSelection ? 
        (isEditForm ? `work_plan[${taskIndex}][assigned_user_ids][]` : `work_plan[${taskIndex}][assigned_user_ids][]`) :
        (isEditForm ? `work_plan[${taskIndex}][assigned_user_id]` : `work_plan[${taskIndex}][assigned_user_id]`);
    const inputType = isMultipleSelection ? 'checkbox' : 'radio';
    
    if (data.success && data.users.length > 0) {
        let usersHtml = '<div class="assigned-users-checkboxes">';
        
        // Filter out nearby users if workstation is selected
        let filteredUsers = data.users;
        if (workstationCountry && workstationCity) {
            filteredUsers = data.users.filter(user => 
                !(user.country === workstationCountry && user.city === workstationCity)
            );
        }
        
        filteredUsers.forEach(user => {
            // Get detailed skill information
            const serviceSkills = user.service_skills || [];
            const equipmentSkills = user.equipment_skills || [];
            const allRelevantSkills = user.all_relevant_skills || [];
            const hourlyRate = user.hourly_rate || 'Not set';
            
            // Create skill details
            let skillDetails = '';
            
            // Service skills (always show if available)
            if (serviceSkills.length > 0) {
                serviceSkills.forEach(skill => {
                    const serviceBadgeClass = getSkillLevelBadgeClass(skill.level);
                    skillDetails +=
                        `<span class="badge ${serviceBadgeClass} me-1 mb-1">📋 ${skill.service_name}: ${skill.level}</span>`;
                });
            }
            
            // Equipment skills (show if equipment is selected and user has equipment skills)
            if (equipmentSkills.length > 0) {
                equipmentSkills.forEach(skill => {
                    const equipmentBadgeClass = getSkillLevelBadgeClass(skill.level);
                    skillDetails +=
                        `<span class="badge ${equipmentBadgeClass} me-1 mb-1">⚙️ ${skill.equipment_name}: ${skill.level}</span>`;
                });
            }
            
            // If no skills found, show message
            if (allRelevantSkills.length === 0) {
                skillDetails = '<small class="text-muted">No matching skills found</small>';
            }
            
            // Create skill summary
            let skillSummary = '';
            if (serviceSkills.length > 0 && equipmentSkills.length > 0) {
                skillSummary = '<small class="text-success">✓ Has both service and equipment skills</small>';
            } else if (serviceSkills.length > 0) {
                skillSummary = '<small class="text-primary">✓ Has service skills</small>';
            } else if (equipmentSkills.length > 0) {
                skillSummary = '<small class="text-warning">✓ Has equipment skills</small>';
            }
            
            // Add user type indicator
            const userTypeBadge = userType === 'internal' ?
                '<span class="badge bg-primary text-white me-1">Internal</span>' :
                '<span class="badge bg-info text-white me-1">External</span>';
            
            // Add location indicator (no nearby highlighting here)
            let locationBadge = '';
            if (user.country && user.city) {
                locationBadge = `<span class="badge bg-secondary text-white me-1">📍 ${user.city}, ${user.country}</span>`;
            } else if (user.country) {
                locationBadge = `<span class="badge bg-warning text-dark me-1">📍 ${user.country}</span>`;
            }
            
            const toggleFunction = isEditForm ? 
                `toggleEditUserEquipmentSelection(${taskIndex}, ${user.id}, this.checked)` :
                `toggleUserEquipmentSelection(${taskIndex}, ${user.id}, this.checked)`;
            
            // Check availability
            const isAvailable = user.is_available !== false; // Default to true if not set
            const availabilityMessage = user.availability_message || '';
            const nextAvailabilityDate = user.next_availability_date || null;
            const disabledAttr = !isAvailable ? 'disabled' : '';
            const unavailableClass = !isAvailable ? 'bg-light-danger border-danger' : '';
            
            // Format next availability date for display
            let nextAvailabilityText = '';
            if (!isAvailable && nextAvailabilityDate) {
                try {
                    const dateObj = new Date(nextAvailabilityDate);
                    const formattedDate = dateObj.toLocaleDateString('en-US', { 
                        year: 'numeric', 
                        month: 'short', 
                        day: 'numeric' 
                    });
                    nextAvailabilityText = `<small class="text-danger d-block mt-1"><strong>Next Available: ${formattedDate}</strong></small>`;
                } catch (e) {
                    nextAvailabilityText = `<small class="text-danger d-block mt-1"><strong>Next Available: ${nextAvailabilityDate}</strong></small>`;
                }
            }
            
            const unavailableText = !isAvailable ? `<small class="text-danger d-block mt-1"><strong>${availabilityMessage}</strong></small>${nextAvailabilityText}` : '';
            
            usersHtml += `
                <div class="form-check form-check-sm mb-2 p-2 border rounded user-card ${unavailableClass}" ${!isAvailable ? 'style="opacity: 0.7;"' : ''}>
                    <input class="form-check-input user-checkbox" type="${inputType}" 
                           name="${userInputName}" 
                           value="${user.id}" 
                           id="${prefix}user_${taskIndex}_${user.id}"
                           ${disabledAttr}
                           onchange="${toggleFunction}">
                    <label class="form-check-label text-sm w-100 ${!isAvailable ? 'text-muted' : ''}" for="${prefix}user_${taskIndex}_${user.id}" style="${!isAvailable ? 'cursor: not-allowed;' : ''}">
                        <div class="d-flex justify-content-between align-items-start mb-1">
                            <div class="fw-medium">${user.name} ${userTypeBadge} ${locationBadge}</div>
                            <div class="text-success fw-semibold">${hourlyRate}/hr</div>
                        </div>
                        <div class="mb-1">${skillSummary}</div>
                        <div class="skill-badges-container">
                            ${skillDetails}
                        </div>
                        ${unavailableText}
                        <div class="mt-1" id="${prefix}user-equipment-${taskIndex}-${user.id}" style="display: none;">
                            <small class="text-muted d-block mb-1">Select skills to assign to ${user.name}:</small>
                            <div class="user-equipment-checkboxes" id="${prefix}user-equipment-checkboxes-${taskIndex}-${user.id}">
                                <!-- Skill options will be loaded here -->
                            </div>
                        </div>
                    </label>
                </div>
            `;
        });
        usersHtml += '</div>';
        container.innerHTML = usersHtml;
    } else {
        // No matching resources for this service & equipment selection (internal & external)
        container.innerHTML = `<small class="text-danger fw-semibold">No approved internal or external resources available for this service skill.</small>`;
    }
}

// Clear assigned users display (common function)
function clearAssignedUsers(taskIndex, isEditForm = false) {
    const prefix = isEditForm ? 'edit-' : '';
    
    const internalUsersDisplay = document.getElementById(`${prefix}internal-users-display-${taskIndex}`);
    const externalUsersDisplay = document.getElementById(`${prefix}external-users-display-${taskIndex}`);
    const nearbyUsersDisplay = document.getElementById(`${prefix}nearby-users-display-${taskIndex}`);
    
    if (internalUsersDisplay) {
        internalUsersDisplay.innerHTML =
            '<small class="text-muted">Select service and equipment to see internal users</small>';
    }
    
    if (externalUsersDisplay) {
        externalUsersDisplay.innerHTML =
            '<small class="text-muted">Select service and equipment to see external resources</small>';
    }
    
    if (nearbyUsersDisplay) {
        nearbyUsersDisplay.innerHTML =
            '<small class="text-muted">Select workstation to see nearby resources</small>';
    }
    
    // Reset column visibility
    const internalResourcesCol = document.getElementById(`${prefix}internal-resources-col-${taskIndex}`);
    const externalResourcesCol = document.getElementById(`${prefix}external-resources-col-${taskIndex}`);
    const nearbyResourcesCol = document.getElementById(`${prefix}nearby-resources-col-${taskIndex}`);
    
    if (internalResourcesCol) {
        internalResourcesCol.style.display = 'block';
        internalResourcesCol.className = isEditForm ? 'col-md-6' : 'col-md-6';
    }
    
    if (externalResourcesCol) {
        externalResourcesCol.style.display = 'block';
        externalResourcesCol.className = isEditForm ? 'col-md-6' : 'col-md-6';
    }
    
    if (nearbyResourcesCol) {
        nearbyResourcesCol.style.display = 'none';
    }
}

// ============== LOAD ASSIGNED USERS FUNCTION ==============

// Load assigned users based on selected service and equipment (common function)
// This will be called from create/edit specific files with proper context
function loadAssignedUsersCommon(taskIndex, serviceId, selectedEquipmentIds, jobType, workstationCountry, workstationCity, isEditForm = false) {
    const prefix = isEditForm ? 'edit-' : '';
    
    const internalUsersDisplay = document.getElementById(`${prefix}internal-users-display-${taskIndex}`);
    const externalUsersDisplay = document.getElementById(`${prefix}external-users-display-${taskIndex}`);
    const nearbyUsersDisplay = document.getElementById(`${prefix}nearby-users-display-${taskIndex}`);
    
    if (!internalUsersDisplay || !externalUsersDisplay) {
        console.log('User display containers not found');
        return;
    }
    
    // Show loading state
    internalUsersDisplay.innerHTML = '<small class="text-muted">Loading internal users...</small>';
    externalUsersDisplay.innerHTML = '<small class="text-muted">Loading external resources...</small>';
    if (nearbyUsersDisplay) {
        nearbyUsersDisplay.innerHTML = '<small class="text-muted">Loading nearby resources...</small>';
    }
    
    // Fetch both internal and external users
    Promise.all([
        // Internal users (same company)
        fetch(`${APP_URL}/dashboard/users/with-skills`, {
            method: 'POST',
            headers: {
                'Content-Type': 'application/json',
                'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]').getAttribute('content'),
                'X-Requested-With': 'XMLHttpRequest'
            },
            body: JSON.stringify({
                service_id: serviceId,
                equipment_ids: selectedEquipmentIds,
                user_type: 'internal'
            })
        }),
        // External users (partner companies)
        fetch(`${APP_URL}/dashboard/users/with-skills`, {
            method: 'POST',
            headers: {
                'Content-Type': 'application/json',
                'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]').getAttribute('content'),
                'X-Requested-With': 'XMLHttpRequest'
            },
            body: JSON.stringify({
                service_id: serviceId,
                equipment_ids: selectedEquipmentIds,
                user_type: 'external'
            })
        })
    ])
    .then(responses => Promise.all(responses.map(response => response.json())))
    .then(([internalData, externalData]) => {
        // Display internal users
        displayUsers(internalData, internalUsersDisplay, taskIndex, 'internal', workstationCountry, workstationCity, isEditForm);
        
        // Display external users
        displayUsers(externalData, externalUsersDisplay, taskIndex, 'external', workstationCountry, workstationCity, isEditForm);
        
        // Display nearby users if workstation is selected
        if (nearbyUsersDisplay && workstationCountry && workstationCity) {
            displayNearbyUsers(internalData, externalData, nearbyUsersDisplay, taskIndex, workstationCountry, workstationCity, isEditForm);
        }
        
        // Show/hide columns based on content
        toggleColumnsBasedOnContent(taskIndex, internalData, externalData, workstationCountry, workstationCity, isEditForm);
    })
    .catch(error => {
        console.error('Error loading users:', error);
        internalUsersDisplay.innerHTML = '<small class="text-muted">Error loading internal users</small>';
        externalUsersDisplay.innerHTML = '<small class="text-muted">Error loading external resources</small>';
        if (nearbyUsersDisplay) {
            nearbyUsersDisplay.innerHTML = '<small class="text-muted">Error loading nearby resources</small>';
        }
    });
}

// Display nearby users (filtered from both internal and external)
function displayNearbyUsers(internalData, externalData, container, taskIndex, workstationCountry, workstationCity, isEditForm = false) {
    const prefix = isEditForm ? 'edit_' : '';
    
    // Check if service OR equipment requires multiple resources (same logic as displayUsers)
    let isMultipleSelection = false;
    
    // Get the current task
    const nearbyContainerId = getContainerId();
    const containerElement = document.getElementById(nearbyContainerId);
    const tasks = containerElement ? containerElement.querySelectorAll(getTaskClassName()) : [];
    const currentTask = tasks[taskIndex];
    
    // Check if service requires multiple resources
    let serviceRequiresMultiple = false;
    if (currentTask) {
        const taskNameSelect = currentTask.querySelector('select[name*="[task_name]"]');
        if (taskNameSelect && taskNameSelect.value) {
            const selectedOption = taskNameSelect.options[taskNameSelect.selectedIndex];
            if (selectedOption) {
                const serviceRequiresMultipleAttr = selectedOption.getAttribute('data-requires-multiple-resources');
                serviceRequiresMultiple = serviceRequiresMultipleAttr === '1' || serviceRequiresMultipleAttr === 'true';
            }
        }
    }
    
    // Check if any selected equipment requires multiple resources
    let equipmentRequiresMultiple = false;
    if (currentTask) {
        const selectedEquipmentCheckboxes = currentTask.querySelectorAll('input[name*="[equipment_ids][]"]:checked');
        selectedEquipmentCheckboxes.forEach(checkbox => {
            const equipmentId = parseInt(checkbox.value);
            const taskNameSelect = currentTask.querySelector('select[name*="[task_name]"]');
            if (taskNameSelect && taskNameSelect.value) {
                const selectedOption = taskNameSelect.options[taskNameSelect.selectedIndex];
                if (selectedOption) {
                    const equipmentDataStr = selectedOption.getAttribute('data-equipment');
                    if (equipmentDataStr) {
                        try {
                            const equipmentData = JSON.parse(equipmentDataStr);
                            const equipment = equipmentData.find(eq => eq.id === equipmentId);
                            if (equipment && (equipment.requires_multiple_resources === true || equipment.requires_multiple_resources === 1)) {
                                equipmentRequiresMultiple = true;
                            }
                        } catch (e) {
                            console.error('Error parsing equipment data:', e);
                        }
                    }
                }
            }
        });
    }
    
    // Use checkboxes if service OR equipment requires multiple resources
    isMultipleSelection = serviceRequiresMultiple || equipmentRequiresMultiple;
    
    const userInputName = isMultipleSelection ? 
        (isEditForm ? `work_plan[${taskIndex}][assigned_user_ids][]` : `work_plan[${taskIndex}][assigned_user_ids][]`) :
        (isEditForm ? `work_plan[${taskIndex}][assigned_user_id]` : `work_plan[${taskIndex}][assigned_user_id]`);
    const inputType = isMultipleSelection ? 'checkbox' : 'radio';
    
    if (!workstationCountry || !workstationCity) {
        container.innerHTML = '<small class="text-muted">Select workstation to see nearby resources</small>';
        return;
    }
    
    // Get workstation coordinates from the current task (reuse variables from above)
    let workstationLatitude = null;
    let workstationLongitude = null;
    
    if (currentTask) {
        const workStationSelect = currentTask.querySelector('select[name*="[work_station_id]"]');
        if (workStationSelect && workStationSelect.value) {
            const selectedWorkStationOption = workStationSelect.options[workStationSelect.selectedIndex];
            if (selectedWorkStationOption) {
                workstationLatitude = parseFloat(selectedWorkStationOption.getAttribute('data-latitude'));
                workstationLongitude = parseFloat(selectedWorkStationOption.getAttribute('data-longitude'));
            }
        }
    }
    
    let nearbyUsers = [];
    
    // Filter nearby users from internal data
    if (internalData.success && internalData.users.length > 0) {
        nearbyUsers = nearbyUsers.concat(
            internalData.users.filter(user => 
                user.country === workstationCountry && user.city === workstationCity
            )
        );
    }
    
    // Filter nearby users from external data
    if (externalData.success && externalData.users.length > 0) {
        nearbyUsers = nearbyUsers.concat(
            externalData.users.filter(user => 
                user.country === workstationCountry && user.city === workstationCity
            )
        );
    }
    
    if (nearbyUsers.length > 0) {
        let usersHtml = '<div class="assigned-users-checkboxes">';
        
        // Add nearby indicator
        usersHtml += `
            <div class="alert alert-success alert-sm mb-2" role="alert">
                <small><strong>📍 Nearby Resources:</strong> ${nearbyUsers.length} resources in ${workstationCity}, ${workstationCountry}</small>
            </div>
        `;
        
        nearbyUsers.forEach(user => {
            // Get detailed skill information
            const serviceSkills = user.service_skills || [];
            const equipmentSkills = user.equipment_skills || [];
            const hourlyRate = user.hourly_rate || 'Not set';
            
            // Create skill details
            let skillDetails = '';
            
            if (serviceSkills.length > 0) {
                serviceSkills.forEach(skill => {
                    const serviceBadgeClass = getSkillLevelBadgeClass(skill.level);
                    skillDetails +=
                        `<span class="badge ${serviceBadgeClass} me-1 mb-1">📋 ${skill.service_name}: ${skill.level}</span>`;
                });
            }
            
            if (equipmentSkills.length > 0) {
                equipmentSkills.forEach(skill => {
                    const equipmentBadgeClass = getSkillLevelBadgeClass(skill.level);
                    skillDetails +=
                        `<span class="badge ${equipmentBadgeClass} me-1 mb-1">⚙️ ${skill.equipment_name}: ${skill.level}</span>`;
                });
            }
            
            let skillSummary = '';
            if (serviceSkills.length > 0 && equipmentSkills.length > 0) {
                skillSummary = '<small class="text-success">✓ Has both service and equipment skills</small>';
            } else if (serviceSkills.length > 0) {
                skillSummary = '<small class="text-primary">✓ Has service skills</small>';
            } else if (equipmentSkills.length > 0) {
                skillSummary = '<small class="text-warning">✓ Has equipment skills</small>';
            }
            
            // Determine user type
            const userType = internalData.users.some(u => u.id === user.id) ? 'internal' : 'external';
            const userTypeBadge = userType === 'internal' ?
                '<span class="badge bg-primary text-white me-1">Internal</span>' :
                '<span class="badge bg-info text-white me-1">External</span>';
            
            // Calculate distance between user and workstation
            const distance = calculateDistance(user.latitude, user.longitude, workstationLatitude, workstationLongitude);
            const distanceText = distance ? `${distance.toFixed(1)} km` : 'Distance unknown';
            
            // Determine distance color based on proximity
            let distanceColor = 'bg-secondary';
            if (distance !== null) {
                if (distance <= 5) {
                    distanceColor = 'bg-success';
                } else if (distance <= 15) {
                    distanceColor = 'bg-warning text-dark';
                } else if (distance <= 50) {
                    distanceColor = 'bg-info';
                } else {
                    distanceColor = 'bg-danger';
                }
            }
            
            const locationBadge = `<span class="badge bg-success text-white me-1">📍 ${user.city}, ${user.country}</span> <span class="badge ${distanceColor} me-1">${distanceText}</span>`;
            
            // Check availability for nearby users
            const isAvailable = user.is_available !== false; // Default to true if not set
            const availabilityMessage = user.availability_message || '';
            const nextAvailabilityDate = user.next_availability_date || null;
            const disabledAttr = !isAvailable ? 'disabled' : '';
            const unavailableClass = !isAvailable ? 'bg-light-danger border-danger' : 'border-success bg-light-success';
            
            // Format next availability date for display
            let nextAvailabilityText = '';
            if (!isAvailable && nextAvailabilityDate) {
                try {
                    const dateObj = new Date(nextAvailabilityDate);
                    const formattedDate = dateObj.toLocaleDateString('en-US', { 
                        year: 'numeric', 
                        month: 'short', 
                        day: 'numeric' 
                    });
                    nextAvailabilityText = `<small class="text-danger d-block mt-1"><strong>Next Available: ${formattedDate}</strong></small>`;
                } catch (e) {
                    nextAvailabilityText = `<small class="text-danger d-block mt-1"><strong>Next Available: ${nextAvailabilityDate}</strong></small>`;
                }
            }
            
            const unavailableText = !isAvailable ? `<small class="text-danger d-block mt-1"><strong>${availabilityMessage}</strong></small>${nextAvailabilityText}` : '';
            
            const toggleFunction = isEditForm ? 
                `toggleEditUserEquipmentSelection(${taskIndex}, ${user.id}, this.checked)` :
                `toggleUserEquipmentSelection(${taskIndex}, ${user.id}, this.checked)`;
            
            usersHtml += `
                <div class="form-check form-check-sm mb-2 p-2 border rounded user-card ${unavailableClass}" ${!isAvailable ? 'style="opacity: 0.7;"' : ''}>
                    <input class="form-check-input user-checkbox" type="${inputType}" 
                           name="${userInputName}" 
                           value="${user.id}" 
                           id="${prefix}user_${taskIndex}_${user.id}"
                           ${disabledAttr}
                           onchange="${toggleFunction}">
                    <label class="form-check-label text-sm w-100 ${!isAvailable ? 'text-muted' : ''}" for="${prefix}user_${taskIndex}_${user.id}" style="${!isAvailable ? 'cursor: not-allowed;' : ''}">
                        <div class="d-flex justify-content-between align-items-start mb-1">
                            <div class="fw-medium">${user.name} ${userTypeBadge} ${locationBadge}</div>
                            <div class="text-success fw-semibold">${hourlyRate}/hr</div>
                        </div>
                        <div class="mb-1">${skillSummary}</div>
                        <div class="skill-badges-container">
                            ${skillDetails}
                        </div>
                        ${unavailableText}
                        <div class="mt-1" id="${prefix}user-equipment-${taskIndex}-${user.id}" style="display: none;">
                            <small class="text-muted d-block mb-1">Select skills to assign to ${user.name}:</small>
                            <div class="user-equipment-checkboxes" id="${prefix}user-equipment-checkboxes-${taskIndex}-${user.id}">
                                <!-- Skill options will be loaded here -->
                            </div>
                        </div>
                    </label>
                </div>
            `;
        });
        usersHtml += '</div>';
        container.innerHTML = usersHtml;
    } else {
        container.innerHTML = '<small class="text-muted">No nearby resources found in ' + workstationCity + ', ' + workstationCountry + '</small>';
    }
}

// Toggle columns visibility based on content
function toggleColumnsBasedOnContent(taskIndex, internalData, externalData, workstationCountry, workstationCity, isEditForm = false) {
    const prefix = isEditForm ? 'edit-' : '';
    
    const internalResourcesCol = document.getElementById(`${prefix}internal-resources-col-${taskIndex}`);
    const externalResourcesCol = document.getElementById(`${prefix}external-resources-col-${taskIndex}`);
    const nearbyResourcesCol = document.getElementById(`${prefix}nearby-resources-col-${taskIndex}`);
    
    // Check if internal column has content
    const hasInternalUsers = internalData.success && internalData.users.length > 0;
    let hasFilteredInternalUsers = false;
    
    if (hasInternalUsers) {
        if (workstationCountry && workstationCity) {
            hasFilteredInternalUsers = internalData.users.some(user => 
                !(user.country === workstationCountry && user.city === workstationCity)
            );
        } else {
            hasFilteredInternalUsers = true;
        }
    }
    
    // Check if external column has content
    const hasExternalUsers = externalData.success && externalData.users.length > 0;
    let hasFilteredExternalUsers = false;
    
    if (hasExternalUsers) {
        if (workstationCountry && workstationCity) {
            hasFilteredExternalUsers = externalData.users.some(user => 
                !(user.country === workstationCountry && user.city === workstationCity)
            );
        } else {
            hasFilteredExternalUsers = true;
        }
    }
    
    // Check if nearby column has content
    let hasNearbyUsers = false;
    if (workstationCountry && workstationCity) {
        const nearbyUsers = [];
        
        if (internalData.success && internalData.users.length > 0) {
            nearbyUsers.push(...internalData.users.filter(user => 
                user.country === workstationCountry && user.city === workstationCity
            ));
        }
        
        if (externalData.success && externalData.users.length > 0) {
            nearbyUsers.push(...externalData.users.filter(user => 
                user.country === workstationCountry && user.city === workstationCity
            ));
        }
        
        hasNearbyUsers = nearbyUsers.length > 0;
    }
    
    // If absolutely no users anywhere, keep internal column visible full width for the message
    const noUsersAtAll = !hasInternalUsers && !hasExternalUsers && !hasNearbyUsers;
    if (noUsersAtAll) {
        if (internalResourcesCol) {
            internalResourcesCol.style.display = 'block';
            internalResourcesCol.className = 'col-md-12';
        }
        if (externalResourcesCol) {
            externalResourcesCol.style.display = 'none';
        }
        if (nearbyResourcesCol) {
            nearbyResourcesCol.style.display = 'none';
        }
        return;
    }
    
    // Count visible columns
    const visibleColumns = [];
    if (hasFilteredInternalUsers) visibleColumns.push('internal');
    if (hasFilteredExternalUsers) visibleColumns.push('external');
    if (hasNearbyUsers) visibleColumns.push('nearby');
    
    // Calculate column widths based on visible columns
    let columnWidth = '';
    if (visibleColumns.length === 1) {
        columnWidth = 'col-md-12';
    } else if (visibleColumns.length === 2) {
        columnWidth = 'col-md-6';
    } else if (visibleColumns.length === 3) {
        columnWidth = 'col-md-4';
    }
    
    // Show/hide and resize columns
    if (internalResourcesCol) {
        if (hasFilteredInternalUsers) {
            internalResourcesCol.style.display = 'block';
            internalResourcesCol.className = columnWidth || 'col-md-6';
        } else {
            internalResourcesCol.style.display = 'none';
        }
    }
    
    if (externalResourcesCol) {
        if (hasFilteredExternalUsers) {
            externalResourcesCol.style.display = 'block';
            externalResourcesCol.className = columnWidth || 'col-md-6';
        } else {
            externalResourcesCol.style.display = 'none';
        }
    }
    
    if (nearbyResourcesCol) {
        if (hasNearbyUsers) {
            nearbyResourcesCol.style.display = 'block';
            nearbyResourcesCol.className = columnWidth || 'col-md-4';
        } else {
            nearbyResourcesCol.style.display = 'none';
        }
    }
}

// ============== EQUIPMENT FUNCTIONS ==============

// Update users when equipment selection changes
function updateUsersOnEquipmentChangeCommon(taskIndex, equipments, isEditForm = false) {
    const equipmentContainerId = getContainerId();
    const container = document.getElementById(equipmentContainerId);
    const tasks = container.querySelectorAll(getTaskClassName());
    const currentTask = tasks[taskIndex];
    
    if (!currentTask) return;
    
    // Check if any equipment is actually selected
    const selectedEquipmentCheckboxes = currentTask.querySelectorAll('input[name*="[equipment_ids][]"]:checked');
    
    if (selectedEquipmentCheckboxes.length > 0) {
        // Reload users with selected equipment
        const taskNameSelect = currentTask.querySelector('select[name*="[task_name]"]');
        if (taskNameSelect && taskNameSelect.value) {
            const selectedOption = taskNameSelect.options[taskNameSelect.selectedIndex];
            const serviceId = selectedOption.getAttribute('data-service-id');
            
            if (serviceId) {
                const selectedEquipmentIds = Array.from(selectedEquipmentCheckboxes).map(cb => parseInt(cb.value));
                
                // Get workstation info
                const jobTypeSelect = currentTask.querySelector('select[name*="[job_type]"]');
                const workStationSelect = currentTask.querySelector('select[name*="[work_station_id]"]');
                
                let jobType = 'remote';
                let workstationCountry = null;
                let workstationCity = null;
                
                if (jobTypeSelect) {
                    jobType = jobTypeSelect.value || 'remote';
                }
                
                if (jobType === 'onsite' && workStationSelect && workStationSelect.value) {
                    const selectedWorkStationOption = workStationSelect.options[workStationSelect.selectedIndex];
                    if (selectedWorkStationOption) {
                        workstationCountry = selectedWorkStationOption.getAttribute('data-country');
                        workstationCity = selectedWorkStationOption.getAttribute('data-city');
                    }
                }
                
                // Call the common load function - this needs to be implemented in specific files
                if (isEditForm) {
                    loadEditAssignedUsers(taskIndex, equipments);
                } else {
                    loadAssignedUsers(taskIndex, equipments);
                }
            }
        }
    } else {
        clearAssignedUsers(taskIndex, isEditForm);
    }
}
</script>



