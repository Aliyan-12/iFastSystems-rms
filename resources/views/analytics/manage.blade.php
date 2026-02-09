@extends('layout.layout')

@php
    $title    = 'Analytics & Reports';

    $script = '<script>
        // -------- Demo data (5 projects) --------
        const PROJECTS = [
          {
            name: "Network Infrastructure Upgrade",
            client: "TechCorp Solutions",
            progress: 85, status: "On Track",
            spent: 212500, budget: 250000, // -15%
            actualDays: 78, plannedDays: 90, // -12 days
            team: { internal: 6, external: 2 }
          },
          {
            name: "Data Center Migration",
            client: "Global Manufacturing",
            progress: 45, status: "Delayed",
            spent: 195000, budget: 180000, // +8%
            actualDays: 135, plannedDays: 120, // +15 days
            team: { internal: 8, external: 4 }
          },
          {
            name: "Cloud Readiness Assessment",
            client: "BlueSky Retail",
            progress: 60, status: "At Risk",
            spent: 80000, budget: 120000, // -33%
            actualDays: 40, plannedDays: 45, // -5 days
            team: { internal: 4, external: 1 }
          },
          {
            name: "Office Wi-Fi Overhaul",
            client: "Acme Holdings",
            progress: 70, status: "On Track",
            spent: 45000, budget: 60000, // -25%
            actualDays: 20, plannedDays: 30, // -10 days
            team: { internal: 3, external: 2 }
          },
          {
            name: "Disaster Recovery Implementation",
            client: "Finserve Bank",
            progress: 52, status: "Delayed",
            spent: 150000, budget: 140000, // +7%
            actualDays: 95, plannedDays: 80, // +15 days
            team: { internal: 5, external: 3 }
          }
        ];

        // -------- Helpers --------
        const $ = (sel, root=document)=>root.querySelector(sel);
        const esc = (v)=> (v||"").replaceAll("\'", "&#39;");
        const CURRENCY_SYMBOL = '{{ App\Helpers\CurrencyHelper::symbol() }}';
        const money = (n)=>CURRENCY_SYMBOL + n.toLocaleString();

        function pill(status){
          const s = (status||"").toLowerCase();
          if(s === "delayed")  return \'<span class="px-10 py-4 radius-16 text-sm bg-danger-focus text-danger-600 border border-danger-main">Delayed</span>\';
          if(s === "at risk")  return \'<span class="px-10 py-4 radius-16 text-sm bg-warning-50 text-warning-700 border border-warning-200">At Risk</span>\';
          if(s === "completed")return \'<span class="px-10 py-4 radius-16 text-sm bg-success-focus text-success-600 border border-success-main">Completed</span>\';
          return \'<span class="px-10 py-4 radius-16 text-sm bg-primary-50 text-primary-600 border border-primary-200">On Track</span>\';
        }
        function deltaPct(spent, budget){
          if(!budget) return 0;
          return Math.round(((spent/budget)-1)*100);
        }
        function deltaDays(actual, planned){
          return actual - planned; // + late / - early
        }

        function renderKPIs(){
          const total = PROJECTS.length;
          const budgetHit = PROJECTS.filter(p => p.spent <= p.budget).length;
          const timeHit   = PROJECTS.filter(p => p.actualDays <= p.plannedDays).length;
          const budgetPerf = Math.round((budgetHit/total)*100);
          const timeAcc    = Math.round((timeHit/total)*100);
          $("#kpi_total").textContent   = total;
          $("#kpi_budget").textContent  = budgetPerf + "%";
          $("#kpi_time").textContent    = timeAcc + "%";
          // simple demo util %
          $("#kpi_util").textContent    = "87%";
        }

        function renderProjects(list){
          const wrap = $("#ppaList");
          wrap.innerHTML = list.map((p)=>{
            const pct  = Math.max(0, Math.min(100, p.progress));
            const dPct = deltaPct(p.spent, p.budget); // +over / -under
            const dDay = deltaDays(p.actualDays, p.plannedDays);
            const dPctCls = dPct <= 0 ? "text-success-600" : "text-danger-600";
            const dDayCls = dDay <= 0 ? "text-success-600" : "text-danger-600";
            return `
            <div class="card p-20 mb-12">
              <div class="d-flex align-items-center justify-content-between gap-3 flex-wrap">
                <div>
                  <div class="fw-semibold">${esc(p.name)}</div>
                  <div class="text-secondary-light text-sm">${esc(p.client)}</div>
                </div>
                <div class="d-flex align-items-center gap-2">
                  ${pill(p.status)}
                  <span class="text-secondary-light">${pct}%</span>
                </div>
              </div>

              <div class="mt-12">
                <div class="bg-neutral-200 radius-8 w-100" style="height:8px;">
                  <div class="bg-primary-600 h-100 radius-8" style="width:${pct}%"></div>
                </div>
              </div>

              <div class="row gx-4 gy-2 mt-14">
                <div class="col-lg-4">
                  <div class="text-secondary-light text-sm mb-4">Budget Performance</div>
                  <div class="d-flex align-items-baseline gap-8">
                    <div class="fw-medium">${money(p.spent)}</div>
                    <div class="${dPctCls} text-sm">${dPct>0?"+":""}${dPct}%</div>
                  </div>
                  <div class="text-secondary-light text-xs">Budget: ${money(p.budget)}</div>
                </div>

                <div class="col-lg-4">
                  <div class="text-secondary-light text-sm mb-4">Timeline Performance</div>
                  <div class="d-flex align-items-baseline gap-8">
                    <div class="fw-medium">${p.actualDays} days</div>
                    <div class="${dDayCls} text-sm">${dDay>0?"+":""}${dDay} days</div>
                  </div>
                  <div class="text-secondary-light text-xs">Planned: ${p.plannedDays} days</div>
                </div>

                <div class="col-lg-4">
                  <div class="text-secondary-light text-sm mb-4">Team Composition</div>
                  <div class="d-flex align-items-center gap-16">
                    <div class="d-flex align-items-center gap-6">
                      <span class="w-10-px h-10-px bg-primary-600 rounded-circle"></span>
                      <span class="text-sm">${p.team.internal} Internal</span>
                    </div>
                    <div class="d-flex align-items-center gap-6">
                      <span class="w-10-px h-10-px bg-warning-600 rounded-circle"></span>
                      <span class="text-sm">${p.team.external} External</span>
                    </div>
                  </div>
                </div>
              </div>
            </div>`;
          }).join("");
        }

        // Dropdown wiring (period)
        function wirePeriodDropdown(){
          const btn = document.getElementById("periodBtn");
          const menu = document.getElementById("periodMenu");
          menu.addEventListener("click", (e)=>{
            const a = e.target.closest(".period-item"); if(!a) return;
            btn.textContent = a.textContent.trim();
          });
        }

        document.addEventListener("DOMContentLoaded", function(){
          renderKPIs();
          renderProjects(PROJECTS);
          wirePeriodDropdown();

          // Search/filter (optional)
          const q = document.getElementById("ppaSearch");
          q.addEventListener("input", ()=>{
            const term = (q.value||"").toLowerCase();
            const filtered = PROJECTS.filter(p =>
              (p.name+p.client+p.status).toLowerCase().includes(term)
            );
            renderProjects(filtered);
          });
        });
    </script>';
