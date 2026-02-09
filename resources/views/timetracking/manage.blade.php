@extends('layout.layout')

@php
    $title    = 'Time Tracking';

    // =================== CLIENT-SIDE SCRIPT (pure frontend) ===================
    $script = '<script>
        // ---------------- Demo Data (replace later with your real lists) ----------------
        const RESOURCES = ["Sarah Johnson","Mike Chen","John Smith","Amelia Brown"];
        const PROJECTS  = ["Network Upgrade","Data Center Migration","Office Fit-out","Security Hardening"];
        const SERVICES  = ["Server Installation","Network Configuration","System Configuration","Site Survey"];
        const SITES     = ["TechCorp HQ","Manufacturing Plant Alpha","Warehouse A","Remote Site Z"];

        // ---------------- Helpers ----------------
        const esc = (v)=> (v||"").replaceAll("\'", "&#39;");
        const $  = (sel,root=document)=>root.querySelector(sel);
        const $$ = (sel,root=document)=>[...root.querySelectorAll(sel)];

        function formToObj(form){
            const fd = new FormData(form); const obj = {};
            fd.forEach((v,k)=>obj[k]=v);
            return obj;
        }

        function buildMenu(ul, items){
            if(!ul) return;
            ul.innerHTML = items.map(v=>`
                <li><a class="dropdown-item px-16 py-8 rounded text-secondary-light bg-hover-neutral-200 text-hover-neutral-900 dd-item" href="javascript:void(0)" data-value="${esc(v)}">${v}</a></li>
            `).join("");
        }
        function wireSingleSelect(menuEl, hiddenInput, buttonEl, placeholder){
            buttonEl.textContent = placeholder || "Select";
            hiddenInput.value = "";
            menuEl.addEventListener("click", (e)=>{
                const a = e.target.closest(".dd-item"); if(!a) return;
                const val = a.getAttribute("data-value") || a.textContent.trim();
                hiddenInput.value = val;
                buttonEl.textContent = val;
            });
        }

        function toMinutes(hm){ // "HH:MM"
            if(!hm || !/^[0-2]?\\d:\\d{2}$/.test(hm)) return 0;
            const [h,m] = hm.split(":").map(Number);
            return (h*60)+m;
        }
        function fmtHM(mins){
            const h = Math.floor(mins/60), m = mins%60;
            return (""+h).padStart(2,"0")+":"+(""+m).padStart(2,"0");
        }

        // ---------------- Entries store (in-DOM only) ----------------
        const entries = [];   // {resource,date,project,service,site,start,end,planned,desc,status,actualMins}
        const timers  = [];   // active timers store

        // ---------------- UI Builders ----------------
        function entryCard(idx, e){
            const actualHrs = (e.actualMins||0)/60;
            const plannedHrs= Number(e.planned||0);
            const statusPill = e.status==="Running"
              ? \'<span class="bg-primary-50 text-primary-600 border border-primary-200 px-10 py-2 radius-16 text-sm">Running</span>\'
              : \'<span class="bg-success-focus text-success-600 border border-success-main px-10 py-2 radius-16 text-sm">Completed</span>\';

            return `
            <div class="card mb-12 p-16" data-index="${idx}">
              <div class="d-flex align-items-center justify-content-between flex-wrap gap-2">
                <div class="d-flex align-items-center gap-8">
                    <iconify-icon icon="solar:user-bold" class="text-primary-600"></iconify-icon>
                    <span class="fw-semibold">${esc(e.resource)}</span>
                    <span class="ms-8">${statusPill}</span>
                </div>
                <div class="text-secondary-light">${esc(e.date || "")}</div>
              </div>

              <div class="row mt-10">
                <div class="col-md-4">
                  <div class="text-xs text-secondary-light">PROJECT & SERVICE</div>
                  <div class="fw-medium">${esc(e.project)}</div>
                  <div class="text-sm text-secondary-light">${esc(e.service)}</div>
                </div>
                <div class="col-md-3">
                  <div class="text-xs text-secondary-light">SITE & TIME</div>
                  <div class="fw-medium">${esc(e.site)}</div>
                  <div class="text-sm text-secondary-light">${esc(e.start||"--:--")} - ${esc(e.end||"--:--")}</div>
                </div>
                <div class="col-md-3">
                  <div class="text-xs text-secondary-light">HOURS</div>
                  <div class="fw-medium">${actualHrs||0}h actual <span class="text-secondary-light">/ ${plannedHrs||0}h planned</span></div>
                </div>
                <div class="col-md-2 d-flex align-items-start justify-content-end gap-10">
                    <button type="button"
                        class="bg-success-focus text-success-600 bg-hover-success-200 fw-medium w-36-px h-36-px d-flex justify-content-center align-items-center rounded-circle btn-edit-entry"
                        data-bs-toggle="modal" data-bs-target="#editLogModal"
                        data-idx="${idx}">
                        <iconify-icon icon="lucide:edit"></iconify-icon>
                    </button>
                    <button type="button"
                        class="bg-danger-focus bg-hover-danger-200 text-danger-600 fw-medium w-36-px h-36-px d-flex justify-content-center align-items-center rounded-circle btn-del-entry"
                        data-idx="${idx}">
                        <iconify-icon icon="fluent:delete-24-regular"></iconify-icon>
                    </button>
                </div>
              </div>

              <div class="mt-10">
                <input type="checkbox" class="d-none" id="desc_${idx}">
                <label for="desc_${idx}" class="text-sm text-secondary-light d-block">${esc(e.desc || "No description")}</label>
              </div>
            </div>`;
        }

        function renderEntries(){
            const wrap = document.getElementById("entriesWrap");
            wrap.innerHTML = entries.map((e,i)=>entryCard(i,e)).join("") || \'<div class="text-center text-secondary-light py-40">No time entries yet.</div>\';
            refreshAnalytics();
        }

        function refreshAnalytics(){
            // simple totals from entries
            const weekTotal = entries.reduce((s,e)=>s+(e.actualMins||0),0)/60;
            const planned   = entries.reduce((s,e)=>s+Number(e.planned||0),0);
            const ratio     = planned ? Math.round((weekTotal/planned)*100) : 0;
            const billable  = Math.round(weekTotal*0.87); // demo assumption
            const overtime  = Math.max(0, Math.round(weekTotal - 40)); // demo assumption

            document.getElementById("anal_total_hours").textContent = weekTotal + "h";
            document.getElementById("anal_ratio").textContent       = ratio + "%";
            document.getElementById("anal_billable").textContent    = billable + "h";
            document.getElementById("anal_overtime").textContent    = overtime + "h";
        }

        // ---------------- Filters ----------------
        function filterList(){
            const q = ($("#searchEntries").value||"").toLowerCase();
            const st = $("#statusFilter_hidden").value;
            const dt = $("#dateFilter").value;
            $$("#entriesWrap .card").forEach(card=>{
                const idx = Number(card.getAttribute("data-index"));
                const e = entries[idx];
                const matchesQ  = (card.innerText||"").toLowerCase().includes(q);
                const matchesSt = !st || (e.status===st);
                const matchesDt = !dt || (e.date===dt);
                card.style.display = (matchesQ && matchesSt && matchesDt) ? "" : "none";
            });
        }

        // ---------------- Timers ----------------
        function startTimer(conf){
            // conf: {resource, project, service, site, startedAt: Date}
            const t = {
                id: Date.now()+""+Math.random().toString(16).slice(2),
                ...conf,
                running: true,
                startedAt: new Date(),
                elapsedMs: 0, // paused sums
                el: null,
                interval: null
            };
            timers.push(t);
            addTimerCard(t);
        }
        function addTimerCard(t){
            const grid = document.getElementById("timersGrid");
            const card = document.createElement("div");
            card.className = "card p-20";
            card.setAttribute("data-id", t.id);
            card.innerHTML = `
                <div class="d-flex align-items-center justify-content-between">
                    <div class="fw-semibold">${esc(t.resource)}</div>
                    <div class="text-primary-600 fw-bold fs-5 timer-eta">00:00</div>
                </div>
                <div class="mt-8 text-secondary-light">
                    <iconify-icon icon="solar:folder-bold"></iconify-icon>
                    ${esc(t.project)}<br>
                    <span class="text-sm">${esc(t.service)}</span>
                </div>
                <div class="text-secondary-light text-sm mt-6">Started at: <span class="timer-start"></span></div>
                <div class="d-flex align-items-center gap-10 mt-16">
                    <button class="btn border w-100 d-flex align-items-center justify-content-center gap-2 btn-pause">
                        <iconify-icon icon="solar:pause-bold-duotone"></iconify-icon> Pause
                    </button>
                    <button class="btn btn-danger w-100 d-flex align-items-center justify-content-center gap-2 btn-stop">
                        <iconify-icon icon="solar:stop-bold-duotone"></iconify-icon> Stop
                    </button>
                </div>
            `;
            grid.prepend(card);
            t.el = card;
            // set start time
            card.querySelector(".timer-start").textContent = t.startedAt.toTimeString().slice(0,5);
            // interval
            t.interval = setInterval(()=>{
                const ms = t.elapsedMs + (t.running ? (Date.now() - t.startedAt.getTime()) : 0);
                const mins = Math.floor(ms/60000);
                const h = Math.floor(mins/60), m = mins%60;
                card.querySelector(".timer-eta").textContent = (""+h).padStart(2,"0")+":"+(""+m).padStart(2,"0");
            }, 1000);

            // wire buttons
            card.querySelector(".btn-pause").addEventListener("click", ()=>{
                if(t.running){
                    t.elapsedMs += (Date.now()-t.startedAt.getTime());
                    t.running = false;
                    card.querySelector(".btn-pause").innerHTML = \'<iconify-icon icon="solar:play-bold-duotone"></iconify-icon> Resume\';
                } else {
                    t.startedAt = new Date();
                    t.running = true;
                    card.querySelector(".btn-pause").innerHTML = \'<iconify-icon icon="solar:pause-bold-duotone"></iconify-icon> Pause\';
                }
            });
            card.querySelector(".btn-stop").addEventListener("click", ()=>{
                // finalize entry
                if(t.interval){ clearInterval(t.interval); }
                const totalMs = t.elapsedMs + (t.running ? (Date.now()-t.startedAt.getTime()) : 0);
                const mins = Math.round(totalMs/60000);
                // create a completed log from timer
                const today = new Date(); const date = today.toISOString().slice(0,10);
                entries.push({
                    resource: t.resource, date,
                    project: t.project, service: t.service, site: t.site,
                    start: "--:--", end: "--:--",
                    planned: 0, desc: "Captured from active timer",
                    status: "Completed", actualMins: mins
                });
                renderEntries();
                // remove card
                card.remove();
            });
        }

        // ---------------- On Ready ----------------
        document.addEventListener("DOMContentLoaded", function(){
            // Build dropdown menus for Log modal (add + edit) and filters + start timer
            buildMenu(document.getElementById("res_menu"), RESOURCES);
            buildMenu(document.getElementById("proj_menu"), PROJECTS);
            buildMenu(document.getElementById("srv_menu"), SERVICES);
            buildMenu(document.getElementById("site_menu"), SITES);

            buildMenu(document.getElementById("edit_res_menu"), RESOURCES);
            buildMenu(document.getElementById("edit_proj_menu"), PROJECTS);
            buildMenu(document.getElementById("edit_srv_menu"), SERVICES);
            buildMenu(document.getElementById("edit_site_menu"), SITES);

            buildMenu(document.getElementById("statusFilter_menu"), ["","Completed","Running"]);
            // Active timers: start form menus
            buildMenu(document.getElementById("t_res_menu"), RESOURCES);
            buildMenu(document.getElementById("t_proj_menu"), PROJECTS);
            buildMenu(document.getElementById("t_srv_menu"), SERVICES);
            buildMenu(document.getElementById("t_site_menu"), SITES);

            // wire dropdowns
            wireSingleSelect(document.getElementById("res_menu"),  document.getElementById("res_input"),  document.getElementById("res_btn"),  "Select resource");
            wireSingleSelect(document.getElementById("proj_menu"), document.getElementById("proj_input"), document.getElementById("proj_btn"), "Select project");
            wireSingleSelect(document.getElementById("srv_menu"),  document.getElementById("srv_input"),  document.getElementById("srv_btn"),  "Select service");
            wireSingleSelect(document.getElementById("site_menu"), document.getElementById("site_input"), document.getElementById("site_btn"), "Select site");

            wireSingleSelect(document.getElementById("edit_res_menu"),  document.getElementById("edit_res_input"),  document.getElementById("edit_res_btn"),  "Select resource");
            wireSingleSelect(document.getElementById("edit_proj_menu"), document.getElementById("edit_proj_input"), document.getElementById("edit_proj_btn"), "Select project");
            wireSingleSelect(document.getElementById("edit_srv_menu"),  document.getElementById("edit_srv_input"),  document.getElementById("edit_srv_btn"),  "Select service");
            wireSingleSelect(document.getElementById("edit_site_menu"), document.getElementById("edit_site_input"), document.getElementById("edit_site_btn"), "Select site");

            wireSingleSelect(document.getElementById("statusFilter_menu"), document.getElementById("statusFilter_hidden"), document.getElementById("statusFilter_btn"), "Status");

            wireSingleSelect(document.getElementById("t_res_menu"),  document.getElementById("t_res_input"),  document.getElementById("t_res_btn"),  "Resource");
            wireSingleSelect(document.getElementById("t_proj_menu"), document.getElementById("t_proj_input"), document.getElementById("t_proj_btn"), "Project");
            wireSingleSelect(document.getElementById("t_srv_menu"),  document.getElementById("t_srv_input"),  document.getElementById("t_srv_btn"),  "Service");
            wireSingleSelect(document.getElementById("t_site_menu"), document.getElementById("t_site_input"), document.getElementById("t_site_btn"), "Site");

            // Add Log form
            document.getElementById("addLogForm")?.addEventListener("submit", function(e){
                e.preventDefault();
                const d = formToObj(this);
                if(!d.resource || !d.project || !d.service || !d.site){
                    alert("Please select Resource, Project, Service and Site.");
                    return;
                }
                const mins = Math.max(0, toMinutes(d.end_time) - toMinutes(d.start_time));
                entries.push({
                    resource: d.resource,
                    date: d.date || new Date().toISOString().slice(0,10),
                    project: d.project, service: d.service, site: d.site,
                    start: d.start_time, end: d.end_time,
                    planned: d.planned_hours, desc: d.description,
                    status: "Completed",
                    actualMins: mins
                });
                renderEntries();
                // reset & close
                this.reset();
                $("#res_btn").textContent  = "Select resource";  $("#res_input").value = "";
                $("#proj_btn").textContent = "Select project";   $("#proj_input").value = "";
                $("#srv_btn").textContent  = "Select service";   $("#srv_input").value = "";
                $("#site_btn").textContent = "Select site";      $("#site_input").value = "";
                document.querySelector("#addLogModal .btn-close")?.click();
            });

            // Edit Log
            document.addEventListener("click", function(e){
                const btn = e.target.closest(".btn-edit-entry");
                if(!btn) return;
                const idx = Number(btn.getAttribute("data-idx"));
                const it  = entries[idx]; if(!it) return;

                document.getElementById("edit_idx").value = idx;

                $("#edit_res_btn").textContent  = it.resource; $("#edit_res_input").value = it.resource;
                $("#edit_proj_btn").textContent = it.project;  $("#edit_proj_input").value = it.project;
                $("#edit_srv_btn").textContent  = it.service;  $("#edit_srv_input").value = it.service;
                $("#edit_site_btn").textContent = it.site;     $("#edit_site_input").value = it.site;

                $("#edit_date").value = it.date || "";
                $("#edit_start").value = it.start || "";
                $("#edit_end").value   = it.end || "";
                $("#edit_planned").value = it.planned || "";
                $("#edit_desc").value    = it.desc || "";
            });

            document.getElementById("editLogForm")?.addEventListener("submit", function(e){
                e.preventDefault();
                const idx = Number($("#edit_idx").value);
                const d = formToObj(this);
                const mins = Math.max(0, toMinutes(d.end_time) - toMinutes(d.start_time));
                entries[idx] = {
                    resource: d.resource, date: d.date,
                    project: d.project, service: d.service, site: d.site,
                    start: d.start_time, end: d.end_time,
                    planned: d.planned_hours, desc: d.description,
                    status: "Completed", actualMins: mins
                };
                renderEntries();
                document.querySelector("#editLogModal .btn-close")?.click();
            });

            // Delete
            document.addEventListener("click", function(e){
                const del = e.target.closest(".btn-del-entry");
                if(!del) return;
                const idx = Number(del.getAttribute("data-idx"));
                entries.splice(idx,1);
                renderEntries();
            });

            // Filters
            $("#searchEntries").addEventListener("input", filterList);
            $("#dateFilter").addEventListener("change", filterList);
            $("#statusFilter_menu").addEventListener("click", ()=> setTimeout(filterList, 50));

            // Start new timer
            document.getElementById("startTimerBtn").addEventListener("click", ()=>{
                const r = $("#t_res_input").value, p = $("#t_proj_input").value, s = $("#t_srv_input").value, si = $("#t_site_input").value;
                if(!r || !p || !s || !si){ alert("Select Resource, Project, Service and Site."); return; }
                startTimer({resource:r, project:p, service:s, site:si});
                // reset
                $("#t_res_btn").textContent="Resource"; $("#t_res_input").value="";
                $("#t_proj_btn").textContent="Project";  $("#t_proj_input").value="";
                $("#t_srv_btn").textContent="Service";   $("#t_srv_input").value="";
                $("#t_site_btn").textContent="Site";     $("#t_site_input").value="";
            });

            // Seed with one demo entry
            entries.push({
                resource:"Sarah Johnson", date: "2024-02-05",
                project:"Network Upgrade", service:"Server Installation", site:"TechCorp HQ",
                start:"09:00", end:"17:00", planned:8, desc:"Completed server rack installation and initial configuration",
                status:"Completed", actualMins: (17*60)-(9*60)
            });
            renderEntries();
        });
    </script>';
