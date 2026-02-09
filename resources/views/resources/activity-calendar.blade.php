@extends('layout.layout')

@php
    $title = 'Activity Calendar';
    $subTitle = 'Upcoming Tasks Calendar';
    $tasksRoute = route('activity-calendar.tasks');
@endphp

@push('scripts')
<script src="{{ asset('assets/js/full-calendar.js') }}"></script>
<script>
$(document).ready(function() {
    // Wait for fullCalendar to be available
    if (typeof $.fn.fullCalendar === 'undefined') {
        console.error('FullCalendar library not loaded. Please ensure full-calendar.js is loaded before this script.');
        return;
    }
    
    // Prevent duplicate initialization
    if ($('#calendar').data('fullCalendar')) {
        $('#calendar').fullCalendar('destroy');
    }
    
    var tasksRouteUrl = '{{ route("activity-calendar.tasks") }}';
    
    var calendar = $('#calendar').fullCalendar({
        header: {
            left: 'prev,next today',
            center: 'title',
            right: 'agendaWeek,month'
        },
        editable: false,
        firstDay: 1, // Monday
        selectable: false,
        defaultView: 'month',
        height: 'auto',
        aspectRatio: 1.8,
        columnFormat: {
            month: 'ddd',
            week: 'ddd M/d',  // Format: Mon 11/15 (lowercase d for day)
            day: 'dddd M/d'   // Format: Monday 11/15
        },
        timeFormat: 'H:mm', // 24-hour format
        slotMinutes: 30,
        titleFormat: 'MMMM YYYY',
        dayNamesShort: ['Sun', 'Mon', 'Tue', 'Wed', 'Thu', 'Fri', 'Sat'],
        eventLimit: false,
        allDayDefault: true,
        dayClick: function (date, allDay, jsEvent, view) {
            // Show tasks for clicked date
            // date is a Date object in FullCalendar v1.6.4
            var formatDate = function(d) {
                var year = d.getFullYear();
                var month = d.getMonth() + 1;
                var day = d.getDate();
                // Pad with leading zeros for compatibility
                month = (month < 10 ? '0' : '') + month;
                day = (day < 10 ? '0' : '') + day;
                return year + '-' + month + '-' + day;
            };
            var clickedDate = formatDate(date);
            showTasksForDate(clickedDate);
        },
        eventClick: function(calEvent, jsEvent, view) {
            if (calEvent && calEvent.url) {
                window.location.href = calEvent.url;
                return false;
            }
        },
        events: function(start, end, callback) {
            // FullCalendar v1.6.4 passes: events(start, end, callback)
            // No timezone parameter in v1.6.4
            
            // Convert Date objects to YYYY-MM-DD format
            var formatDate = function(date) {
                var year = date.getFullYear();
                var month = date.getMonth() + 1;
                var day = date.getDate();
                // Pad with leading zeros for compatibility
                month = (month < 10 ? '0' : '') + month;
                day = (day < 10 ? '0' : '') + day;
                return year + '-' + month + '-' + day;
            };
            
            console.log('Events function called with:', {
                start: start,
                end: end,
                callback_type: typeof callback,
                callback: callback,
                all_args: arguments.length,
                arg0_type: typeof arguments[0],
                arg1_type: typeof arguments[1],
                arg2_type: typeof arguments[2]
            });
            
            $.ajax({
                url: tasksRouteUrl,
                type: 'GET',
                dataType: 'json',
                data: {
                    start: formatDate(start),
                    end: formatDate(end)
                },
                success: function(events) {
                    console.log('=== Activity Calendar Events ===');
                    console.log('Total events loaded:', events.length);
                    console.log('Full events array:', JSON.stringify(events, null, 2));
                    console.log('Events details:');
                    events.forEach(function(event, index) {
                        console.log('Event ' + (index + 1) + ':', {
                            id: event.id,
                            title: event.title,
                            start: event.start,
                            allDay: event.allDay,
                            className: event.className,
                            url: event.url,
                            task_name: event.task_name,
                            project_name: event.project_name
                        });
                    });
                    console.log('=== End Events ===');
                    console.log('About to call callback, type:', typeof callback);
                    if (callback && typeof callback === 'function') {
                        callback(events);
                        console.log('Callback called successfully');
                    } else {
                        console.error('Callback is not a function!', callback);
                        console.error('All arguments:', arguments);
                        console.error('Arguments types:', {
                            arg0: typeof arguments[0],
                            arg1: typeof arguments[1],
                            arg2: typeof arguments[2]
                        });
                    }
                },
                error: function(xhr, status, error) {
                    console.error('Error fetching tasks:', error);
                    console.error('Response:', xhr.responseText);
                    if (callback && typeof callback === 'function') {
                        callback([]);
                    }
                }
            });
        },
        eventRender: function(event, element) {
            // Completely remove event rendering - we only show dots via highlightTaskDates
            // Return false to prevent FullCalendar from rendering the event
            return false;
        },
        eventAfterRender: function(event, element) {
            // Remove any event elements that might have been rendered
            if (element && element.length) {
                element.remove();
            }
            // Trigger highlighting after events render
            setTimeout(function() {
                highlightTaskDates();
            }, 50);
        },
        viewRender: function(view) {
            // Update title with proper year format
            var title = view.title;
            // Replace YYYY with actual year if it's showing as literal
            if (title && title.includes('YYYY')) {
                var now = new Date();
                var currentYear = now.getFullYear();
                // Try to get year from view
                var viewStart = view.start;
                if (viewStart) {
                    var viewDate = new Date(viewStart);
                    currentYear = viewDate.getFullYear();
                }
                title = title.replace('YYYY', currentYear);
                $('.fc-header-title h2').text(title);
            }
            
            // Fix week view column headers to show proper dates
            if (view.name === 'agendaWeek' || view.name === 'week') {
                setTimeout(function() {
                    var weekStart = new Date(view.start);
                    var firstDay = calendar.fullCalendar('option', 'firstDay') || 1;
                    var startDayOfWeek = weekStart.getDay();
                    var offset = (startDayOfWeek - firstDay + 7) % 7;
                    weekStart.setDate(weekStart.getDate() - offset);
                    weekStart.setHours(0, 0, 0, 0);
                    
                    // Update each column header
                    $('table.fc-border-separate thead th.fc-day-header').each(function(index) {
                        if (index === 0 && $(this).hasClass('fc-time')) {
                            return; // Skip time column
                        }
                        
                        var colIndex = index;
                        if ($('table.fc-border-separate thead th.fc-time').length > 0) {
                            colIndex = index - 1; // Adjust if time column exists
                        }
                        
                        var cellDate = new Date(weekStart);
                        cellDate.setDate(weekStart.getDate() + colIndex);
                        
                        // Format: Mon 11/15
                        var dayNames = ['Sun', 'Mon', 'Tue', 'Wed', 'Thu', 'Fri', 'Sat'];
                        var dayName = dayNames[cellDate.getDay()];
                        var month = cellDate.getMonth() + 1;
                        var day = cellDate.getDate();
                        var formattedDate = dayName + ' ' + month + '/' + day;
                        
                        $(this).text(formattedDate);
                    });
                }, 50);
            }
            
            // After calendar renders, highlight task dates
            setTimeout(function() {
                highlightTaskDates();
            }, 100);
        },
        eventAfterAllRender: function() {
            // Remove all event containers and elements
            $('.fc-event-container').remove();
            $('.fc-event').remove();
            // After all events are rendered, highlight task dates
            setTimeout(function() {
                highlightTaskDates();
            }, 100);
        }
    });
    
    function showTasksForDate(date) {
        // This can be expanded to show a modal or sidebar with tasks for that date
        console.log('Tasks for date:', date);
    }
    
    function getTaskColor(className) {
        if (!className) return '#6c757d';
        if (className.includes('task-assigned')) return '#ffc107';
        if (className.includes('task-planned')) return '#ffc107';
        if (className.includes('task-in-progress')) return '#17a2b8';
        if (className.includes('task-completed')) return '#28a745';
        return '#6c757d';
    }
    
    function getTaskBackgroundColor(className) {
        if (!className) return 'rgba(108, 117, 125, 0.15)';
        
        // Priority order: completed > in-progress > assigned > unassigned > planned
        
        // Completed - Green (highest priority)
        if (className.includes('task-completed')) {
            return 'rgba(40, 167, 69, 0.2)';
        }
        
        // In progress - Cyan
        if (className.includes('task-in-progress')) {
            return 'rgba(23, 162, 184, 0.2)';
        }
        
        // Task assigned - Yellow (previously unassigned color)
        if (className.includes('task-assigned')) {
            return 'rgba(255, 193, 7, 0.2)';
        }
        
        // Planned - Gray (default)
        if (className.includes('task-planned')) {
            return 'rgba(108, 117, 125, 0.15)';
        }
        
        // Default fallback
        return 'rgba(108, 117, 125, 0.15)';
    }
    
    function formatDateForComparison(date) {
        var year = date.getFullYear();
        var month = date.getMonth() + 1;
        var day = date.getDate();
        month = (month < 10 ? '0' : '') + month;
        day = (day < 10 ? '0' : '') + day;
        return year + '-' + month + '-' + day;
    }
    
    function highlightTaskDates() {
        // Get current view
        var view = calendar.fullCalendar('getView');
        var viewName = view ? view.name : 'month';
        var viewStart = view && view.start ? new Date(view.start) : new Date();
        
        // Clear previous highlights for all views
        $('.fc-day, .fc-agenda-day, .fc-widget-content').removeClass('has-task task-assigned task-in-progress task-completed task-planned');
        $('.fc-day, .fc-agenda-day, .fc-widget-content').css({
            'background': '',
            'border': '',
            'border-radius': ''
        });
        
        // Get all events from calendar
        var events = calendar.fullCalendar('clientEvents');
        if (!events || events.length === 0) {
            return;
        }
        
        // Group events by task_id to get date ranges
        var taskRanges = {};
        // Also track tasks per date for multiple tasks indicator
        var tasksPerDate = {};
        
        events.forEach(function(event) {
            if (!event.task_id || !event.task_start_date || !event.task_end_date) {
                return;
            }
            
            if (!taskRanges[event.task_id]) {
                taskRanges[event.task_id] = {
                    startDate: event.task_start_date,
                    endDate: event.task_end_date,
                    className: event.className || 'task-assigned',
                    events: []
                };
            }
            taskRanges[event.task_id].events.push(event);
            
            // Track tasks per date
            var startParts = event.task_start_date.split('-');
            var endParts = event.task_end_date.split('-');
            var startDate = new Date(parseInt(startParts[0]), parseInt(startParts[1]) - 1, parseInt(startParts[2]));
            var endDate = new Date(parseInt(endParts[0]), parseInt(endParts[1]) - 1, parseInt(endParts[2]));
            var currentDate = new Date(startDate);
            currentDate.setHours(0, 0, 0, 0);
            endDate.setHours(23, 59, 59, 999);
            
            // Store task info for start date dot
            var startDateStr = formatDateForComparison(startDate);
            if (!tasksPerDate[startDateStr]) {
                tasksPerDate[startDateStr] = [];
            }
            tasksPerDate[startDateStr].push({
                taskId: event.task_id,
                className: event.className || 'task-assigned',
                title: event.title || event.task_name || 'Task',
                projectName: event.project_name || 'Project',
                projectUrl: event.url || event.project_url || '#',
                isStartDate: true
            });
            
            while (currentDate <= endDate) {
                var dateStr = formatDateForComparison(currentDate);
                if (!tasksPerDate[dateStr]) {
                    tasksPerDate[dateStr] = [];
                }
                tasksPerDate[dateStr].push({
                    taskId: event.task_id,
                    className: event.className || 'task-assigned',
                    title: event.title || event.task_name || 'Task',
                    projectName: event.project_name || 'Project',
                    projectUrl: event.url || event.project_url || '#',
                    isStartDate: (dateStr === startDateStr)
                });
                currentDate.setDate(currentDate.getDate() + 1);
                currentDate.setHours(0, 0, 0, 0);
            }
        });
        
        // Highlight each task range
        Object.keys(taskRanges).forEach(function(taskId) {
            var taskRange = taskRanges[taskId];
            // Parse dates properly to avoid timezone issues
            var startParts = taskRange.startDate.split('-');
            var endParts = taskRange.endDate.split('-');
            var startDate = new Date(parseInt(startParts[0]), parseInt(startParts[1]) - 1, parseInt(startParts[2]));
            var endDate = new Date(parseInt(endParts[0]), parseInt(endParts[1]) - 1, parseInt(endParts[2]));
            
            // Get the highest priority className from all events in this range
            var className = taskRange.className;
            var priorityOrder = ['task-completed', 'task-in-progress', 'task-assigned', 'task-planned'];
            var highestPriority = null;
            for (var i = 0; i < priorityOrder.length; i++) {
                if (className.includes(priorityOrder[i])) {
                    highestPriority = priorityOrder[i];
                    break;
                }
            }
            if (!highestPriority) {
                highestPriority = 'task-assigned';
            }
            
            // Iterate through all dates in the range
            var currentDate = new Date(startDate);
            currentDate.setHours(0, 0, 0, 0);
            endDate.setHours(23, 59, 59, 999);
            
            while (currentDate <= endDate) {
                var dateStr = formatDateForComparison(currentDate);
                var $dayCell = findDayCellByDate(dateStr);
                
                if ($dayCell.length > 0) {
                    // For week view, highlight all TDs in the same column
                    if (viewName === 'agendaWeek' || viewName === 'week') {
                        // Method 1: Find column index from header text (most reliable)
                        var targetParts = dateStr.split('-');
                        var targetMonth = parseInt(targetParts[1]);
                        var targetDay = parseInt(targetParts[2]);
                        var colIndex = null;
                        
                        // Find header with matching date
                        $('table.fc-border-separate thead th.fc-day-header').each(function() {
                            var $header = $(this);
                            var headerText = $header.text().trim();
                            var dateMatch = headerText.match(/(\d+)\/(\d+)/);
                            
                            if (dateMatch) {
                                var headerMonth = parseInt(dateMatch[1]);
                                var headerDay = parseInt(dateMatch[2]);
                                
                                if (headerMonth === targetMonth && headerDay === targetDay) {
                                    colIndex = $header.index() - 1;
                                    console.log('Found header match - Date:', dateStr, 'Header:', headerText, 'ColIndex:', colIndex);
                                    return false; // break
                                }
                            }
                        });
                    
                        // Method 2: Calculate column index if header method failed
                        if (colIndex === null) {
                            var weekStart = new Date(viewStart);
                            var firstDay = calendar.fullCalendar('option', 'firstDay') || 1;
                            var startDayOfWeek = weekStart.getDay();
                            var offset = (startDayOfWeek - firstDay + 7) % 7;
                            weekStart.setDate(weekStart.getDate() - offset);
                            weekStart.setHours(0, 0, 0, 0);
                            
                            var targetDateObj = new Date(currentDate);
                            targetDateObj.setHours(0, 0, 0, 0);
                            var daysDiff = Math.floor((targetDateObj - weekStart) / (1000 * 60 * 60 * 24));
                            
                            // Column index: time column is 0, day columns start from 1
                            colIndex = daysDiff;
                            console.log('Calculated ColIndex:', colIndex, 'for date:', dateStr, 'DaysDiff:', daysDiff);
                        }
                        
                        if (colIndex !== null && colIndex >= 0) {
                            console.log('Week view - Highlighting column index:', colIndex, 'for date:', dateStr);
                            
                            // Check if multiple tasks on this date
                            var tasksOnThisDate = tasksPerDate[dateStr] || [];
                            var bgColor = getTaskBackgroundColor(highestPriority);
                            
                            // Highlight all TDs in this column across all rows
                            $('table.fc-border-separate tbody tr').each(function() {
                                var $row = $(this);
                                var $colTd = $row.find('td').eq(colIndex);
                                if ($colTd.length > 0) {
                                    $colTd.addClass('has-task ' + highestPriority);
                                    
                                    // Apply styling based on task count
                                    var existingStyle = $colTd.attr('style') || '';
                                    if (tasksOnThisDate.length > 1) {
                                        // Multiple tasks - use striped pattern
                                        $colTd.addClass('has-multiple-tasks');
                                        $colTd.data('task-count', tasksOnThisDate.length);
                                        
                                        var stripeColor = getTaskBackgroundColor(highestPriority);
                                        var stripeColor2 = 'rgba(108, 117, 125, 0.1)';
                                        if (tasksOnThisDate.length > 1) {
                                            var secondTask = tasksOnThisDate[1];
                                            if (secondTask && secondTask.className) {
                                                stripeColor2 = getTaskBackgroundColor(secondTask.className);
                                            }
                                        }
                                        $colTd.attr('style', existingStyle + ' background: repeating-linear-gradient(45deg, ' + stripeColor + ', ' + stripeColor + ' 10px, ' + stripeColor2 + ' 10px, ' + stripeColor2 + ' 20px) !important; background-color: ' + stripeColor + ' !important;');
                                    } else {
                                        $colTd.attr('style', existingStyle + ' background: ' + bgColor + ' !important; background-color: ' + bgColor + ' !important;');
                                    }
                                    $colTd.data('task-id', taskId);
                                    console.log('Highlighted TD at colIndex:', colIndex, 'BGColor:', bgColor, 'TaskCount:', tasksOnThisDate.length, 'TD:', $colTd[0]);
                                }
                            });
                        } else {
                            console.log('Invalid colIndex for date:', dateStr, 'ColIndex:', colIndex);
                        }
                    } else {
                        // For month view, highlight the single cell
                        $dayCell.addClass('has-task ' + highestPriority);
                        var bgColor = getTaskBackgroundColor(highestPriority);
                        
                        // Check if multiple tasks on this date
                        var tasksOnThisDate = tasksPerDate[dateStr] || [];
                        if (tasksOnThisDate.length > 1) {
                            // Multiple tasks - use striped pattern and add badge
                            $dayCell.addClass('has-multiple-tasks');
                            $dayCell.data('task-count', tasksOnThisDate.length);
                            
                            // Create striped background for multiple tasks
                            var stripeColor = getTaskBackgroundColor(highestPriority);
                            var stripeColor2 = 'rgba(108, 117, 125, 0.1)';
                            if (tasksOnThisDate.length > 1) {
                                // Get second priority color
                                var secondTask = tasksOnThisDate[1];
                                if (secondTask && secondTask.className) {
                                    stripeColor2 = getTaskBackgroundColor(secondTask.className);
                                }
                            }
                            $dayCell.css('background', 'repeating-linear-gradient(45deg, ' + stripeColor + ', ' + stripeColor + ' 10px, ' + stripeColor2 + ' 10px, ' + stripeColor2 + ' 20px)');
                        } else {
                            $dayCell.css('background', bgColor);
                        }
                        $dayCell.data('task-id', taskId);
                    }
                } else {
                    // Debug: log if cell not found
                    console.log('Cell not found for date:', dateStr, 'View:', viewName);
                }
                
                // Move to next day
                currentDate.setDate(currentDate.getDate() + 1);
                currentDate.setHours(0, 0, 0, 0);
            }
        });
        
        // Add dots on start dates for each task
        Object.keys(taskRanges).forEach(function(taskId) {
            var taskRange = taskRanges[taskId];
            var startParts = taskRange.startDate.split('-');
            var startDate = new Date(parseInt(startParts[0]), parseInt(startParts[1]) - 1, parseInt(startParts[2]));
            var startDateStr = formatDateForComparison(startDate);
            
            // Get task info from first event
            var firstEvent = taskRange.events[0];
            var projectName = firstEvent.project_name || 'Project';
            var projectUrl = firstEvent.url || firstEvent.project_url || '#';
            var className = taskRange.className || 'task-assigned';
            
            var $dayCell = findDayCellByDate(startDateStr);
            if ($dayCell.length > 0) {
                // Find or create dots container
                var $dayContent = $dayCell.find('.fc-day-content').first();
                if ($dayContent.length === 0) {
                    // For week view, try finding the cell directly
                    if (viewName === 'agendaWeek' || viewName === 'week') {
                        $dayContent = $dayCell;
                    } else {
                        $dayContent = $dayCell;
                    }
                }
                
                // Check if dot already exists for this task
                var $existingDot = $dayContent.find('.task-start-dot[data-task-id="' + taskId + '"]');
                if ($existingDot.length === 0) {
                    // Create dot element
                    var $dot = $('<span class="task-start-dot" data-task-id="' + taskId + '" data-project-url="' + projectUrl + '"></span>');
                    $dot.addClass(className);
                    $dot.attr('title', projectName);
                    $dot.attr('data-toggle', 'tooltip');
                    $dot.css('cursor', 'pointer');
                    
                    // Add click handler to navigate to project
                    $dot.on('click', function(e) {
                        e.stopPropagation();
                        var url = $(this).data('project-url');
                        if (url && url !== '#') {
                            window.location.href = url;
                        }
                    });
                    
                    // Append dot to day content
                    $dayContent.append($dot);
                    
                    // Initialize tooltip if available
                    if (typeof $.fn.tooltip !== 'undefined') {
                        $dot.tooltip();
                    }
                }
            }
        });
        
        // Apply continuous highlighting for consecutive dates from same task
        var view = calendar.fullCalendar('getView');
        var viewName = view ? view.name : 'month';
        
        $('.fc-day.has-task, .fc-agenda-day.has-task').each(function() {
            var $cell = $(this);
            var currentTaskId = $cell.data('task-id');
            var $prevCell = null;
            var $nextCell = null;
            
            if (viewName === 'month') {
                // Month view: check same row
                var $row = $cell.closest('tr');
                var col = $cell.index();
                $prevCell = $row.find('.fc-day').eq(col - 1);
                $nextCell = $row.find('.fc-day').eq(col + 1);
            } else if (viewName === 'agendaWeek' || viewName === 'week') {
                // Week view: check adjacent columns
                var $parentCol = $cell.closest('td, th');
                if ($parentCol.length > 0) {
                    var colIndex = $parentCol.index();
                    var $row = $parentCol.closest('tr');
                    if ($row.length > 0) {
                        var $allCols = $row.find('td, th');
                        var $prevCol = $allCols.eq(colIndex - 1);
                        var $nextCol = $allCols.eq(colIndex + 1);
                        if ($prevCol.length > 0) {
                            $prevCell = $prevCol.find('.fc-day, .fc-widget-content').first();
                            if ($prevCell.length === 0) $prevCell = $prevCol;
                        }
                        if ($nextCol.length > 0) {
                            $nextCell = $nextCol.find('.fc-day, .fc-widget-content').first();
                            if ($nextCell.length === 0) $nextCell = $nextCol;
                        }
                    }
                }
            }
            
            var prevTaskId = $prevCell.length > 0 ? $prevCell.data('task-id') : null;
            var nextTaskId = $nextCell.length > 0 ? $nextCell.data('task-id') : null;
            
            var hasPrev = $prevCell.length > 0 && $prevCell.hasClass('has-task') && prevTaskId === currentTaskId;
            var hasNext = $nextCell.length > 0 && $nextCell.hasClass('has-task') && nextTaskId === currentTaskId;
            
            // Apply continuous border styling for consecutive dates from same task
            if (hasPrev || hasNext) {
                var className = '';
                if ($cell.hasClass('task-completed')) className = 'task-completed';
                else if ($cell.hasClass('task-in-progress')) className = 'task-in-progress';
                else if ($cell.hasClass('task-assigned')) className = 'task-assigned';
                else if ($cell.hasClass('task-planned')) className = 'task-planned';
                
                if (className) {
                    var style = getTaskStyle(className);
                    if (!hasPrev) {
                        // First in sequence - round left corners
                        $cell.css('border-left', '2px solid ' + style.borderColor);
                        $cell.css('border-top-left-radius', '6px');
                        $cell.css('border-bottom-left-radius', '6px');
                    }
                    if (!hasNext) {
                        // Last in sequence - round right corners
                        $cell.css('border-right', '2px solid ' + style.borderColor);
                        $cell.css('border-top-right-radius', '6px');
                        $cell.css('border-bottom-right-radius', '6px');
                    }
                    if (hasPrev && hasNext) {
                        // Middle - no rounded corners, connect seamlessly
                        $cell.css('border-left', 'none');
                        $cell.css('border-right', 'none');
                        $cell.css('border-radius', '0');
                    }
                }
            }
        });
    }
    
    function findDayCellByDate(dateStr) {
        var $dayCell = $();
        var targetDate = new Date(dateStr + 'T00:00:00'); // Ensure correct date parsing
        var view = calendar.fullCalendar('getView');
        var viewName = view ? view.name : 'month';
        
        // Debug
        console.log('Finding cell for date:', dateStr, 'View:', viewName);
        
        // Method 1: Try data-date attribute (works for all views)
        $dayCell = $('.fc-day[data-date="' + dateStr + '"], .fc-agenda-day[data-date="' + dateStr + '"]');
        
        // Method 2: Try finding by day number and view structure
        if ($dayCell.length === 0) {
            var targetDay = targetDate.getDate();
            var targetMonth = targetDate.getMonth();
            var targetYear = targetDate.getFullYear();
            
            if (view && view.start) {
                var viewStart = new Date(view.start);
                viewStart.setHours(0, 0, 0, 0);
                
                if (viewName === 'month') {
                    // Month view: days are in a grid with rows and columns
                    $('.fc-day').each(function() {
                        var $cell = $(this);
                        var row = $cell.closest('tr').index();
                        var col = $cell.index();
                        
                        if (row >= 0 && col >= 0) {
                            // First row is header, so subtract 1
                            var daysOffset = (row - 1) * 7 + col;
                            var cellDate = new Date(viewStart);
                            cellDate.setDate(viewStart.getDate() + daysOffset);
                            cellDate.setHours(0, 0, 0, 0);
                            
                            var cellDateStr = formatDateForComparison(cellDate);
                            
                            if (cellDateStr === dateStr) {
                                $dayCell = $cell;
                                return false; // Break the loop
                            }
                        }
                    });
                } else if (viewName === 'agendaWeek' || viewName === 'week') {
                    // Week view: days are in columns
                    // Method 1: Find by header text (most reliable)
                    var targetParts = dateStr.split('-');
                    var targetMonth = parseInt(targetParts[1]);
                    var targetDay = parseInt(targetParts[2]);
                    
                    // Parse header text like "Mon 11/7" or "Mon 11/15"
                    $('table.fc-border-separate thead th.fc-day-header').each(function() {
                        var $header = $(this);
                        var headerText = $header.text().trim();
                        
                        console.log('Header text:', headerText, 'Target:', targetMonth + '/' + targetDay);
                        
                        // Extract date from header: "Mon 11/7" -> month=11, day=7
                        var dateMatch = headerText.match(/(\d+)\/(\d+)/);
                        if (dateMatch) {
                            var headerMonth = parseInt(dateMatch[1]);
                            var headerDay = parseInt(dateMatch[2]);
                            
                            console.log('Header parsed - Month:', headerMonth, 'Day:', headerDay);
                            
                            // Check if this header matches target date
                            if (headerMonth === targetMonth && headerDay === targetDay) {
                                var headerColIndex = $header.index();
                                console.log('Header match found! Column index:', headerColIndex);
                                
                                // Find corresponding body cells in this column
                                $('table.fc-border-separate tbody tr').each(function() {
                                    var $row = $(this);
                                    var $td = $row.find('td').eq(headerColIndex);
                                    if ($td.length > 0) {
                                        var $day = $td.find('.fc-day, .fc-agenda-day, .fc-widget-content').first();
                                        if ($day.length > 0) {
                                            $dayCell = $day;
                                            console.log('Found day cell via header method');
                                        } else {
                                            $dayCell = $td;
                                            console.log('Using TD directly via header method');
                                        }
                                        return false;
                                    }
                                });
                                
                                if ($dayCell.length > 0) {
                                    return false; // break outer loop
                                }
                            }
                        }
                    });
                    
                    // Method 2: Calculate by week start and column index
                    if ($dayCell.length === 0) {
                        var weekStart = new Date(viewStart);
                        var firstDay = calendar.fullCalendar('option', 'firstDay') || 1;
                        var startDayOfWeek = weekStart.getDay();
                        var offset = (startDayOfWeek - firstDay + 7) % 7;
                        weekStart.setDate(weekStart.getDate() - offset);
                        weekStart.setHours(0, 0, 0, 0);
                        
                        // Parse target date
                        var targetDateObj = new Date(parseInt(targetParts[0]), parseInt(targetParts[1]) - 1, parseInt(targetParts[2]));
                        targetDateObj.setHours(0, 0, 0, 0);
                        
                        // Calculate days difference
                        var daysDiff = Math.floor((targetDateObj - weekStart) / (1000 * 60 * 60 * 24));
                        
                        console.log('Week view - Date:', dateStr, 'WeekStart:', formatDateForComparison(weekStart), 'DaysDiff:', daysDiff);
                        
                        if (daysDiff >= 0 && daysDiff <= 6) {
                            // Column index: time column is 0, day columns start from 1
                            var colIndex = daysDiff;
                            console.log('Method 2 - ColIndex:', colIndex, 'DaysDiff:', daysDiff);
                            
                            // In week view, we need to highlight ALL rows in this column
                            // Find the first TD in this column to use as reference
                            var $firstTd = null;
                            $('table.fc-border-separate tbody tr').each(function() {
                                var $row = $(this);
                                var $colCell = $row.find('td').eq(colIndex);
                                if ($colCell.length > 0 && !$firstTd) {
                                    $firstTd = $colCell;
                                    console.log('Found first TD at index', colIndex);
                                    return false; // break
                                }
                            });
                            
                            if ($firstTd && $firstTd.length > 0) {
                                // Use the first TD as the day cell
                                // For highlighting, we'll apply to all TDs in this column
                                $dayCell = $firstTd;
                                console.log('Using first TD as day cell');
                            } else {
                                // Fallback: try finding by all td elements
                                var tdIndex = 0;
                                $('table.fc-border-separate tbody td').each(function() {
                                    var $td = $(this);
                                    if ($td.index() === colIndex && tdIndex === 0) {
                                        $dayCell = $td;
                                        console.log('Direct TD match at column index', colIndex);
                                        return false;
                                    }
                                });
                            }
                        }
                    }
                    
                    // Method 3: Last resort - iterate all cells and check dates
                    if ($dayCell.length === 0) {
                        var weekStart2 = new Date(viewStart);
                        var firstDay2 = calendar.fullCalendar('option', 'firstDay') || 1;
                        var startDayOfWeek2 = weekStart2.getDay();
                        var offset2 = (startDayOfWeek2 - firstDay2 + 7) % 7;
                        weekStart2.setDate(weekStart2.getDate() - offset2);
                        weekStart2.setHours(0, 0, 0, 0);
                        
                        $('table.fc-border-separate tbody td').each(function() {
                            var $td = $(this);
                            var cellColIndex = $td.index();
                            
                            // Skip time column
                            if (cellColIndex === 0) return true;
                            
                            // Calculate date for this column
                            var dayOffset = cellColIndex - 1;
                            var testDate = new Date(weekStart2);
                            testDate.setDate(weekStart2.getDate() + dayOffset);
                            testDate.setHours(0, 0, 0, 0);
                            
                            var testDateStr = formatDateForComparison(testDate);
                            
                            if (testDateStr === dateStr) {
                                var $day = $td.find('.fc-day, .fc-agenda-day, .fc-widget-content').first();
                                if ($day.length > 0) {
                                    $dayCell = $day;
                                } else {
                                    $dayCell = $td;
                                }
                                return false;
                            }
                        });
                    }
                }
                
                // Fallback: Try finding by day number text
                if ($dayCell.length === 0) {
                    $('.fc-day, .fc-agenda-day').each(function() {
                        var $cell = $(this);
                        var dayNumber = parseInt($cell.find('.fc-day-number').text().trim());
                        
                        if (dayNumber === targetDay) {
                            // Verify it's the correct month/year by checking if it's in the visible range
                            var cellDate = new Date(viewStart);
                            // Try to find the date by checking all cells
                            var allCells = $('.fc-day');
                            var cellIndex = allCells.index($cell);
                            
                            if (cellIndex >= 0) {
                                var testDate = new Date(viewStart);
                                // For month view
                                if (viewName === 'month') {
                                    var row = $cell.closest('tr').index();
                                    var col = $cell.index();
                                    if (row >= 0 && col >= 0) {
                                        var daysOffset = (row - 1) * 7 + col;
                                        testDate.setDate(viewStart.getDate() + daysOffset);
                                    }
                                } else if (viewName === 'agendaWeek' || viewName === 'week') {
                                    var col = $cell.closest('td, th').index();
                                    if (col >= 0) {
                                        testDate.setDate(viewStart.getDate() + col);
                                    }
                                } else {
                                    testDate = new Date(viewStart);
                                }
                                
                                testDate.setHours(0, 0, 0, 0);
                                var testDateStr = formatDateForComparison(testDate);
                                
                                if (testDateStr === dateStr) {
                                    $dayCell = $cell;
                                    return false;
                                }
                            }
                        }
                    });
                }
            }
        }
        
        return $dayCell;
    }
    
    function getTaskStyle(className) {
        console.log('getTaskStyle called with className:', className, 'Type:', typeof className);
        
        var styles = {
            'task-assigned': {
                background: 'rgba(255, 193, 7, 0.2)',
                backgroundGradient: 'linear-gradient(180deg, rgba(255, 193, 7, 0.25) 0%, rgba(255, 193, 7, 0.1) 100%)',
                borderColor: '#ffc107',
                badgeColor: '#ffc107'
            },
            'task-in-progress': {
                background: 'rgba(23, 162, 184, 0.2)',
                backgroundGradient: 'linear-gradient(180deg, rgba(23, 162, 184, 0.25) 0%, rgba(23, 162, 184, 0.1) 100%)',
                borderColor: '#17a2b8',
                badgeColor: '#17a2b8'
            },
            'task-completed': {
                background: 'rgba(40, 167, 69, 0.2)',
                backgroundGradient: 'linear-gradient(180deg, rgba(40, 167, 69, 0.25) 0%, rgba(40, 167, 69, 0.1) 100%)',
                borderColor: '#28a745',
                badgeColor: '#28a745'
            },
            'task-planned': {
                background: 'rgba(255, 193, 7, 0.2)',
                backgroundGradient: 'linear-gradient(180deg, rgba(255, 193, 7, 0.25) 0%, rgba(255, 193, 7, 0.1) 100%)',
                borderColor: '#ffc107',
                badgeColor: '#ffc107'
            }
        };
        
        // Default to assigned (yellow/warning) if no specific class
        var defaultStyle = styles['task-assigned'];
        
        if (!className || className === '' || className === null || className === undefined) {
            console.log('No className provided, using default (assigned/warning)');
            return defaultStyle;
        }
        
        // Convert to string if it's not already
        var classNameStr = String(className);
        console.log('Checking className string:', classNameStr);
        
        // Priority order: completed > in-progress > assigned > planned
        // Check for task status classes in priority order
        if (classNameStr.includes('task-completed')) {
            console.log('Matched: task-completed (green)');
            return styles['task-completed'];
        } else if (classNameStr.includes('task-in-progress')) {
            console.log('Matched: task-in-progress (cyan)');
            return styles['task-in-progress'];
        } else if (classNameStr.includes('task-assigned')) {
            console.log('Matched: task-assigned (yellow)');
            return styles['task-assigned'];
        } else if (classNameStr.includes('task-planned')) {
            console.log('Matched: task-planned (warning/yellow)');
            return styles['task-planned'];
        }
        
        console.log('No match found, using default (assigned/warning)');
        return defaultStyle;
    }
});
</script>
@endpush