@endphp

@section('content')

<div class=" h-100 p-0 radius-12">
    <div class="card-header bg-base py-16 px-24 d-flex align-items-center justify-content-between">
        <div class="fw-semibold">Analysis Period</div>
        <div class="dropdown">
            <button id="periodBtn" class="btn btn-outline-primary-600 not-active px-18 py-11 dropdown-toggle toggle-icon" type="button" data-bs-toggle="dropdown" aria-expanded="false">
                This Month
            </button>
            <ul class="dropdown-menu" id="periodMenu">
                <li><a class="dropdown-item px-16 py-8 rounded text-secondary-light bg-hover-neutral-200 text-hover-neutral-900 period-item" href="javascript:void(0)">This Week</a></li>
                <li><a class="dropdown-item px-16 py-8 rounded text-secondary-light bg-hover-neutral-200 text-hover-neutral-900 period-item" href="javascript:void(0)">This Month</a></li>
                <li><a class="dropdown-item px-16 py-8 rounded text-secondary-light bg-hover-neutral-200 text-hover-neutral-900 period-item" href="javascript:void(0)">This Quarter</a></li>
                <li><a class="dropdown-item px-16 py-8 rounded text-secondary-light bg-hover-neutral-200 text-hover-neutral-900 period-item" href="javascript:void(0)">This Year</a></li>
            </ul>
        </div>
    </div>

    <div class="card-body p-24">
        {{-- KPI cards --}}
        <div class="row g-3 mb-16">
            <div class="col-md-3">
                <div class="card p-20 h-100">
                    <div class="text-secondary-light">Total Projects</div>
                    <div class="fs-3 fw-bold" id="kpi_total">0</div>
                    <div class="text-success-600 text-sm mt-2">+12.5% from last quarter</div>
                </div>
            </div>
            <div class="col-md-3">
                <div class="card p-20 h-100">
                    <div class="text-secondary-light">Resource Utilization</div>
                    <div class="fs-3 fw-bold" id="kpi_util">0%</div>
                    <div class="text-success-600 text-sm mt-2">+3.2% from last month</div>
                </div>
            </div>
            <div class="col-md-3">
                <div class="card p-20 h-100">
                    <div class="text-secondary-light">Budget Performance</div>
                    <div class="fs-3 fw-bold" id="kpi_budget">0%</div>
                    <div class="text-success-600 text-sm mt-2">+5.1% improvement</div>
                </div>
            </div>
            <div class="col-md-3">
                <div class="card p-20 h-100">
                    <div class="text-secondary-light">Time Accuracy</div>
                    <div class="fs-3 fw-bold" id="kpi_time">0%</div>
                    <div class="text-success-600 text-sm mt-2">+2.3% variance reduced</div>
                </div>
            </div>
        </div>

        {{-- Project Performance Analysis --}}
        <div class="card p-20">
            <div class="d-flex align-items-center justify-content-between flex-wrap gap-3 mb-12">
                <div class="d-flex align-items-center gap-8">
                    <iconify-icon icon="mdi:chart-line" class="text-primary-600"></iconify-icon>
                    <h6 class="mb-0">Project Performance Analysis</h6>
                </div>
                <form class="navbar-search" onsubmit="return false;">
                    <input id="ppaSearch" type="text" class="bg-base h-40-px w-auto" placeholder="Search projects, client or status">
                    <iconify-icon icon="ion:search-outline" class="icon"></iconify-icon>
                </form>
                <a href="{{ url('/analytics') }}" class="btn btn-sm btn-outline-secondary d-flex align-items-center gap-1" style="width: auto; height: 40px;" title="Clear Filter">
                    <iconify-icon icon="mdi:filter-off" class="icon"></iconify-icon>
                    <span>Clear Filter</span>
                </a>
            </div>

            <div id="ppaList">
                {{-- JS will inject the 5 demo project cards here --}}
            </div>
        </div>
    </div>
</div>

@endsection