@endphp

@section('content')

<div class="card h-100 p-0 radius-12">
    <div class="card-header border-bottom bg-base py-12 px-24">
        <ul class="nav nav-pills gap-2" id="timeTabs" role="tablist">
            <li class="nav-item" role="presentation">
                <button class="nav-link active" data-bs-toggle="tab" data-bs-target="#tab_entries" type="button" role="tab">Time Entries</button>
            </li>
            <li class="nav-item" role="presentation">
                <button class="nav-link" data-bs-toggle="tab" data-bs-target="#tab_timers" type="button" role="tab">Active Timers</button>
            </li>
            <li class="nav-item" role="presentation">
                <button class="nav-link" data-bs-toggle="tab" data-bs-target="#tab_analytics" type="button" role="tab">Analytics</button>
            </li>
        </ul>
    </div>

    <div class="tab-content">

        {{-- ===================== TAB: TIME ENTRIES ===================== --}}
        <div class="tab-pane fade show active" id="tab_entries" role="tabpanel">
            <div class="card-body p-24">

                <div class="d-flex align-items-center justify-content-between flex-wrap gap-3 mb-16">
                    <div class="d-flex align-items-center flex-wrap gap-3">
                        <div class="d-flex align-items-center" style="gap: 0;">
                            <form class="navbar-search" onsubmit="return false;" id="searchForm">
                                <input id="searchEntries" type="text" class="bg-base h-40-px w-auto" placeholder="Search by resource, project, or service">
                                <iconify-icon icon="ion:search-outline" class="icon"></iconify-icon>
                            </form>
                            <button type="button" onclick="if(typeof performSearch === 'function') performSearch(); else if(typeof filterEntries === 'function') filterEntries();" class="btn btn-sm btn-primary d-flex align-items-center justify-content-center" style="width: 40px; height: 40px; margin-left: -1px;" title="Search">
                                <iconify-icon icon="ion:search-outline" class="icon"></iconify-icon>
                            </button>
                        </div>
                        <a href="{{ url('/timetracking') }}" class="btn btn-sm btn-outline-secondary d-flex align-items-center gap-1" style="width: auto; height: 40px;" title="Clear Filter">
                            <iconify-icon icon="mdi:filter-off" class="icon"></iconify-icon>
                            <span>Clear Filter</span>
                        </a>

                        {{-- Status dropdown (styled like your component) --}}
                        <div class="dropdown">
                            <button id="statusFilter_btn" class="btn btn-outline-primary-600 not-active px-18 py-11 dropdown-toggle toggle-icon" type="button" data-bs-toggle="dropdown" aria-expanded="false"> Status </button>
                            <ul class="dropdown-menu" id="statusFilter_menu"></ul>
                            <input type="hidden" id="statusFilter_hidden" value="">
                        </div>

                        <input id="dateFilter" type="date" class="form-control radius-8 h-40-px" />
                    </div>

                    <button type="button"
                            class="btn btn-primary text-sm btn-sm px-12 py-12 radius-8 d-flex align-items-center gap-2"
                            data-bs-toggle="modal" data-bs-target="#addLogModal">
                        <iconify-icon icon="ic:baseline-plus" class="icon text-xl line-height-1"></iconify-icon>
                        Log Time
                    </button>
                </div>

                <div id="entriesWrap">
                    {{-- entries are rendered here --}}
                </div>
            </div>
        </div>

        {{-- ===================== TAB: ACTIVE TIMERS ===================== --}}
        <div class="tab-pane fade" id="tab_timers" role="tabpanel">
            <div class="card-body p-24">
                <div class="row g-3 align-items-end mb-16">
                    <div class="col-md-3">
                        <label class="form-label text-sm text-secondary-light mb-6">Resource</label>
                        <div class="dropdown w-100">
                            <button id="t_res_btn" class="btn btn-outline-primary-600 not-active px-18 py-11 dropdown-toggle toggle-icon w-100 text-start" type="button" data-bs-toggle="dropdown">Resource</button>
                            <ul class="dropdown-menu w-100" id="t_res_menu"></ul>
                            <input type="hidden" id="t_res_input">
                        </div>
                    </div>
                    <div class="col-md-3">
                        <label class="form-label text-sm text-secondary-light mb-6">Project</label>
                        <div class="dropdown w-100">
                            <button id="t_proj_btn" class="btn btn-outline-primary-600 not-active px-18 py-11 dropdown-toggle toggle-icon w-100 text-start" type="button" data-bs-toggle="dropdown">Project</button>
                            <ul class="dropdown-menu w-100" id="t_proj_menu"></ul>
                            <input type="hidden" id="t_proj_input">
                        </div>
                    </div>
                    <div class="col-md-3">
                        <label class="form-label text-sm text-secondary-light mb-6">Service</label>
                        <div class="dropdown w-100">
                            <button id="t_srv_btn" class="btn btn-outline-primary-600 not-active px-18 py-11 dropdown-toggle toggle-icon w-100 text-start" type="button" data-bs-toggle="dropdown">Service</button>
                            <ul class="dropdown-menu w-100" id="t_srv_menu"></ul>
                            <input type="hidden" id="t_srv_input">
                        </div>
                    </div>
                    <div class="col-md-3">
                        <label class="form-label text-sm text-secondary-light mb-6">Site</label>
                        <div class="dropdown w-100">
                            <button id="t_site_btn" class="btn btn-outline-primary-600 not-active px-18 py-11 dropdown-toggle toggle-icon w-100 text-start" type="button" data-bs-toggle="dropdown">Site</button>
                            <ul class="dropdown-menu w-100" id="t_site_menu"></ul>
                            <input type="hidden" id="t_site_input">
                        </div>
                    </div>
                    <div class="col-12 d-flex justify-content-start">
                        <button id="startTimerBtn" class="btn btn-primary px-24">Start Timer</button>
                    </div>
                </div>

                <div id="timersGrid" class="row row-cols-1 row-cols-md-2 g-3">
                    {{-- active timer cards appear here --}}
                </div>
            </div>
        </div>

        {{-- ===================== TAB: ANALYTICS ===================== --}}
        <div class="tab-pane fade" id="tab_analytics" role="tabpanel">
            <div class="card-body p-24">
                <div class="row g-3">
                    <div class="col-md-3">
                        <div class="card p-20">
                            <div class="text-secondary-light">Total Hours This Week</div>
                            <div class="fw-bold fs-4" id="anal_total_hours">0h</div>
                            <div class="text-success-600 text-sm mt-2">+% vs last week (demo)</div>
                        </div>
                    </div>
                    <div class="col-md-3">
                        <div class="card p-20">
                            <div class="text-secondary-light">Planned vs Actual</div>
                            <div class="fw-bold fs-4" id="anal_ratio">0%</div>
                            <div class="text-success-600 text-sm mt-2">Within target range</div>
                        </div>
                    </div>
                    <div class="col-md-3">
                        <div class="card p-20">
                            <div class="text-secondary-light">Billable Hours</div>
                            <div class="fw-bold fs-4" id="anal_billable">0h</div>
                            <div class="text-warning-600 text-sm mt-2">87% of total (demo)</div>
                        </div>
                    </div>
                    <div class="col-md-3">
                        <div class="card p-20">
                            <div class="text-secondary-light">Overtime Hours</div>
                            <div class="fw-bold fs-4" id="anal_overtime">0h</div>
                            <div class="text-danger-600 text-sm mt-2">Above target</div>
                        </div>
                    </div>
                </div>
            </div>
        </div>

    </div>