@section('content')
<div class="card h-100 p-0 radius-12">
    <div class="card-header border-bottom bg-base py-8 px-16" style="position: relative;">
        <div>
        <div class="mt-8 d-flex align-items-center">
        <p class="text-muted mb-0 text-sm">View your upcoming tasks and assignments</p>
           
           <div class="d-flex align-items-center gap-2" style="flex-wrap: nowrap; position: absolute; right: 16px; top: 50%; transform: translateY(-50%);">
               <span class="badge bg-warning text-dark px-8 py-2" style="font-size: 11px;">Task Assigned</span>
               <span class="badge bg-info text-white px-8 py-2" style="font-size: 11px;">In Progress</span>
               <span class="badge bg-success text-white px-8 py-2" style="font-size: 11px;">Completed</span>
           </div>
        </div>
        </div>
    </div>

    <div class="card-body p-12">
        <div id="calendar" style="min-height: 400px;"></div>
        
    
    </div>
</div>

<style>
#calendar {
    background: #fff;
    border-radius: 12px;
    padding: 16px;
    max-width: 100%;
    box-shadow: 0 4px 20px rgba(0, 0, 0, 0.08);
    border: 1px solid rgba(0, 0, 0, 0.06);
}

/* Calendar Header Styling */
.fc-header {
    margin-bottom: 12px;
    padding-top: 12px !important;
    padding-bottom: 12px !important;
    border-bottom: 2px solid #f0f0f0;
    display: flex !important;
    align-items: center !important;
    justify-content: space-between !important;
    flex-wrap: nowrap !important;
    gap: 12px !important;
    overflow: hidden;
    position: relative !important;
}

