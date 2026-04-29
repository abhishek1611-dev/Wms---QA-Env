console.log("OverallActivityUserAnalyticsDetails.js loaded");

// ── GLOBAL CONFIG ──────────────────────────────────────────────
const userIdsFromPHP   = document.getElementById("userIdsFromPHP")?.value  || "";
const restUrl          = document.getElementById("rest-url")?.value        || "";
const companyID        = document.getElementById("wmsDefComp")?.value      || "";

const urlParams        = new URLSearchParams(window.location.search);
const startDate        = urlParams.get("startDate") || document.getElementById("start_date")?.value || "";
const endDate          = urlParams.get("endDate")   || document.getElementById("end_date")?.value   || "";

const view_type        = (document.getElementById("view_type")?.value        || "daily").trim();
const exclude_weekends = (document.getElementById("exclude_weekends")?.value || "0").trim();
const weekdays         = (document.getElementById("weekdays")?.value         || "").trim();

// ── BACK BUTTON ────────────────────────────────────────────────
function goBack() {
    window.history.back();
}

// ── DURATION COLUMN HELPER ─────────────────────────────────────
function durationColumn() {
    return {
        data: "duration",
        defaultContent: "-",
        render: function (data) {
            if (!data || data == 0) return "-";
            return data + " hrs";
        }
    };
}

// ── COLUMN DEFINITIONS PER TYPE ───────────────────────────────
function getColumns(type) {

    // Overall Activity — all activity types combined
    if (type === "overallActivityTable") {
        return {
            columnNames: [
                "full_name",  "duration", "total_scans", "total_parts",
                "total_pieces", "avg_parts_per_hour", "avg_pieces_per_hour",
                "avg_scans_per_hour","zero_picks"
            ],
            columns: [
                { data: "full_name",           defaultContent: "-" },
                durationColumn(),
                { data: "total_scans",         defaultContent: "0" },
                { data: "total_parts",         defaultContent: "0" },
                { data: "total_pieces",        defaultContent: "0" },
                { data: "avg_parts_per_hour",  defaultContent: "0" },
                { data: "avg_pieces_per_hour", defaultContent: "0" },
                { data: "avg_scans_per_hour",  defaultContent: "0" },
                { data: "zero_picks",          defaultContent: "0" },
            ]
        };
    }

    if (type === "receiving") {
        return {
            columnNames: [
                "full_name", "duration", "total_scans", "total_parts",
                "total_pieces", "avg_parts_per_hour", "avg_pieces_per_hour",
                "avg_scans_per_hour", "total_upc_added"
            ],
            columns: [
                { data: "full_name",           defaultContent: "-" },
                durationColumn(),
                { data: "total_scans",         defaultContent: "0" },
                { data: "total_parts",         defaultContent: "0" },
                { data: "total_pieces",        defaultContent: "0" },
                { data: "avg_parts_per_hour",  defaultContent: "0" },
                { data: "avg_pieces_per_hour", defaultContent: "0" },
                { data: "avg_scans_per_hour",  defaultContent: "0" },
                { data: "total_upc_added",     defaultContent: "0" }
            ]
        };
    }

    if (type === "putaway") {
        return {
            columnNames: [
                "full_name", "duration", "total_scans", "total_parts",
                "total_pieces", "avg_parts_per_hour", "avg_pieces_per_hour",
                "avg_scans_per_hour"
            ],
            columns: [
                { data: "full_name",           defaultContent: "-" },
                durationColumn(),
                { data: "total_scans",         defaultContent: "0" },
                { data: "total_parts",         defaultContent: "0" },
                { data: "total_pieces",        defaultContent: "0" },
                { data: "avg_parts_per_hour",  defaultContent: "0" },
                { data: "avg_pieces_per_hour", defaultContent: "0" },
                { data: "avg_scans_per_hour",  defaultContent: "0" }
            ]
        };
    }

    if (type === "picking") {
        return {
            columnNames: [
                "full_name", "duration", "total_scans", "total_parts",
                "total_pieces", "avg_parts_per_hour", "avg_pieces_per_hour",
                "avg_scans_per_hour", "lines_not_scanned", "zero_picks",
                "zero_picks_found", "pick_accuracy"
            ],
            columns: [
                { data: "full_name",           defaultContent: "-" },
                durationColumn(),
                { data: "total_scans",         defaultContent: "0" },
                { data: "total_parts",         defaultContent: "0" },
                { data: "total_pieces",        defaultContent: "0" },
                { data: "avg_parts_per_hour",  defaultContent: "0" },
                { data: "avg_pieces_per_hour", defaultContent: "0" },
                { data: "avg_scans_per_hour",  defaultContent: "0" },
                { data: "lines_not_scanned",   defaultContent: "0" },
                { data: "zero_picks",          defaultContent: "0" },
                { data: "zero_picks_found",    defaultContent: "0" },
                { data: "pick_accuracy",       defaultContent: "0" }
            ]
        };
    }

    if (type === "inventory_count") {
        return {
            columnNames: [
                "full_name", "duration", "total_scans", "total_parts",
                "total_pieces", "avg_parts_per_hour", "avg_pieces_per_hour",
                "avg_scans_per_hour", "lines_not_scanned", "variance",
                "variance_found"
            ],
            columns: [
                { data: "full_name",           defaultContent: "-" },
                durationColumn(),
                { data: "total_scans",         defaultContent: "0" },
                { data: "total_parts",         defaultContent: "0" },
                { data: "total_pieces",        defaultContent: "0" },
                { data: "avg_parts_per_hour",  defaultContent: "0" },
                { data: "avg_pieces_per_hour", defaultContent: "0" },
                { data: "avg_scans_per_hour",  defaultContent: "0" },
                { data: "lines_not_scanned",   defaultContent: "0" },
                { data: "variance",            defaultContent: "0" },
                { data: "variance_found",      defaultContent: "0" }
            ]
        };
    }

    return { columnNames: [], columns: [] };
}

