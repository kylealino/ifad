<?php
// VRP - Requests: the whole flow on one page (Vrp\MyRequest). Everyone sees
// their own requests, VRP staff every request; the record window shows the
// action for the step a request is at to whoever may take it (myrequest.js).
echo view('templates/myheader.php', ['pageTitle' => 'Requests']);
$json = JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT;
?>
<head>
<?= view('vrp/templates/vrp-styles') ?>
</head>
<div class="container-fluid">
    <input type="hidden" id="__siteurl" data-mesiteurl="<?=site_url();?>" />
    <div class="row me-outp-msg mx-0"></div>

    <div class="fods-page-head">
        <div>
            <nav aria-label="breadcrumb">
                <ol class="breadcrumb mb-1">
                    <li class="breadcrumb-item"><a href="<?=site_url('portal');?>"><i class="ti ti-home"></i></a></li>
                    <li class="breadcrumb-item"><a href="#">VRP</a></li>
                    <li class="breadcrumb-item active" aria-current="page">Requests</li>
                </ol>
            </nav>
            <h1 class="fods-page-title">Requests</h1>
            <p class="fods-page-sub"><?= $staff
                ? 'Every vehicle request and job order. Open one to take the step it is at: approve, schedule, or close it from the trip ticket.'
                : 'Book a vehicle or file a job order / repair request, then follow it from approval to completion.' ?></p>
        </div>
        <div class="fods-page-actions d-flex flex-wrap gap-2">
            <select class="form-select form-select-sm fods-year" id="reqYear" aria-label="Year"></select>
            <button type="button" class="btn btn-fods-ghost btn-sm px-3 py-2" data-new-request="job"><i class="ti ti-tool me-1"></i> Job order</button>
            <button type="button" class="btn btn-fods btn-sm px-3 py-2" data-new-request="vehicle"><i class="ti ti-car me-1"></i> Book a vehicle</button>
        </div>
    </div>

    <!-- Stat cards (myrequest.js, for the selected year); each also filters the list -->
    <div class="row g-3 mb-4">
        <div class="col-6 col-xl-3">
            <button type="button" class="fods-stat" data-table="reqTable" data-filter="pending">
                <div class="fods-stat-icon tone-amber"><i class="ti ti-hourglass"></i></div>
                <div><div class="fods-stat-value" data-card-value="pending">0</div><div class="fods-stat-label" data-card-label="pending">For approval</div></div>
            </button>
        </div>
        <div class="col-6 col-xl-3">
            <button type="button" class="fods-stat" data-table="reqTable" data-filter="approved">
                <div class="fods-stat-icon tone-indigo"><i class="ti ti-calendar-plus"></i></div>
                <div><div class="fods-stat-value" data-card-value="approved">0</div><div class="fods-stat-label" data-card-label="approved">To schedule</div></div>
            </button>
        </div>
        <div class="col-6 col-xl-3">
            <button type="button" class="fods-stat" data-table="reqTable" data-filter="ongoing">
                <div class="fods-stat-icon tone-teal"><i class="ti ti-route"></i></div>
                <div><div class="fods-stat-value" data-card-value="ongoing">0</div><div class="fods-stat-label" data-card-label="ongoing">Ongoing</div></div>
            </button>
        </div>
        <div class="col-6 col-xl-3">
            <button type="button" class="fods-stat" data-table="reqTable" data-filter="completed">
                <div class="fods-stat-icon tone-green"><i class="ti ti-circle-check"></i></div>
                <div><div class="fods-stat-value" data-card-value="completed">0</div><div class="fods-stat-label" data-card-label="completed">Completed</div></div>
            </button>
        </div>
    </div>

    <ul class="nav fods-tabs mb-3" role="tablist">
        <li class="nav-item"><button class="nav-link active" type="button" data-bs-toggle="tab" data-bs-target="#reqPaneList"><i class="ti ti-list"></i>List</button></li>
        <li class="nav-item"><button class="nav-link" type="button" data-bs-toggle="tab" data-bs-target="#reqPaneCalendar"><i class="ti ti-calendar-week"></i>Calendar</button></li>
    </ul>
    <div class="tab-content">
        <div class="tab-pane fade show active" id="reqPaneList">
            <div class="fods-card">
                <div class="fods-card-head">
                    <!-- type pills (Vehicles / Job orders) and stage pills work together; All clears both -->
                    <div class="fods-filter" id="reqTableFilter">
                        <button type="button" class="active" data-filter="all">All</button>
                        <button type="button" data-type="vehicle">Vehicles</button>
                        <button type="button" data-type="job">Job orders</button>
                        <button type="button" data-filter="disapproved">Returned</button>
                        <button type="button" data-filter="cancelled">Cancelled</button>
                        <button type="button" data-filter="rate">To rate</button>
                        <?php if ($staff): ?><button type="button" data-filter="mine">Mine</button><?php endif; ?>
                    </div>
                    <div class="fods-search">
                        <i class="ti ti-search"></i>
                        <input type="search" class="form-control form-control-sm" id="reqTableSearch" placeholder="Search request no., requester, destination, plate...">
                    </div>
                </div>
                <div class="fods-card-body fods-dt">
                    <table id="reqTable" class="table fods-table fods-table-stack w-100">
                        <thead>
                            <tr>
                                <th>Request</th>
                                <?php if ($staff): ?><th class="d-none d-md-table-cell">Requested by</th><?php endif; ?>
                                <th>Status</th>
                                <th class="d-none d-lg-table-cell">Schedule / assignment</th>
                                <th class="d-none d-xl-table-cell">Filed</th>
                                <th class="text-end"></th>
                            </tr>
                        </thead>
                    </table>
                </div>
            </div>
        </div>
        <div class="tab-pane fade" id="reqPaneCalendar">
            <!-- month / week / day / list of scheduled, ongoing and completed requests, and the
                 dates asked for on requests not yet scheduled (myrequest.js __calendar) -->
            <div class="fods-card"><div class="fods-card-body pt-3">
                <div class="vrp-cal-bar">
                    <div class="vrp-cal-nav">
                        <button type="button" class="btn btn-sm btn-fods-ghost" id="calPrev" aria-label="Previous"><i class="ti ti-chevron-left"></i></button>
                        <button type="button" class="btn btn-sm btn-fods-ghost" id="calToday">Today</button>
                        <button type="button" class="btn btn-sm btn-fods-ghost" id="calNext" aria-label="Next"><i class="ti ti-chevron-right"></i></button>
                        <h5 id="calTitle"></h5>
                    </div>
                    <div class="vrp-cal-tools">
                        <div class="fods-segment" id="calViews" role="tablist">
                            <button type="button" class="nav-link" data-view="month">Month</button>
                            <button type="button" class="nav-link" data-view="week">Week</button>
                            <button type="button" class="nav-link" data-view="day">Day</button>
                            <button type="button" class="nav-link" data-view="list">List</button>
                        </div>
                    </div>
                </div>
                <div class="vrp-cal-filters">
                    <select class="form-select form-select-sm" id="calType" aria-label="Request type">
                        <option value="">Vehicle trips and job orders</option>
                        <option value="vehicle">Vehicle trips</option>
                        <option value="job">Job orders</option>
                    </select>
                    <select class="form-select form-select-sm" id="calVehicle" aria-label="Vehicle"></select>
                    <div class="form-check form-switch m-0">
                        <input class="form-check-input" type="checkbox" id="calAsked" checked>
                        <label class="form-check-label" for="calAsked">Include requests not yet scheduled</label>
                    </div>
                    <div class="form-check form-switch m-0">
                        <input class="form-check-input" type="checkbox" id="calDone" checked>
                        <label class="form-check-label" for="calDone">Include accomplished</label>
                    </div>
                </div>
                <div class="vrp-cal-sum" id="calSum"></div>
                <div id="reqCalendar"></div>
                <div class="vrp-cal-legend">
                    <span><i class="vrp-cal-key t-vehicle k-booked"></i>Vehicle trip</span>
                    <span><i class="vrp-cal-key t-job k-booked"></i>Job order</span>
                    <span><i class="vrp-cal-key k-live"></i>In progress</span>
                    <span><i class="vrp-cal-key k-done"></i>Accomplished</span>
                    <span><i class="vrp-cal-key t-vehicle k-asked"></i>Requested date, not yet scheduled</span>
                </div>
            </div></div>
        </div>
    </div>