.fc-header tr {
    display: flex !important;
    width: 100% !important;
    align-items: center !important;
    justify-content: space-between !important;
    position: relative !important;
}

.fc-header td {
    padding: 0 !important;
}

.fc-header-title {
    flex: 1 1 auto !important;
    min-width: 200px !important;
    flex-shrink: 1 !important;
    overflow: hidden;
}

.fc-header-title h2 {
    font-size: 20px;
    font-weight: 700;
    color: #1a1a1a;
    letter-spacing: -0.5px;
    margin: 0;
    white-space: nowrap;
}

/* Calendar Grid - Professional Date Calendar Style */
.fc-border-separate {
    border-collapse: separate;
    border-spacing: 0;
    width: 100%;
    border-radius: 12px;
    overflow: hidden;
    box-shadow: 0 2px 12px rgba(0, 0, 0, 0.04);
}

.fc-border-separate td,
.fc-border-separate th {
    border: 1px solid #e8e8e8;
    padding: 1px;
    transition: all 0.2s ease;
}

.fc-border-separate th {
    background: linear-gradient(135deg, #f8f9fa 0%, #f0f2f5 100%);
    font-weight: 700;
    color: #2c3e50;
    text-align: center;
    padding: 6px 3px;
    font-size: 11px;
    text-transform: uppercase;
    letter-spacing: 0.5px;
    border-bottom: 2px solid #dee2e6;
}

.fc-border-separate th:first-child {
    border-left: none;
}

.fc-border-separate th:last-child {
    border-right: none;
}

.fc-border-separate tbody tr:first-child td {
    border-top: none;
}

.fc-border-separate tbody tr td:first-child {
    border-left: none;
}

.fc-border-separate tbody tr td:last-child {
    border-right: none;
}

.fc-border-separate tbody tr:last-child td {
    border-bottom: none;
}

.fc-day {
    background: #ffffff;
    min-height: 60px;
    position: relative;
    transition: all 0.3s cubic-bezier(0.4, 0, 0.2, 1);
    vertical-align: top;
}

.fc-day:hover {
    background: linear-gradient(135deg, #f8f9fa 0%, #ffffff 100%) !important;
    transform: translateY(-2px);
    box-shadow: inset 0 0 0 1px rgba(72, 127, 255, 0.1);
}

.fc-day-number {
    font-size: 12px;
    font-weight: 600;
    color: #2c3e50;
    padding: 3px 5px;
    display: inline-block;
    transition: all 0.2s ease;
}

.fc-day.fc-today {
    background: linear-gradient(135deg, rgba(72, 127, 255, 0.12) 0%, rgba(72, 127, 255, 0.05) 100%);
    position: relative;
    border: 2px solid rgba(72, 127, 255, 0.3) !important;
    box-shadow: inset 0 0 0 1px rgba(72, 127, 255, 0.15);
}

.fc-day.fc-today::before {
    content: "";
    position: absolute;
    top: 0;
    left: 0;
    right: 0;
    height: 4px;
    background: linear-gradient(90deg, #487fff 0%, #6b9fff 100%);
    border-radius: 2px 2px 0 0;
}

.fc-day.fc-today .fc-day-number {
    background: linear-gradient(135deg, #487fff 0%, #6b9fff 100%);
    color: #fff;
    border-radius: 50%;
    width: 28px;
    height: 28px;
    display: inline-flex;
    align-items: center;
    justify-content: center;
    font-weight: 700;
    box-shadow: 0 2px 8px rgba(72, 127, 255, 0.4);
    transition: all 0.2s ease;
}

.fc-day.fc-other-month {
    background: #fafbfc;
    opacity: 0.6;
}

.fc-day.fc-other-month .fc-day-number {
    color: #adb5bd;
}

.fc-day:hover .fc-day-number {
    background: linear-gradient(135deg, #f0f4ff 0%, #e6efff 100%);
    color: #487fff;
    border-radius: 50%;
    width: 28px;
    height: 28px;
    display: inline-flex;
    align-items: center;
    justify-content: center;
    font-weight: 700;
    transform: scale(1.05);
}

/* Simple Event Dots - Like Date Picker */
.fc-event {
    background: transparent !important;
    border: none !important;
    padding: 0 !important;
    margin: 2px 0 !important;
    font-size: 0 !important;
    height: 14px !important;
    min-height: 14px !important;
    line-height: 14px !important;
    cursor: pointer;
    display: block !important;
    visibility: visible !important;
    overflow: visible !important;
    opacity: 1 !important;
    position: relative !important;
    z-index: 100 !important;
}

.fc-event-content {
    display: flex !important;
    gap: 2px;
    justify-content: center;
    align-items: center;
    flex-wrap: wrap;
    height: 12px !important;
    line-height: 12px !important;
}

.fc-event-time,
.fc-event-title {
    display: none !important;
}

/* Ensure event container is visible */
.fc-day-grid-event {
    position: relative !important;
    display: block !important;
    visibility: visible !important;
    height: auto !important;
    min-height: 14px !important;
    opacity: 1 !important;
    z-index: 10 !important;
}

/* Hide all event containers - we only show dots via highlightTaskDates */
.fc-day-content .fc-event-container {
    display: none !important;
    visibility: hidden !important;
    height: 0 !important;
    width: 0 !important;
    overflow: hidden !important;
    opacity: 0 !important;
}

.fc-day-content .fc-event-container .fc-event {
    display: none !important;
    visibility: hidden !important;
    opacity: 0 !important;
    height: 0 !important;
    width: 0 !important;
}

/* Event dot styling */
.fc-event span,
.fc-event .task-dot {
    display: inline-block !important;
    width: 10px !important;
    height: 10px !important;
    border-radius: 50% !important;
    margin: 0 3px !important;
    position: relative !important;
    z-index: 1000 !important;
    opacity: 1 !important;
    visibility: visible !important;
}

/* Force dot visibility */
.fc-event .task-dot {
    display: inline-block !important;
    visibility: visible !important;
    opacity: 1 !important;
}

/* Force event container to be visible */
.fc-day-content .fc-event-container,
.fc-day-content .fc-event {
    position: relative;
    z-index: 10;
}

/* Task Indicator Dots - Colors */
.fc-event.task-assigned span,
.fc-event.task-assigned .task-dot {
    background-color: #ffc107 !important;
}

.fc-event.task-in-progress span,
.fc-event.task-in-progress .task-dot {
    background-color: #17a2b8 !important;
}

.fc-event.task-completed span,
.fc-event.task-completed .task-dot {
    background-color: #28a745 !important;
}

.fc-event.task-planned span,
.fc-event.task-planned .task-dot {
    background-color: #6c757d !important;
}

/* Task Start Date Dot - Shows on task start date */
.task-start-dot {
    display: inline-block !important;
    width: 12px !important;
    height: 12px !important;
    border-radius: 50% !important;
    margin: 2px 3px !important;
    position: relative !important;
    z-index: 1001 !important;
    opacity: 1 !important;
    visibility: visible !important;
    cursor: pointer !important;
    border: 2px solid #fff;
    box-shadow: 0 2px 4px rgba(0, 0, 0, 0.3);
    transition: transform 0.2s ease, box-shadow 0.2s ease;
    vertical-align: middle;
}

/* Ensure dots container is visible */
.fc-day-content {
    display: flex !important;
    flex-wrap: wrap !important;
    align-items: flex-start !important;
    gap: 4px !important;
}

.task-start-dot:hover {
    transform: scale(1.3);
    box-shadow: 0 3px 6px rgba(0, 0, 0, 0.4);
    z-index: 1002 !important;
}

/* Task Start Dot Colors */
.task-start-dot.task-assigned {
    background-color: #ffc107 !important;
}

.task-start-dot.task-in-progress {
    background-color: #17a2b8 !important;
}

.task-start-dot.task-completed {
    background-color: #28a745 !important;
}

.task-start-dot.task-planned {
    background-color: #6c757d !important;
}

/* Calendar Navigation Buttons */
.fc-button {
    background: #ffffff !important;
    border: 1.5px solid #e0e0e0 !important;
    color: #2c3e50 !important;
    padding: 6px 12px !important;
    border-radius: 6px !important;
    font-size: 13px !important;
    font-weight: 600 !important;
    transition: all 0.3s cubic-bezier(0.4, 0, 0.2, 1) !important;
    box-shadow: 0 1px 3px rgba(0, 0, 0, 0.08);
    text-transform: none !important;
    letter-spacing: 0.3px;
    min-width: auto !important;
    width: auto !important;
    height: auto !important;
    line-height: 1.5 !important;
    white-space: nowrap !important;
    overflow: visible !important;
    text-overflow: clip !important;
    display: inline-flex !important;
    align-items: center !important;
    justify-content: center !important;
}

.fc-button:hover {
    background: linear-gradient(135deg, #f8f9fa 0%, #ffffff 100%) !important;
    border-color: #487fff !important;
    color: #487fff !important;
    transform: translateY(-1px);
    box-shadow: 0 4px 12px rgba(72, 127, 255, 0.15);
}

.fc-button:active {
    transform: translateY(0);
    box-shadow: 0 1px 3px rgba(0, 0, 0, 0.08);
}

.fc-button-today {
    background: linear-gradient(135deg, #487fff 0%, #6b9fff 100%) !important;
    border-color: #487fff !important;
    color: #fff !important;
    box-shadow: 0 2px 8px rgba(72, 127, 255, 0.3) !important;
    min-width: auto !important;
    width: auto !important;
    padding: 6px 12px !important;
}

/* Ensure button text is visible */
.fc-button span,
.fc-button .fc-button-content {
    display: inline-block !important;
    width: auto !important;
    overflow: visible !important;
    text-overflow: clip !important;
    white-space: nowrap !important;
}

/* Header buttons container */
.fc-header-left,
.fc-header-right,
.fc-header-center {
    display: flex !important;
    align-items: center !important;
    gap: 8px !important;
    flex-wrap: nowrap !important;
    flex-shrink: 0 !important;
    white-space: nowrap !important;
}

.fc-header-left {
    order: 1 !important;
    justify-content: flex-start !important;
    position: absolute !important;
    left: 0 !important;
    top: 50% !important;
    transform: translateY(-50%) !important;
    z-index: 10 !important;
}

.fc-header-center {
    order: 2 !important;
    flex: 1 1 auto !important;
    justify-content: center !important;
    text-align: center !important;
    position: absolute !important;
    left: 50% !important;
    top: 50% !important;
    transform: translate(-50%, -50%) !important;
    width: auto !important;
    z-index: 5 !important;
}

.fc-header-center .fc-header-title {
    text-align: center !important;
    margin: 0 auto !important;
}

.fc-header-center .fc-header-title h2 {
    text-align: center !important;
    margin: 0 auto !important;
}

.fc-header-right {
    order: 3 !important;
    justify-content: flex-end !important;
    position: absolute !important;
    right: 0 !important;
    top: 50% !important;
    transform: translateY(-50%) !important;
}

.fc-header-left .fc-button,
.fc-header-right .fc-button {
    margin: 0 4px !important;
}

.fc-button-today:hover {
    background: linear-gradient(135deg, #3d6bff 0%, #5a8aff 100%) !important;
    border-color: #3d6bff !important;
    color: #fff !important;
    box-shadow: 0 4px 12px rgba(72, 127, 255, 0.4) !important;
}

/* Remove extra spacing */
.fc-day-content {
    padding: 4px 6px;
    min-height: 60px;
    display: flex;
    flex-direction: column;
    gap: 4px;
}

.fc-day-grid-event {
    margin: 2px 0;
    flex-shrink: 0;
}

/* Better calendar grid */
.fc-border-separate td {
    vertical-align: top;
    padding: 0;
    position: relative;
}

/* Day number styling */
.fc-day-number {
    font-weight: 600;
    font-size: 14px;
    margin-bottom: 4px;
    line-height: 1;
}

/* Events container */
.fc-day-content .fc-event-container {
    margin-top: 4px;
    display: flex !important;
    flex-wrap: wrap;
    gap: 4px;
    justify-content: center;
    align-items: center;
    min-height: 14px;
    padding: 2px 0;
    width: 100%;
}

/* Make sure events are visible in day cells */
td.fc-day .fc-event {
    display: block !important;
    visibility: visible !important;
    opacity: 1 !important;
}

td.fc-day .fc-event-container {
    display: none !important;
    visibility: hidden !important;
    height: 0 !important;
    width: 0 !important;
    overflow: hidden !important;
}

/* Improved today styling - blue color */
.fc-day.fc-today {
    background: linear-gradient(135deg, rgba(72, 127, 255, 0.15) 0%, rgba(72, 127, 255, 0.06) 100%) !important;
    border: 2px solid rgba(72, 127, 255, 0.4) !important;
    border-radius: 8px !important;
    box-shadow: 0 2px 8px rgba(72, 127, 255, 0.15);
}

.fc-day.fc-today:not(.has-task) .fc-day-number {
    background: linear-gradient(135deg, #487fff 0%, #6b9fff 100%) !important;
    color: #fff !important;
    border-radius: 50% !important;
    width: 32px !important;
    height: 32px !important;
    display: inline-flex !important;
    align-items: center !important;
    justify-content: center !important;
    font-weight: 700 !important;
    font-size: 15px !important;
    box-shadow: 0 2px 8px rgba(72, 127, 255, 0.4) !important;
}

/* Task date highlighting - distinct from today */
.fc-day.has-task:not(.fc-today) {
    position: relative;
    border-radius: 8px;
}

/* Priority order: completed > in-progress > assigned > unassigned > planned */
/* Task dates WITHOUT today class - borders will be set via inline styles for continuous effect */
.fc-day.has-task.task-completed:not(.fc-today) {
    background: linear-gradient(135deg, rgba(40, 167, 69, 0.15) 0%, rgba(40, 167, 69, 0.08) 100%) !important;
    border: 1px solid rgba(40, 167, 69, 0.2) !important;
    box-shadow: inset 0 0 0 1px rgba(40, 167, 69, 0.1);
}

.fc-day.has-task.task-completed:not(.fc-today) .fc-day-number {
    background: linear-gradient(135deg, #28a745 0%, #34ce57 100%) !important;
    color: #fff !important;
    border-radius: 50% !important;
    width: 32px !important;
    height: 32px !important;
    display: inline-flex !important;
    align-items: center !important;
    justify-content: center !important;
    font-weight: 700 !important;
    box-shadow: 0 2px 6px rgba(40, 167, 69, 0.3) !important;
}

.fc-day.has-task.task-in-progress:not(.fc-today) {
    background: linear-gradient(135deg, rgba(23, 162, 184, 0.15) 0%, rgba(23, 162, 184, 0.08) 100%) !important;
    border: 1px solid rgba(23, 162, 184, 0.2) !important;
    box-shadow: inset 0 0 0 1px rgba(23, 162, 184, 0.1);
}

.fc-day.has-task.task-in-progress:not(.fc-today) .fc-day-number {
    background: linear-gradient(135deg, #17a2b8 0%, #20c9e3 100%) !important;
    color: #fff !important;
    border-radius: 50% !important;
    width: 32px !important;
    height: 32px !important;
    display: inline-flex !important;
    align-items: center !important;
    justify-content: center !important;
    font-weight: 700 !important;
    box-shadow: 0 2px 6px rgba(23, 162, 184, 0.3) !important;
}

.fc-day.has-task.task-assigned:not(.fc-today) {
    background: linear-gradient(135deg, rgba(255, 193, 7, 0.15) 0%, rgba(255, 193, 7, 0.08) 100%) !important;
    border: 1px solid rgba(255, 193, 7, 0.2) !important;
    box-shadow: inset 0 0 0 1px rgba(255, 193, 7, 0.1);
}

.fc-day.has-task.task-assigned:not(.fc-today) .fc-day-number {
    background: linear-gradient(135deg, #ffc107 0%, #ffd54f 100%) !important;
    color: #1a1a1a !important;
    border-radius: 50% !important;
    width: 32px !important;
    height: 32px !important;
    display: inline-flex !important;
    align-items: center !important;
    justify-content: center !important;
    font-weight: 700 !important;
    box-shadow: 0 2px 6px rgba(255, 193, 7, 0.3) !important;
}

.fc-day.has-task.task-planned:not(.fc-today) {
    background: linear-gradient(135deg, rgba(108, 117, 125, 0.12) 0%, rgba(108, 117, 125, 0.06) 100%) !important;
    border: 1px solid rgba(108, 117, 125, 0.2) !important;
    box-shadow: inset 0 0 0 1px rgba(108, 117, 125, 0.1);
}

.fc-day.has-task.task-planned:not(.fc-today) .fc-day-number {
    background: linear-gradient(135deg, #6c757d 0%, #868e96 100%) !important;
    color: #fff !important;
    border-radius: 50% !important;
    width: 32px !important;
    height: 32px !important;
    display: inline-flex !important;
    align-items: center !important;
    justify-content: center !important;
    font-weight: 700 !important;
    box-shadow: 0 2px 6px rgba(108, 117, 125, 0.3) !important;
}

/* Today + Task combination - task color takes priority */
.fc-day.fc-today.has-task.task-completed {
    background: linear-gradient(180deg, rgba(40, 167, 69, 0.25) 0%, rgba(40, 167, 69, 0.1) 100%) !important;
    border: 2px solid #28a745 !important;
}

.fc-day.fc-today.has-task.task-completed .fc-day-number {
    background: #28a745 !important;
    color: #fff !important;
}

.fc-day.fc-today.has-task.task-in-progress {
    background: linear-gradient(180deg, rgba(23, 162, 184, 0.25) 0%, rgba(23, 162, 184, 0.1) 100%) !important;
    border: 2px solid #17a2b8 !important;
}

.fc-day.fc-today.has-task.task-in-progress .fc-day-number {
    background: #17a2b8 !important;
    color: #fff !important;
}

.fc-day.fc-today.has-task.task-assigned {
    background: linear-gradient(180deg, rgba(255, 193, 7, 0.25) 0%, rgba(255, 193, 7, 0.1) 100%) !important;
    border: 2px solid #ffc107 !important;
}

.fc-day.fc-today.has-task.task-assigned .fc-day-number {
    background: #ffc107 !important;
    color: #fff !important;
}

.fc-day.fc-today.has-task.task-planned {
    background: linear-gradient(180deg, rgba(255, 193, 7, 0.25) 0%, rgba(255, 193, 7, 0.1) 100%) !important;
    border: 2px solid #ffc107 !important;
}

.fc-day.fc-today.has-task.task-planned .fc-day-number {
    background: #ffc107 !important;
    color: #fff !important;
}

/* Combined classes - higher priority (for non-today dates) */
.fc-day.has-task.task-assigned.task-in-progress:not(.fc-today) {
    background: rgba(23, 162, 184, 0.25) !important;
    border: 2px solid #17a2b8 !important;
}

.fc-day.has-task.task-assigned.task-completed:not(.fc-today) {
    background: rgba(40, 167, 69, 0.25) !important;
    border: 2px solid #28a745 !important;
}

/* Weekend styling */
.fc-sat,
.fc-sun {
    background: linear-gradient(135deg, #fafbfc 0%, #f5f6f7 100%);
    border-left: 3px solid #e9ecef !important;
}

.fc-sat:hover,
.fc-sun:hover {
    background: linear-gradient(135deg, #f5f6f7 0%, #f0f1f2 100%) !important;
}

/* Week view TD highlighting */
table.fc-border-separate tbody td.has-task {
    position: relative;
}

table.fc-border-separate tbody td.has-task.task-assigned {
    background: rgba(255, 193, 7, 0.2) !important;
    background-color: rgba(255, 193, 7, 0.2) !important;
}

table.fc-border-separate tbody td.has-task.task-in-progress {
    background: rgba(23, 162, 184, 0.2) !important;
    background-color: rgba(23, 162, 184, 0.2) !important;
}

table.fc-border-separate tbody td.has-task.task-completed {
    background: rgba(40, 167, 69, 0.2) !important;
    background-color: rgba(40, 167, 69, 0.2) !important;
}

table.fc-border-separate tbody td.has-task.task-planned {
    background: rgba(255, 193, 7, 0.2) !important;
    background-color: rgba(255, 193, 7, 0.2) !important;
}

/* Event hover effect */
.fc-event:hover {
    opacity: 0.8;
    transform: scale(1.1);
    transition: all 0.2s ease;
}

/* Debug: Make all events visible */
td.fc-day {
    position: relative;
}

td.fc-day .fc-event,
td.fc-day .fc-event-container,
td.fc-day .fc-day-grid-event {
    display: none !important;
    visibility: hidden !important;
    opacity: 0 !important;
    height: 0 !important;
    width: 0 !important;
    overflow: hidden !important;
}

/* Ensure dots are visible */
td.fc-day .fc-event .task-dot,
td.fc-day .fc-event span.task-dot {
    display: inline-block !important;
    visibility: visible !important;
    opacity: 1 !important;
    width: 10px !important;
    height: 10px !important;
    border-radius: 50% !important;
}

/* Hide time axis column (fc-agenda-axis) in weekly calendar */
.fc-agenda-axis,
th.fc-agenda-axis,
td.fc-agenda-axis,
.fc-widget-header.fc-agenda-axis,
.fc-agenda-axis.fc-widget-header,
.fc-agenda-axis.fc-first {
    display: none !important;
    visibility: hidden !important;
    width: 0 !important;
    padding: 0 !important;
    margin: 0 !important;
    border: none !important;
}

</style>
@endsection


