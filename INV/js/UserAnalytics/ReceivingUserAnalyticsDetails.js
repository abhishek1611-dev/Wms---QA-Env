console.log("ReceivingUserAnalyticsDetails.js loaded");
const HomeDirurl = document.getElementById("HomeDirurl")?.value || "";

// const userIdsFromPHP = document.getElementById("userIdsFromPHP")?.value || "";
const urlParams = new URLSearchParams(window.location.search);
const userIdsFromURL = urlParams.get("selectedUsers") || "";
console.log("userIdsFromURL",userIdsFromURL);

const restUrl = document.getElementById("rest-url")?.value || "";
const companyID = document.getElementById("wmsDefComp")?.value || "";

// const urlParams = new URLSearchParams(window.location.search);
 
const startDate = urlParams.get("startDate") || "";
const endDate = urlParams.get("endDate") || "";
const activityType = document.getElementById("activityType")?.value || "";
const activityArray = activityType ? activityType.split(",") : [];

const UserActivityType = document.getElementById("UserActivityType")?.value || "";
const view_type = document.getElementById("view_type")?.value || "daily";
const exclude_weekends = document.getElementById("exclude_weekends")?.value || "0";
const weekdays = document.getElementById("weekdays")?.value || "";

console.log("UserActivityType:", UserActivityType);

function goBack() {
  // window.location.href = `${HomeDirurl}/INV/DashBordUI/Dashboard.php`;
  window.history.back();
}

// reusable duration renderer
function durationColumn() {
    return {
        data: "duration",
        defaultContent: "-",
        render: function (data) {
            if (!data || data == 0) return "-";
            return data + " "; 
        }
    };
} 