</div>

<!-- ============================= REQUEST FORM ============================= -->
<div class="modal fade fods-modal fods-flat" id="reqModal" tabindex="-1" aria-hidden="true" data-bs-backdrop="static">
    <div class="modal-dialog modal-lg modal-dialog-centered modal-dialog-scrollable modal-fullscreen-md-down">
        <div class="modal-content">
            <form id="reqForm" novalidate>
                <div class="modal-header">
                    <div class="d-flex align-items-center" style="min-width:0">
                        <div class="fods-modal-icon tone-teal" id="reqModalIcon"><i class="ti ti-car"></i></div>
                        <div style="min-width:0">
                            <h5 class="modal-title text-truncate" id="reqModalTitle">New request</h5>
                            <div class="fods-modal-sub" id="reqModalSub">It goes to the approver as soon as you submit it.</div>
                        </div>
                    </div>
                    <button type="button" class="btn-close ms-auto" data-bs-dismiss="modal" aria-label="Close"></button>
                </div>
                <div class="modal-body">
                    <input type="hidden" id="req_recid" value="">
                    <div id="reqBanner" class="alert alert-danger d-none"></div>

                    <section class="fods-fsec">
                        <div class="fods-fsec-head"><h6>What do you need?</h6></div>
                        <div class="vrp-kind" role="radiogroup" aria-label="Kind of request">
                            <button type="button" data-kind="vehicle" role="radio"><i class="ti ti-car"></i><span><b>Vehicle</b><small>A service vehicle and driver for an official trip</small></span></button>
                            <button type="button" data-kind="job" role="radio"><i class="ti ti-tool"></i><span><b>Job order / repair</b><small>Repair, maintenance or other work on a facility, equipment or vehicle</small></span></button>
                        </div>
                    </section>

                    <section class="fods-fsec">
                        <div class="fods-fsec-head"><h6>Requested by</h6></div>
                        <div class="row g-3">
                            <div class="col-md-6">
                                <label class="form-label" for="req_name">Name</label>
                                <input type="text" class="form-control" id="req_name" readonly>
                            </div>
                            <div class="col-md-6">
                                <label class="form-label" for="req_office">Office</label>
                                <input type="text" class="form-control" id="req_office" readonly>
                            </div>
                            <div class="col-md-6">
                                <label class="form-label" for="contact_no">Contact no.</label>
                                <input type="text" class="form-control" id="contact_no" maxlength="50" placeholder="Mobile or local no.">
                            </div>
                        </div>
                    </section>

                    <!-- Vehicle request -->
                    <section class="fods-fsec" data-for="vehicle">
                        <div class="fods-fsec-head"><h6>Trip</h6></div>
                        <div class="row g-3">
                            <div class="col-12">
                                <label class="form-label req" for="destination">Destination</label>
                                <input type="text" class="form-control" id="destination" maxlength="250" placeholder="Where you are going">
                            </div>
                            <div class="col-md-6">
                                <label class="form-label req" for="trip_from">Leaving</label>
                                <input type="datetime-local" class="form-control" id="trip_from">
                            </div>
                            <div class="col-md-6">
                                <label class="form-label req" for="trip_to">Back by</label>
                                <input type="datetime-local" class="form-control" id="trip_to">
                            </div>
                            <div class="col-6 col-md-3">
                                <label class="form-label req" for="passenger_count">Passengers</label>
                                <input type="number" class="form-control" id="passenger_count" min="1" max="60" value="1">
                            </div>
                            <div class="col-6 col-md-4">
                                <label class="form-label" for="vehicle_type_pref">Preferred vehicle</label>
                                <select class="form-select" id="vehicle_type_pref"></select>
                            </div>
                            <div class="col-12">
                                <label class="form-label" for="passengers">Names of passengers</label>
                                <textarea class="form-control" id="passengers" rows="2" placeholder="One per line"></textarea>
                            </div>
                        </div>
                    </section>

                    <!-- Job order / repair request -->
                    <section class="fods-fsec" data-for="job">
                        <div class="fods-fsec-head"><h6>Job order</h6></div>
                        <div class="row g-3">
                            <div class="col-md-6">
                                <label class="form-label req" for="job_category">Kind of work</label>
                                <select class="form-select" id="job_category"></select>
                            </div>
                            <div class="col-6 col-md-3">
                                <label class="form-label" for="priority">Priority</label>
                                <select class="form-select" id="priority"></select>
                            </div>
                            <div class="col-6 col-md-3">
                                <label class="form-label" for="preferred_date">Needed by</label>
                                <input type="date" class="form-control" id="preferred_date">
                            </div>
                            <div class="col-12">
                                <label class="form-label req" for="location">Location</label>
                                <input type="text" class="form-control" id="location" maxlength="250" placeholder="Building, floor, room">
                            </div>
                            <div class="col-md-6">
                                <label class="form-label" for="asset_id">Facility / equipment</label>
                                <select class="form-select" id="asset_id"></select>
                            </div>
                            <div class="col-md-6">
                                <label class="form-label" for="job_vehicle_id">Or a vehicle</label>
                                <select class="form-select" id="job_vehicle_id"></select>
                            </div>
                        </div>
                    </section>

                    <section class="fods-fsec">
                        <div class="fods-fsec-head"><h6 id="purposeHead">Purpose</h6></div>
                        <textarea class="form-control" id="purpose" rows="3" maxlength="2000"></textarea>
                    </section>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-sm btn-fods-ghost px-3" data-bs-dismiss="modal">Cancel</button>
                    <button type="submit" class="btn btn-sm btn-fods px-4" id="reqSubmitBtn"><i class="ti ti-send me-1"></i>Submit request</button>
                </div>
            </form>
        </div>
    </div>
