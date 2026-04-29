// const BASE_API_URL = $("#rest-url").val();

const urlParams = new URLSearchParams(window.location.search);
const countNum = urlParams.get("count_num");
const wmsInv = $("#wmsInv").val(); 
const restUrlUserActivity = $("#rest-url-user-activity").val();

const UserID = $("#UserID").val();
// console.log("UserID", UserID);
const hostQtyOption = document.getElementById("host_qty_option_val")?.value === "1";
// console.log("hostQtyOption", hostQtyOption);
const groupId = document.getElementById("groupId")?.value; // string
const spriv_thru = document.getElementById("spriv_thru")?.value; // string
let currentActiveTab = 'home'; // global tracker
// Global flag
let showVarianceOnly = false;
let globalSelectedIds = new Set();  // Store IDs of selected rows across pages
// console.log("global globalSelectedIds", globalSelectedIds);

let isSelectAllChecked = false;      // Tracks state of header checkbox
// console.log("isSelectAllChecked", isSelectAllChecked);

let isSelectAll = false;

function getActiveTabId() {
    return currentActiveTab; // always return the latest
}

const groupIdNum = Number(groupId);
const sprivThruNum = Number(spriv_thru);

// console.log("groupId", groupId, "spriv_thru", spriv_thru);

if (urlParams.get("showAssignModal") === "1") {
    // Delay to allow the page and DataTables to load
    setTimeout(() => {
        $("#assign-user-btn").trigger("click");
    }, 500);
}
async function checkAndSetButtonLabel() {

    let batchDetails = await fetchData({
        action: "getBatchByCountNum",
        count_num: countNum,
        companyID: $("#wmsDefComp").val(),
    });

    // console.log("batchDetails122345", batchDetails);

    if (batchDetails.count_status == 0) {
        $("#approve-to-count-status").text("Approve To Count");
    } else {
        $("#approve-to-count-status").text("Count Approved");
    }
}
checkAndSetButtonLabel();

$("#approve-to-count-status").on("click", async function () {
    if (!countNum) {
        alert("Invalid count number!");
        return;
    }

    // SweetAlert Confirmation
    const result = await Swal.fire({
        title: "Approve Confirmation?",
        html: "Are you sure you want to approve this <b>Count?</b><br><br>",
        icon: "question",
        position: "bottom",
        showCancelButton: true,
        confirmButtonColor: "#3085d6",
        cancelButtonColor: "#d33",
        cancelButtonText: "Cancel",
        confirmButtonText: "Ok",
        reverseButtons: true,
        customClass: {
            popup: 'small-swal'  // Custom class for smaller size
        }
    });

    if (result.isConfirmed) {
        $.ajax({
            url: $("#rest-url").val(),
            type: "POST",
            contentType: "application/json",
            data: JSON.stringify({
                action: "updateStatusOfCount",
                scan_count_num: countNum,
                count_status: 1
            }),
            success: function (response) {
                Toast1.fire({
                    icon: "success",
                    title: "Count Approved Successfully"
                });
                // console.log("Response:", response);
                $("#approve-to-count-status").text("Count Approved Successfully");

                setTimeout(function () {
                    table.replaceData();
                    window.location.href = wmsInv;
                }, 1000);
            },
            error: function (xhr, status, error) {
                Toast1.fire({
                    icon: "error",
                    title: "Failed to update count status."
                });
                console.error("Error:", error);
            }
        });
    }
});

const Toast1 = Swal.mixin({
    toast: true,
    position: 'bottom-end',
    showConfirmButton: false,
    timer: 3000,
    timerProgressBar: true,
    customClass: {
        popup: 'custom-toast'
    }
});

// CSS for small Swal dialog
const style = document.createElement('style');
style.innerHTML = `
    .small-swal {
        width: 386px;
        height:336px;
        font-size: 14px; 
        margin-top:100px
    }
`;
document.head.appendChild(style);

const Toast = Swal.mixin({
    toast: true,
    position: "top-end",
    showConfirmButton: false,
    timer: 3000,
    timerProgressBar: true,
    didOpen: (toast) => {
        toast.onmouseenter = Swal.stopTimer;
        toast.onmouseleave = Swal.resumeTimer;
    },
});

// Display the Count ID in the HTML
$("#countId").text(countNum);

$(document).on("shown.bs.modal", "#createCountModal", showCurrentDataOfBatch);

$("#close-modal").on("click", function () {
    createCountModal.hide();
    resetCreateCountFields();
});

$("#finalizecount").on("click", async () => {
    const scan_num = $("#countId").text();
    const UserID = $("#UserID").val();
    const url = $("#rest-url").val();
    const filters = table.getHeaderFilters() || [];
    const sorters = table.getSorters() || [];

    try {
        let selectedData = [];

        // Fetch all filtered data (always)
        const resp = await fetchAllTableData(scan_num, url, showVarianceOnly && showVarianceOnly !== undefined ? showVarianceOnly : false, filters, sorters);

        if (!resp || !resp.inventoryData) {
            Toast.fire({ icon: "error", title: "Failed to fetch data." });
            return;
        }

        const allData = resp.inventoryData;

        if (globalSelectedIds.size === 0) {
            // No selected IDs, use all filtered data excluding recount rows
            selectedData = allData.filter(item => item.recount_flag !== 1);
            if (selectedData.length === 0) {
                Toast.fire({ icon: "error", title: "No eligible data available for finalize." });
                return;
            }
            // console.log("No specific selection - processing all eligible rows:", selectedData.length);
        } else {
            // Filter by globalSelectedIds and exclude recount rows
            selectedData = allData.filter(item =>
                globalSelectedIds.has(String(item.shadow_number)) && item.recount_flag !== 1
            );
            if (selectedData.length === 0) {
                Toast.fire({ icon: "error", title: "Selected rows are invalid or recount excluded." });
                return;
            }
            // console.log("Filtered selectedData by globalSelectedIds:", selectedData.length);
        }

        // Format selection into "Bin:shadow_number"
        const user_selected = selectedData.map(item => `${String(item.Bin).trim()}:${String(item.shadow_number).trim()}`);
        // console.log("Formatted user_selected array:", user_selected);

        // Confirmation Dialog
        const confirmResult = await Swal.fire({
            title: "Confirm Finalize",
            html: `Are you sure you want to finalize count for <b>${selectedData.length}</b> item(s)?`,
            icon: "warning",
            showCancelButton: true,
            confirmButtonText: "Yes, Finalize",
            cancelButtonText: "Cancel",
            confirmButtonColor: "#3085d6",
            cancelButtonColor: "#d33",
            position: "top"
        });

        if (!confirmResult.isConfirmed) {
            // console.log("User cancelled finalize operation.");
            return;
        }

        // Show processing dialog
        Swal.fire({
            title: "Finalizing...",
            html: "Please wait while we finalize the count.",
            allowOutsideClick: false,
            allowEscapeKey: false,
            didOpen: () => Swal.showLoading(),
        });

        // Call finalize API
        await insertUpdateUserActivity(scan_num, selectedData);
        await updateStatusToFinalize(scan_num, selectedData);
        // Success flow and UI refresh
        Swal.fire({
            title: "Success",
            text: "Count finalized successfully!",
            icon: "success",
        }).then(() => {
            globalSelectedIds.clear();
            isSelectAll = false;
            $("#showVarianceCheckbox").prop("checked", false);
            table.clearFilter();
            table.replaceData();
        });
    } catch (error) {
        Swal.fire({
            title: "Error",
            text: "Failed to finalize count. Please try again.",
            icon: "error",
        });
        console.error("Error during finalizecount:", error);
    }
});

$("#save-to-recount").on("click", async () => {
    try {

        await handleRecountAction("checkRecountParts", "updatePartsForRecount", "Do you want to add these items for recount?");
        $("#showVarianceCheckbox").prop("checked", false);

        table.clearFilter();
        table.replaceData();
    } catch (error) {
        console.error("Error during save to recount:", error);
        Swal.fire({
            title: "Error!",
            text: "Failed to save to recount.",
            icon: "error",
        });
    }
});

// Event listener for the "Approve To Recount" button
$("#approve-to-recount").on("click", async () => {
    await handleRecountAction("checkRecountPartsApprove", "updatePartsForRecountApprove", "Do you want to add these items for recount Approve?");
    $("#showVarianceCheckbox").prop("checked", false);
    table.clearFilter();
    table.replaceData();
});

// Event listener for the "Ignore To Recount" button
$("#ignore-to-recount").on("click", async () => {
    await handleRecountAction("checkRecountPartsApprove", "updatePartsForRecountIgnore", "Do you want to add these items for recount Ignore?");
    $("#showVarianceCheckbox").prop("checked", false);
    table.clearFilter();
    table.replaceData();
});

// Common function to handle recount ,approve,ignore recount based onclick actions