$(document).ready(function () {

    $('#sidebarToggle').on('click', function () {

        $('#sidebar').toggleClass('hide');
        $('#mainContent').toggleClass('full');

        setTimeout(function () {
            $('#inventoryTable').DataTable().columns.adjust();
        }, 300);

    });

    let columns = [];
    let columnNames = [];

    // RECEIVING
    if (UserActivityType === "receiving") {

        columnNames = [
            "full_name",
            "duration",
            "total_scans",
            "total_parts",
            "lines_not_scanned",
            "total_pieces", 
            "avg_parts_per_hour",
            "avg_pieces_per_hour",
            "avg_scans_per_hour",
            "total_upc_added"
        ];

        columns = [
             {
        data: "full_name",
        render: function (data, type, row) {
            if (type === "display") {
                return `<a href="#" class="user-link" data-userid="${row.user_id}">
                            ${data}
                        </a>`;
            }
            return data;
        }
    },
            durationColumn(),
            { data: "total_scans" },
            { data: "total_parts" },
            { data: "lines_not_scanned" },
            { data: "total_pieces" },
            { data: "avg_parts_per_hour" },
            { data: "avg_pieces_per_hour" },
            { data: "avg_scans_per_hour" },
            { data: "total_upc_added", defaultContent: "0" }
        ];
    }

    // PUTAWAY
    else if (UserActivityType === "putaway") {

        columnNames = [
            "full_name",
            "duration",
            "total_scans",
            "total_parts",
             "lines_not_scanned",
            "total_pieces",
            "total_bins_scanned",
            "total_bins_not_scanned",
            "avg_parts_per_hour",
            "avg_pieces_per_hour",
            "avg_scans_per_hour"
        ];

        columns = [
            { data: "full_name" },
            durationColumn(),
            { data: "total_scans" },
            { data: "total_parts" },
            { data: "lines_not_scanned" },
            { data: "total_pieces" },
            { data: "total_bins_scanned", defaultContent: "0" },
            { data: "total_bins_not_scanned", defaultContent: "0" },
            { data: "avg_parts_per_hour" },
            { data: "avg_pieces_per_hour" },
            { data: "avg_scans_per_hour" }
        ];
    }

    // PICKING
    else if (UserActivityType === "picking") {

        columnNames = [
            "full_name",
            "duration",
            "total_scans",
            "total_parts",
            "lines_not_scanned",
            "total_pieces",
            "avg_parts_per_hour",
            "avg_pieces_per_hour",
            "avg_scans_per_hour",            
            "total_accuracy",
            "accuracy_percentage"
            // "pick_accurancy"
        ];

        columns = [
            {
    data: "full_name",
    render: function (data, type, row) {
        if (type === "display") {
            return `<a href="#" class="user-link-picking" data-userid="${row.user_id}">
                        ${data}
                    </a>`;
        }
        return data;
    }
},
            durationColumn(),
            { data: "total_scans" },
            { data: "total_parts" },
            { data: "lines_not_scanned", defaultContent: "0" },
            { data: "total_pieces" },
            { data: "avg_parts_per_hour" },
            { data: "avg_pieces_per_hour" },
            { data: "avg_scans_per_hour" },
            { data: "total_accuracy", defaultContent: "0" },
            { data: "accuracy_percentage", defaultContent: "0" }
            // { data: "pick_accurancy", defaultContent: "0" }
        ];
    }
     else if (UserActivityType === "inventory_count") {

        columnNames = [
            "full_name",
            "duration",
            "total_scans",
            "total_parts",
            "lines_not_scanned",     
            "total_pieces",
            "avg_parts_per_hour",
            "avg_pieces_per_hour",
            "avg_scans_per_hour",
            "accuracy_percentage",
            "total_accuracy"
        ];

        columns = [
            { data: "full_name" },
            durationColumn(),
            { data: "total_scans" },
            { data: "total_parts" },
            { data: "lines_not_scanned", defaultContent: "0" },        
            { data: "total_pieces" },
            { data: "avg_parts_per_hour" },
            { data: "avg_pieces_per_hour" },
            { data: "avg_scans_per_hour" },
             {
        data: "accuracy_percentage",
        defaultContent: "0",
        render: function (data) {
            return data ? data + " %" : "0 %";
        }
    },
            { data: "total_accuracy", defaultContent: "0" }
        ];
    }

    $('#inventoryTable').DataTable({

        processing: true,
        serverSide: true,
        searching: false,
        ordering: true,
        paging: true,
        lengthChange: false,
        pageLength: 10,
        autoWidth: false,
        responsive: true,

        ajax: function (data, callback) {

            let orderColumnIndex = data.order[0].column;
            let orderDir = data.order[0].dir;

            let orderColumnName = columnNames[orderColumnIndex];
console.log(orderColumnName);
            $.ajax({
                url: restUrl, 
                type: "POST",
                contentType: "application/json",
                dataType: "json",

                data: JSON.stringify({
                    action: "UserAnalyticsDetailsData",
                    companyID: companyID,
                    startDate: startDate,
                    endDate: endDate,
                    activity_type: activityArray,
                    // CORRECT
                   selectedUsers: userIdsFromURL && userIdsFromURL !== 'none' ? userIdsFromURL.split(",") : [],
                    view_type:view_type,
                    exclude_weekends: exclude_weekends,
                    weekdays: weekdays,
                    start: data.start,
                    length: data.length,
                    orderColumn: orderColumnName,
                    orderDir: orderDir,
                    draw: data.draw
                }),

                success: function (res) {

                    callback({
                        draw: res.draw,
                        recordsTotal: res.recordsTotal,
                        recordsFiltered: res.recordsFiltered,
                        data: res.data
                    });

                }
            });

        },

        columns: columns

    });
  // BUG - 'selectedUsers' array doesn't exist in this scope, and variable names are wrong
$('#inventoryTable').on('click', '.user-link', function (e) {
    e.preventDefault();

    let user_id = $(this).data('userid');

    let url = HomeDirurl + "/INV/DashBordUI/DetailPages/ReceivingDetail.php"
        + "?user_id=" + user_id
        + "&startDate=" + encodeURIComponent(startDate)
        + "&endDate=" + encodeURIComponent(endDate)
        + "&user_analytics_dash=1";

    window.location.href = url;
});
$('#inventoryTable').on('click', '.user-link-picking', function (e) {
    e.preventDefault();

    let user_id = $(this).data('userid');

    let url = HomeDirurl + "/INV/DashBordUI/DetailPages/PickingDetails.php"
        + "?user_id=" + user_id
        + "&startDate=" + encodeURIComponent(startDate)
        + "&endDate=" + encodeURIComponent(endDate)
        + "&user_analytics_dash=1";

    window.location.href = url;
});
});
