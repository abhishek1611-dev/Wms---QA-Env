const HomeDirurl = $('#HomeDir').val();
console.log("HomeDirurl1", HomeDirurl);
const wmsInv = $("#wmsInv").val();
console.log("wmsInv", wmsInv); 

// Get URL parameters
const urlParams = new URLSearchParams(window.location.search);
const countNum = urlParams.get("count_num");

async function checkAndSetButtonLabel() {

    let batchDetails = await fetchData({
        action: "getBatchByCountNum",
        count_num: countNum,
        companyID: $("#wmsDefComp").val(),
    });
    console.log("batchDetails1", batchDetails);

    if (batchDetails.count_status == 0) {
        $("#approve-to-count-status").text("Approve To Count");
    } else {
        $("#approve-to-count-status").text("Count Approved");
    }
}
checkAndSetButtonLabel();

$("#approve-to-count-status").on("click", function () {
    if (!countNum) {
        alert("Invalid count number!");
        return;
    }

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
                title: "Count Approved"
            });
            console.log("Response:", response);
            $("#approve-to-count-status").text("Count Approved");

            table.replaceData();
            window.location.href = wmsInv;

        },
        error: function (xhr, status, error) {
            Toast1.fire({
                icon: "error",
                title: "Failed to update count status."
            });
            console.error("Error:", error);
        }
    });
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
    // Get selected parts and filter for shadow_numbers and bins
    let selectedData = table.getSelectedData();

    // Create user_selected array with formatted strings 'Bin:shadow_number'
    // let user_selected = selectedData.map((item) => `${item.Bin}:${item.shadow_number}`);
    // let user_selected = selectedData.map((item) => `${item.Bin.trim()}:${item.shadow_number.trim()}`);

    let user_selected = selectedData.map((item) => `${String(item.Bin).trim()}:${String(item.shadow_number).trim()}`);

    console.log("user_selected part finalize", user_selected);

    // Check if any part is selected
    if (!user_selected || user_selected.length <= 0) {
        Toast.fire({
            icon: "error",
            title: "No Part Selected.",
        });
        return; // Exit if no parts are selected
    }

    // Proceed to show confirmation dialog since parts are selected
    await Swal.fire({
        title: "Are you sure?",
        text: "You are going to finalize this count.",
        icon: "warning",
        position: "top",
        showCancelButton: true,
        confirmButtonColor: "#3085d6",
        cancelButtonColor: "#d33",
        confirmButtonText: "Ok",
    }).then(async (result) => {
        if (result.isConfirmed) {
            await updateStatusToFinalize();
            Swal.fire({
                title: "Finalized!",
                text: "Count has been finalized",
                icon: "success",
            }).then(() => {
                // document.querySelector('iframe').contentWindow.location.reload();
                //  document.querySelector('#punchout').contentWindow.location.reload();
                // setTimeout(() => {}, 2000);
                history.back();
            });
        }
    });
});