</div>

{{-- ===================== ADD LOG MODAL ===================== --}}
<div class="modal fade" id="addLogModal" tabindex="-1" aria-labelledby="addLogLabel" aria-hidden="true">
  <div class="modal-dialog modal-lg modal-dialog-centered">
    <div class="modal-content radius-16 bg-base">
      <div class="modal-header py-16 px-24 border border-top-0 border-start-0 border-end-0">
        <h1 class="modal-title fs-5" id="addLogLabel">Log Time Entry</h1>
        <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
      </div>
      <div class="modal-body p-24">
        <form id="addLogForm" action="#" method="POST">
          <div class="row g-3">
            <div class="col-md-6">
                <label class="form-label">Resource</label>
                <div class="dropdown w-100">
                    <button id="res_btn" class="btn btn-outline-primary-600 not-active px-18 py-11 dropdown-toggle toggle-icon w-100 text-start" type="button" data-bs-toggle="dropdown">Select resource</button>
                    <ul class="dropdown-menu w-100" id="res_menu"></ul>
                    <input type="hidden" id="res_input" name="resource">
                </div>
            </div>
            <div class="col-md-6">
                <label class="form-label">Date</label>
                <input type="date" name="date" class="form-control radius-8">
            </div>

            <div class="col-md-6">
                <label class="form-label">Project</label>
                <div class="dropdown w-100">
                    <button id="proj_btn" class="btn btn-outline-primary-600 not-active px-18 py-11 dropdown-toggle toggle-icon w-100 text-start" type="button" data-bs-toggle="dropdown">Select project</button>
                    <ul class="dropdown-menu w-100" id="proj_menu"></ul>
                    <input type="hidden" id="proj_input" name="project">
                </div>
            </div>
            <div class="col-md-6">
                <label class="form-label">Service</label>
                <div class="dropdown w-100">
                    <button id="srv_btn" class="btn btn-outline-primary-600 not-active px-18 py-11 dropdown-toggle toggle-icon w-100 text-start" type="button" data-bs-toggle="dropdown">Select service</button>
                    <ul class="dropdown-menu w-100" id="srv_menu"></ul>
                    <input type="hidden" id="srv_input" name="service">
                </div>
            </div>

            <div class="col-12">
                <label class="form-label">Site</label>
                <div class="dropdown w-100">
                    <button id="site_btn" class="btn btn-outline-primary-600 not-active px-18 py-11 dropdown-toggle toggle-icon w-100 text-start" type="button" data-bs-toggle="dropdown">Select site</button>
                    <ul class="dropdown-menu w-100" id="site_menu"></ul>
                    <input type="hidden" id="site_input" name="site">
                </div>
            </div>

            <div class="col-md-4">
                <label class="form-label">Start Time</label>
                <input type="time" name="start_time" class="form-control radius-8">
            </div>
            <div class="col-md-4">
                <label class="form-label">End Time</label>
                <input type="time" name="end_time" class="form-control radius-8">
            </div>
            <div class="col-md-4">
                <label class="form-label">Planned Hours</label>
                <input type="text" name="planned_hours" class="form-control radius-8" placeholder="e.g., 8">
            </div>

            <div class="col-12">
                <label class="form-label">Description</label>
                <textarea name="description" rows="3" class="form-control radius-8" placeholder="Describe the work performed..."></textarea>
            </div>

            <div class="d-flex align-items-center justify-content-between mt-12">
                <button type="reset" class="btn border px-24" data-bs-dismiss="modal">Cancel</button>
                <button type="submit" class="btn btn-primary px-24">Log Time</button>
            </div>
          </div>
        </form>
      </div>
    </div>
  </div>