// ── TAB → ACTIVITY CONFIG MAP ──────────────────────────────────
const tabConfig = {
    "#receiving":      { activityArray: ["REC", "RCV"],                    type: "receiving"          },
    "#putaway":        { activityArray: ["PUT", "MOV"],                    type: "putaway"            },
    "#picking":        { activityArray: ["PIC"],                           type: "picking"            },
    "#inventoryCount": { activityArray: ["INV"],                           type: "inventory_count"    }
};

// Overall Activity uses all types — handled separately (not tab-driven)
const overallActivityConfig = {
    activityArray: ["REC", "RCV", "PUT", "MOV", "PIC", "INV"],
    type: "overallActivityTable"
};

// ── TABLE ID MAP ───────────────────────────────────────────────
const tableIdMap = {
    overallActivityTable: "#overallActivityTable",
    receiving:            "#receivingTable",
    putaway:              "#putawayTable",
    picking:              "#pickingTable",
    inventory_count:      "#inventoryCountTable"
};

// ── TABLE INSTANCES ────────────────────────────────────────────
const tableInstances = {
    overallActivityTable: null,
    receiving:            null,
    putaway:              null,
    picking:              null,
    inventory_count:      null
};

// ── BUILD AJAX FUNCTION ────────────────────────────────────────
function buildAjax(activityArray, type, config) {
    return function (data, callback) {

        const orderColumnName = config.columnNames[data.order[0].column] || "full_name";

        console.log("API CALL → type:", type, "| activity:", activityArray);

        $.ajax({
            url:         restUrl,
            type:        "POST",
            contentType: "application/json",
            dataType:    "json",
            data: JSON.stringify({
                action:           "UserAnalyticsDetailsData",
                companyID:        companyID,
                startDate:        startDate,
                endDate:          endDate,
                activity_type:    activityArray,
                selectedUsers:    userIdsFromPHP ? userIdsFromPHP.split(",") : [],
                view_type:        view_type,
                exclude_weekends: exclude_weekends,
                weekdays:         weekdays,
                start:            data.start,
                length:           data.length,
                orderColumn:      orderColumnName,
                orderDir:         data.order[0].dir,
                draw:             data.draw
            }),
            success: function (res) {
                callback({
                    draw:            res.draw,
                    recordsTotal:    res.recordsTotal,
                    recordsFiltered: res.recordsFiltered,
                    data:            res.data || []
                });
            },
            error: function (err) {
                console.error("API ERROR [" + type + "]:", err);
                callback({
                    draw:            data.draw,
                    recordsTotal:    0,
                    recordsFiltered: 0,
                    data:            []
                });
            }
        });
    };
}

// ── INIT / RELOAD A TABLE ──────────────────────────────────────
function initTable(type, activityArray) {

    // If already initialized — just reload
    if (tableInstances[type]) {
        tableInstances[type].ajax.reload(null, false);
        return;
    }

    const config  = getColumns(type);
    const tableId = tableIdMap[type];

    if (!$(tableId).length) {
        console.warn("Table element not found:", tableId);
        return;
    }

    tableInstances[type] = $(tableId).DataTable({
        processing:   true,
        serverSide:   true,
        searching:    false,
        paging:       true,
        lengthChange: false,
        pageLength:   10,
        responsive:   true,
        ajax:         buildAjax(activityArray, type, config),
        columns:      config.columns,

        // Ensure header style applies after draw
        drawCallback: function () {
            $(tableId + ' thead th').css({
                "background-color": "#4A6CBA29",
                "color":            "#1F325E",
                "font-size":        "14px",
                "text-align":       "center",
                "vertical-align":   "middle",
                "white-space":      "nowrap"
            });
        }
    });
}

// ── DOCUMENT READY ─────────────────────────────────────────────
$(document).ready(function () {
$('#sidebarToggle').on('click', function () {

    $('#sidebar').toggleClass('hide');
    $('#mainContent').toggleClass('full');

    setTimeout(function () {

        const tableIds = [
            'overallActivityTable',
            'receivingTable',
            'putawayTable',
            'pickingTable',
            'inventoryCountTable'
        ];

        tableIds.forEach(function (id) {
            if ($.fn.DataTable.isDataTable('#' + id)) {
                // Reset fixed width DataTables sets on the table element
                $('#' + id).css('width', '100%');

                const dt = $('#' + id).DataTable();
                dt.columns.adjust();

                // Recalculate responsive breakpoints if responsive is enabled
                if (dt.responsive) {
                    dt.responsive.recalc();
                }
            }
        });

    }, 350); // slight extra delay ensures CSS transition finishes first

});

    // 1. Load Overall Activity table immediately (always visible above tabs)
    initTable(
        overallActivityConfig.type,
        overallActivityConfig.activityArray
    );

    // 2. Load Receiving table (default active tab)
    initTable("receiving", ["REC", "RCV"]);

    // 3. Tab switch — init on first visit, reload on revisit
    $('button[data-bs-toggle="pill"]').on('shown.bs.tab', function (e) {

        const targetTab = $(e.target).data("bs-target");
        const cfg       = tabConfig[targetTab];

        console.log("Tab switched to:", targetTab);

        if (!cfg) {
            console.warn("No config found for tab:", targetTab);
            return;
        }

        initTable(cfg.type, cfg.activityArray);
    });

});