async function handleRecountAction(checkAction, updateAction, confirmationText) {
    const scan_count_num = $("#countId").text();
    const UserID = $("#UserID").val();

    try {
        // Build selected rows based on globalSelectedIds
        if (globalSelectedIds.size === 0) {
            Toast.fire({ icon: "error", title: "No rows selected." });
            return;
        }

        const url = $("#rest-url").val();
        const filters = table.getHeaderFilters() || [];
        const sorters = table.getSorters() || [];

        // Fetch full filtered dataset
        const resp = await fetchAllTableData(scan_count_num, url, showVarianceOnly || false, filters, sorters);

        if (!resp || !resp.inventoryData) {
            Toast.fire({ icon: "error", title: "Failed to load data." });
            return;
        }

        const allData = resp.inventoryData;
        // console.log("updatePartsForRecount allData", allData);

        // Filter data to only those in globalSelectedIds and exclude recount rows
        let selectedData = allData.filter(item =>
            globalSelectedIds.has(String(item.shadow_number)) &&
            !(item.is_approved === 1 && item.count_status === 9)
        );

        // console.log("selectedData updatePartsForRecount", selectedData);

        if (selectedData.length === 0) {
            Toast.fire({ icon: "error", title: "Selected data is invalid (recounted or finalized)." });
            return;
        }

        // console.log("Selected data count updatePartsForRecount:", selectedData.length);

        // Format user_selected as "Bin:shadow_number"
        const user_selected = selectedData.map(item => {
            const bin = String(item.Bin).trim();
            const shadowNum = String(item.shadow_number).trim();
            return `${bin}:${shadowNum}`;
        });

        // console.log("user_selected updatePartsForRecount:", user_selected);
        const partsCountList = selectedData.map(item => ({
            key: `${String(item.Bin).trim()}:${String(item.shadow_number).trim()}`,
            qty: parseInt(item.PartsCount, 10)
        }));
        // console.log("partsCountList", partsCountList);

        // Check qty counts
        const PartsCount = selectedData.map(item => item.PartsCount);
        // console.log("PartsCount:", PartsCount);
        const allQtysValid = PartsCount.every(q => parseInt(q) > 0);
        // console.log("All quantities valid:", allQtysValid);

        // Pre-check API call
        const precheckResp = await fetch(url, {
            method: 'POST',
            headers: { 'Content-Type': 'application/json' },
            body: JSON.stringify({
                action: checkAction,
                scan_count_num,
                selected_parts: user_selected,
                parts_counts: partsCountList 
            }),
        });
        const precheckResult = await precheckResp.json();
        // console.log("Precheck API result:", precheckResult);

        // Confirm with user
        const result = await Swal.fire({
            title: 'Confirmation',
            text: confirmationText,
            icon: 'warning',
            showCancelButton: true,
            confirmButtonText: 'Proceed',
            cancelButtonText: 'Cancel',
            position: "top",
        });

        if (!result.isConfirmed) return;

        // Show loader
        Swal.fire({
            title: 'Processing',
            text: 'Please wait...',
            allowOutsideClick: false,
            allowEscapeKey: false,
            didOpen: () => Swal.showLoading(),
        });

        // Insert selected rows
        // After receiving the response from precheck API:
        if (checkAction === "checkRecountParts") {
            // Execute insert only if action is 'checkRecountParts'
            await insertSelectedRows(selectedData, UserID);
        } else {
            // console.log("Action is not 'checkRecountParts', skipping insert.");
        }

        // Delay for server processing
        await new Promise(res => setTimeout(res, 2000));

        // Update recount status
        const partsStr = `'${user_selected.join("','")}'`;
        // console.log("partsStr", partsStr);

        await fetch(url, {
            method: 'POST',
            headers: { 'Content-Type': 'application/json' },
            body: JSON.stringify({
                action: updateAction,
                scan_count_num,
                count_status: 5,
                selected_parts: partsStr,
                parts_counts: partsCountList 
            }),
        });

        // Success flow
        Swal.fire({
            title: 'Done',
            text: 'Operation completed successfully',
            icon: 'success',
        }).then(() => {
            globalSelectedIds.clear();
            isSelectAll = false;
            table.replaceData();
            $("#showVarianceCheckbox").prop("checked", false);
        });

    } catch (error) {
        Swal.fire({
            title: 'Error',
            text: 'An unexpected error occurred',
            icon: 'error',
        });
        console.error('Error in handleRecountAction:', error);
    }
}

async function updateStatusToFinalize(scan_count_num, selectedData) {
    // Create user_selected array with formatted strings 'Bin:shadow_number'
    let user_selected = selectedData.map((item) => `${String(item.Bin).trim()}:${String(item.shadow_number).trim()}`);

    // console.log("user_selected1", user_selected); // Log formatted array

    let user_qty_counted = selectedData.map((item) => item.PartsCount);
    // console.log("user_qty_counted1", user_qty_counted);

    const selectedPartsStr = `'${user_selected.join("','")}'`;
    // console.log("selectedPartsStr", selectedPartsStr);

    const response1 = await fetch($("#rest-url").val(), {
        method: "POST",
        headers: {
            "Content-Type": "application/json",
        },
        body: JSON.stringify({
            action: "updatePartsForFinalizeApprove",
            scan_count_num: scan_count_num,
            count_status: 9,
            selected_parts: selectedPartsStr,
            company_no: $("#wmsDefComp").val(),
            selected_rows: selectedData,
        }),
    });
    await response1.text();
}

// ===============================
// Start UserActivity Insert/Update
// ===============================

async function insertUpdateUserActivity(scan_count_num, selectedData = []) {
    try {
        const response = await fetch(restUrlUserActivity, {   // ✅ FIXED
            method: "POST",
            headers: {
                "Content-Type": "application/json",
            },
            body: JSON.stringify({
                action: "insertupdateUserActivity",
                scan_count_num: scan_count_num,
                company: $("#wmsDefComp").val(),
                user_id: $("#UserID").val(),
                activity_type: "INV",
                activity_date: new Date().toISOString().split('T')[0],
                activity_hour: new Date().getHours()
            }),
        });

        const result = await response.text();

        console.log("UserActivity Response:", result);

    } catch (error) {
        console.error("Error in insertUpdateUserActivity:", error);
    }
}

async function insertSelectedRows(selectedData, UserID) {
    try {
        // console.log("insertSelectedRows called with:");
        // console.log("UserID:", UserID);
        // console.log("Sample selectedData item (if any):", selectedData[0] || "No data");
        const insertResponse = await fetch($("#rest-url").val(), {
            method: "POST",
            headers: { "Content-Type": "application/json" },
            body: JSON.stringify({
                action: "RecountInsertData",
                UserID: UserID,
                selected_rows: selectedData,
            }),
        });
        let result = await insertResponse.json();
        if (typeof result === "string") {
            try {
                result = JSON.parse(result);
            } catch (e) {
                console.error("Insert API returned non-JSON string:", result);
            }
        }
        // console.log("Insert API parsed response:", result);
        return result;
    } catch (error) {
        console.error("Insert API call failed:", error);
        throw error;
    }
}

async function MarkAsCountedAllEnable(scan_count_num) {
    try {
        const insertResponse = await fetch($("#rest-url").val(), {
            method: "POST",
            headers: { "Content-Type": "application/json" },
            body: JSON.stringify({
                action: "MarkAsCountedAllEnable",
                scan_count_num: scan_count_num
            }),
        });

        var result = await insertResponse.json();
        // console.log("Insert API parsed response:", result);
        return result;

    } catch (e) {
        console.error("MarkAsCountedAllEnable API failed", e);
        return null;
    }
}

async function fetchAllTableData(countNum, url, showVarianceOnly = false, filters = null, sorters = null) {
    try {
        // 1. Get batch details
        let batchDetails = await fetchData({
            action: "getBatchByCountNum",
            count_num: countNum,
            companyID: $("#wmsDefComp").val(),
        });
        // console.log("fetchAll batchDetails", batchDetails);

        // 2. Fetch full table data
        let response = await fetch(url, {
            method: "POST",
            headers: { "Content-Type": "application/json" },
            body: JSON.stringify({
                action: "fetchBinDataForReviewTable",
                page: 1,
                size: 1000000000, // big number to fetch all
                 company:$("#wmsDefComp").val(),
                aisle: batchDetails.aisle,
                zone: batchDetails.byBinZone,
                byBinFrom: batchDetails.byBinFrom,
                by_bin_or_part: batchDetails.by_bin_or_part,
                count_num: countNum,
                byBinTo: batchDetails.byBinTo,
                byPartProductClass: batchDetails.byPartProductClass,
                byPartPartCategory: batchDetails.byPartPartCategory,
                byPartFrom: batchDetails.byPartFrom,
                byPartTo: batchDetails.byPartTo,
                section: batchDetails.section,
                count_type: batchDetails.count_type,
                create_date: batchDetails.create_date,
                due_date: batchDetails.due_date,
                byPartPLFrom: batchDetails.byPartPLFrom,
                byPartPLTo: batchDetails.byPartPLTo,
                byPartPartCategoryFrom: batchDetails.byPartPartCategoryFrom,
                byPartPartCategoryTo: batchDetails.byPartPartCategoryTo,
                byPartProductClassFrom: batchDetails.byPartProductClassFrom,
                byPartProductClassTo: batchDetails.byPartProductClassTo,
                byPartSubLineFrom: batchDetails.byPartSubLineFrom,
                byPartSubLineTo: batchDetails.byPartSubLineTo,
                byPartPLList: batchDetails.byPartPLList,
                showVarianceOnly: showVarianceOnly,
                filters: filters || [],
                sorters: sorters || [],
                fetchOnlyRecount: document.getElementById("home-tab").classList.contains("active"),
            }),
        });

        const data = await response.json();

        // console.log("Full table data response:456", data);
        return data;

    } catch (error) {
        console.error("Error fetching full table data:", error);
        return null;
    }
}

async function fetchAllFilteredRowIds(countNum, url, showVarianceOnly = false, filters = null, sorters = null) {
    try {
        let batchDetails = await fetchData({
            action: "getBatchByCountNum",
            count_num: countNum,
            companyID: $("#wmsDefComp").val(),
        });

        let response = await fetch(url, {
            method: "POST",
            headers: { "Content-Type": "application/json" },
            body: JSON.stringify({
                action: "fetchBinDataForReviewTable",
                page: 1,
                size: 1000000000,
                aisle: batchDetails.aisle,
                zone: batchDetails.byBinZone,
                 company:$("#wmsDefComp").val(),
                byBinFrom: batchDetails.byBinFrom,
                by_bin_or_part: batchDetails.by_bin_or_part,
                count_num: countNum,
                byBinTo: batchDetails.byBinTo,
                byPartProductClass: batchDetails.byPartProductClass,
                byPartPartCategory: batchDetails.byPartPartCategory,
                byPartFrom: batchDetails.byPartFrom,
                byPartTo: batchDetails.byPartTo,
                section: batchDetails.section,
                count_type: batchDetails.count_type,
                create_date: batchDetails.create_date,
                due_date: batchDetails.due_date,
                byPartPLFrom: batchDetails.byPartPLFrom,
                byPartPLTo: batchDetails.byPartPLTo,
                byPartPartCategoryFrom: batchDetails.byPartPartCategoryFrom,
                byPartPartCategoryTo: batchDetails.byPartPartCategoryTo,
                byPartProductClassFrom: batchDetails.byPartProductClassFrom,
                byPartProductClassTo: batchDetails.byPartProductClassTo,
                byPartSubLineFrom: batchDetails.byPartSubLineFrom,
                byPartSubLineTo: batchDetails.byPartSubLineTo,
                byPartPLList: batchDetails.byPartPLList,
                showVarianceOnly: showVarianceOnly,
                filters: filters || [],
                sorters: sorters || [],
                fetchOnlyRecount: document.getElementById("home-tab").classList.contains("active"),
            }),
        });

        const data = await response.json();
        const homeTabActive = document.getElementById("home-tab")?.classList.contains("active");

        if (data && data.data && data.data.length) {
            const shadowNumbers = data.data
                .filter(row => !homeTabActive || row.recount_flag !== 1)  // filter if Home tab
                .map(row => String(row.shadow_number));

            // console.log("Shadow numbers extracted:", shadowNumbers);
            return shadowNumbers;
        } else {
            return [];
        }
    } catch (error) {
        console.error("Error fetching full table data:", error);
        return [];
    }
}