</div>

{{-- ===================== EDIT LOG MODAL ===================== --}}
<div class="modal fade" id="editLogModal" tabindex="-1" aria-labelledby="editLogLabel" aria-hidden="true">
  <div class="modal-dialog modal-lg modal-dialog-centered">
    <div class="modal-content radius-16 bg-base">
      <div class="modal-header py-16 px-24 border border-top-0 border-start-0 border-end-0">
        <h1 class="modal-title fs-5" id="editLogLabel">Edit Time Entry</h1>
        <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
      </div>
      <div class="modal-body p-24">
        <form id="editLogForm" action="#" method="POST">
          <input type="hidden" id="edit_idx">
          <div class="row g-3">
            <div class="col-md-6">
                <label class="form-label">Resource</label>
                <div class="dropdown w-100">
                    <button id="edit_res_btn" class="btn btn-outline-primary-600 not-active px-18 py-11 dropdown-toggle toggle-icon w-100 text-start" type="button" data-bs-toggle="dropdown">Select resource</button>
                    <ul class="dropdown-menu w-100" id="edit_res_menu"></ul>
                    <input type="hidden" id="edit_res_input" name="resource">
                </div>
            </div>
            <div class="col-md-6">
                <label class="form-label">Date</label>
                <input id="edit_date" type="date" name="date" class="form-control radius-8">
            </div>

            <div class="col-md-6">
                <label class="form-label">Project</label>
                <div class="dropdown w-100">
                    <button id="edit_proj_btn" class="btn btn-outline-primary-600 not-active px-18 py-11 dropdown-toggle toggle-icon w-100 text-start" type="button" data-bs-toggle="dropdown">Select project</button>
                    <ul class="dropdown-menu w-100" id="edit_proj_menu"></ul>
                    <input type="hidden" id="edit_proj_input" name="project">
                </div>
            </div>
            <div class="col-md-6">
                <label class="form-label">Service</label>
                <div class="dropdown w-100">
                    <button id="edit_srv_btn" class="btn btn-outline-primary-600 not-active px-18 py-11 dropdown-toggle toggle-icon w-100 text-start" type="button" data-bs-toggle="dropdown">Select service</button>
                    <ul class="dropdown-menu w-100" id="edit_srv_menu"></ul>
                    <input type="hidden" id="edit_srv_input" name="service">
                </div>
            </div>

            <div class="col-12">
                <label class="form-label">Site</label>
                <div class="dropdown w-100">
                    <button id="edit_site_btn" class="btn btn-outline-primary-600 not-active px-18 py-11 dropdown-toggle toggle-icon w-100 text-start" type="button" data-bs-toggle="dropdown">Select site</button>
                    <ul class="dropdown-menu w-100" id="edit_site_menu"></ul>
                    <input type="hidden" id="edit_site_input" name="site">
                </div>
            </div>

            <div class="col-md-4">
                <label class="form-label">Start Time</label>
                <input id="edit_start" type="time" name="start_time" class="form-control radius-8">
            </div>
            <div class="col-md-4">
                <label class="form-label">End Time</label>
                <input id="edit_end" type="time" name="end_time" class="form-control radius-8">
            </div>
            <div class="col-md-4">
                <label class="form-label">Planned Hours</label>
                <input id="edit_planned" type="text" name="planned_hours" class="form-control radius-8">
            </div>

            <div class="col-12">
                <label class="form-label">Description</label>
                <textarea id="edit_desc" name="description" rows="3" class="form-control radius-8"></textarea>
            </div>

            <div class="d-flex align-items-center justify-content-between mt-12">
                <button type="button" class="btn border px-24" data-bs-dismiss="modal">Cancel</button>
                <button type="submit" class="btn btn-primary px-24">Save Changes</button>
            </div>
          </div>
        </form>
      </div>
    </div>
  </div>
</div>

@endsection