$("#save-to-recount").on("click", async () => {
    await handleRecountAction("checkRecountParts", "updatePartsForRecount", "Do you want to add these items for recount?");
    $("#showVarianceCheckbox").prop("checked", false);

    table.clearFilter();
    table.replaceData();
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
    let scan_count_num = $("#countId").text();

    // Get selected parts and filter for shadow_numbers and bins
    let selectedData = table.getSelectedData();
    // Create user_selected array with formatted strings 'Bin:shadow_number'
    // let user_selected = selectedData.map((item) => `${item.Bin}:${item.shadow_number}`);
    // let user_selected = selectedData.map((item) => `${item.Bin.trim()}:${item.shadow_number.trim()}`);
    let user_selected = selectedData.map((item) => `${String(item.Bin).trim()}:${String(item.shadow_number).trim()}`);

    console.log("user_selected", user_selected); // Should log formatted array like ['B-04-12-B:1231414', 'B-15-04-C:194919']

    let user_qty_counted = selectedData.map((item) => item.PartsCount);
    console.log("user_qty_counted11", user_qty_counted);

    if (!user_selected || user_selected.length <= 0) {
        Toast.fire({
            icon: "error",
            title: "No Part Selected.",
        });
        return;
    }

    const allQuantitiesValid = user_qty_counted.every((qty) => parseInt(qty) > 0);
    console.log("allQuantitiesValid", allQuantitiesValid);

    if (!allQuantitiesValid && "checkRecountParts" == checkAction) {
        Toast.fire({
            icon: "error",
            title: "Selected Part Must Be Scanned.",
        });
        return;
    }
    const response = await fetch($("#rest-url").val(), {
        method: "POST",
        headers: {
            "Content-Type": "application/json",
        },
        body: JSON.stringify({
            action: checkAction,
            scan_count_num: scan_count_num,
            selected_parts: user_selected, 
        }),
    });

    let responce_result = await response.json();
    console.log("responce_result", responce_result);

    let result = await Swal.fire({
        title: "Confirmation?",
        text: confirmationText,
        icon: "warning",
        position: "top",
        showCancelButton: true,
        confirmButtonColor: "#3085d6",
        cancelButtonColor: "#d33",
        confirmButtonText: "Proceed",
    }).then((result) => result);

    console.log(result);

    if (result.isConfirmed) {

        const selectedPartsStr = `'${user_selected.join("','")}'`;
        //this is used for save-to-recount approve functionality

        const updateResponse = await fetch($("#rest-url").val(), {
            method: "POST",
            headers: {
                "Content-Type": "application/json",
            },
            body: JSON.stringify({
                action: updateAction,
                scan_count_num: scan_count_num,
                count_status: 5,
                selected_parts: selectedPartsStr,
            }),
        });

        await updateResponse.text();

        Swal.fire({
            title: "Done!",
            text: "Operation completed successfully.",
            icon: "success",
        });
    }
}

async function updateStatusToFinalize() {
    let scan_count_num = $("#countId").text();

    let selectedData = table.getSelectedData();

    // let user_selected = selectedData.map((item) => `${item.Bin}:${item.shadow_number}`);
    // let user_selected = selectedData.map((item) => `${item.Bin.trim()}:${item.shadow_number.trim()}`);
    let user_selected = selectedData.map((item) => `${String(item.Bin).trim()}:${String(item.shadow_number).trim()}`);

    console.log("user_selected1", user_selected);

    let user_qty_counted = selectedData.map((item) => item.PartsCount);
    console.log("user_qty_counted1", user_qty_counted);

    const selectedPartsStr = `'${user_selected.join("','")}'`;
    console.log("selectedPartsStr", selectedPartsStr);

    const response1 = await fetch($("#rest-url").val(), {
        method: "POST",
        headers: {
            "Content-Type": "application/json",
        },
        body: JSON.stringify({
            action: "updatePartsForFinalizeApprove",
            scan_count_num: scan_count_num,
            count_status: 9,
            selected_parts: selectedPartsStr
        }),
    });
    await response1.text();
}

$(document).ready(async function () {

    $("#btn-refresh").on("click", () => table.replaceData());

    $("#showVarianceCheckbox").change(function (event) {
        const showVarianceOnly = $(this).prop("checked");

        if (showVarianceOnly) {
            table.setFilter("variance", "!=", 0);
        } else {
            table.removeFilter("variance", "!=", 0);
        }

        console.log("Show Variance Only:", showVarianceOnly);
    });

    table.on("cellClick", function (e, cell) {
        if (cell.getField() == "show") {
            const isChecked = !cell.getValue();
            cell.setValue(isChecked);

            cell.getRow().update({ ischecked: isChecked }); 
            console.log("Checkbox state:", isChecked);
        }
    });

    table.hideColumn("OldQty1");
    table.hideColumn("variance_in_recount");
    $("#approve-to-recount").hide();
    $("#ignore-to-recount").hide();

    document.getElementById("recount-tab")?.addEventListener("click", async function () {
        table.showColumn("OldQty1");
        table.showColumn("variance_in_recount");
        // table.hideColumn("PartsCountedRecount");
        table.showColumn("show");
        $("#save-to-recount").hide();
        $("#finalizecount").hide();
        $("#approve-to-recount").show();
        $("#ignore-to-recount").show();
        table.replaceData();
        $("#show-variance-div").hide();
        $("#bottom-calculate-grid").hide();
        table.getColumn("PartsCount").updateDefinition({
            title: "New Qty",
            headerTooltip: "New Quantity Counted", // Adding tooltip text
        });

        table.getColumn("variance").updateDefinition({
            title: "New Variance",
            headerTooltip: "New Variance", // Adding tooltip text
        });
    });

    document.getElementById("home-tab").addEventListener("click", async function () {

        table.hideColumn("OldQty1");
        table.hideColumn("variance_in_recount");
        $("#approve-to-recount").hide();
        $("#ignore-to-recount").hide();
        $("#save-to-recount").show();
        $("#finalizecount").show();
        table.replaceData(); // Refresh data if required
        $("#show-variance-div").show(); // Show the variance div (if applicable)
        $("#bottom-calculate-grid").show();
        table.getColumn("PartsCount").updateDefinition({
            title: "Qty Counted",
            headerTooltip: "Qty Counted", // Adding tooltip text
        });

        table.getColumn("variance").updateDefinition({
            title: "Variance",
            headerTooltip: "Variance", // Adding tooltip text
        });
    });

    let batchDetails = await fetchData({
        action: "getBatchByCountNum",
        count_num: countNum,
        companyID: $("#wmsDefComp").val(),
    });
    console.log("batchDetails2", batchDetails);

    if (batchDetails) {

        $("#byBinFrom").text(batchDetails.byBinFrom);
        $("#byBinTo").text(batchDetails.byBinTo);

    } else {
        console.error("batchDetails is undefined or null");
    }

    table.on("dataLoaded", function (data) {

        let variance = data.reduce(function (accumulator, rowData) {
            return accumulator + ((parseInt(rowData.BinQty) || 0) - (parseInt(rowData.PartsCount) || 0));
        }, 0);
        $("#totalPartVarience").text(variance);

        let variance_in_dollar = data.reduce(function (accumulator, rowData) {
            return accumulator + (parseInt(rowData.variance) || 0) * (parseFloat(rowData.cost) || 0);
        }, 0);

        $("#totalVarianceDollar").text(variance_in_dollar.toFixed(2));

        let scanned_part = data.reduce(function (accumulator, rowData) {
            return accumulator + (parseInt(rowData.PartsCount) || 0);
        }, 0);
        $("#totalScannedParts").text(scanned_part);
    });
});

var table = new Tabulator("#example-table", {
    ajaxURL: $("#rest-url").val(),
    ajaxRequestFunc,
    height: "80vh",
    layout: "fitColumns",
    pagination: "local",
    paginationSize: 20,
    paginationSizeSelector: [20, 40, 60, 80, 100],
    movableColumns: true,
    responsiveLayout: true,
    selectableRows: true,
    selectableRowsCheck: function (row) {
        let rowData = row.getData();

        let rt = !((rowData.is_approved == 1 && rowData.count_status == 9 || rowData.recount_flag == 1) && (document.getElementById("home-tab").classList.contains("active")));
        return rt;
    },
    rowHeader: {
        headerSort: false,
        resizable: false,
        frozen: true,
        headerHozAlign: "center",
        width: 80,
        hozAlign: "center",
        titleFormatterParams: {
            rowRange: "active" 
        },
        titleFormatter: "rowSelection",
        formatter: "rowSelection",
        tooltip: function (e, cell, onRendered) {

            let rowData = cell.getRow().getData();
            let message = '';
            var el = document.createElement("div");
            el.style.backgroundColor = "red";
            if (rowData.recount_flag == 1) {
                message = 'In Recount';
            }
            else if (rowData.is_approved == 1 && rowData.count_status == 9) {
                message = 'Finalized'
            }
            else {
                message = `${rowData.p_l} ${rowData.PartNumber} / ${rowData.Bin}`
            }
            el.innerText = message;

            return el;
        },
    },
    columns: [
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
            field: "BinQty",
            // width: 150,
            headerFilter: "input",
            headerHozAlign: "center",
            hozAlign: "left",
            headerTooltip: function () {
                return "Quantity Expected";
            },
            headerSort: true,
        },
        {
            title: "Old Qty ",
            field: "OldQty1",
            headerFilter: "input",
            headerHozAlign: "center",
            hozAlign: "left",
            headerTooltip: function () {
                return "Old Quantity Counted";
            },
            headerSort: true,
        },
        {
            title: "Old Variance",
            field: "variance_in_recount", 
            headerFilter: "input",
            headerHozAlign: "center",
            hozAlign: "left",
            formatter: function (cell, formatterParams, onRendered) {
                const value = cell.getValue();
                const rowData = cell.getRow().getData();
                const binQty = rowData.BinQty;
                const partsCount = rowData.PartsCount; 
                const cellElement = cell.getElement();

                if (binQty == partsCount) {
                    cellElement.style.backgroundColor = "#A9F5BC"; 
                    cellElement.style.color = "black";
                } else if (value < 0) {
                    cellElement.style.backgroundColor = "#FFAAAA"; 
                    cellElement.style.color = "black";
                } else if (value > 0) {
                    cellElement.style.backgroundColor = "#FFFF99"; 
                    cellElement.style.color = "black";
                } else {
                    cellElement.style.backgroundColor = ""; 
                    cellElement.style.color = "black";
                }

                return value !== undefined ? value : "";
            },
            headerTooltip: function () {
                return "Old Variance "; 
            },
            headerSort: true,
        },
        {
            title: "Qty Counted",
            field: "PartsCount",
            // width: 150,
            headerFilter: "input",
            headerHozAlign: "center",
            hozAlign: "left",
            headerTooltip: function () {
                return "Quantity Counted"; 
            },
            headerSort: true,
        },

        {
            title: "Variance",
            field: "variance",
            headerFilter: "input",
            headerHozAlign: "center",
            hozAlign: "left",
            formatter: function (cell, formatterParams, onRendered) {
                const rowData = cell.getRow().getData();
                const binQty = parseFloat(rowData.BinQty) || 0;
                const partsCount = parseFloat(rowData.PartsCount) || 0; 
                const cellElement = cell.getElement();

                if (binQty == partsCount) {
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
                // Default style for other cases
                else {
                    cellElement.style.backgroundColor = ""; // Reset background for other cases
                    cellElement.style.color = "black";
                }

                return cell.getValue() !== undefined ? cell.getValue() : "";
            },

            headerSort: true,
        },
        {
            title: "Cost",
            field: "cost",
            // width: 150,
            headerFilter: "input",
            headerHozAlign: "center",
            hozAlign: "left",
            headerTooltip: function () {
                return "Cost "; 
            },
            headerSort: true,
        },
    ],
});

table.on("renderComplete", function () {
    let rows = table.getRows()

    if (!document.getElementById("home-tab").classList.contains("active")) return;
    rows.forEach(row => {
        let rowData = row.getData();
        let checkbox = row.getElement().querySelector("input[type='checkbox']");
        if ((rowData.is_approved == 1 && rowData.count_status == 9 || rowData.recount_flag == 1)) {
            checkbox.disabled = true;
        }
    });
});

table.on("rowSelectionChanged", function (data, rows, selected, deselected) {

    console.log(data)

    // rows.forEach(row => {
    //     let checkbox = row.getElement().querySelector("input[type='checkbox']");
    //     if (checkbox.checked == true) {
    //         row.select()
    //     }
    //     else {
    //         row.deselect()
    //     }
    // });

    if (!document.getElementById("home-tab").classList.contains("active")) return;
    rows.forEach(row => {
        let rowData = row.getData();
        const checkbox = row.getElement().querySelector("input[type='checkbox']");
        if ((rowData.is_approved == 1 && rowData.count_status == 9 || rowData.recount_flag == 1)) {
            checkbox.checked = false;
            row.deselect();
        }
    });
});

async function ajaxRequestFunc(url, params) {
    let batchDetails = await fetchData({
        action: "getBatchByCountNum",
        count_num: countNum,
        companyID: $("#wmsDefComp").val(),
    });
    return fetch($("#rest-url").val(), {
        method: "POST",
        headers: {
            "Content-Type": "application/json",
        },
        body: JSON.stringify({
            action: "fetchBinData",
            aisle: batchDetails.aisle,
            zone: batchDetails.byBinZone,
            byBinFrom: batchDetails.byBinFrom,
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
            fetchOnlyRecount: document.getElementById("home-tab").classList.contains("active"),
            //fetchOnlyRecount: isRecountTabActive,
        }),
    })
        .then((response) => {
            console.log("fetchbindata", response);

            if (!response.ok) {
                throw new Error("Network response was not ok");
            }
            return response.json();
        })
        .then(function (data) {
            if (data.inventoryData && data.inventoryData.length > 0) {

                $("#distinctBins").text(data.distinctBins);
                $("#totalPartNumbers").text(data.totalPartNumbers);
                $("#totalPartType").text(data.totalPartType);

                var variance = 0;
                var rdata = [];

                for (var i = 0; i < data.inventoryData.length; i++) {
                    var item = data.inventoryData[i];
                    var partsCount = parseInt(item.PartsCount) || 0;
                    var binQty = parseInt(item.BinQty) || 0;
                    var oldQty = parseInt(item.OldQty1) || 0;

                    if (partsCount >= 1) {
                        variance += partsCount - binQty; 
                    }
                    var varianceInRecount = oldQty >= 1 ? oldQty - binQty : 0;

                    var newItem = {
                        ischecked: partsCount < binQty,
                        variance: partsCount >= 1 ? partsCount - binQty : 0,
                        variance_in_recount: varianceInRecount
                    };

                    // Copy all properties from the original item to the new item
                    for (var key in item) {
                        if (item.hasOwnProperty(key)) {
                            newItem[key] = item[key];
                        }
                    }

                    rdata.push(newItem);
                }

                //console.log("rdata", rdata);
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

    // Get selected dates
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