$("#completBatchfinalizecount").off("click").on("click", async () => {
    try {
        const scan_count_num = $("#countId").text();
        const UserID = $("#UserID").val();
        const url = $("#rest-url").val();
        const filtersToSend = table.getHeaderFilters() || [];
        const sortersToSend = table.getSorters() || [];
        // console.log("Fetching all filtered data for finalize...");

        const resp = await fetchAllTableData(
            scan_count_num,
            url,
            showVarianceOnly || false,
            filtersToSend,
            sortersToSend
        );
        // console.log("resp 12345", resp);
        var dataArray = (resp && resp.data && resp.data.length !== undefined) ? resp.data : [];
        var dataSize = dataArray.length;
        // console.log("dataSize 12345", dataSize);

        if (!resp || !resp.inventoryData || resp.inventoryData.length === 0) {
            Toast.fire({ icon: "error", title: "No data available for finalize." });
            return;
        }

        let selectedData = [];
        if (globalSelectedIds.size > 0) {
            selectedData = resp.inventoryData.filter(item =>
                globalSelectedIds.has(String(item.shadow_number)) &&
                item.recount_flag !== 1
            );
            // console.log("Filtered selectedData by globalSelectedIds count:", selectedData.length);
        } else {
            selectedData = resp.inventoryData.filter(item =>
                item.recount_flag !== 1 &&
                !(item.is_approved === 1 && item.count_status === 9)
            );
            // console.log("Using all filtered data count (no selections):", selectedData.length);
        }

        if (selectedData.length === 0) {
            Toast.fire({ icon: "error", title: "No eligible data selected (excluding recounts)." });
            return;
        }

        const user_selected = selectedData.map(item =>
            `${String(item.Bin).trim()}:${String(item.shadow_number).trim()}`
        );
        // console.log("user_selected array for API:", user_selected);
        var user_selected_count = user_selected.length;

        // console.log("count:1234", user_selected_count);

        // NEW array: include recount rows also (do NOT exclude recount_flag === 1)
        var selectedDataWithRecount = [];

        if (globalSelectedIds.size > 0) {
            selectedDataWithRecount = resp.inventoryData.filter(function (item) {
                return globalSelectedIds.has(String(item.shadow_number));
            });
        } else {
            selectedDataWithRecount = resp.inventoryData.filter(function (item) {
                return !(item.is_approved === 1 && item.count_status === 9);
            });
        }

        //  console.log(
        //     "selectedDataWithRecount count:",
        //     selectedDataWithRecount.length
        // );

        // Await confirmation only once!
        const result = await Swal.fire({
            title: "Are you sure?",
            text: `Do you want to complete the count for ${selectedData.length} items? (Recount items excluded)`,
            icon: "warning",
            showCancelButton: true,
            confirmButtonText: "Yes, complete it!",
            cancelButtonText: "Cancel",
            confirmButtonColor: "#3085d6",
            cancelButtonColor: "#d33",
            position: "top",
        });

        if (!result.isConfirmed) return;

        Swal.fire({
            title: "Processing...",
            text: "Please wait while we complete the operation",
            allowOutsideClick: false,
            allowEscapeKey: false,
            didOpen: () => Swal.showLoading(),
        });

        const apiResp = await insertSelectedRows(selectedData, UserID);
        await new Promise(resolve => setTimeout(resolve, 1000));
        // when user click directly click
        if (dataSize === selectedDataWithRecount.length) {
            // console.log("All rows matched. Calling MarkAsCountedAllEnable API");
            await MarkAsCountedAllEnable(scan_count_num);
        }
        if (apiResp && apiResp.success) {
            const totalSelected = apiResp.scan_checked_total || 0;
            const alreadyScanned = apiResp.scan_available_count || 0;
            const markAsCounted = apiResp.scan_not_available_count || 0;
            Swal.fire({
                title: "Count Completed Successfully!",
                html: `
                <p>Count has been Completed Successfully.</p>
                <h6>
                  <b>Total Selected Records:</b> ${totalSelected} |
                  <b>Already Scanned:</b> ${alreadyScanned} |
                  <b>Mark as Counted:</b> ${markAsCounted}
                </h6>
              `,

                icon: "success",
            }).then(() => {
                globalSelectedIds.clear();
                $("#showVarianceCheckbox").prop("checked", false);
                table.clearFilter();
                table.replaceData();
            });
        } else {
            Swal.fire({
                title: "Error!",
                text: "Insert API did not return success.",
                icon: "error",
            });
        }
    } catch (error) {
        Swal.fire({
            title: "Error!",
            text: "Failed to complete the count.",
            icon: "error",
        });
        console.error("Error completing count:", error);
    }
});

function refreshTableData() {
    table.replaceData(); // This triggers reload of current page data; your formatter will reflect globalSelectedIds for checkboxes
}
function makeKey(row) {
    // Use dash "-" as separator consistently (or pipe "|", but be consistent)
    // return `${row.Bin}-${row.PartNumber}-${row.shadow_number}`;
    return String(row.shadow_number);
}

function parseRowKey(key) {
    // Normalize key string if needed (replace pipes with dashes)
    return key.replace(/\|/g, '-');
}