</div>

<?= view('vrp/templates/vrp-record-modal', [
    'history' => $staff,
    'panel' => '
        <!-- tracking of a scheduled vehicle trip on its route (estimated: no GPS), myrequest.js -->
        <div class="vrp-panel d-none" id="trackBox">
            <div class="d-flex flex-wrap justify-content-between align-items-start gap-2 mb-2">
                <h6 class="mb-0"><i class="ti ti-map-pin text-teal"></i>Live tracking</h6>
                <span class="small text-muted" id="trackRoute"></span>
            </div>
            <div class="fw-bold" id="trackState"></div>
            <div class="small text-muted mb-2" id="trackSub"></div>
            <div id="trackMap" class="vrp-map" style="height:260px"></div>
            <div class="vrp-legend"><span><i class="l-solid"></i>Road still to drive</span><span><i class="l-dot"></i>Already driven</span><span>Position estimated from the schedule (no GPS)</span></div>
        </div>

        <!-- trip log: departures and arrivals recorded by hand as the driver reports in (no GPS
             yet; 50003 / 49003 record, everyone who sees the request reads), myrequest.js -->
        <div class="vrp-panel d-none" id="tripLog">
            <div class="d-flex flex-wrap justify-content-between align-items-baseline gap-2 mb-2">
                <h6 class="mb-0"><i class="ti ti-clipboard-list text-teal"></i>Trip log</h6>
                <span class="small text-muted">Departures and arrivals, recorded as the driver reports in (no GPS yet)</span>
            </div>
            <ol class="vrp-tlog" id="tlList"></ol>
        </div>

        <!-- schedule and assign (49003), on an approved / scheduled request -->
        <div class="vrp-panel d-none" id="schPanel">
            <h6><i class="ti ti-calendar-event text-teal"></i><span id="schPanelTitle">Schedule and assign</span></h6>
            <div class="row g-3">
                <div class="col-md-6">
                    <label class="form-label req" for="sch_start">Starts</label>
                    <input type="datetime-local" class="form-control" id="sch_start">
                </div>
                <div class="col-md-6">
                    <label class="form-label req" for="sch_end">Ends</label>
                    <input type="datetime-local" class="form-control" id="sch_end">
                </div>
                <!-- availability for the window above: one tile per vehicle / driver, free ones
                     first; a click picks it (the hidden selects hold the values), myrequest.js -->
                <div class="col-12" data-for="vehicle">
                    <div class="vrp-avail-sum" id="avSummary"></div>
                    <div class="vrp-pick-head">
                        <span class="form-label req mb-0" id="avVehLabel">Vehicle</span>
                        <div class="vrp-pick-types" id="avTypes" role="group" aria-label="Vehicle type"></div>
                    </div>
                    <div class="vrp-pick-grid" id="avVehicles" role="radiogroup" aria-labelledby="avVehLabel"></div>
                    <select class="d-none" id="sch_vehicle" aria-hidden="true" tabindex="-1"></select>
                </div>
                <div class="col-12" data-for="vehicle">
                    <div class="vrp-pick-head">
                        <span class="form-label req mb-0" id="avDrvLabel">Driver</span>
                    </div>
                    <div class="vrp-pick-grid is-drivers" id="avDrivers" role="radiogroup" aria-labelledby="avDrvLabel"></div>
                    <select class="d-none" id="sch_driver" aria-hidden="true" tabindex="-1"></select>
                </div>
                <div class="col-12" data-for="job">
                    <label class="form-label req" for="sch_assigned">Assigned to</label>
                    <input type="text" class="form-control" id="sch_assigned" maxlength="150" placeholder="Technician, team or contractor">
                </div>
                <div class="col-12">
                    <label class="form-label" for="sch_notes">Notes</label>
                    <input type="text" class="form-control" id="sch_notes" maxlength="250" placeholder="Pick-up point, things to bring, contact person...">
                </div>
                <!-- route for live tracking: the office, the places picked (search or click the
                     map, drag a pin to adjust), back to the office; the road route comes from OSRM -->
                <div class="col-12" data-for="vehicle">
                    <div class="vrp-route">
                        <div class="vrp-route-top">
                            <div>
                                <div class="vrp-route-title"><i class="ti ti-route-2"></i>Route for live tracking</div>
                                <div class="vrp-route-help">Search the destination and any stops, or click them on the map. Drag a pin to adjust it.</div>
                            </div>
                            <div class="vrp-route-stats" id="rtSummary"></div>
                        </div>
                        <div class="vrp-route-grid">
                            <div class="vrp-route-side">
                                <div class="vrp-route-search">
                                    <i class="ti ti-search"></i>
                                    <input type="text" class="form-control" id="rtSearch" placeholder="Search a place, e.g. Landbank Taguig" autocomplete="off" role="combobox" aria-autocomplete="list" aria-expanded="false" aria-controls="rtResults" aria-label="Search a place to add">
                                    <div class="vrp-route-results d-none" id="rtResults" role="listbox"></div>
                                </div>
                                <ol class="vrp-route-list" id="rtList"></ol>
                                <div class="form-check form-switch mt-1 mb-0">
                                    <input class="form-check-input" type="checkbox" id="rtReturn" checked>
                                    <label class="form-check-label small" for="rtReturn">Back to the office after the last place</label>
                                </div>
                            </div>
                            <div class="vrp-route-mapbox">
                                <div id="rtMap" class="vrp-map"></div>
                                <button type="button" class="vrp-route-fit" id="rtFitBtn" title="Show the whole route"><i class="ti ti-focus-centered"></i></button>
                                <div class="vrp-route-maphint"><i class="ti ti-click"></i>Click the map to add a place</div>
                            </div>
                        </div>
                        <div id="rtWarn"></div>
                    </div>
                </div>
            </div>
            <div id="schLibHint"></div>
            <div id="schWarn"></div>
            <div class="d-flex justify-content-end mt-3">
                <button type="button" class="btn btn-sm btn-fods px-4" id="schSaveBtn"><i class="ti ti-calendar-check me-1"></i>Save schedule</button>
            </div>
        </div>

        <!-- close from the filled-in trip ticket / job order (50003), on a scheduled request -->
        <div class="vrp-panel d-none" id="closePanel">
            <h6><i class="ti ti-circle-check text-success"></i><span id="closeTitle">Close</span></h6>
            <div class="row g-3">
                <div class="col-md-6">
                    <label class="form-label req" for="cl_actual_start" id="clStartLabel">Time out</label>
                    <input type="datetime-local" class="form-control" id="cl_actual_start">
                </div>
                <div class="col-md-6">
                    <label class="form-label req" for="cl_actual_end" id="clEndLabel">Time in</label>
                    <input type="datetime-local" class="form-control" id="cl_actual_end">
                </div>
                <div class="col-6 col-md-3" data-for="vehicle">
                    <label class="form-label req" for="cl_odometer_start">Odometer out</label>
                    <input type="number" class="form-control" id="cl_odometer_start" min="0" step="1">
                </div>
                <div class="col-6 col-md-3" data-for="vehicle">
                    <label class="form-label req" for="cl_odometer_end">Odometer in</label>
                    <input type="number" class="form-control" id="cl_odometer_end" min="0" step="1">
                </div>
                <div class="col-12" data-for="vehicle"><div class="form-text" id="clKm"></div></div>
                <!-- fuel: liters worked out from the distance and the km per liter of the vehicle;
                     the cost is typed in and needs its receipt -->
                <div class="col-6 col-md-3" data-for="vehicle">
                    <label class="form-label" for="cl_fuel_liters">Fuel used (liters)</label>
                    <input type="text" class="form-control vrp-auto" id="cl_fuel_liters" value="0" readonly tabindex="-1">
                </div>
                <div class="col-6 col-md-3" data-for="vehicle">
                    <label class="form-label" for="cl_fuel_cost">Fuel cost (₱)</label>
                    <input type="number" class="form-control" id="cl_fuel_cost" min="0" step="0.01" value="0">
                </div>
                <div class="col-md-6" data-for="vehicle">
                    <label class="form-label" for="cl_receipts" id="clReceiptLabel">Fuel receipt</label>
                    <input type="file" class="form-control" id="cl_receipts" accept="image/jpeg,image/png,image/gif,image/webp,application/pdf" multiple>
                    <div class="form-text">Photo or PDF, up to 10 MB each (5 at most).</div>
                </div>
                <div class="col-12" data-for="vehicle"><div class="form-text" id="clFuelHint"></div></div>
                <div class="col-12" data-for="job">
                    <label class="form-label req" for="cl_work_done">Work done</label>
                    <textarea class="form-control" id="cl_work_done" rows="3" maxlength="2000" placeholder="What was found and what was done"></textarea>
                </div>
                <div class="col-md-8" data-for="job">
                    <label class="form-label" for="cl_materials">Materials / parts used</label>
                    <textarea class="form-control" id="cl_materials" rows="2" maxlength="2000"></textarea>
                </div>
                <div class="col-md-4" data-for="job">
                    <label class="form-label" for="cl_service_cost">Cost</label>
                    <input type="number" class="form-control" id="cl_service_cost" min="0" step="0.01" value="0">
                </div>
                <div class="col-12">
                    <label class="form-label" for="cl_notes">Notes</label>
                    <input type="text" class="form-control" id="cl_notes" maxlength="250">
                </div>
            </div>
            <div class="form-text mt-2" id="closeHint"></div>
            <div class="d-flex justify-content-end mt-3">
                <button type="button" class="btn btn-sm btn-success px-4" id="closeBtn" style="border-radius:10px;"><i class="ti ti-circle-check me-1"></i>Close</button>
            </div>
        </div>

        <!-- the requester -->
        <div class="vrp-panel d-none" id="cancelPanel">
            <h6><i class="ti ti-ban text-danger"></i>Cancel this request</h6>
            <label class="form-label req" for="cancelReason">Reason</label>
            <textarea class="form-control" id="cancelReason" rows="2" maxlength="250"></textarea>
            <div class="d-flex justify-content-end gap-2 mt-2">
                <button type="button" class="btn btn-sm btn-fods-ghost" data-panel-close>Keep it</button>
                <button type="button" class="btn btn-sm btn-danger px-3" id="cancelYes">Cancel request</button>
            </div>
        </div>
        <div class="vrp-panel vrp-fb d-none" id="feedbackPanel">
            <div class="vrp-fb-title">Share your feedback</div>
            <div class="vrp-fb-sub">Rate your experience</div>
            <div class="vrp-star-pick" id="rateStars" role="radiogroup" aria-label="Rating">'
                . implode('', array_map(fn ($i) => '<button type="button" class="vrp-star-tile" role="radio" aria-checked="false" data-rate="' . $i . '" aria-label="' . $i . ' star' . ($i > 1 ? 's' : '') . '"><svg viewBox="0 0 24 24" aria-hidden="true"><path d="M12 2.6l2.9 5.9 6.5.95-4.7 4.6 1.1 6.5L12 17.5l-5.8 3.05 1.1-6.5-4.7-4.6 6.5-.95z"/></svg></button>', range(1, 5))) . '
            </div>
            <div class="vrp-rate-label" id="rateLabel">Tap a star</div>
            <!-- issues (1-3 stars) or what went well (4-5), grouped, per request type -->
            <div class="d-none" id="rateTagsWrap">
                <div class="vrp-fb-caption" id="rateTagsTitle">Select the issues you experienced</div>
                <div id="rateTags"></div>
            </div>
            <label class="vrp-fb-label" for="feedbackText" id="feedbackLabel">Your comment</label>
            <textarea class="form-control" id="feedbackText" rows="3" maxlength="2000" placeholder="Describe your experience here"></textarea>
            <div class="d-flex gap-2 mt-3">
                <button type="button" class="btn btn-fods-ghost px-3" data-panel-close>Later</button>
                <button type="button" class="btn btn-fods flex-grow-1" id="feedbackYes">Submit feedback</button>
            </div>
        </div>',
    'footer' => '
        <button type="button" class="btn btn-sm btn-outline-danger px-3 d-none" id="recCancelBtn"><i class="ti ti-ban me-1"></i>Cancel request</button>
        <button type="button" class="btn btn-sm btn-fods-ghost px-3 d-none" id="recEditBtn"><i class="ti ti-pencil me-1"></i>Correct</button>
        <button type="button" class="btn btn-sm btn-fods px-3 d-none" id="recRateBtn"><i class="ti ti-star me-1"></i>Rate the service</button>
        <button type="button" class="btn btn-sm btn-danger px-3 d-none" id="recDisapproveBtn" style="border-radius:10px;"><i class="ti ti-x me-1"></i>Disapprove</button>
        <button type="button" class="btn btn-sm btn-success px-4 d-none" id="recApproveBtn" style="border-radius:10px;"><i class="ti ti-check me-1"></i>Approve</button>',
]) ?>

<script>
    var __vrp_rows = <?= json_encode($rows, $json) ?>;
    var __vrp_staff = <?= json_encode($staff) ?>;
    var __vrp_lookups = <?= json_encode($lookups, $json) ?>;
    var __vrp_bookings = <?= json_encode($bookings, $json) ?>;
    var __vrp_me = <?= json_encode($me, $json) ?>;
    var __vrp_perms = <?= json_encode($perms) ?>;
    var __vrp_open = <?= json_encode($open, $json) ?>;
    var __vrp_new = <?= json_encode($new, $json) ?>;
    var __vrp_stage = <?= json_encode($stage, $json) ?>;
    var __vrp_office = <?= json_encode($office, $json) ?>;
    var __vrp_feedback = <?= json_encode($feedback, $json) ?>;
</script>
<?= view('vrp/templates/vrp-map') ?>
<script src="<?=base_url('assets/vrp/js/vrp-common.js?v=11');?>"></script>
<script src="<?=base_url('assets/vrp/js/myrequest.js?v=18');?>"></script>
<?php echo view('templates/myfooter.php'); ?>