$(document).ready(async function () {
    // console.log("global2 globalSelectedIds", globalSelectedIds);

    var countNum = $("#countId").text();
    var url = $("#rest-url").val();
    document.body.addEventListener('click', function (e) {
        if (e.target.classList.contains('body-checkbox')) {
            e.stopPropagation(); // stop event from bubbling to row
        }
    });

    // ✅ Use your existing table filter/sorter variables

    // Header checkbox change event

    document.body.addEventListener('change', async function (e) {
        if (!e.target) return;

        const filtersToSend = table.getHeaderFilters() || [];
        const sortersToSend = currentSorters || [];
        const countNum = $("#countId").text();
        const url = $("#rest-url").val();

        // Helper function to update header checkbox state
        function updateHeaderCheckboxState() {
            const homeTabActive = document.getElementById("home-tab")?.classList.contains("active");
            const currentRows = table.getRows();

            // Only include rows if Home tab inactive, or recount_flag != 1
            const currentRowIds = currentRows
                .filter(row => !homeTabActive || row.getData().recount_flag !== 1)
                .map(row => String(row.getData().shadow_number));

            const headerCheckbox = document.getElementById('header-checkall');
            if (!headerCheckbox) return;

            const allSelected = currentRowIds.length > 0 && currentRowIds.every(id => globalSelectedIds.has(id));

            headerCheckbox.checked = allSelected;
            isSelectAllChecked = headerCheckbox.checked;
        }

        // Header checkbox: select or deselect all
        if (e.target.id === 'header-checkall') {
            isSelectAllChecked = e.target.checked;

            if (isSelectAllChecked) {
                try {
                    const allIds = await fetchAllFilteredRowIds(countNum, url, showVarianceOnly || false, filtersToSend, sortersToSend);
                    // console.log("All shadow_numbers received:", allIds);

                    if (Object.prototype.toString.call(allIds) === "[object Array]") {
                        globalSelectedIds = new Set(); // reset instead of clear()
                        for (var i = 0; i < allIds.length; i++) {
                            globalSelectedIds.add(allIds[i]);
                        }
                    }
                    else {
                        console.error("Expected an array of IDs but got", allIds);
                    }
                    refreshTableData();
                    updateHeaderCheckboxState();
                } catch (err) {
                    console.error("Error in fetchAllFilteredRowIds promise:", err);
                }
            } else {
                globalSelectedIds.clear();
                refreshTableData();
                updateHeaderCheckboxState();
            }
        }
        // Body row checkbox toggled
        else if (e.target.classList.contains('body-checkbox')) {
            const rowId = e.target.id.replace('body-checkrow-', '');
            if (rowId) {
                if (e.target.checked) {
                    globalSelectedIds.add(rowId);
                } else {
                    globalSelectedIds.delete(rowId);
                }
            }
            updateHeaderCheckboxState();
        }
    });

    const initialTab = $('#myTabContent .tab-pane.active').attr('id');
    currentActiveTab = initialTab ? initialTab : 'home';
    // console.log("Default active tab:", getActiveTabId());

    // 2️⃣ On tab switch
    $('#myTab button[data-bs-toggle="tab"]').on('shown.bs.tab', function (e) {
        let activeTabId = $(e.target).attr('data-bs-target');
        currentActiveTab = activeTabId ? activeTabId.replace('#', '') : 'home';
        // Clear selection on tab switch
        globalSelectedIds.clear();
        // console.log("globalSelectedIds cleared on tab switch");

        // Optionally refresh your table UI to reflect cleared selection
        refreshTableData();

        // console.log("Now active tab:", currentActiveTab);
        // console.log("Now active:", currentActiveTab);
        // console.log("Default active tab:", getActiveTabId());
    });
    //start
    var dtUserTable;
    var selectedRows = [];

    // Initialize Toast1 for top position
    const Toast1 = Swal.mixin({
        toast: true,
        position: 'top',
        showConfirmButton: false,
        timer: 3000,
        timerProgressBar: true,
    });

    async function loadUserTable() {
        try {
            // Destroy existing DataTable instance if present
            if ($.fn.DataTable.isDataTable('#userDataTable')) {
                $('#userDataTable').DataTable().clear().destroy();
                $('#userDataTable tbody').empty();
            }

            var urlParams = new URLSearchParams(window.location.search);
            var countNum = urlParams.get("count_num");
            var companyID = $("#wmsDefComp").val();

            var usersData = await fetchData({
                action: "fetch_WEBUSERS",
                count_num: countNum,
                priv: sprivThruNum,
                group: groupIdNum
            });

            // console.log("usersData:", usersData);

            // Ensure dataArray is always an array
            var dataArray;
            if (Object.prototype.toString.call(usersData) === "[object Array]") {
                dataArray = usersData;
            } else {
                dataArray = [];
                if (usersData) {
                    for (var key in usersData) {
                        if (usersData.hasOwnProperty(key)) {
                            dataArray.push(usersData[key]);
                        }
                    }
                }
            }
            // console.log("dataArray:", dataArray);

            selectedRows = [];

            // Guard: must be an array
            if (Object.prototype.toString.call(dataArray) !== "[object Array]") {
                alert("User data is not an array.");
                return;
            }

            dtUserTable = $('#userDataTable').DataTable({
                data: dataArray,
                columns: [
                    {
                        data: null,
                        orderable: false,
                        render: function (data, type, row) {
                            var checked = row.assigned == 1 ? 'checked' : '';
                            return '<input type="checkbox" class="row-checkbox" ' + checked + '>';
                        }
                    },
                    { data: "user_id" },
                    { data: "username" },
                    { data: "first_name" },
                    { data: "last_name" }
                ],
                pageLength: 10,
                lengthMenu: [[10, 25, 50, 100], [10, 25, 50, 100]],
                destroy: true,
                drawCallback: function () {
                    $('#selectAllHeader').prop('checked', false);
                }
            });

            // Set default page length explicitly
            dtUserTable.page.len(10).draw();

            $('#selectAllHeader').off('change').on('change', function () {
                var isChecked = this.checked;
                $('.row-checkbox').prop('checked', isChecked);

                selectedRows = [];
                if (isChecked) {
                    var allRows = dtUserTable.rows().data();
                    for (var i = 0; i < allRows.length; i++) {
                        selectedRows.push(allRows[i]);
                    }
                }
            });

            $('#userDataTable tbody').off('change', '.row-checkbox').on('change', '.row-checkbox', function () {
                var row = $(this).closest('tr');
                var rowData = dtUserTable.row(row).data();
                var index = -1;
                for (var i = 0; i < selectedRows.length; i++) {
                    if (selectedRows[i].user_id === rowData.user_id) {
                        index = i;
                        break;
                    }
                }

                if (this.checked && index === -1) {
                    selectedRows.push(rowData);
                } else if (!this.checked && index !== -1) {
                    selectedRows.splice(index, 1);
                }
            });

            // Pre-select rows assigned == 1
            for (var j = 0; j < dataArray.length; j++) {
                if (dataArray[j].assigned == 1) {
                    selectedRows.push(dataArray[j]);
                }
            }

            // Determine assignment status label
            var anyAssigned = false;
            for (var k = 0; k < dataArray.length; k++) {
                if (dataArray[k].assigned == 1) {
                    anyAssigned = true;
                    break;
                }
            }

            if (anyAssigned) {
                $('#assignStatus').text('Assigned to - Checked Below');
            } else {
                $('#assignStatus').text('Assigned to - All Users');
            }

        } catch (error) {
            console.error("Error loading table:", error);
            alert("Failed to load user data.");
        }
    }

    $('#AssigntableModal').on('show.bs.modal', async function () {
        await loadUserTable();
    });

    $('#AssigntableModal').on('hidden.bs.modal', function () {
        selectedRows = [];
    });

    $('#submitSelected').on('click', async function () {
        if (selectedRows.length === 0) {
            if (!confirm('No users selected. This will assign all users. Continue?')) {
                return;
            }
        }

        const result = await Swal.fire({
            title: "Assign User Confirmation?",
            html: "Are you sure you want to assign this <b>User for this count?</b><br><br>",
            icon: "question",
            position: "top",
            showCancelButton: true,
            confirmButtonColor: "#3085d6",
            cancelButtonColor: "#d33",
            cancelButtonText: "Cancel",
            confirmButtonText: "Ok",
            reverseButtons: true,
            customClass: {
                popup: 'small-swal'
            }
        });

        if (result.isConfirmed) {
            // User clicked Ok
            const enrichedUsers = selectedRows.map(user => ({
                user_id: user.user_id,
                username: user.username
            }));

            const companyID = $("#wmsDefComp").val();
            const urlParams = new URLSearchParams(window.location.search);
            const countNum = urlParams.get("count_num");

            try {
                const response = await fetchData({
                    action: "InsertAssignUser",
                    company: companyID,
                    count_num: countNum,
                    users: enrichedUsers
                });

                if (response?.success) {
                    // Hide modal manually
                    $('#AssigntableModal').modal('hide');
                    $('.modal-backdrop').remove(); // Remove black backdrop
                    $('body').removeClass('modal-open'); // Enable scrolling

                    // Show success toast at top
                    Toast1.fire({
                        icon: "success",
                        title: "User assigned Successfully",
                        position: 'top-end'
                    });

                    // console.log("Response:", response);

                    // Change button text
                    $("#assign-user-btn").text("User assigned Successfully");

                    // Optionally reload after some time
                    setTimeout(() => {
                        location.reload();
                    }, 1500);

                } else {
                    Swal.fire({
                        title: "Error",
                        text: response?.message || 'Unknown error',
                        icon: "error",
                    });
                }

            } catch (error) {
                console.error("Error submitting:", error);
                Swal.fire({
                    title: "Error",
                    text: "Failed to assign users.",
                    position: "top",
                    icon: "error",
                    customClass: {
                        popup: 'small-swal'
                    }
                });
            }

        } else {
            // Cancel clicked, do nothing
            // console.log("User cancelled assignment.");
        }
    });

    $("#btn-refresh").on("click", () => table.replaceData());

    // Checkbox handler
    $("#showVarianceCheckbox").change(function () {
        showVarianceOnly = $(this).prop("checked");

        // ✅ Simply reload the table, Tabulator will call ajaxRequestFunc
        table.setData();

    });

    // Handle checkbox clicks in the "Show" column

    //filter data 
    table.hideColumn('new_recount_qty_variance');
    table.hideColumn("OldQty1");
    table.hideColumn("variance_in_recount");
    $("#approve-to-recount").hide();
    $("#ignore-to-recount").hide();

    // table.getColumn("PartsCount").updateDefinition({ title: "Qty Counted" });

    document.getElementById("recount-tab")?.addEventListener("click", async function () {
        table.showColumn("OldQty1");
        table.hideColumn("variance");
        table.showColumn('new_recount_qty_variance');
        table.showColumn("variance_in_recount");
        // table.hideColumn("PartsCountedRecount");
        table.showColumn("show");
        $("#save-to-recount").hide();
        $("#finalizecount").hide();
        $("#completBatchfinalizecount").hide();
        $("#approve-to-recount").show();
        $("#ignore-to-recount").show();
        table.replaceData();
        $("#show-variance-div").hide();
        $("#bottom-calculate-grid").hide();
        table.getColumn("PartsCount").updateDefinition({
            title: "New Qty",
          headerTooltip: "New Quantity Counted",
          formatter: function (cell) {
              const rowData = cell.getRow().getData();
              return rowData.new_recount_qty !== undefined ? rowData.new_recount_qty : "";
          }
        });   

        // table.getColumn("variance").updateDefinition({
        //     title: "New Variance",
        //     headerTooltip: "New Variance",
        // });
    });

    document.getElementById("home-tab").addEventListener("click", async function () {
        table.hideColumn('new_recount_qty_variance'); 
        table.hideColumn("OldQty1"); 
        table.hideColumn("variance_in_recount");
        $("#approve-to-recount").hide(); 
        $("#ignore-to-recount").hide();
        $("#save-to-recount").show();
        $("#finalizecount").show();
        $("#completBatchfinalizecount").show();
        table.replaceData(); // Refresh data if required
        $("#show-variance-div").show(); // Show the variance div (if applicable)
        $("#bottom-calculate-grid").show();
        table.getColumn("PartsCount").updateDefinition({
            title: "Qty Counted",
            headerTooltip: "Qty Counted", // Adding tooltip text
            // REMOVE the custom formatter
            formatter: undefined
        });

        table.getColumn("variance").updateDefinition({
            title: "Variance",
            headerTooltip: "Variance",
        });
    });

    let batchDetails = await fetchData({
        action: "getBatchByCountNum",
        count_num: countNum,
        companyID: $("#wmsDefComp").val(),
    });
    // console.log("batchDetails", batchDetails);
    // console.log("getBatchByCountNum batchDetails", batchDetails);

    if (batchDetails) {
        // Display values on the webpage
        $("#byBinFrom").text(batchDetails.byBinFrom);
        $("#byBinTo").text(batchDetails.byBinTo);

        // $("#aisle").text(batchDetails.aisle);
    } else {
        console.error("batchDetails is undefined or null");
    }

    // table.on("dataLoaded", function (data) {
    //     // Calculate total variance
    //     let variance = data.reduce(function (accumulator, rowData) {
    //         return accumulator + ((parseInt(rowData.BinQty) || 0) - (parseInt(rowData.PartsCount) || 0));
    //     }, 0);
    //     $("#totalPartVarience").text(variance);

    //     // Calculate total variance in dollars
    //     let variance_in_dollar = data.reduce(function (accumulator, rowData) {
    //         return accumulator + (parseInt(rowData.variance) || 0) * (parseFloat(rowData.cost) || 0);
    //     }, 0);
    // console.log("variance_in_dollar", variance_in_dollar);

    //     // Format the result to 2 decimal places
    //     $("#totalVarianceDollar").text(variance_in_dollar.toFixed(2));

    //     // Calculate total scanned parts
    //     let scanned_part = data.reduce(function (accumulator, rowData) {
    //         return accumulator + (parseInt(rowData.PartsCount) || 0); // Corrected this line
    //     }, 0);
    //     $("#totalScannedParts").text(scanned_part); // Assuming you want to display this in a different element
    // });

    //started Export to CSV code

    document.getElementById("exportToCsv").addEventListener("click", function () {
        try {
            Swal.fire({
                title: "Exporting...",
                text: "Preparing CSV file, please wait",
                allowOutsideClick: false,
                didOpen: function () { Swal.showLoading(); },
            });

            var countNum = $("#countId").text();
            var url = $("#rest-url").val();

            // ✅ Use your existing table filter/sorter variables
            var filtersToSend = table.getHeaderFilters() || [];
            var sortersToSend = currentSorters || [];

            // console.log("Export filters:", filtersToSend);
            // console.log("Export sorters:", sortersToSend);
            // console.log("Export showVarianceOnly:", showVarianceOnly);

            // 🔹 Fetch all records (ignores pagination, but respects filters/sorters)
            fetchAllTableData(countNum, url, showVarianceOnly, filtersToSend, sortersToSend).then(function (data) {
                // console.log("export data", data);

                if (!data || !data.inventoryData || !(data.inventoryData instanceof Array) || data.inventoryData.length === 0) {
                    Swal.close();
                    Toast.fire({ icon: "warning", title: "No data available to export" });
                    return;
                }
                // Use original data for filename
                const originalFirstRow = data.inventoryData[0];
                const countName = originalFirstRow && originalFirstRow.count_name ? originalFirstRow.count_name : "inventory";

                const homeTabActive = document.getElementById("home-tab")?.classList.contains("active");
                // console.log("homeTabActive", homeTabActive);

                // 🔹 Only keep required fields with new headers
                const rows = data.inventoryData.map(row => {
                    // variance rule: negative or zero → 0
                    // let varianceVal = parseFloat(row.variance);
                    // console.log("varianceVal", varianceVal);
                    // if (isNaN(varianceVal) || varianceVal <= 0) varianceVal = 0;
                    let varianceVal = parseFloat(row.variance);
                    const isCounted = row.mark_as_counted === 1 || row.mark_as_counted === "1";

                    if (!isCounted) {
                        if (isNaN(varianceVal) || varianceVal <= 0) varianceVal = 0;
                    }

                    if (homeTabActive) {
                        // ✅ Home tab active → use first format
                        return {
                            "Bin": row.Bin || "",
                            "P/L": row.PL || "",
                            "Part #": row.PartNumber || "",
                            "Qty Exp": row.BinQty || "",
                            "Qty Counted": row.PartsCount || "",
                            "Variance": row.variance,
                            "Host Qty": 0,
                            "Cost": row.cost || "",
                        };
                    } else {
                        // ✅ Otherwise → use second format
                        return {
                            "Bin": row.Bin || "",
                            "P/L": row.PL || "",
                            "Part #": row.PartNumber || "",
                            "Qty Expected": row.BinQty || "",
                            "Last Quantity": row.OldQty1 || "",
                            "Last Variance": row.variance_in_recount || "",
                            "New Qty Counted": row.PartsCount || "",
                            "New Variance": row.new_recount_qty_variance || "",
                            "Host Qty": 0,
                            "Cost": row.cost || "",
                        };
                    }
                });

                // console.log("filtered export rows", rows);

                // 🔹 Build CSV
                const headers = Object.keys(rows[0]);
                const csv = [
                    headers.join(","), // header row
                    ...rows.map(row =>
                        headers.map(h => {
                            let v = row[h] !== null && row[h] !== undefined ? row[h] : "";
                            v = String(v).replace(/"/g, '""'); // escape quotes
                            if (v.search(/("|,|\n)/g) >= 0) {
                                v = `"${v}"`; // wrap in quotes if needed
                            }
                            return v;
                        }).join(",")
                    ),
                ].join("\n");

                // 🔹 Filename → count_name + mm_dd_yyyy

                const today = new Date();
                const mm = String(today.getMonth() + 1).padStart(2, "0");
                const dd = String(today.getDate()).padStart(2, "0");
                const yyyy = today.getFullYear();
                const fileDate = `${mm}_${dd}_${yyyy}`;

                let filename = `${countName}_${fileDate}.csv`;

                // 🔹 Trigger download
                const blob = new Blob([csv], { type: "text/csv;charset=utf-8;" });
                const urlBlob = window.URL.createObjectURL(blob);
                const a = document.createElement("a");
                a.href = urlBlob;
                a.download = filename;
                document.body.appendChild(a);
                a.click();
                a.remove();
                window.URL.revokeObjectURL(urlBlob);

                Swal.close();
                Toast.fire({ icon: "success", title: "CSV export completed" });

            }).catch(function (error) {
                Swal.close();
                console.error("Export error:", error);
                Toast.fire({ icon: "error", title: "CSV export failed" });
            });

        } catch (error) {
            Swal.close();
            console.error("Export error:", error);
            Toast.fire({ icon: "error", title: "CSV export failed" });
        }
    });

    //end Export to CSV code 
});
let currentSorters = [];

var table = new Tabulator("#example-table", {
    ajaxURL: $("#rest-url").val(),
    ajaxFiltering: true,
    filterMode: "remote",              // 🔑 ensures filters go to server
    ajaxSorting: true,
    filterMode: "remote",
    sortMode: "remote", 
    selectable: false,
    selectableCheck: function (row) {
        // return false to disable selection on all rows
        return false;
    },

    selectablePersistence: true,
    selectableRangeMode: "click",

    headerFilterLiveFilter: true,
    headerFilterLiveFilterDelay: 500,
    ajaxRequestFunc: async function (url, config, params) {
        // Defensive defaults
        params = params || {};
        const page = params.page || 1;
        const size = params.size || 10;

        // Normalize filters (if you want to transform them do it here)

        // Tabulator versions differ: accept both keys
        const filtersRaw = params.filters || params.filter || params.filtersToSend || [];
        const sortRaw = params.sorters || params.sort || params.sortersToSend || currentSorters || [];

        // Normalize filters
        let filtersToSend = [];
        if (filtersRaw && typeof filtersRaw === "object" && typeof filtersRaw.length === "number") {
            for (var i = 0; i < filtersRaw.length; i++) {
                filtersToSend.push(filtersRaw[i]);
            }
        }

        // Normalize sorters to { field, dir }
        let sortersToSend = [];
        if (sortRaw && typeof sortRaw === "object" && typeof sortRaw.length === "number") {
            for (var j = 0; j < sortRaw.length; j++) {
                var s = sortRaw[j];
                if (!s) continue;

                if (s.field && s.dir) {
                    sortersToSend.push({ field: s.field, dir: s.dir });
                } else if (s.column && s.dir) {
                    var field = (s.column.getField && typeof s.column.getField === "function")
                        ? s.column.getField()
                        : (s.column.field || null);
                    if (field) {
                        sortersToSend.push({ field: field, dir: s.dir });
                    }
                } else if (s.index && s.dir) {
                    sortersToSend.push({ field: s.field || s.index, dir: s.dir });
                }
            }
        }

        // console.log("ajaxRequestFunc params:", { page, size, filtersToSend, sortersToSend });

        try {

            let batchDetails = await fetchData({
                action: "getBatchByCountNum",
                count_num: countNum,
                companyID: $("#wmsDefComp").val(),
            });

            let response = await fetch(url, {
                method: "POST",
                headers: {
                    "Content-Type": "application/json",
                },
                body: JSON.stringify({
                    action: "fetchBinDataForReviewTable",
                    page: params.page,
                    size: params.size,
                    company:$("#wmsDefComp").val(),
                    aisle: batchDetails.aisle,
                    zone: batchDetails.byBinZone,
                    byBinFrom: batchDetails.byBinFrom,
                    by_bin_or_part: batchDetails.by_bin_or_part,
                    count_num: countNum,
                    byBinTo: batchDetails.byBinTo,
                    byPartProductClass: batchDetails.byPartProductClass,
                    byPartPartCategory: batchDetails.byPartPartCategory,
                    byPartFrom: batchDetails.byPartFrom,
                    byPartTo: batchDetails.byPartTo,
                    section: batchDetails.section,
                    count_type: batchDetails.count_type,
                    create_date: batchDetails.create_date,
                    due_date: batchDetails.due_date,
                    byPartPLFrom: batchDetails.byPartPLFrom,
                    byPartPLTo: batchDetails.byPartPLTo,
                    byPartPartCategoryFrom: batchDetails.byPartPartCategoryFrom,
                    byPartPartCategoryTo: batchDetails.byPartPartCategoryTo,
                    byPartProductClassFrom: batchDetails.byPartProductClassFrom,
                    byPartProductClassTo: batchDetails.byPartProductClassTo,
                    byPartSubLineFrom: batchDetails.byPartSubLineFrom,
                    byPartSubLineTo: batchDetails.byPartSubLineTo,
                    byPartPLList: batchDetails.byPartPLList,
                    showVarianceOnly: showVarianceOnly,
                    filters: filtersToSend,
                    sorters: sortersToSend,

                    fetchOnlyRecount: document.getElementById("home-tab").classList.contains("active"),
                }),
            });

            const data = await response.json();
           //  console.log("Raw response12345:", data);
            // console.log("Raw response:", data.inventoryData);
            // console.log("Raw totalPartType:", data.totalPartType);
            // console.log("Raw inv_scan_total:", data.inv_scan_total);
            // console.log("Raw inv_scan_recount_flag_zero_count:", data.inv_scan_recount_flag_zero_count);
            // console.log("Raw inv_scan_recount_flag_one_count:", data.inv_scan_recount_flag_one_count);
            const recountCount = data.inventoryData.filter(item => parseInt(item.recount_flag, 10) === 1).length;
            // console.log("third time ");
            // console.log("Raw is_marked_as_counted_all:", data.is_marked_as_counted_all);
            //assign value from 

            $("#distinctBins").text(data.distinctBins);
            $("#totalPartNumbers").text(data.totalPartNumbers);
            $("#totalPartType").text(data.totalPartType);
            // 🔹 Extract filter field & value
            let filterField = null;
            let filterValue = null;

            if (filtersToSend && typeof filtersToSend.length === "number" && filtersToSend.length > 0) {
                var firstFilter = filtersToSend[0] || {};
                filterField = firstFilter.field || null;
                filterValue = firstFilter.value || null;
            }

            // if (filterField && filterValue !== null) {
            //     console.log("Applying filter:", filterField, "=", filterValue);

            //     const normalize = val => {
            //         if (!isNaN(val) && val !== null && val !== "") {
            //             return Number(val);
            //         }
            //         return String(val).trim().toLowerCase();
            //     };

            //     const filterValNormalized = normalize(filterValue);

            //     const filteredData = (data.data || []).filter(item => {
            //         return normalize(item[filterField]) === filterValNormalized;
            //     });

            //     const filteredInventory = (data.inventoryData || []).filter(item => {
            //         return normalize(item[filterField]) === filterValNormalized;
            //     });

            //     data.data = filteredData;
            //     data.inventoryData = filteredInventory;

            //     console.log("Filtered data:", filteredData);
            //     console.log("Filtered inventoryData:", filteredInventory);
            // }

            // console.log("Number  of parts with recount_flag = 1:", recountCount);
            // Critical validation
            if (!data || typeof data !== 'object') {
                throw new Error("Invalid server response format");
            }
            const btn = document.getElementById("finalizecount");
            // console.log("btn1", btn);

            if (btn) {
                if (recountCount > 0) {
                    btn.disabled = true;
                    btn.title = "Cannot finalize while parts are marked for recount";
                } else {
                    btn.disabled = false;
                    btn.title = "";
                }
            } else {
                console.warn('Element with ID "finalizecount" not found');
            }

            // if (inventoryDataCount ==totalPartsCountTillNow) {
            //     $('#finalizecount').css('display', 'block');
            // }

            // return rdata;
            // Initialize counters
            // 🔹 First loop: finalizedFlag accumulation
            var inv_scan_total_count = 0;
            var recountFlagCount = 0;
            // console.log("inv_scan_total_count", inv_scan_total_count);
            // console.log("recountFlagCount", recountFlagCount);

            for (var i = 0; i < (data.inventoryData || []).length; i++) {
                var item = data.inventoryData[i];

                var finalizedFlag = parseInt(item.is_finalized_button_enable, 10) || 0;
                inv_scan_total_count += finalizedFlag;

                if (parseInt(item.recount_flag, 10) === 0) {
                    recountFlagCount++;
                }
            }

            // 🔹 Second loop: process table rows
            var variance = 0;
            var rdata = [];
            var totalPartsCountTillNow = 0;
            var totalPartsNotQty = 0;

            for (var i = 0; i < (data.data || []).length; i++) {
                var item = data.data[i];
                var partsCount = parseInt(item.PartsCount) || 0;
                var binQty = parseInt(item.BinQty) || 0;
                var oldQty = parseInt(item.OldQty1) || 0;

                if (partsCount > 0) {
                    totalPartsCountTillNow++;
                } else {
                    totalPartsNotQty++;
                }

                // if (partsCount >= 1) {
                //     variance += partsCount - binQty;
                // }

                var varianceInRecount = oldQty >= 0 ? oldQty - binQty : 0;

                // Inject computed values into each item
                var newItem = Object.assign({}, item, {
                    ischecked: partsCount < binQty,
                    // variance: (item.mark_as_counted == 1 && item.is_inv_scan_count_available == 1)
                    //     ? item.variance
                    //     : (partsCount >= 1 ? partsCount - binQty : 0),
                    variance: item.variance,

                    variance_in_recount: varianceInRecount,
                    ["Host Qty"]: 0,
                });

                rdata.push(newItem);
            }

            var homeTab = document.getElementById("home-tab");
            var inventoryDataCount = (data.inventoryData || []).length;

            // console.log("inventoryDataCount123", inventoryDataCount);
            // console.log("totalPartsCountTillNow", totalPartsCountTillNow);
            // console.log("recountFlagCount", recountFlagCount);
            // console.log("inv_scan_total_count", inv_scan_total_count);

            //new
            // console.log("Raw totalPartType:", data.totalPartType);
            // console.log("Raw inv_scan_total:", data.inv_scan_total);
            // console.log("Raw inv_scan_recount_flag_zero_count:", data.inv_scan_recount_flag_zero_count);
            // console.log("Raw inv_scan_recount_flag_one_count:", data.inv_scan_recount_flag_one_count);

            // if (homeTab && homeTab.classList.contains("active")) {
            //     if (inventoryDataCount == totalPartsCountTillNow && recountFlagCount == inventoryDataCount) {
            //         $('#finalizecount').prop('disabled', false);
            //     } else {
            //         $('#finalizecount').prop('disabled', true);
            //     }
            // }
            //old code before Dec 20

            // if (homeTab && homeTab.classList.contains("active")) {
            //     if (data.totalPartType === data.inv_scan_total && data.inv_scan_recount_flag_zero_count == data.totalPartType) {
            //         $('#finalizecount').prop('disabled', false);
            //     } else {
            //         $('#finalizecount').prop('disabled', true);
            //     }
            // }
            if (homeTab && homeTab.classList.contains("active")) {

                const totalPartType = Number(data.totalPartType);
                const recountZeroCount = Number(data.inv_scan_recount_flag_zero_count);
                const invScanTotal = Number(data.inv_scan_total);
                const isMarkedAll = Number(data.is_marked_as_counted_all) === 1;
                console.log("totalPartType",totalPartType);
                console.log("recountZeroCount",recountZeroCount);
                console.log("invScanTotal",invScanTotal);
                console.log("isMarkedAll",isMarkedAll);
                
                let enableFinalize = false;

                if (isMarkedAll) {
                    // ✅ Equal OR Greater than totalPartType
                    if (recountZeroCount >= totalPartType) {
                        enableFinalize = true;
                    }
                } else {
                   // ✅ Equal OR Greater than totalPartType
                   if (
                       invScanTotal >= totalPartType &&
                       recountZeroCount >= totalPartType
                   ) {
                       enableFinalize = true;
                   }
                }

                $('#finalizecount').prop('disabled', !enableFinalize);
            }

            // Return processed data with computed fields
            return {
                last_page: data.last_page || 1,
                data: rdata
            };

        } catch (error) {
            console.error("Fetch error:", error);
            return {
                last_page: 1,
                data: []
            };
        }
    },

    ajaxResponse: function (url, params, responseData) {  // Fixed variable name
        // Validate response structure
        if (!responseData || typeof responseData !== 'object') {
            console.error("Invalid response structure", responseData);
            return [];
        }

        // Ensure we have a valid data array
        const data = responseData.data ? responseData.data : [];
        // console.log("Processed Data:", data);
        return responseData;
    },
    dataLoaded: function (rows) {
        const currentPageRowIds = rows.map(row => row.id || `${row.Bin}-${row.PartNumber}-${row.shadow_number}`);
        const allSelected = currentPageRowIds.length > 0 && currentPageRowIds.every(id => globalSelectedIds.has(id));
        const headerCheckbox = document.getElementById('header-checkall');
        if (headerCheckbox) {
            headerCheckbox.checked = allSelected && isSelectAllChecked;
        }
    },
    paginationDataReceived: {
        last_page: "last_page",
        data: "data"
    },

    height: "55vh",
    layout: "fitColumns",
    pagination: true,
    paginationMode: "remote",
    paginationSize: 10,
    paginationSizeSelector: [10, 20, 30, 40, 50],
    paginationDataSent: {
        page: "page",
        size: "size"
    },

    movableColumns: true,
    responsiveLayout: true,
    selectableRows: false,
    // selectableRowsCheck: function (row) {
    //     const rowData = row.getData();
    //     const homeTabActive = document.getElementById("home-tab")?.classList.contains("active");
    //     return !((rowData.is_approved == 1 && rowData.count_status == 9 || rowData.recount_flag == 1) && homeTabActive);
    // },
    // rowHeader: {
    //     headerSort: false,
    //     resizable: false,
    //     frozen: true,
    //     headerHozAlign: "center",
    //     width: 80,
    //     hozAlign: "center",
    //     titleFormatterParams: {
    //         rowRange: "active"
    //     },
    //     titleFormatter: "rowSelection",
    //     formatter: "rowSelection",
    //     tooltip: function (e, cell, onRendered) {
    //         let rowData = cell.getRow().getData();
    //         let message = '';
    //         var el = document.createElement("div");
    //         el.style.backgroundColor = "red";

    //         // Convert PartsCount to a number for comparison
    //         const partsCount = parseInt(rowData.PartsCount, 10);
    //         const binQty = rowData.BinQty; // Assuming BinQty is already a number

    //         // Check if approved, finalized, and PartsCount equals BinQty
    //         if (rowData.is_approved == 1 && rowData.count_status == 9 && partsCount == binQty) {
    //             message = 'Finalized';
    //         }
    //         // Show "Scanning started" only when PartsCount > 0 and not equal to BinQty
    //         else if (partsCount > 0 && partsCount !== binQty) {
    //             message = 'Scanning started';
    //         }
    //         // If recount_flag is set
    //         else if (rowData.recount_flag == 1) {
    //             message = 'In Recount';
    //         }
    //             // Default message with part information if none of the above conditions are met
    //         else {
    //             message = `${rowData.PL} ${rowData.PartNumber} / ${rowData.Bin}`;
    //         }

    //         el.innerText = message;
    //         return el;
    //     },
    // },
    columns: [
        {
            // Checkbox selector column original
            // formatter: function (cell) {
            //     var rowData = cell.getRow().getData();

            //     var rowId = String(rowData.shadow_number);

            //     var checked = globalSelectedIds.has(rowId) ? 'checked' : '';

            //     var homeTab = document.getElementById("home-tab");
            //     var homeTabActive = homeTab && homeTab.classList.contains("active");

            //     // ✅ Normalize to numbers so it accepts both 1 and "1"
            //     var isApproved = Number(rowData.is_approved) === 1;
            //     var isFinalized = Number(rowData.count_status) === 9;
            //     var isRecount = Number(rowData.recount_flag) === 1;

            //     var isDisabled = homeTabActive && ((isApproved && isFinalized) || isRecount);

            //     var disabled = isDisabled ? 'disabled' : '';

            //     return '<input type="checkbox" class="body-checkbox" id="body-checkrow-' + rowId + '" ' + checked + ' ' + disabled + '>';
            // },
            formatter: function (cell) {
                var rowData = cell.getRow().getData();
                var rowId = String(rowData.shadow_number);

                var checked = globalSelectedIds.has(rowId) ? 'checked' : '';

                var homeTab = document.getElementById("home-tab");
                var homeTabActive = homeTab && homeTab.classList.contains("active");

                var isApproved = Number(rowData.is_approved) === 1;
                var isFinalized = Number(rowData.count_status) === 9;
                var isRecount = Number(rowData.recount_flag) === 1;

                // Disable if home tab active AND (approved+finalized OR recount)
                var isDisabled = homeTabActive && ((isApproved && isFinalized) || isRecount);

                var disabled = isDisabled ? 'disabled' : '';

                return '<input type="checkbox" class="body-checkbox" id="body-checkrow-' + rowId + '" ' + checked + ' ' + disabled + '>';
            }
            ,

    // tooltip: function (e, cell, onRendered) {

    //     const rowData = cell.getRow().getData();
    //     let message = '';
    //     const el = document.createElement("div");
    //     el.style.backgroundColor = "red";

    //     const partsCount = parseInt(rowData.PartsCount, 10);
    //     const binQty = Number(rowData.BinQty); // normalize to number
    //     const isApproved = Number(rowData.is_approved) === 1;
    //     const isFinalized = Number(rowData.count_status) === 9;
    //     const isRecount = Number(rowData.recount_flag) === 1; // ✅ handles 1 or "1"

    //     if (isRecount) {
    //         message = 'In Recount';  // ✅ highest priority
    //     }
    //     else if (isApproved && isFinalized) {
    //         message = 'Finalized';
    //     }
    //     else if (partsCount > 0 && partsCount !== binQty) {
    //         message = 'Scanning started';
    //     }
    //     else {
    //         message = `${rowData.PL} ${rowData.PartNumber} / ${rowData.Bin}`;
    //     }

            //     el.innerText = message;
            //     return el;
            // },
            tooltip: function (e, cell, onRendered) {
                const rowData = cell.getRow().getData();
                let message = '';
                const el = document.createElement("div");
                el.style.backgroundColor = "red";

                // Normalize fields
                const partsCount = parseInt(rowData.PartsCount, 10);
                const binQty = Number(rowData.BinQty);
                const isApproved = Number(rowData.is_approved) === 1;
                const isFinalized = Number(rowData.count_status) === 9;
                const isRecount = Number(rowData.recount_flag) === 1;
                const isCounted = Number(rowData.mark_as_counted) === 1;

                // ✅ Priority rules
                if (isRecount) {
                    message = 'Recount';   // always wins if recount=1
                }
                else if (isFinalized && isApproved) {
                    message = 'Finalized';
                }
                else if (isCounted && !isRecount && !isFinalized) {
                    message = 'Mark As Counted';
                }
                else if (partsCount > 0 && partsCount !== binQty) {
                    message = 'Scanning started';
                }
                else {
                    message = `${rowData.PL} ${rowData.PartNumber} / ${rowData.Bin}`;
                }

                el.innerText = message;
                return el;
            },

            titleFormatter: function () {
                return `<input type="checkbox" id="header-checkall" class="header-checkbox">`;
            },
            hozAlign: "center",
            width: 50,
            headerSort: false,
            cellClick: function (e, cell) {
                // Optional: handle checkbox clicks on row checkboxes here if needed
            }
        },

        {
            title: "Bin",
            field: "Bin",
            // width: 200,
            headerFilter: "input",
            headerHozAlign: "center",
            hozAlign: "left",
            headerTooltip: function () {
                return "Bin";
            },
            headerSort: true,
        },
        {
            title: "P/L",
            field: "PL",
            headerFilter: "input",
            headerHozAlign: "center",
            hozAlign: "left",
            headerTooltip: function () {
                return "Product Line";
            },
            headerSort: true,
        },
        {
            title: "Part #",
            field: "PartNumber",
            // width: 300,
            headerFilter: "input",
            headerHozAlign: "center",
            hozAlign: "left",
            headerTooltip: function () {
                return "Part Number";
            },
            headerSort: true,

        },

        {
            title: "Qty Exp",
            field: "Avail",
            // width: 150,
            headerFilter: "input",
            headerHozAlign: "right",
            hozAlign: "right",
            headerTooltip: function () {
                return "Quantity Expected";
            },
            headerSort: true,
        },
        {
            title: "Last Quantity ",
            field: "OldQty1",
            headerFilter: "input",
            headerHozAlign: "right",
            hozAlign: "right",
            headerTooltip: function () {
                return "Last Quantity Counted";
            },
            headerSort: true,
        },
        {
            title: "Last Variance",
            field: "variance_in_recount",
            headerFilter: "input",
            headerHozAlign: "right",
            hozAlign: "right",
            formatter: function (cell, formatterParams, onRendered) {
                const rowData = cell.getRow().getData();
                const binQty = parseFloat(rowData.BinQty) || 0;
                const variance_in_recount = parseFloat(rowData.variance_in_recount) || 0;
                const cellElement = cell.getElement();

                if (variance_in_recount == 0) {
                    cellElement.style.backgroundColor = "#A9F5BC";
                    cellElement.style.color = "black";
                }

                else if (cell.getValue() < 0) {
                    cellElement.style.backgroundColor = "#FFAAAA";
                    cellElement.style.color = "black";
                }

                else if (cell.getValue() > 0) {
                    cellElement.style.backgroundColor = "#FFFF99";
                    cellElement.style.color = "black";
                }

                else {
                    cellElement.style.backgroundColor = "";
                    cellElement.style.color = "black";
                }

                return cell.getValue() !== undefined ? cell.getValue() : "";
            },
            headerTooltip: function () {
                return "Last Variance12 ";
            },
            headerSort: true,
        },
        {
            title: "Qty Counted",
            field: "PartsCount",
            // width: 150,
            headerFilter: "input",
            headerHozAlign: "right",
            hozAlign: "right",
            headerTooltip: function () {
                return "Quantity Counted";
            },
            headerSort: true,
        }, 

        {
            title: "Variance",
            field: "variance",
            headerFilter: "input",
            headerHozAlign: "right", 
            hozAlign: "right",
            // formatter: function (cell, formatterParams, onRendered) {
            //     const rowData = cell.getRow().getData();
            //     const binQty = parseFloat(rowData.BinQty) || 0;
            //     const partsCount = parseFloat(rowData.PartsCount) || 0;
            //     const cellElement = cell.getElement();

            //     if (rowData.is_inv_scan_count_available === 1) {
            //         // New condition: highlight when scan count is available
            //         cellElement.style.backgroundColor = "#A9F5BC"; // light blue
            //         cellElement.style.color = "black";
            //     }
            //     else if (binQty === partsCount) {
            //         cellElement.style.backgroundColor = "#A9F5BC"; // light green
            //         cellElement.style.color = "black";
            //     }
            //     else if (cell.getValue() < 0) {
            //         cellElement.style.backgroundColor = "#FFAAAA"; // light red
            //         cellElement.style.color = "black";
            //     }
            //     else if (cell.getValue() > 0) {
            //         cellElement.style.backgroundColor = "#FFFF99"; // light yellow
            //         cellElement.style.color = "black";
            //     }
            //     else {
            //         cellElement.style.backgroundColor = "";
            //         cellElement.style.color = "black";
            //     }

            //     return cell.getValue() !== undefined ? cell.getValue() : "";
            // },
            formatter: function (cell) {
                const rowData = cell.getRow().getData();

                const binQty = Number(rowData.Avail);
                const partsCount = Number(rowData.PartsCount);
                const variance = Number(cell.getValue());

                const safeBinQty = Number.isFinite(binQty) ? binQty : 0;
                const safePartsCount = Number.isFinite(partsCount) ? partsCount : 0;
                const safeVariance = Number.isFinite(variance) ? variance : 0;

                const cellElement = cell.getElement();

                if (safeBinQty === safePartsCount) {
                    cellElement.style.backgroundColor = "#A9F5BC";
                } else if (safeVariance < 0) {
                    cellElement.style.backgroundColor = "#FFAAAA";
                } else if (safeVariance > 0) {
                    cellElement.style.backgroundColor = "#FFFF99";
                } else {
                    cellElement.style.backgroundColor = "";
                }

                cellElement.style.color = "black";
                return safeVariance;
            },
            headerSort: true,
        },
        // {
        //     title: "New Variance",
        //     field: "new_recount_qty_variance",
        //     formatter: function (cell) {
        //         // Use cell.getRow().getData().new_recount_qty_variance
        //         return cell.getRow().getData().new_recount_qty_variance !== undefined
        //             ? cell.getRow().getData().new_recount_qty_variance
        //             : "";
        //     }
        // }
        {
            title: "New Variance",
            field: "new_recount_qty_variance",
            headerTooltip: function () {
                return "New Variance";
            },
            formatter: function (cell) {
                const value = cell.getValue();
                const rowData = cell.getRow().getData();
                const binQty = rowData.BinQty;
                const new_recount_qty_variance = rowData.new_recount_qty_variance;
                const cellElement = cell.getElement();

                if (new_recount_qty_variance == 0) {
                    cellElement.style.backgroundColor = "#A9F5BC"; // equal color
                    cellElement.style.color = "black";
                } else if (value < 0) {
                    cellElement.style.backgroundColor = "#FFAAAA"; // negative variance color
                    cellElement.style.color = "black";
                } else if (value > 0) {
                    cellElement.style.backgroundColor = "#FFFF99"; // positive variance color
                    cellElement.style.color = "black";
                } else {
                    cellElement.style.backgroundColor = ""; // default/no variance color
                    cellElement.style.color = "black";
                }

                return value !== undefined ? value : "";
            }
        }

        ,
        {
            title: "Host Qty",
            field: "host_qoh",
            headerFilter: "input",
            headerHozAlign: "right",
            hozAlign: "right",
            headerTooltip: function () {
                return "Host Qty";
            },
            headerSort: true,
           // visible: hostQtyOption  
        },

        {
            title: "Cost",
            field: "cost",

            headerFilter: "input",
            headerHozAlign: "right",
            hozAlign: "right",
            headerTooltip: function () {
                return "Cost ";
            },
            headerSort: true,
        },

    ],
});

// Runs when new data is loaded into the table
table.on('dataLoaded', function (rows) {
    const homeTabActive = document.getElementById("home-tab")?.classList.contains("active");
    let currentPageRowIds = rows
        .filter(row => !homeTabActive || row.recount_flag !== 1)  // exclude only if Home tab
        .map(row => String(row.shadow_number));

    const allSelected = currentPageRowIds.length > 0 && currentPageRowIds.every(id => globalSelectedIds.has(id));
    const headerCheckbox = document.getElementById('header-checkall');
    if (headerCheckbox) {
        headerCheckbox.checked = allSelected && isSelectAllChecked;
    }
});

table.on('renderComplete', function () {
    const homeTabActive = document.getElementById("home-tab")?.classList.contains("active");

    table.getRows().forEach(row => {
        const data = row.getData();
        const key = String(data.shadow_number);
        const checkbox = row.getElement().querySelector('input.body-checkbox');

        if (checkbox) {
            const isApproved = Number(data.is_approved) === 1;
            const isFinalized = Number(data.count_status) === 9;
            const isRecount = Number(data.recount_flag) === 1;

            if (homeTabActive && ((isApproved && isFinalized) || isRecount)) {
                checkbox.checked = false;
                checkbox.disabled = true;
            } else {
                checkbox.checked = globalSelectedIds.has(key);
                checkbox.disabled = false;
            }
        }
    });
});

table.on('rowClick', function (e, row) {
    // console.log("Hii11");
    row.select();
});

// table.on("rowSelectionChanged", function (data, rows, selected, deselected) {

//     console.log("Hii", data)

//     if (!document.getElementById("home-tab").classList.contains("active")) return;
//     rows.forEach(row => {
//         let rowData = row.getData();
//         const checkbox = row.getElement().querySelector("input[type='checkbox']");
//         if ((rowData.is_approved == 1 && rowData.count_status == 9 || rowData.recount_flag == 1)) {
//             checkbox.checked = false;
//             row.deselect();
//         }
//     });
// });

// let globalSelectedIds = new Set();

// helper: build unique key

// table.on("rowSelectionChanged", async function (data, rows) {
//     console.log("Hii1");

//     const visibleRows = table.getRows("active").length;

//     const isHomeTab = document.getElementById("home-tab").classList.contains("active");
//     const isRecountTab = document.getElementById("recount-tab").classList.contains("active");

//     // --- Case 1: Header select-all checkbox clicked ---
//     if (data.length === visibleRows && !isSelectAll) {
//         console.log("Header checkbox clicked, fetching ALL filtered data...");

//         isSelectAll = true; 

//         const countNum = $("#countId").text();
//         const url = $("#rest-url").val();

//         const filtersToSend = table.getHeaderFilters() || [];
//         const sortersToSend = table.getSorters() || [];

//         try {
//             const allDataResp = await fetchAllTableData(
//                 countNum,
//                 url,
//                 showVarianceOnly || false,
//                 filtersToSend,
//                 sortersToSend
//             );
         
//             const allData = allDataResp.inventoryData || [];
// console.log("allData (filtered):", allData);

//             allData.forEach(row => {
//                 if (isHomeTab) {
//                     // 🚫 skip recounted or finalized rows in Home tab
//                     if ((row.is_approved == 1 && row.count_status == 9) || row.recount_flag == 1) {
//                         return;
//                     }
//                 }
//                 const key = makeKey(row);
//                 globalSelectedIds.add(key);
//             });

//             console.log("All rows selected:", globalSelectedIds.size);
//         } catch (e) {
//             console.error("Error fetching all filtered data:", e);
//         }
//     }

//     // --- Case 2: User manually selected rows ---
//     if (!isSelectAll) {
//         rows.forEach(row => {
//             const rowData = row.getData();

//             if (isHomeTab) {
//                 // 🚫 skip invalid rows only in Home tab
//                 if ((rowData.is_approved == 1 && rowData.count_status == 9) || rowData.recount_flag == 1) {
//                     row.deselect();
//                     return;
//                 }
//             }

//             const key = makeKey(rowData);
//             globalSelectedIds.add(key);
//         });
//     }
// });

// --- Handle deselection ---
// table.on("rowDeselected", function (row) {
//     console.log("Hii2");
//     const rowData = row.getData();
//     const key = makeKey(rowData);

//     if (isSelectAll && table.getSelectedData().length === 0) {
//         console.log("Header deselect all");
//         isSelectAll = false;
//         globalSelectedIds.clear();
//     } else {
//         globalSelectedIds.delete(key);
//     }
// });
// table.on('rowClick', function (e, row) {
//     // Get current checkbox state
//     const currentVal = row.getData().show; // Adjust 'show' to your checkbox field name
//     // Toggle it
//     row.update({ show: !currentVal });

//     // Optional: update your globalSelectedIds here if needed, depending on checkbox state
//     const key = makeKey(row.getData());
//     if (!currentVal) {
//         globalSelectedIds.add(key);
//         row.select();
//     } else {
//         globalSelectedIds.delete(key);
//         row.deselect();
//     }

//     console.log('Row clicked - toggled checkbox state to:', !currentVal);
// });
// table.on('rowSelected', function (row) {
//     const key = makeKey(row.getData());
//     globalSelectedIds.add(key);
//     // Also update checkbox cell if desired
// });

// table.on('rowDeselected', function (row) {
//     const key = makeKey(row.getData());
//     globalSelectedIds.delete(key);
//     // Also update checkbox cell if desired
// });

async function ajaxRequestFuncForReviewTable(url, params) {
    // console.log("url", url);
    // console.log("params", params);

    let batchDetails = await fetchData({
        action: "getBatchByCountNum",
        count_num: countNum,
        companyID: $("#wmsDefComp").val(),
    });
    // console.log("batchDetails2", batchDetails);

    return fetch($("#rest-url").val(), {
        method: "POST",
        headers: {
            "Content-Type": "application/json",
        },
        body: JSON.stringify({
            action: "fetchBinDataForView",
            aisle: batchDetails.aisle,
            zone: batchDetails.byBinZone,
            byBinFrom: batchDetails.byBinFrom,
            by_bin_or_part: batchDetails.by_bin_or_part,
            count_num: countNum,
            byBinTo: batchDetails.byBinTo,
            byPartProductClass: batchDetails.byPartProductClass,
            byPartPartCategory: batchDetails.byPartPartCategory,
            byPartFrom: batchDetails.byPartFrom,
            byPartTo: batchDetails.byPartTo,
            section: batchDetails.section,
            count_type: batchDetails.count_type,
            create_date: batchDetails.create_date,
            due_date: batchDetails.due_date,
            byPartPLFrom: batchDetails.byPartPLFrom,
            byPartPLTo: batchDetails.byPartPLTo,
            byPartPartCategoryFrom: batchDetails.byPartPartCategoryFrom,
            byPartPartCategoryTo: batchDetails.byPartPartCategoryTo,
            byPartProductClassFrom: batchDetails.byPartProductClassFrom,
            byPartProductClassTo: batchDetails.byPartProductClassTo,
            byPartSubLineFrom: batchDetails.byPartSubLineFrom,
            byPartSubLineTo: batchDetails.byPartSubLineTo,
            byPartPLList: batchDetails.byPartPLList,

            fetchOnlyRecount: document.getElementById("home-tab").classList.contains("active"),
            //fetchOnlyRecount: isRecountTabActive,
        }),
    })

        .then((response) => {
            // console.log("fetchBinDataForView123", response);

            if (!response.ok) {
                throw new Error("Network response was not ok");
            }
            return response.json();
        })
        .then(function (data) {
            if (data.inventoryData && data.inventoryData.length > 0) {

                // console.log("inventoryData123", data.inventoryData);

                $("#distinctBins").text(data.distinctBins);
                $("#totalPartNumbers").text(data.totalPartNumbers);
                $("#totalPartType").text(data.totalPartType);

                var variance = 0;
                var rdata = [];
                var totalPartsCountTillNow = 0;
                var totalPartsNotQty = 0;
                var recountFlagCount = 0;

                for (var i = 0; i < data.inventoryData.length; i++) {
                    var item = data.inventoryData[i];
                    var partsCount = parseInt(item.PartsCount) || 0;
                    var binQty = parseInt(item.BinQty) || 0;
                    var oldQty = parseInt(item.OldQty1) || 0;

                    if (partsCount > 0) {
                        totalPartsCountTillNow++;
                    } else {
                        totalPartsNotQty++;
                    }

                    // if (partsCount >= 1) {
                    //     variance += partsCount - binQty;
                    // }
                    var varianceInRecount = oldQty >= 0 ? oldQty - binQty : 0;
                    // console.log("varianceInRecount", varianceInRecount);

                    if (item.recount_flag == 0) {
                        recountFlagCount++;
                    }

                    var newItem = Object.assign({}, item, {
                        ischecked: partsCount < binQty,
                        // variance: partsCount >= 1 ? partsCount - binQty : 0,
                        variance: item.variance,

                        variance_in_recount: varianceInRecount,

                    });

                    rdata.push(newItem);
                }
                var homeTab = document.getElementById("home-tab");

                var inventoryDataCount = data.inventoryData.length;
                // console.log("inventoryDataCount", inventoryDataCount);
                // console.log("totalPartsCountTillNow", totalPartsCountTillNow);
                // console.log("recountFlagCount", recountFlagCount);

                return rdata;

            } else {
                console.error("Invalid response format:", data);
                return [];
            }
        })

        .catch((error) => {
            console.error("Fetch error:", error);
            return [];
        });
}

// ajaxRequestFuncForReviewTable();

window.scrollTo({
    top: 0,
    behavior: "smooth",
});

async function showCurrentDataOfBatch() {
    let batch = await fetchData({
        action: "getBatchByCountNum",
        count_num: countNum,
        companyID: $("#wmsDefComp").val(),
    });

    if (!batch) return;

    $("#occurance").val(batch.count_type);

    $("#occurance")?.dispatchEvent(new CustomEvent("change", { bubbles: true }));

    let repeat_every = batch.repeat_every;

    $("#sunday").prop("checked", repeat_every?.includes("Sun"));
    $("#monday").prop("checked", repeat_every?.includes("Mon"));
    $("#tuesday").prop("checked", repeat_every?.includes("Tue"));
    $("#wednesday").prop("checked", repeat_every?.includes("Wed"));
    $("#thursday").prop("checked", repeat_every?.includes("Thu"));
    $("#friday").prop("checked", repeat_every?.includes("Fri"));
    $("#saturday").prop("checked", repeat_every?.includes("Sat"));

    $("#radioByPart").prop("checked", batch.by_bin_or_part == 0);

    $("#maxCountPerDay").val();
    $("#count-name").val(batch.count_name + " Recount");
    $("#count-name").prop("disabled", true);

    $("#fromDate")?.datepicker("setDate", new Date(batch.create_date));
    $("#toDate")?.datepicker("setDate", new Date(batch.due_date));

    $("#fromDate")?.dispatchEvent(new CustomEvent("change", { bubbles: true }));
    $("#toDate")?.dispatchEvent(new CustomEvent("change", { bubbles: true }));

    $("#maxCountTotal").val(batch.max_count);
    $("#maxCountPerDay").val(batch.per_count);
}

async function fetchData(body) {
    let respose = await fetch($("#rest-url").val(), {
        method: "POST",
        headers: { "Content-Type": "application/json" },
        body: JSON.stringify(body),
    });

    let data = await respose.json();
    return data;
}
