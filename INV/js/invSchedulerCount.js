const HomeDirurl = $("#HomeDir").val();
console.log("HomeDirurl1", HomeDirurl);
let isEditMode = false;

let getDeatilsbtn = false;
let filterObj = {};
var startDate = moment().subtract(1, "day");
console.log("startDate default", startDate);

var endDate = moment();
let isOneTimeView = false;
let isOneTimeViewCountType = false; // default: false => show count_type > 1

function saveDateRangeToLocalStorage(start, end) {
  const value = {
    start: start.format("YYYY-MM-DD"),
    end: end.format("YYYY-MM-DD")
  };
  localStorage.setItem('dashboardDateRangeScheduler', JSON.stringify(value));
  // Log the value after setting
  console.log("Set localStorage dashboardDateRangeScheduler:", localStorage.getItem('dashboardDateRangeScheduler'));
}

function loadDateRangeFromLocalStorage() {
  const data = localStorage.getItem('dashboardDateRangeScheduler');
  console.log("loadDateRangeFromLocalStorage", data);

  if (data) {
    try {
      const { start, end } = JSON.parse(data);
      return {
        start: moment(start, "YYYY-MM-DD"),
        end: moment(end, "YYYY-MM-DD")
      };
    } catch (e) {
      return null;
    }
  }
  return null;
}

function clearDateRangeFromLocalStorage() {
  localStorage.removeItem('dashboardDateRangeScheduler');
  // console.log("Cleared localStorage dashboardDateRangeScheduler");
}

let storedRange = loadDateRangeFromLocalStorage();
let start = storedRange ? storedRange.start : moment().subtract(1, "days");
let end = storedRange ? storedRange.end : moment();

var daterangeselector = $("#daterangeselector").daterangepicker(
  {
    locale: {
      format: "MM/DD/YYYY",
    },
    autoUpdateInput: true,
    startDate: start,
    endDate: end,  
    ranges: {
      Today: [moment(), moment()],
      Yesterday: [moment().subtract(1, "days"), moment().subtract(1, "days")],
      "Last 7 Days": [moment().subtract(6, "days"), moment()],
      "Last 30 Days": [moment().subtract(29, "days"), moment()],
      "This Month": [moment().startOf("month"), moment().endOf("month")],
      "Last Month": [
        moment().subtract(1, "months").startOf("month"),
        moment().subtract(1, "months").endOf("month"),
      ],
    },
  },
  function (start, end) {
    saveDateRangeToLocalStorage(start, end);
    $("#daterangeselector").val(
      `${start.format("MMMM D, YYYY")} - ${end.format("MMMM D, YYYY")}`
    );
    startDate = start;
    endDate = end;
    $("#startdate1").val(start);
    $("#enddate1").val(end);
    isOneTimeView = false; 
    fetchFilteredOrders();
  }
);

$("#daterangeselector").on("cancel.daterangepicker", function (ev, picker) {
  isOneTimeView = true;
  $(this).val("");
  startDate = endDate = null;
  $("#startdate1").val(null);
  $("#enddate1").val(null);
});

$('#daterangeselector').on('apply.daterangepicker', function (ev, picker) {
  isOneTimeView = false; 
  // Check if startDate and endDate are defined
  if (picker.startDate && picker.endDate) {
    // Format and set the selected date range
    $(this).val(
      `${picker.startDate.format("MMMM D, YYYY")} - ${picker.endDate.format("MMMM D, YYYY")}`
    );
    // Update global variables
    startDate = picker.startDate;
    endDate = picker.endDate;
    // Set the values in hidden inputs
    $("#startdate1").val(picker.startDate.format("YYYY-MM-DD"));
    $("#enddate1").val(picker.endDate.format("YYYY-MM-DD"));
  } else {
    // Handle case where dates are not selected
    console.log("No valid date range selected.");
    $(this).val(""); // Clear the input field
    startDate = null;
    endDate = null;
    $("#startdate1").val(null);
    $("#enddate1").val(null);
  }
});

//
function excelDateToJSDate(serial) {
  const utcDays = serial - 25569;
  const utcValue = utcDays * 86400;
  return new Date(utcValue * 1000);
}

function convertDateToMySQLFormat(date) {
  return date.toISOString().replace("T", " ").slice(0, 19);
}

async function saveUploadedFileData(parsedData) {
  Swal.fire({
    title: "Uploading...",
    html: "Please wait...",
    allowEscapeKey: false,
    allowOutsideClick: false,
    didOpen: () => {
      Swal.showLoading();
    },
  });

  const response = await fetch($("#rest-url").val(), {
    method: "POST",
    headers: { "Content-Type": "application/json" },
    body: JSON.stringify({ action: "fileUpload", data: parsedData }),
  });

  if (!response.ok) {
    throw new Error("Failed to save count: " + response.statusText);
  } else {
    Toast.fire({
      icon: "success",
      title: "Complete!",
    });

    $("#fileUploadModal").modal("hide");

    document.getElementById("fileInput").value = "";
    document.getElementById("fileError").classList.add("d-none");
    table.replaceData();
  }

  Swal.hide();
}

$(document).ready(function () {

  $("#showOneTimeCountCheckbox").prop("checked", isOneTimeViewCountType);

  $("#showOneTimeCountCheckbox").change(function () {
    const showOneTimeCountOnly = $(this).prop("checked");

    // FIX: do NOT invert — this flag should reflect "show one-time only"
    isOneTimeViewCountType = showOneTimeCountOnly;

    // reload table (force remote fetch)
    table.clearData();
    table.replaceData();

    // apply client-side filter for better UX (optional)
    if (showOneTimeCountOnly) {
      table.clearFilter(true); // clear any previous filters
      table.setFilter("count_type", "=", 1);
    } else {
      table.clearFilter(true);
      table.setFilter("count_type", ">", 1);
    }

    console.log("Show OneTime Count Only:", showOneTimeCountOnly, "Flag:", isOneTimeViewCountType);
  });
  
  $(document).on("click", ".clearmodaldata", function () {
    $("#createCountModalLabel").html("Create New Count");
    $("#count-name").prop("disabled", false);
    $("#occurance").prop("disabled", false);
    $("#fromDate").prop("disabled", false);
    $("#from-date-to-date-rec-count-msg-container").html("");

    resetCreateCountFields();
    let buttonhtml = `<button type="button" id="btncreateCount" class="btn btn-secondary"
    onclick="saveCreateCount()"
    style="background: #3955B8;">Create Count</button>`;
    $("#buttoncontainer").empty();
    $("#buttoncontainer").html(buttonhtml);
  });

  $("#createCountModal").on("show.bs.modal", function () {
    // Only trigger change if NOT editing
    if (!isEditMode) {
      $("#radioByBin").trigger("change");
    }
  });
 
  $("#createCountModal").on("hidden.bs.modal", function () {
    isEditMode = false;
    $(
      "#buttoncontainer"
    ).html(` <button type="button" id="btncreateCount" class="btn btn-secondary" onclick="saveCreateCount()"
                        style="background: #3955B8;">Create Schedule</button>`);
    $("#count-name").val("");
    $("#maxCountPerDay").val("");
    $("#maxCountTotal").val("");
    $("#byBinZone").val("");
    $("#aisle").val("");
    $("#section").val("");
    $("#byBinFrom").val("");
    $("#byBinTo").val("");
    $("#byPartProductClass").val("");
    $("#byPartPartCategory").val("");
    $("#byPartFrom").val("");

    // Reset select dropdown
    $("#occurance").prop("selectedIndex", 0); // Resets to first option

    // Clear radio buttons
    $('input[name="byType"]').prop("checked", false); // Uncheck all radio buttons

    // Clear content in by-bin-or-part-container
    $("#by-bin-or-part-container").empty();

    // Optionally clear any dynamic content or additional fields
    $("#dynamicCountContainer").empty();
    $("#from-date-to-date-container").empty();
    $("#from-date-to-date-rec-count-msg-container").empty();
    $("#Total-count-and-required-weekly").empty();
    $("#Total-count-and-required-day").empty();

    // Remove disabled properties (if they were set previously)
    $("#count-name").prop("disabled", false);
    $("#radioByBin").prop("disabled", false);
    $("#radioByPart").prop("disabled", false);
    $("#occurance").prop("disabled", false);

    // Remove the "Update Schedule" button if it exists
    $("#updatebtncreateCount").remove();
    $("#createCronBatchCountbtn").remove(); 
    // Revert the modal title back to "Create New Schedule"
    $("#createCountModalLabel").html("Create New Schedule");
  });

  // Handle radio button changes
  // $("#radioByPart,#radioByBin").on("change", function (event) {
  //   if (event.target.value == "radioByPart") {
  //     $("#by-bin-or-part-container").html(byPartContainer());
  //   } else if (event.target.value == "radioByBin") {
  //     $("#by-bin-or-part-container").html(byBinContainer());
  //   } else {
  //     $("#by-bin-or-part-container").empty();
  //   }
  // });

  $("#radioByPart,#radioByBin").on("change", function (event) {
    const selectedValue = $("input[name='byType']:checked").val();
    if (selectedValue === "radioByPart") {
      $("#by-bin-or-part-container").html(byPartContainer());
    } else if (selectedValue === "radioByBin") {
      $("#by-bin-or-part-container").html(byBinContainer());
    } else {
      $("#by-bin-or-part-container").empty();
    }
  });
  
  $("#create-new-count-close").on("click", function () {
    // Clear text inputs
    $("#count-name").val("");
    $("#maxCountPerDay").val("");
    $("#maxCountTotal").val("");
    $("#byBinZone").val("");
    $("#aisle").val("");
    $("#section").val("");
    $("#byBinFrom").val("");
    $("#byBinTo").val("");
    $("#byPartProductClass").val("");
    $("#byPartPartCategory").val("");
    $("#byPartFrom").val("");

    // Reset select dropdown
    $("#occurance").prop("selectedIndex", 0); // Resets to first option

    // Clear radio buttons
    $('input[name="byType"]').prop("checked", false); // Uncheck all radio buttons

    // Optionally clear any dynamic content or additional fields
    $("#dynamicCountContainer").empty();
    $("#from-date-to-date-container").empty();
    $("#from-date-to-date-rec-count-msg-container").empty();
    $("#Total-count-and-required-weekly").empty();
    $("#Total-count-and-required-day").empty();

    // Remove these lines:
    $("#count-name").prop("disabled", false);
    $("#radioByBin").prop("disabled", false);
    $("#radioByPart").prop("disabled", false);
    $("#occurance").prop("disabled", false);

    // Revert the modal title back to "Create New Schedule"
    $("#createCountModalLabel").html("Create New Schedule");

    // Remove the "Update Schedule" button if it exists
    $("#updatebtncreateCount").remove();
    $("#createCronBatchCountbtn").remove();
  });

  $(document).on("click", "#getBinAndPartsDetailsData", async function (event) {
    event.preventDefault(); // Prevent default form submission
    getDeatilsbtn = true;
    const button = $("#getBinAndPartsDetailsData");
    button.prop("disabled", true).html('<i class="fa fa-spinner fa-spin"></i> Loading...');

    const occurance = parseInt(document.getElementById("occurance")?.value, 0);
    let byBinFrom = $("#byBinFrom").val() || null;
    let byBinTo = $("#byBinTo").val() || null;
    let byBinZone = $("#byBinZone").val() || null;
    let aisle = $("#aisle").val() || null;
    let section = $("#section").val() || null;
    let is_by_bin = $("#radioByBin").prop("checked");

    console.log("is_by_bin", is_by_bin);
    console.log("Zone:", byBinZone);
    console.log("Bin From:", byBinFrom);
    console.log("Bin To:", byBinTo);

    let fromDate = $("#fromDate").datepicker("getDate");
    console.log("getpicked fromDate", fromDate);
    let toDate = $("#toDate").datepicker("getDate");
    console.log("getpicked toDate", toDate);

    if (isNaN(occurance) || occurance < 1) {
        Toast.fire({ icon: "error", title: "Please select a valid occurrence type." });
        resetButton(button);
        return;
    }

    if (!$("#fromDate").val()) {
        Toast.fire({ icon: "error", title: "Please select a valid 'From Date'." });
        resetButton(button);
        return;
    }

    if (occurance > 1 && !$("#toDate").val()) {
        Toast.fire({ icon: "error", title: "Please select a valid 'To Date'." });
        resetButton(button);
        return;
    }

    if (occurance > 1 && fromDate > toDate) {
        Toast.fire({ icon: "error", title: "'From Date' cannot be later than 'To Date'." });
        resetButton(button);
        return;
    }

    try {
        await getBinAndPartsDetails(byBinZone, byBinFrom, byBinTo, aisle, section, is_by_bin);
        calculatePerCount();
    } catch (error) {
        console.error("Error fetching bin and parts details:", error);
      Toast.fire({ icon: "error", title: "An error occurred while fetching data." });
    } finally {
        resetButton(button);
    }
});
  function resetButton(button) {
    button.prop("disabled", false).html('Get Details');
  }
  //Get Part Details Code

  $(document).on("click", "#getPartsDetailsData", async function (event) {
    event.preventDefault();

    const button = $("#getPartsDetailsData");
    button.prop("disabled", true).html('<i class="fa fa-spinner fa-spin"></i> Loading...');

    getDeatilsbtn = true;
    try {
      // Validate inputs first
      const occurance = parseInt($("#occurance").val() || 0, 10);
      const fromDate = $("#fromDate").datepicker("getDate");
      const toDate = $("#toDate").datepicker("getDate");
      let is_by_bin = false;
      let by_bin_or_part = 1;

      getDeatilsbtn = true;

      if (isNaN(occurance) || occurance < 1) {
        Toast.fire({ icon: "error", title: "Please select a valid occurrence type." });
        resetButtonPartDetails(button);
        return;
    }

    if (!$("#fromDate").val()) {
      Toast.fire({ icon: "error", title: "Please select a valid 'From Date'." });
      resetButtonPartDetails(button);
      return;
    }

    if (occurance > 1 && !$("#toDate").val()) {
      Toast.fire({ icon: "error", title: "Please select a valid 'To Date'." });
      resetButtonPartDetails(button);
      return;
    }

    if (occurance > 1 && fromDate > toDate) {
      Toast.fire({ icon: "error", title: "'From Date' cannot be later than 'To Date'." });
      resetButtonPartDetails(button);
      return;
    }
      // Collect form data
      const formData = {
        byPartPLFrom: $("#byPartPLFrom").val(),
        byPartPLTo: $("#byPartPLTo").val(),
        byPartSubLineFrom: $("#byPartSubLineFrom").val(),
        byPartSubLineTo: $("#byPartSubLineTo").val(),
        byPartProductClassFrom: $("#byPartProductClassFrom").val(),
        byPartProductClassTo: $("#byPartProductClassTo").val(),
        byPartPartCategoryFrom: $("#byPartPartCategoryFrom").val(),
        byPartPartCategoryTo: $("#byPartPartCategoryTo").val(),
        is_by_bin,
        by_bin_or_part
      };

      console.log("Form Data:", formData);

      // Perform API call
      await getPartsDetails(
        formData.byPartPLFrom,
        formData.byPartPLTo,
        formData.byPartSubLineFrom,
        formData.byPartSubLineTo,
        formData.byPartProductClassFrom,
        formData.byPartProductClassTo,
        formData.byPartPartCategoryFrom,
        formData.byPartPartCategoryTo,
        formData.is_by_bin,
        formData.by_bin_or_part
      );

      calculatePerCount();

    } catch (error) {
      console.error("Error:", error);
      Toast.fire({
        icon: "error",
        title: "Failed to fetch data. Please try again."
      });
    } finally {
      // Always reset button state
      resetButtonPartDetails(button);
    }
  });

  function resetButtonPartDetails(button) {
    button.prop("disabled", false).html('Get Part Details');
  }

  // Add this helper function if not already present

  $("#radioByPart,#radioByBin").on("change", function (event) {
    $("#by-bin-or-part-container").html(
      event.target.value == "radioByPart" ? byPartContainer() : byBinContainer()
    );
  });

  $("#importfiledoc").on("click", function () {
    $("#fileUploadModal").modal("show");
  });

  $(".closeModalButton").on("click", function () {
    const fileInput = document.getElementById("fileInput");
    const fileError = document.getElementById("fileError");
    // Clear file input and error message
    fileInput.value = "";
    fileError.classList.add("d-none");
  });

  document.getElementById("fileInput").addEventListener("change", function () {
    const fileInput = this;
    const fileError = document.getElementById("fileError");
    const file = fileInput.files[0];
    fileError.classList.add("d-none");
    if (file) {
      const fileName = file.name.toLowerCase();
      const validExtensions = [".xls", ".xlsx"];
      const isValid = validExtensions.some((ext) => fileName.endsWith(ext));
      if (!isValid) {
        fileError.classList.remove("d-none");
        fileInput.value = ""; // Clear the selected file
      } else {
        const reader = new FileReader();
        reader.onload = function (e) {
          const data = new Uint8Array(e.target.result);
          const workbook = XLSX.read(data, { type: "array" });
          const firstSheet = workbook.Sheets[workbook.SheetNames[0]];
          parsedData = XLSX.utils.sheet_to_json(firstSheet); // Parse data to JSON
          parsedData = parsedData.map((x) => ({
            count_name: x["Count Name"],
            count_type: x["Occurance"],
            by_bin_or_part: x["Count Type"],
            // create_date: x["Create Date"],
            create_date: x["Date"],
            due_date: x["Date"],

            byBinZone: x["Bin Range Zone"],
            aisle: x["Bin Range Aisle"],
            section: x["Bin Range Section"],
            byBinFrom: x["Bin Range From"],
            byBinTo: x["Bin Range To"],
            company: $("#company").val(),
            create_by: $("#userID").val(),
            byPartFrom: x["P/L Range From"],
            byPartTo: x["P/L Range To"],
            byPartProductClass: x["Product Class"],
            byPartPartCategory: x["Part Category"],
          }));
          // Convert create_date and due_date from Excel serial to JS Date
          parsedData.forEach((row) => {
            if (row.create_date) {
              row.create_date = excelDateToJSDate(row.create_date);
            }
            if (row.due_date) {
              row.due_date = excelDateToJSDate(row.due_date);
            }
          });
          // Format dates for MySQL
          parsedData.forEach((row) => {
            if (row.create_date) {
              row.create_date = convertDateToMySQLFormat(row.create_date);
            }
            if (row.due_date) {
              row.due_date = convertDateToMySQLFormat(row.due_date);
            }
          });
          console.log("parsedData", parsedData); // Log parsed data with corrected dates
        };
        reader.readAsArrayBuffer(file);
      }
    }
  });

  document
    .getElementById("uploadButton")
    .addEventListener("click", async function () {
      const fileInput = document.getElementById("fileInput");

      if (!fileInput.files.length) {
        Swal.fire({
          title: "Error!",
          text: "Please select a file.",
          icon: "error",
          position: "center",
          toast: true,
          timer: 2000,
          timerProgressBar: true,
          allowEscapeKey: false,
          allowOutsideClick: false,
          showConfirmButton: false,
        });
        return;
      }

      if (!parsedData || !parsedData.length) {
        Swal.fire({
          title: "Error!",
          text: "No data to upload. Please select a valid file.",
          icon: "error",
          position: "center",
          toast: true,
          timer: 2000,
          timerProgressBar: true,
          allowEscapeKey: false,
          allowOutsideClick: false,
          showConfirmButton: false,
        });
        return;
      }

      console.log("data", parsedData);

      // Call getBinAndPartsDetails2 first
      const zone = parsedData[0].byBinZone;
      const byBinFrom = parsedData[0].byBinFrom;
      const byBinTo = parsedData[0].byBinTo;
      const aisle = parsedData[0].aisle;
      const section = parsedData[0].section;
      const is_by_bin = true;

      try {
        const binData = await getBinAndPartsDetails2(
          zone,
          byBinFrom,
          byBinTo,
          aisle,
          section,
          is_by_bin
        );

        const maxCount = binData.totalPartNumbers;

        parsedData.forEach((row) => {
          row.max_count = maxCount;
        });

        await saveUploadedFileData(parsedData);
      } catch (error) {
        console.error("Error fetching bin data:", error);
        Swal.fire({
          title: "Error!",
          text: "Failed to fetch bin data.",
          icon: "error",
          position: "center",
          toast: true,
          timer: 2000,
          timerProgressBar: true,
          allowEscapeKey: false,
          allowOutsideClick: false,
          showConfirmButton: false,
        });
      }
    });

  // Define getBinAndPartsDetails2 function outside of the event listener for clarity and reuse
  async function getBinAndPartsDetails2(
    zone,
    byBinFrom,
    byBinTo,
    aisle,
    section,
    is_by_bin
  ) {
    const url = $("#rest-url").val();

    const response = await fetch(url, {
      method: "POST",
      headers: {
        "Content-Type": "application/json",
      },
      body: JSON.stringify({
        action: "fetchBinData",
        zone: zone,
        byBinFrom: byBinFrom,
        aisle,
        section,
        byBinTo: byBinTo,
        is_by_bin,
      }),
    });

    if (!response.ok) {
      throw new Error(`Network response was not ok ${response.statusText}`);
    }

    const data = await response.json();

    console.log("Distinct Bins123:", data.distinctBins);
    console.log("Total Part Numbers1:", data.totalPartNumbers);

    return data;
  }

  async function saveUploadedFileData(parsedData) {
    Swal.fire({
      title: "Uploading...",
      html: "Please wait...",
      allowEscapeKey: false,
      allowOutsideClick: false,
      didOpen: () => {
        Swal.showLoading();
      },
    });

    const response = await fetch($("#rest-url").val(), {
      method: "POST",
      headers: { "Content-Type": "application/json" },
      body: JSON.stringify({ action: "fileUpload", data: parsedData }),
    });

    const uploadResult = await response.json();

    if (uploadResult.success) {
      Toast.fire({
        icon: "success",
        title: "Count Created successfully !",
      });
      $("#fileUploadModal").modal("hide");
      document.getElementById("fileInput").value = ""; // Clear the file input
      document.getElementById("fileError").classList.add("d-none");
      table.replaceData();
    } else {
      Swal.fire("Error", uploadResult.message, "error");
    }
  }

  //
  $("#dynamicOccurrenceText").text("Per Day");

  $("#fromDate").on("change", function () {
    handleDateSelection(this, "toDate");
  });

  $("#occurance").on("change", function () {
    let selectedValue = $(this).val();
    console.log(selectedValue);
    let text;

    $("#maxCount").val(0);

    switch (selectedValue) {
      case "1":
        text = "Per Day";
        $("#from-date-to-date-rec-count-msg-container")
          .css({
            "margin-left": "310px",
            position: "absolute", // Ensure it is positioned absolute
          })
          .attr("style", function (i, style) {
            return style + "; margin-top: 114px !important;"; // Add margin-top with !important
          });
        break;
      case "2":
        text = "Daily";
        $("#from-date-to-date-rec-count-msg-container")
          .css({
            "margin-left": "317px",
            position: "absolute",
            "font-size": "15px",
          })
          .attr("style", function (i, style) {
            return style + "; margin-top: 104px !important;"; // Add margin-top with !important
          });
        break;
      case "3":
        text = "Week";
        // Set CSS for occurrences 3, 4, and 5
        $("#from-date-to-date-rec-count-msg-container")
          .css({
            "margin-left": "322px",
            position: "absolute",
          })
          .attr("style", function (i, style) {
            return style + "; margin-top: 109px !important;"; // Add margin-top with !important
          });
        break;
      case "4":
        text = "Monthly";
        // Set CSS for occurrences 3, 4, and 5
        $("#from-date-to-date-rec-count-msg-container")
          .css({
            "margin-left": "322px",
            position: "absolute",
          })
          .attr("style", function (i, style) {
            return style + "; margin-top: 109px !important;"; // Add margin-top with !important
          });
        break;
      case "5":
        text = "Yearly";
        // Set CSS for occurrences 3, 4, and 5
        $("#from-date-to-date-rec-count-msg-container")
          .css({
            "margin-left": "322px",
            position: "absolute",
          })
          .attr("style", function (i, style) {
            return style + "; margin-top: 109px !important;"; // Add margin-top with !important
          });
        break;
      default:
        text = "Per Day"; // Default text
        break;
    }

    $("#dynamicOccurrenceText").text(text);
  });

  $("#occurance").on("change", () => {
    $("#from-date-to-date-container").empty();
    let occurance = $("#occurance").val();

    if (occurance == 1) {
      $("#from-date-to-date-container").html(OneCount());
      $("#per-button-name").html("One Time Count");
    } else if (occurance == 2) {
      $("#from-date-to-date-container").html(dailyCount());
      $("#per-button-name").html("Daily Count");
    } else if (occurance == 3) {
      $("#from-date-to-date-container").html(weeklyCount());
      $("#per-button-name").html("Weekly Count");
    } else if (occurance == 4) {
      $("#from-date-to-date-container").html(monthlyCount());
      //$("#Total-count-and-required-weekly").html(totalCountRequiredMonthly());
      $("#per-button-name").html("Monthly Count");
    } else if (occurance == 5) {
      // Yearly
      $("#from-date-to-date-container").html(yearlyCount());
      $("#per-button-name").html("Yearly Count");
    }

    $("#from-date-to-date-rec-count-msg-container").empty();
  });

  $("#dynamicCountContainer").hide();
  $("#Total-count-and-required-weekly").hide();

  // Clear filter button functionality
  $("#clearfilter").on("click", function () {
    clearDateRangeFromLocalStorage();
    let defaultStart = moment().subtract(1, "days");
    let defaultEnd = moment();
    $("#daterangeselector").data('daterangepicker').setStartDate(defaultStart);
    $("#daterangeselector").data('daterangepicker').setEndDate(defaultEnd);
    $("#daterangeselector").val(defaultStart.format("MMMM D, YYYY") + " - " + defaultEnd.format("MMMM D, YYYY"));

    $("#searchboxid").val("");
    fetchFilteredOrders(defaultStart.format("YYYY-MM-DD"), defaultEnd.format("YYYY-MM-DD"));

    // fetchFilteredOrders(); 
  });

  // order modal close
  $(document).on("click", ".closemodalbtn21", function () {
    $("#printModal").hide();
    $(".modal-backdrop").remove();
  });

  $(document).on("click", "#searchbynoid", function (ev, Objsearch) {
    console.log(
      moment(
        $("#daterangeselector")?.val()?.split(" - ")[0],
        "dd/mm/yyyy"
      ).toDate()
    );

    fetchFilteredOrders();
  });

  var input = document.createElement("input");
  input.setAttribute("type", "date");
  input.setAttribute("value", "some text");
  if (input.value == "some text") {
    allDates = document.getElementsByClassName("xDateContainer");
    matchEnterdDate = 1;
    for (var i = 0; i < allDates.length; i++) {
      allDates[i].style.opacity = "1";
    }
  }

  $("#maxCountPerDay").on("input", () => {
    calculateTotalCount();
  });

  $("#maxCountTotal").on("input", () => {
    calculatePerCount();
  });

  // fetchFilteredOrders();

  //edit code

  $(document).on("click", "#updatebtncreateCount", async function () {
    let batch = await fetchData({
      action: "getBatchByCountNum",
      count_num: scan_count_num,
      companyID: $("#company").val(),
      isInVSchedulaterCount: true,
    });
    console.log("batch",batch);
    
  });

  $(document).on("click", ".create-cron-batch-btn", async function () {
    let scan_count_num = $(this).data("scan-count-num");
    await createCronBatchCount(scan_count_num);
  });

  // Fetch product class list on range By Part Process start here

  //byPartPLFrom

  $(document).on("keyup", "#byPartPLFrom, #byPartPLTo", async function () {
    var query = $(this).val().trim(); // Trim input for better handling
    var targetList = $(this).is("#byPartPLFrom")
      ? "#byPartPLFromlist"
      : "#byPartPLTolist"; // Determine which list to use
    var otherList = $(this).is("#byPartPLFrom")
      ? "#byPartPLTolist"
      : "#byPartPLFromlist"; // Determine the other list to hide

    if (query !== "") {
      try {
        const response = await fetch($("#rest-url").val(), {
          method: "POST",
          headers: { "Content-Type": "application/json" },
          body: JSON.stringify({ action: "searchPartPLFrom", query_part_pl_from: query }),
        });
        if (!response.ok) throw new Error("Network response was not ok");
        const optionsData = await response.json();
        $(targetList).fadeIn().empty();
        $(otherList).fadeOut().empty(); // Hide the other list
        $.each(optionsData, function (index, item) {
          $(targetList).append(
            $("<li></li>")
              .text(item.pl_code)
              .on("click", function () {
                $(this).closest(".mb-3").find("input").val($(this).text());
                $(targetList).fadeOut();
              })
          );
        });
        if (optionsData.length == 0) {
          $(targetList).append(
            $("<li></li>").text("No PL found").css({ color: "red" })
          );
        }
      } catch (error) {
        console.error("Fetch Error:", error);
      }
    } else {
      $(targetList).fadeOut().html("");
      $(otherList).fadeOut().html("");
    }
  });

  // $(document).on("keyup", "#byPartProductClass", async function () {
  //   var query = $(this).val().trim();
  //   const listElement = $("#byPartProductClasslist");
  //   if (query) {
  //     try {
  //       const response = await fetch($("#rest-url").val(), {
  //         method: "POST",
  //         headers: { "Content-Type": "application/json" },
  //         body: JSON.stringify({
  //           action: "searchPartsproductclass",
  //           query_part: query,
  //         }),
  //       });
  //       if (!response.ok) throw new Error("Network error");
  //       const parts = await response.json();
  //       listElement.fadeIn().empty();
  //       parts.forEach((part) => {
  //         listElement.append(
  //           $("<li></li>")
  //             .text(part.class_id)
  //             .on("click", async function () {
  //               $("#byPartProductClass").val(part.class_id);
  //               listElement.fadeOut();
  //               // Fetch and display related wb_location
  //             })
  //         );
  //       });
  //       if (!parts.length) {
  //         listElement.append(
  //           $("<li></li>").text("No Part found").css({ color: "red" })
  //         );
  //       }
  //     } catch (err) {
  //       console.error("Error fetching Parts:", err);
  //     }
  //   } else {
  //     listElement.fadeOut();
  //   }
  // });
  // // fetch prodline data byPartFrom
  // $(document).on("keyup", "#byPartFrom", async function () {
  //   var query = $(this).val().trim();
  //   const listElement = $("#byPartFromlist");
  //   if (query) {
  //     try {
  //       const response = await fetch($("#rest-url").val(), {
  //         method: "POST",
  //         headers: { "Content-Type": "application/json" },
  //         body: JSON.stringify({ action: "PLRangeList", query_pldata: query }),
  //       });
  //       if (!response.ok) throw new Error("Network error");
  //       const pldata = await response.json();
  //       listElement.fadeIn().empty();
  //       pldata.forEach((part) => {
  //         listElement.append(
  //           $("<li></li>")
  //             .text(part.pl_code)
  //             .on("click", async function () {
  //               $("#byPartFrom").val(part.pl_code);
  //               listElement.fadeOut();
  //               // Fetch and display related wb_location
  //             })
  //         );
  //       });
  //       if (!pldata.length) {
  //         listElement.append(
  //           $("<li></li>").text("No PL Range found").css({ color: "red" })
  //         );
  //       }
  //     } catch (err) {
  //       console.error("Error fetching PL Range:", err);
  //     }
  //   } else {
  //     listElement.fadeOut();
  //   }
  // });
  // // fetch prodline data byPartTo
  // $(document).on("keyup", "#byPartTo", async function () {
  //   var query = $(this).val().trim();
  //   const listElement = $("#byPartTolist");
  //   if (query) {
  //     try {
  //       const response = await fetch($("#rest-url").val(), {
  //         method: "POST",
  //         headers: { "Content-Type": "application/json" },
  //         body: JSON.stringify({ action: "PLRangeList", query_pldata: query }),
  //       });
  //       if (!response.ok) throw new Error("Network error");
  //       const pldatato = await response.json();
  //       listElement.fadeIn().empty();
  //       pldatato.forEach((part) => {
  //         listElement.append(
  //           $("<li></li>")
  //             .text(part.pl_code)
  //             .on("click", async function () {
  //               $("#byPartTo").val(part.pl_code);
  //               listElement.fadeOut();
  //             })
  //         );
  //       });
  //       if (!pldatato.length) {
  //         listElement.append(
  //           $("<li></li>").text("No PL Range found").css({ color: "red" })
  //         );
  //       }
  //     } catch (err) {
  //       console.error("Error fetching PL Range:", err);
  //     }
  //   } else {
  //     listElement.fadeOut();
  //   }
  // });

  //By Bin Zone Process  zone range selection code

  $(document).on("keyup", "#byBinZone", async function () {
    var query = $(this).val().trim();
    const listElement = $("#byBinZonelist");
    if (query) {
      try {
        const response = await fetch($("#rest-url").val(), {
          method: "POST",
          headers: { "Content-Type": "application/json" },
          body: JSON.stringify({ action: "searchBinZone", query_zone: query }),
        });
        if (!response.ok) throw new Error("Network error");
        const zones = await response.json();
        listElement.fadeIn().empty();
        zones.forEach((zone) => {
          listElement.append(
            $("<li></li>")
              .text(zone.zone)
              .on("click", async function () {
                $("#byBinZone").val(zone.zone);
                listElement.fadeOut();
                // Fetch and display related wb_location
                try {
                  const binResponse = await fetch($("#rest-url").val(), {
                    method: "POST",
                    headers: { "Content-Type": "application/json" },
                    body: JSON.stringify({
                      action: "searchByBinFrom",
                      query_zone: zone.zone,
                    }),
                  });
                  if (!binResponse.ok) throw new Error("Network error");
                  const bins = await binResponse.json();
                  const binList = $("#byBinFromlist").fadeIn().empty(); // Populate "From" list
                  bins.forEach((bin) => {
                    binList.append(
                      $("<li></li>")
                        .text(bin.wb_location)
                        .on("click", function () {
                          $("#byBinFrom").val(bin.wb_location); // Set the selected bin
                          binList.fadeOut();
                        })
                    );
                  });
                } catch (err) {
                  console.error("Error fetching bins:", err);
                }
              })
          );
        });
        if (!zones.length) {
          listElement.append(
            $("<li></li>").text("No Zone found").css({ color: "red" })
          );
        }
      } catch (err) {
        console.error("Error fetching zones:", err);
      }
    } else {
      listElement.fadeOut();
    }
  });
  $(document).on("keyup", "#aisle", async function () {
    var query = $(this).val().trim();
    const listElement = $("#aislelist");
    if (query) {
      try {
        const response = await fetch($("#rest-url").val(), {
          method: "POST",
          headers: { "Content-Type": "application/json" },
          body: JSON.stringify({ action: "searchByAisle", query_aisle: query }),
        });
        if (!response.ok) throw new Error("Network error");
        const aisles = await response.json();
        listElement.fadeIn().empty();
        aisles.forEach((aisle) => {
          listElement.append(
            $("<li></li>")
              .text(aisle.aisle)
              .on("click", async function () {
                $("#aisle").val(aisle.aisle);
                listElement.fadeOut();
                // Fetch and display related sections
                try {
                  const sectionResponse = await fetch($("#rest-url").val(), {
                    method: "POST",
                    headers: { "Content-Type": "application/json" },
                    body: JSON.stringify({
                      action: "searchBySection",
                      query_aisle: aisle.aisle,
                    }),
                  });
                  if (!sectionResponse.ok) throw new Error("Network error");
                  const sections = await sectionResponse.json();
                  const sectionList = $("#sectionlist").fadeIn().empty(); // Populate "Section" list
                  sections.forEach((section) => {
                    sectionList.append(
                      $("<li></li>")
                        .text(section.section)
                        .on("click", function () {
                          $("#section").val(section.section); // Set the selected section
                          sectionList.fadeOut();
                        })
                    );
                  });
                } catch (err) {
                  console.error("Error fetching sections:", err);
                }
              })
          );
        });
        if (!aisles.length) {
          listElement.append(
            $("<li></li>").text("No Aisle found").css({ color: "red" })
          );
        }
      } catch (err) {
        console.error("Error fetching aisles:", err);
      }
    } else {
      listElement.fadeOut();
    }
  });
  $(document).on("keyup", "#byBinFrom, #byBinTo", async function () {
    var query = $(this).val();
    var targetList = $(this).is("#byBinFrom")
      ? "#byBinFromlist"
      : "#byBinTolist"; // Determine which list to use
    if (query !== "") {
      try {
        const response = await fetch($("#rest-url").val(), {
          method: "POST",
          headers: { "Content-Type": "application/json" },
          body: JSON.stringify({
            action: "searchByBinFrom",
            query: query,
            query_zone: $("#byBinZone").val(),
            query_aisle: $("#aisle").val(),
            query_section: $("#section").val(),
          }),
        });
        if (!response.ok) throw new Error("Network response was not ok");
        const optionsData = await response.json();
        $(targetList).fadeIn().empty();
        $.each(optionsData, function (index, item) {
          $(targetList).append(
            $("<li></li>")
              .text(item.wb_location)
              .on("click", function () {
                $(this).closest(".mb-3").find("input").val($(this).text());
                $(targetList).fadeOut();
              })
          );
        });
        if (optionsData.length == 0) {
          $(targetList).append(
            $("<li></li>").text("No Bin found").css({ color: "red" })
          );
        }
      } catch (error) {
        console.error("Fetch Error:", error);
      }
    } else {
      $(targetList).fadeOut().html("");
    }
  });

  $(document).on("click", function (event) {
    if (
      !$(event.target).closest(
        "#byBinZone, #byBinFrom, #byBinTo, #aisle, #section"
      ).length
    ) {
      $(
        "#byBinZonelist, #byBinFromlist, #byBinTolist, #aislelist, #sectionlist"
      ).fadeOut(); // Hide all lists
    }
  });

  //start internal js

  document.getElementById('occurance').addEventListener('change', function() {
    const value = this.value;
    const label = document.getElementById('countLabel');
    switch (value) {
        case '1':
            label.textContent = 'One Time Count';
            break;
        case '2':
            label.textContent = 'Per Daily Count';
            break;
        case '3':
            label.textContent = 'Per Week Count';
            break;
        case '4':
            label.textContent = 'Per Month Count';
            break;
        case '5':
            label.textContent = 'Per Year Count';
            break;
        default:
            label.textContent = 'Per Day Count'; // Or any default label
    }
});
});

//end of ready

var matchEnterdDate = 0;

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

const startCountModal = new bootstrap.Modal(
  document.getElementById("startCountModal"),
  {
    keyboard: false,
    backdrop: true,
  }
);

const createCountModal = new bootstrap.Modal(
  document.getElementById("createCountModal"),
  {
    keyboard: false,
    backdrop: true,
  }
);

function OneCount() {
  const today = new Date().toISOString().split("T")[0];
  return /*html*/ `
  <div class="row">
    <div class="col-4">
      <div class="mb-3">
         <label for="fromDate" class="form-label">Date</label>
         <input type="text" class=" form-control" id="fromDate" onchange="setCorrectDate(this, 'toDate'); addMsgForTotalDaysOrweeks()">
      </div>
    </div>
    <!-- Hidden toDate field -->
    <input type="hidden" id="toDate" name="toDate" value="" />
    <script>
      $("#fromDate").datepicker({dateFormat: "mm/dd/yy",minDate:new Date()});
      $("#fromDate")?.datepicker("setDate", new Date());
    </script>
  </div>
  `;
}

function byBinContainer() {
  return /*html*/ `
  <h6>Bin Range</h6>
  <div class="col-2">
      <div class="mb-3 text-center input-field1">
          <label for="byBinZone" class="form-label">Zone</label>
          <input type="text" class="form-control" name="" id="byBinZone" placeholder="" />
          <ul id="byBinZonelist" class="autocomplete-list" style="width:105px !important;"></ul>

        </div>
  </div>
  <div class="col-2">
      <div class="mb-3 text-center input-field1">
          <label for="aisle" class="form-label">Aisle</label>
          <input type="text" class="form-control" name="" id="aisle" placeholder="" />
      </div>
  </div>
  <div class="col-2">
      <div class="mb-3 text-center input-field1">
          <label for="section" class="form-label">Section</label>
          <input type="text" class="form-control" name="" id="section" placeholder="" />
      </div>
  </div>

  <div class="col-2">
      <div class="mb-3 text-center input-field1">
          <label for="byBinFrom" class="form-label">Bin From</label>
          <input type="text" class="form-control" name="" id="byBinFrom" placeholder="" />
          <ul id="byBinFromlist" class="autocomplete-list" style="width:105px !important;"></ul>

        </div>
  </div>

  <div class="col-2">
      <div class="mb-3 text-center input-field1">
          <label for="byBinTo" class="form-label">Bin To</label>
          <input type="text" class="form-control" name="" id="byBinTo" placeholder="" />
          <ul id="byBinTolist" class="autocomplete-list" style="display:none; max-height: 200px; overflow-y: auto; border: 1px solid #ddd; position: absolute; background-color: white; z-index: 1000;width:105px !important;"></ul> <!-- Dropdown for To -->

        </div>
  </div>

  <div class="col-md-2">
  <button type="button" id="getBinAndPartsDetailsData" class="btn btn-sm btn-primary" style="margin-top:10px">Get Details</button>
  </div>
  <div id="results" class=" my-3">
    <div class="row ">
        <div class="col-auto"> <!-- Use col-auto to fit content -->
            <b>Results:</b>
        </div>
        <div class="col-auto mx-3"> <!-- Added margin for spacing -->
            <span id="distinct-bins"></span>
        </div>
        <div class="col-auto mx-3"> <!-- Added margin for spacing -->
            <span id="total-part-numbers"></span>
        </div>
    </div>
</div>

    <script>
      $("#fromDate").datepicker({dateFormat: "mm/dd/yy",minDate:new Date()});
    </script>
  </div>
  `;
}

// function byPartContainer() {
//   return /*html*/ `
//   <h6>PL Range</h6>

//   <div class="col-2">
//       <div class="mb-3">
//           <label for="byPartPLFrom" class="form-label">PL From </label>
//           <input type="text" class="form-control" name="" id="byPartPLFrom"
//               placeholder="" />
//           <ul id="byPartPLFromlist" class="autocomplete-list" style="width:105px !important;"></ul>

//       </div>
//   </div>

//   <div class="col-2">
//       <div class="mb-3">
//           <label for="byPartPLTo" class="form-label">PL To </label>
//           <input type="text" class="form-control" name="" id="byPartPLTo"
//               placeholder="" />
//           <ul id="byPartPLTolist" class="autocomplete-list" style="width:105px !important;"></ul>

//       </div>
//   </div>

//   <div class="col-2">
//       <div class="mb-3">
//           <label for="byPartSubLineFrom" class="form-label">Sub Line From </label>
//           <input type="text" class="form-control" name="" id="byPartSubLineFrom"
//               placeholder="" />
//           <ul id="byPartSubLineFromlist" class="autocomplete-list" style="width:105px !important;"></ul>

//       </div>
//   </div>

//   <div class="col-2">
//       <div class="mb-3">
//           <label for="byPartSubLineTo" class="form-label">Sub Line To </label>
//           <input type="text" class="form-control" name="" id="byPartSubLineTo"
//               placeholder="" />
//           <ul id="byPartSubLineTolist" class="autocomplete-list" style="width:105px !important;"></ul>

//       </div>
//   </div>

//   <div class="col-2">
//       <div class="mb-3">
//           <label for="byPartProductClassFrom" class="form-label">Product  Class From</label>
//           <input type="text" class="form-control" name="" id="byPartProductClassFrom"
//               placeholder="" />
//           <ul id="byPartProductClassFromlist" class="autocomplete-list" style="width:105px !important;"></ul>

//       </div>
//   </div>

//   <div class="col-2">
//       <div class="mb-3">
//           <label for="byPartProductClassTo" class="form-label">Product  Class To</label>
//           <input type="text" class="form-control" name="" id="byPartProductClassTo"
//               placeholder="" />
//           <ul id="byPartProductClassTolist" class="autocomplete-list" style="width:105px !important;"></ul>

//       </div>
//   </div>

//   <div class="col-2">
//       <div class="mb-3">
//           <label for="byPartPartCategoryFrom" class="form-label">Product Category From </label>
//           <input type="text" class="form-control" name="part_category" id="byPartPartCategoryFrom"
//               placeholder="" />
//       </div>
//   </div>

//   <div class="col-2">
//       <div class="mb-3">
//           <label for="byPartPartCategoryTo" class="form-label">Product Category To </label>
//           <input type="text" class="form-control" name="part_category" id="byPartPartCategoryTo"
//               placeholder="" />
//       </div>
//   </div>

//   <!-- <div class="col-2">
//       <div class="mb-3">
//           <label for="byPartFrom" class="form-label">From</label>
//           <input type="text" class="form-control" name="" id="byPartFrom" placeholder="" />
//           <ul id="byPartFromlist" class="autocomplete-list" style="width:105px !important;"></ul>

//       </div>
//   </div>

//   <div class="col-2">
//       <div class="mb-3">
//           <label for="byPartTo" class="form-label">To</label>
//           <input type="text" class="form-control" name="" id="byPartTo" placeholder="" />
//           <ul id="byPartTolist" class="autocomplete-list" style="width:105px !important;"></ul>

//       </div>
//   </div> -->

//   <div class="col-md-2">
//   <button type="button" id="getPartsDetailsData" class="btn btn-sm btn-primary" style="margin-top:10px;width:125px">Get Part Details</button>
//   </div>
//   <div id="results" class=" my-3">
//     <div class="row ">
//         <div class="col-auto"> 
//             <b>Results:</b>
//         </div>
//         <div class="col-auto mx-3"> 
//             <span id="distinct-bins"></span>
//         </div>
//         <div class="col-auto mx-3"> 
//             <span id="total-part-numbers"></span>
//         </div>
//     </div>
// </div>

//     <script>
//       $("#fromDate").datepicker({dateFormat: "mm/dd/yy",minDate:new Date()});
//     </script>
//   </div>
//   `;
// }

// Function to handle fromDate selection and update toDate automatically

function byPartContainer() {
  return /*html*/ `
  <h6>P/L Range</h6>

  <div class="row">
    <div class="col-md-3">
      <div class="mb-3">
        <label for="byPartPLFrom" class="form-label " style="font-size: 14px;font-weight: 400;">P/L From</label>
        <input type="text" class="form-control" name="" id="byPartPLFrom" placeholder="" />
        <ul id="byPartPLFromlist" class="autocomplete-list" style="width:105px !important;"></ul>
      </div>
    </div>
    <div class="col-md-3">
      <div class="mb-3">
        <label for="byPartPLTo" class="form-label " style="font-size: 14px;font-weight: 400;">P/L To</label>
        <input type="text" class="form-control" name="" id="byPartPLTo" placeholder="" />
        <ul id="byPartPLTolist" class="autocomplete-list" style="width:105px !important;"></ul>
      </div>
    </div>
    <div class="col-md-3">
      <div class="mb-3">
        <label for="byPartSubLineFrom" class="form-label " style="font-size: 14px;font-weight: 400;">Sub Line From</label>
        <input type="text" class="form-control" name="" id="byPartSubLineFrom" placeholder="" />
        <ul id="byPartSubLineFromlist" class="autocomplete-list" style="width:105px !important;"></ul>
      </div>
    </div>
    <div class="col-md-3">
      <div class="mb-3">
        <label for="byPartSubLineTo" class="form-label " style="font-size: 14px;font-weight: 400;">Sub Line To</label>
        <input type="text" class="form-control" name="" id="byPartSubLineTo" placeholder="" />
        <ul id="byPartSubLineTolist" class="autocomplete-list" style="width:105px !important;"></ul>
      </div>
    </div>
  </div>

  <div class="row">
    <div class="col-md-3">
      <div class="mb-3">
        <label for="byPartProductClassFrom" class="form-label " style="font-size: 14px;font-weight: 400;">Product Class From</label>
        <input type="text" class="form-control" name="" id="byPartProductClassFrom" placeholder="" />
        <ul id="byPartProductClassFromlist" class="autocomplete-list" style="width:105px !important;"></ul>
      </div>
    </div>
    <div class="col-md-3">
      <div class="mb-3">
        <label for="byPartProductClassTo" class="form-label " style="font-size: 14px;font-weight: 400;">Product Class To</label>
        <input type="text" class="form-control" name="" id="byPartProductClassTo" placeholder="" />
        <ul id="byPartProductClassTolist" class="autocomplete-list" style="width:105px !important;"></ul>
      </div>
    </div>
    <div class="col-md-3">
      <div class="mb-3">
        <label for="byPartPartCategoryFrom" class="form-label " style="font-size: 14px;font-weight: 400;">Product Category From</label>
        <input type="text" class="form-control" name="part_category" id="byPartPartCategoryFrom" placeholder="" />
      </div>
    </div>
    <div class="col-md-3">
      <div class="mb-3">
        <label for="byPartPartCategoryTo" class="form-label " style="font-size: 14px;font-weight: 400;">Product Category To</label>
        <input type="text" class="form-control" name="part_category" id="byPartPartCategoryTo" placeholder="" />
      </div>
    </div>
  </div>

  <div class="row justify-content-center align-items-center" style="height: 40px;">
    <div class="col-auto">
      <button type="button" id="getPartsDetailsData" class="btn btn-sm btn-primary" style="width:125px">Get Part Details</button>
    </div>
  </div>

  <div id="results" class="my-3">
    <div class="row">
      <div class="col-auto">
        <b>Results:</b>
      </div>
      <div class="col-auto mx-3">
        <span id="total-part-numbers"></span>
      </div>
      <div class="col-auto mx-3">
        <span id="distinct-bins"></span>
      </div>

    </div>
  </div>

  <script>
    // Ensure this script is relevant to your code; it seems unrelated to the provided HTML
    $("#fromDate").datepicker({dateFormat: "mm/dd/yy",minDate:new Date()});
  </script>
  `;
}

function setCorrectDate(fromDateField, toDateFieldId) {
  const selectedDate = new Date(fromDateField.value);
}

// Function to handle date selection and append calculated date range text
function handleDateSelection(fromDateField, toDateFieldId) {
  const selectedDate = new Date(fromDateField.value);
  if (isNaN(selectedDate.getTime())) {
    console.error("Invalid date selected:", fromDateField.value);
    return;
  }

  // If it's a one-time count, toDate is the same as fromDate
  const toDate = new Date(selectedDate);
  document.getElementById(toDateFieldId).value = fromDateField.value;

  // Calculate the total selected days (for daily, weekly, etc.)
  const occurrence = parseInt($("#occurance").val(), 10);
  let totalDays = 1; // Default for one-time occurrence

  $("#dynamicCountContainer").html(
    `<div><strong>Total Selected Days:</strong> ${totalDays}</div>`
  );

  console.log(`From Date: ${fromDateField.value}, Total Days: ${totalDays}`);
}

function addMsgForTotalDaysOrweeks() {
  let occurance = $("#occurance").val();

  if (occurance == 1) {
    // One Time
    $("#from-date-to-date-rec-count-msg-container").html(
      totalCountRequiredDay(`Count it by  <br>  ${$("#fromDate")?.val()}.`)
    );
  }

  if (
    !$("#fromDate")?.datepicker("getDate") ||
    !$("#toDate")?.datepicker("getDate")
  )
    return;
  // Clear previous input fields

  // Handle occurrences
  if (occurance == 2) {
    // Assuming 2 is for Daily
    // Append Daily Count Fields
    $("#from-date-to-date-rec-count-msg-container").html(
      totalCountRequiredDay(
        `Total Days  <br> (excluding weekends) <br> ${calculateDaysBetweenDates()}`
      )
    );
  } else if (occurance == 3) {
    // Weekly
    $("#from-date-to-date-rec-count-msg-container").html(
      totalCountRequiredDay(
        `Total weeks  <br> ${calculateWeeksBetweenDates()} `
      )
    );
  } else if (occurance == 4) {
    $("#from-date-to-date-rec-count-msg-container").html(
      totalCountRequiredDay(
        `Total Months <br>  ${calculateMonthsBetweenDates()}`
      )
    );
  } else if (occurance == 5) {
    $("#from-date-to-date-rec-count-msg-container").html(
      totalCountRequiredDay(
        `Total Years  <br>  ${calculateYearsBetweenDates()}`
      )
    );
  }
}

function resetCounts() {
  $("#dynamicCountContainer").empty();
  $("#maxCountTotal").val("");
  $("#maxCountPerDay").val("");
}

function storeFormattedDate(formattedDate) {
  console.log("Stored Date:", formattedDate);
}

function totalCountRequiredDay(msg, occurance) {
  let extraClass =
    occurance == 3 || occurance == 4 || occurance == 5
      ? "d-flex justify-content-center flex-direction-row"
      : "";

  let extraStyle =
    occurance == 3 || occurance == 4 || occurance == 5
      ? "margin-left: -155px; margin-top: -16px;"
      : "margin-left: -46px; margin-top: -70px;"; // Default styles

  return /*html*/ `
    <div id="countFields">
      <div class="row mb-3 justify-content-center align-items-center">
        <div class="col-md-6 text-center fw-bold ${extraClass}" style="${extraStyle}">
          <strong>${msg}</strong>
        </div>
      </div>
    </div>
  `;
}

function addMsgForTotalDaysOrweeks() {
  let occurance = $("#occurance").val();

  if (occurance == 1) {
    // One Time
    $("#from-date-to-date-rec-count-msg-container").html(
      totalCountRequiredDay(
        `Count it by <br> ${$("#fromDate")?.val()}.`,
        occurance
      )
    );
  }

  if (
    !$("#fromDate")?.datepicker("getDate") ||
    !$("#toDate")?.datepicker("getDate")
  )
    return;

  // Clear previous input fields

  if (occurance == 2) {
    // Daily
    $("#from-date-to-date-rec-count-msg-container").html(
      totalCountRequiredDay(
        `Total Days <br> (excluding weekends) <br> ${calculateDaysBetweenDates()}`,
        occurance
      )
    );
  } else if (occurance == 3) {
    // Weekly
    $("#from-date-to-date-rec-count-msg-container").html(
      totalCountRequiredDay(
        `Total weeks <br> ${calculateWeeksBetweenDates()}`,
        occurance
      )
    );
  } else if (occurance == 4) {
    // Monthly
    $("#from-date-to-date-rec-count-msg-container").html(
      totalCountRequiredDay(
        `Total Months <br> ${calculateMonthsBetweenDates()}`,
        occurance
      )
    );
  } else if (occurance == 5) {
    // Yearly
    $("#from-date-to-date-rec-count-msg-container").html(
      totalCountRequiredDay(
        `Total Years <br> ${calculateYearsBetweenDates()}`,
        occurance
      )
    );
  }
}

async function displayOneCountCountDetails() {
  const fromDateValue = $("#fromDate")?.datepicker("getDate");
  const toDateValue = $("#toDate")?.datepicker("getDate");

  // Reset the display if dates are invalid or missing
  if (!fromDateValue || !toDateValue) {
    $("#dynamicCountContainer").html(
      "<p>Please select a valid date range.</p>"
    );
    return;
  }

  const fromDate = new Date(fromDateValue);
  const toDate = new Date(toDateValue);

  // Check if dates are valid
  if (
    isNaN(fromDate.getTime()) ||
    isNaN(toDate.getTime()) ||
    toDate < fromDate
  ) {
    $("#dynamicCountContainer").html(
      "<p>Please select a valid date range.</p>"
    );
    return;
  }

  // Calculate total number of days (inclusive of both start and end dates)
  const totalDays = Math.ceil((toDate - fromDate) / (1000 * 60 * 60 * 24)) + 1;

  // Generate the HTML content to display total days
  const htmlContent = `
    <div id="countFields" style="margin-top:-40px">
      <div class="row mb-3 justify-content-center align-items-center">
        <div class="col-md-6 text-center">
          <strong>Total Days:</strong>
          <br/>
          <div id="totalDays">${totalDays}</div>
        </div>
      </div>
    </div>
  `;

  // Append the HTML content to the container
  $("#dynamicCountContainer").html(htmlContent);
}

// Event listeners to trigger calculations when dates are selected
$(document).on("change", "#fromDate, #toDate", displayOneCountCountDetails);

// Reset function to clear the displayed values
function resetCounts() {
  $("#dynamicCountContainer").empty(); // Clear the dynamically appended content
}

function dailyCount() {
  const today = new Date().toISOString().split("T")[0]; // Get today's date in YYYY-MM-DD format

  return /*html*/ `

  <div class="row">
    <div class="col-4">
      <div class="mb-3">
         <label for="fromDate" class="form-label">From Date</label>
         <input type="text" class=" form-control" id="fromDate" onchange="setCorrectDate(this, 'toDate'); addMsgForTotalDaysOrweeks()">
      </div>
    </div>
    <div class="col-4">
      <div class="mb-3">
         <label for="fromDate" class="form-label">To Date</label>
         <input type="text" class=" form-control" id="toDate" onchange="setCorrectDate(this, 'toDate'); addMsgForTotalDaysOrweeks()">
      </div>
    </div>
    <script>
        $("#fromDate").datepicker({dateFormat: "mm/dd/yy",minDate:new Date()});
        $("#toDate").datepicker({dateFormat: "mm/dd/yy",minDate:new Date()});
    </script>

  </div>

  `;
}

// Function to store the formatted date
function storeFormattedDate(formattedDate) {
  console.log("Stored Date:", formattedDate);
  // You can also save it to a variable or send it to a server as needed.
}

// Global variables
let totalDays = 0;
let totalCount = 0;
let perDayCount = 0;

// Function to handle date selection and calculate total days
function displayDailyCountDetails() {
  if (
    !(
      $("#fromDate")?.datepicker("getDate") &&
      $("#toDate")?.datepicker("getDate")
    )
  )
    return;

  let totalDays = calculateDailyCountDetails();
  $("#dynamicCountContainer").empty();
  $("#dynamicCountContainer").html(`
    <div id="countFields" style="margin-top: -20px;">
      <div class="row mb-3 justify-content-center align-items-center">
        <div class="col-md-6 text-center">
          <strong>Total Days:</strong>
          <br/>
          <div id="totalDays">${totalDays}</div>
        </div>
      </div>
    </div>
  `);
}

function calculateDaysBetweenDates() {
  let fromDateValue = $("#fromDate")?.datepicker("getDate");
  let toDateValue = $("#toDate")?.datepicker("getDate");

  // Ensure both dates are selected
  if (!fromDateValue || !toDateValue) {
    $("#dynamicCountContainer").html(
      "<p>Please select both From Date and To Date.</p>"
    );
    return;
  }

  const fromDate = new Date(fromDateValue);
  const toDate = new Date(toDateValue);

  // Validate date range
  if (fromDate > toDate) {
    $("#dynamicCountContainer").html(
      "<p>From Date cannot be later than To Date.</p>"
    );
    return;
  }

  let totalDays = 0;
  let currentDate = new Date(fromDate);

  // Iterate through each date in the range, excluding the last day
  while (currentDate <= toDate) {
    let dayOfWeek = currentDate.getDay(); // 0 (Sunday) to 6 (Saturday)

    // Exclude Saturdays (6) and Sundays (0)
    if (dayOfWeek !== 0 && dayOfWeek !== 6) {
      totalDays++;
    }

    // Move to the next day
    currentDate.setDate(currentDate.getDate() + 1);
  }

  console.log("### Total Days (excluding weekends):", totalDays);
  return totalDays;
}

function calculateWeeksBetweenDates() {
  // Get the selected dates from the datepicker
  let fromDateValue = $("#fromDate")?.datepicker("getDate");
  let toDateValue = $("#toDate")?.datepicker("getDate");

  // Check if both dates are selected
  if (!fromDateValue || !toDateValue) {
    resetWeeklyCounts();
    return;
  }

  let fromDate = new Date(fromDateValue);
  let toDate = new Date(toDateValue);

  // Ensure fromDate is not after toDate
  if (fromDate > toDate) {
    resetWeeklyCounts();
    return;
  }

  // Calculate total working days excluding weekends
  let totalWorkingDaysCount = 0;

  for (let d = new Date(fromDate); d <= toDate; d.setDate(d.getDate() + 1)) {
    let day = d.getDay();
    // Exclude weekends (0: Sunday, 6: Saturday)
    if (day !== 0 && day !== 6) {
      totalWorkingDaysCount++;
    }
  }

  console.log("Total working days count:", totalWorkingDaysCount);

  // Calculate total complete weeks (5 working days per week)
  let totalWeeks = Math.floor(totalWorkingDaysCount / 5);

  console.log("Total complete weeks:", totalWeeks);

  return totalWeeks;
}

function calculateMonthsBetweenDates() {
  const fromDateValue = $("#fromDate")?.datepicker("getDate");
  const toDateValue = $("#toDate")?.datepicker("getDate");

  // Validate input
  if (!fromDateValue || !toDateValue) {
    resetMonthlyCounts();
    return;
  }

  const fromDate = new Date(fromDateValue);
  const toDate = new Date(toDateValue);

  if (fromDate > toDate) {
    resetMonthlyCounts();
    return;
  }

  // Initialize variables for counting weekdays
  let totalDays = 0;

  // Loop through each day in the date range
  for (let d = new Date(fromDate); d <= toDate; d.setDate(d.getDate() + 1)) {
    const day = d.getDay();
    // Count only weekdays (Mon-Fri)
    if (day !== 0 && day !== 6) {
      totalDays++;
    }
  }

  console.log("Total weekdays:", totalDays);

  //
  const totalMonths = Math.ceil(totalDays / 28);

  console.log("Total Months:", totalMonths);

  return totalMonths;
}

function calculateYearsBetweenDates() {
  const fromDateValue = $("#fromDate")?.datepicker("getDate");
  const toDateValue = $("#toDate")?.datepicker("getDate");
  const maxCount = parseInt($("#maxCount").val(), 10) || 0;

  const dueByDate = $("#dueByDate").val();

  // Validate input
  if (!fromDateValue || !toDateValue) {
    resetYearlyCounts();
    return;
  }

  const fromDate = new Date(fromDateValue);
  const toDate = new Date(toDateValue);
  console.log("fromDate", fromDate, "toDate", toDate);

  if (fromDate > toDate) {
    resetYearlyCounts();
    return;
  }

  const totalYears =
    toDate.getFullYear() -
    fromDate.getFullYear() +
    (toDate.getMonth() < fromDate.getMonth() ? -1 : 0);
  console.log("totalYears", totalYears);
  window.totalYearlyCount = totalYears;
  const totalMonths =
    totalYears * 12 + (toDate.getMonth() - fromDate.getMonth() + 1);
  console.log("totalMonths1", totalMonths);

  return totalYears;
}

function calculateTotalCount() {
  let totalDays = calculateNumberOfPer();
  if (totalDays == 0) {
    $("#calculatedCounts").html("<p>Please select a valid date range.</p>");
    return;
  }

  let perCount = parseInt($("#maxCountPerDay").val(), 0) || 0;

  let count = Math.ceil(totalDays * perCount);

  $("#maxCountTotal").val(count);
}

function calculatePerCount() {
  let totalDays = calculateNumberOfPer();
  console.log(totalDays);

  if (totalDays == 0) {
    $("#calculatedCounts").html("<p>Please select a valid date range.</p>");
    return;
  }

  let totalCount = parseInt($("#maxCountTotal").val(), 0) || 0;

  let count = Math.ceil(totalCount / totalDays);

  $("#maxCountPerDay").val(count);
}
//calculates count of days or weeks or months on the basis of occurance
function calculateNumberOfPer() {
  let occurance = $("#occurance").val();
  if (occurance == 1) {
    return 1;
  } else if (occurance == 2) {
    // Assuming 2 is for Daily
    // Append Daily Count Fields
    return calculateDaysBetweenDates();
  } else if (occurance == 3) {
    // Weekly
    return calculateWeeksBetweenDates();
  } else if (occurance == 4) {
    // Monthly
    return calculateMonthsBetweenDates();
  } else if (occurance == 5) {
    // Yearly
    return calculateYearsBetweenDates();
  }
}

// Function to calculate per-day or total count based on user input
function calculateCounts() {
  const maxCountTotalInput = parseInt($("#maxCountTotal").val(), 0) || 0;
  const maxCountPerDayInput = parseInt($("#maxCountPerDay").val(), 0) || 0;

  console.log("maxCountTotalInput", maxCountTotalInput);
  console.log("maxCountPerDayInput", maxCountPerDayInput);

  if (totalDays == 0) {
    $("#calculatedCounts").html("<p>Please select a valid date range.</p>");
    return;
  }

  console.log("total day1", totalDays);

  if (maxCountTotalInput > 0 && maxCountPerDayInput == 0) {
    totalCount = maxCountTotalInput;
    perDayCount = Math.ceil(totalCount / totalDays);
    console.log("perDayCount2", perDayCount);
    $("#maxCountPerDay").val(perDayCount);
  } else if (maxCountPerDayInput > 0 && maxCountTotalInput == 0) {
    perDayCount = maxCountPerDayInput;
    totalCount = perDayCount * totalDays;
    $("#maxCountTotal").val(totalCount);
  } else if (maxCountTotalInput > 0 && maxCountPerDayInput > 0) {
    totalCount = maxCountTotalInput;
    perDayCount = maxCountPerDayInput;
  }

  console.log("Final Calculated Values: ", {
    totalDays,
    totalCount,
    perDayCount,
  });

  // Display the calculated counts
  $("#calculatedCounts").html(`
    <div id="countFields">
      <div class="row mb-3 justify-content-center align-items-center">
        <div class="col-md-4 text-center">
          <strong>Total Days:</strong>
          <br/>
          <div id="totalDays">${totalDays}</div>
        </div>
        <div class="col-md-4 text-center">
          <strong>Total Count:</strong>
          <br/>
          <div id="totalCountDisplay">${totalCount}</div>
        </div>
        <div class="col-md-4 text-center">
          <strong>Per Day Count:</strong>
          <br/>
          <div id="perDayCountDisplay">${perDayCount}</div>
        </div>
      </div>
    </div>
  `);
}

//
function resetCounts() {
  totalDays = 0;
  totalCount = 0;
  perDayCount = 0;
  $("#dynamicCountContainer").empty();
  $("#calculatedCounts").empty();
  $("#maxCountTotal, #maxCountPerDay").val("");
}

function weeklyCount() {
  return /*html*/ `<div class="row">
  <div class="col-md-4">
    <div class="mb-3">
      <label for="fromDate" class="form-label">From Date</label>
      <input type="text" class="form-control" id="fromDate"
        onchange="setCorrectDate(this, 'toDate'); addMsgForTotalDaysOrweeks()">
    </div>
  </div>
  <div class="col-md-4">
    <div class="mb-3">
      <label for="toDate" class="form-label">To Date</label>
      <input type="text" class="form-control" id="toDate"
        onchange="setCorrectDate(this, 'toDate'); addMsgForTotalDaysOrweeks()">
    </div>
  </div>
  <div class="col-md-4" style="margin-top: 39px;">
    <div class="btn-toolbar" role="toolbar" aria-label="Toolbar with button groups">

        <input type="radio" class="btn-check btn-sm btn-circle" name="dayOfWeek" value="Mon" id="monday" autocomplete="off">
        <label class="btn btn-outline-primary btn-sm btn-circle me-1 text-light" for="monday">M</label>

        <input type="radio" class="btn-check btn-sm btn-circle" name="dayOfWeek" value="Tue" id="tuesday" autocomplete="off">
        <label class="btn btn-outline-primary btn-sm btn-circle me-1 text-light" for="tuesday">T</label>

        <input type="radio" class="btn-check btn-sm btn-circle" name="dayOfWeek" value="Wed" id="wednesday" autocomplete="off">
        <label class="btn btn-outline-primary btn-sm btn-circle me-1 text-light" for="wednesday">W</label>

        <input type="radio" class="btn-check btn-sm btn-circle" name="dayOfWeek" value="Thu" id="thursday" autocomplete="off">
        <label class="btn btn-outline-primary btn-sm btn-circle me-1 text-light" for="thursday">T</label>

        <input type="radio" class="btn-check btn-sm btn-circle" name="dayOfWeek" value="Fri" id="friday" autocomplete="off">
        <label class="btn btn-outline-primary btn-sm btn-circle me-1 text-light" for="friday">F</label>

      </div>
    </div>
  </div>
</div>

<script>
  $("#fromDate").datepicker({
    dateFormat: "mm/dd/yy",
    minDate: new Date()
  });
  $("#toDate").datepicker({
    dateFormat: "mm/dd/yy",
    minDate: new Date()
  });
</script>`;
}

//
function resetWeeklyCounts() {
  console.warn("Resetting weekly counts due to invalid input.");
  $("#Total-count-and-required-weekly").empty();
}

function resetCounts() {
  $("#dynamicCountContainer").empty();
}

function resetWeeklyCounts() {
  $("#Total-count-and-required-weekly").empty();
}

let selectedDays = [];

$(document).on("click", ".day-select", function () {
  const day = parseInt($(this).attr("data-day"));

  if (selectedDays.includes(day)) {
    selectedDays = selectedDays.filter((d) => d !== day);

    $(this).css({
      "background-color": "",
      color: "",
    });
  } else {
    selectedDays.push(day);

    $(this).css({
      "background-color": "blue",
      color: "white",
    });
  }

  console.log("Selected Days11:", selectedDays);
});

function monthlyCount() {
  const today = new Date().toISOString().split("T")[0];
  return /*html*/ `
  
  <div class="row">
    <!-- Start Date -->
    <div class="col-md-4">
      <div class="mb-3">
         <label for="fromDate" class="form-label">From Date</label>
         <input type="text" class="form-control" id="fromDate" onchange="setCorrectDate(this, 'toDate'); addMsgForTotalDaysOrweeks()">
      </div>
    </div>
    <div class="col-md-4">
      <div class="mb-3">
         <label for="toDate" class="form-label">To Date</label>
         <input type="text" class="form-control" id="toDate" onchange="setCorrectDate(this, 'toDate'); addMsgForTotalDaysOrweeks()">
      </div>
    </div>
    <div class="col-md-4">
      <div class="mb-3">
        <label for="dueByDate" class="form-label">Repeat On</label>
        <select class="form-select" id="dueByDate">
            <option value="-1" selected>Select Monthly On Date</option>
            ${Array.from(
              { length: 28 },
              (_, value) => `<option value="${value + 1}">${value + 1}</option>`
            ).join("")}
        </select>
      </div>
    </div>
  </div>

  <script>
    $("#fromDate").datepicker({dateFormat: "mm/dd/yy",minDate:new Date()});
    $("#toDate").datepicker({ dateFormat: "mm/dd/yy", minDate:new Date()});
  </script>
  `;
}

// Function to generate Total Count and Required Count Per Month fields
function totalCountRequiredMonthly() {
  return /*html*/ `
   <div id="countFields" class="d-none">
  <!-- Total Months -->
  <div class="row mb-3 justify-content-center align-items-center">
    <div class="col-md-6">
      <strong name="monthly_day"   id="monthly_day" >Total Months:</strong>
      <div class="col-md-6" id="totalMonths" >0</div>
  </div>

  <!-- Required Count Per Month -->

    <div class="col-md-6">
      <strong>Required Count Per Month:</strong>
      <div class="col-md-6" id="requiredCountPerMonth">0</div>
  </div>
</div>

  `;
}

function resetMonthlyCounts() {
  $("#dynamicCountContainer").empty();
}

function yearlyCount() {
  const today = new Date().toISOString().split("T")[0];
  return /*html*/ `
  
  <div class="row">
    <!-- Start Date -->
    <div class="col-md-4">
      <div class="mb-3">
         <label for="fromDate" class="form-label">From Date</label>
         <input type="text" class="form-control" id="fromDate" onchange="setCorrectDate(this, 'toDate'); addMsgForTotalDaysOrweeks()">
      </div>
    </div>
    <div class="col-md-4">
      <div class="mb-3">
         <label for="toDate" class="form-label">To Date</label>
         <input type="text" class="form-control" id="toDate" onchange="setCorrectDate(this, 'toDate'); addMsgForTotalDaysOrweeks()">
      </div>
    </div>
    <div class="col-md-4">
      <div class="mb-3">
        <label for="dueByMonth" class="form-label">Select Due By Month</label>
        <select class="form-select" id="dueByMonth">
          <option value="-1" selected>Select Month</option>
          ${Array.from(
            { length: 12 },
            (_, value) =>
              `<option value="${value + 1}">Month ${value + 1}</option>`
          ).join("")}
        </select>
      </div>
    </div>
  </div>

  <script>
    $("#fromDate").datepicker({dateFormat: "mm/dd/yy",minDate:new Date()});
    $("#toDate").datepicker({ dateFormat: "mm/dd/yy", minDate:new Date()});
  </script>
  `;
}

// Function to generate Total Count and Required Count Per Year fields
function totalCountRequiredYearly() {
  return /*html*/ `
    <div id="countFields" class="d-none">
      <div class="row mb-3 justify-content-center align-items-center">
        <!-- Total Years Row -->
        <div class="col-md-6">
          <strong >Total Years1:</strong>
          <div id="totalYears">0</div>
        </div>

        <!-- Required Count Per Year Row -->
        <div class="col-md-6">
          <strong>Required Count Per Year:</strong>
          <div id="requiredCountPerYear">0</div>
        </div>
      </div>
    </div>
  `;
}

function resetMonthlyCounts() {
  $("#dynamicCountContainer").empty();
}

// Function to reset counts displayed in the UI
function resetCounts() {
  $("#dynamicCountContainer").empty();
}

function resetYearlyCounts() {
  $("#dynamicCountContainer").empty();
}

function resetCounts() {
  $("#totalWorkingDays").text(0);
  $("#totalWeeks").text(0);
  $("#requiredCountPerWeek").text(0);
  $("#totalYears").text(0);
  $("#requiredCountPerYear").text(0);

  window.totalWeeklyCount = 0;
  window.totalYearlyCount = 0;
}

function setCorrect(xObj, xTarget) {
  const date = new Date(xObj.value);
  const month = String(date.getMonth() + 1).padStart(2, "0");
  const day = String(date.getDate()).padStart(2, "0");
  const year = date.getFullYear();

  if (!isNaN(date.getTime())) {
    const formattedDate = month + "/" + day + "/" + year;
    document.getElementById(xTarget).value = formattedDate;

    storeFormattedDate(formattedDate);
  }
}

function storeFormattedDate(formattedDate) {
  console.log("Stored Date:", formattedDate);
}

function showStartCountModal(cell) {
  $("#countid").text(cell.getRow().getData().count_num);

  $("#heading-count-due-date").text(cell.getRow().getData().due_date);

  $("#heading-status").text(cell.getRow().getData().count_status_description);
}

function startCountNow(countID) {
  window.location = `${HomeDirurl}/INV/review_count.php?count_num=${countID},{from}`;
}

function getStatusClass(status) {
  if (status == 0 || status == 1 || status == "0" || status == "1") return "btn-custom-upcoming";
  if ([2, 3, 4, "2", "3", "4"].includes(status)) return "btn-custom-progress";
  if (status == 5 || status == "5") return "btn-custom-recount";
  if (status == 8 || status == "8") return "btn-custom-error";
  if (status == 9 || status == "9") return "btn-custom-complete";
  return "btn-custom-unknown";
}

function getFinalDate(type) {
  let ls = localStorage.getItem(type); // wmsStartDate / wmsEndDate
  let input = $("#" + (type === "wmsStartDate" ? "startdate1" : "enddate1")).val();

  // 1. prefer LocalStorage
  if (ls && ls !== "") return ls;

  // 2. else use input field
  if (input && input !== "") return input;

  // 3. else return null
  return null;
}
function getLocalRangeStrings() {
  const ls = loadDateRangeFromLocalStorage();
  if (ls && ls.start && ls.end && ls.start.isValid() && ls.end.isValid()) {
    return {
      start: ls.start.format("YYYY-MM-DD"),
      end: ls.end.format("YYYY-MM-DD")
    };
  }
  return null;
}

var table = new Tabulator("#create-count-table", {
  height: "78vh",
  pagination: "local",
  index: "id ",
  paginationSize: 25,
  paginationSizeSelector: [10, 25, 50, 100],
  movableColumns: true,
  resizableColumnFit: true,
  paginationCounter: "rows",

  // Custom AJAX function to fetch data
  ajaxURL: $("#rest-url").val(),
  ajaxRequestFunc: function (url, params) {
    const lsRange = getLocalRangeStrings(); // returns YYYY-MM-DD strings or null
    const inputStart = $("#startdate1").val();
    const inputEnd = $("#enddate1").val();

    const rawStart = (lsRange && lsRange.start) || inputStart || startDate;
    const rawEnd = (lsRange && lsRange.end) || inputEnd || endDate;

    // normalize with moment and format for MySQL DATE
    const finalStart = moment(rawStart).isValid() ? moment(rawStart).format("YYYY-MM-DD") : null;
    const finalEnd = moment(rawEnd).isValid() ? moment(rawEnd).format("YYYY-MM-DD") : null;

    console.log("finalStart (YYYY-MM-DD):", finalStart, "finalEnd (YYYY-MM-DD):", finalEnd);

    return fetch($("#rest-url").val(), {
      method: "POST",
      headers: {
        "Content-Type": "application/json",
      },
      body: JSON.stringify({
        action: "getAllInvBatch",
        companyID: $("#company").val(),
        startDate: finalStart,
        endDate: finalEnd,
        searchtext: $("#searchboxid").val() || " ",
        isInVSchedulaterCount: true,
        isOneTimeView: isOneTimeView,
        isOneTimeViewCountType:isOneTimeViewCountType
      }),
    })
      .then(function (response) {
        if (!response.ok) {
          throw new Error("Network response was not ok");
        }
        return response.json();
      })
      .then(function (data) {
        console.log("API data received:", data);
        if (data && data.length > 0) { 
          return data;
         
        } else {
          console.error("Invalid response format1:", data);
          return [];
        }
      })
      .catch(function (error) {
        console.error("Fetch error:", error);
        return [];
      });
  },
  
  columns: [
    { title: "ID", field: "id", visible: false, sorter: "number" },
    { title: "SCDN", field: "scan_count_num", sorter: "number", width: 100, headerTooltip: "Scheduler Number" },
    { title: "Description", field: "count_type_description" },
    { title: "Schedule Name", field: "count_name", sorter: "number" },

    { title: "Total Count", field: "max_count", sorter: "number" },
    { title: "Per Count", field: "per_count", sorter: "number" },

    { title: "Assigned By", field: "create_by" },
    {
      title: "Create Date",
      field: "create_date",
      sorter: function (a, b) {
        const dateA = new Date(a);
        const dateB = new Date(b);
        return dateA - dateB;
      },
      formatter: "datetime",
      formatterParams: {
        outputFormat: "MM/dd/yy",
      },
    },
    {
      title: "Due Date",
      field: "due_date",
      sorter: function (a, b) {
        const dateA = new Date(a);
        const dateB = new Date(b); 
        return dateA - dateB;
      },
      formatter: "datetime",
      formatterParams: {
        outputFormat: "MM/dd/yy",
      },
    },
    // { title: "Status", field: "count_status_description" },
    {
      title: "By Bin Or Part",
      field: "by_bin_or_part",
      sorter: "number",
      formatter: function (cell) {
        var value = cell.getValue();
        if (value == 0) {
          return "By Bin";
        } else if (value == 1) {
          return "By Part";
        } else {
          return value;
        }
      },
    },
    {
      title: "Status",
      field: "count_status_description",
      sorter: true,
      // *** START: Added Status Formatting Logic ***
      formatter: function (cell, formatterParams, onRender) {
        // Get the full row data to access 'count_status'
        let rowData = cell.getRow().getData();
        let countStatus = rowData.count_status;
        let description = cell.getValue();

        // Determine the custom class
        var statusClass = getStatusClass(countStatus);

        // Return HTML with the class applied, matching your desired structure
        return '<span class="btn ' + statusClass + ' btn-sm">' + description + '</span>';
      }
      // *** END: Added Status Formatting Logic ***
    },
    { title: "Zone", field: "byBinZone", sorter: true },
    { title: "Aisle", field: "aisle", sorter: true },
    { title: "Section", field: "section", sorter: true },
    { title: "Bin From", field: "byBinFrom", sorter: true },
    { title: "Bin To", field: "byBinTo", sorter: true },
    { title: "byPartPLFrom", field: "byPartPLFrom", sorter: true },
    { title: "byPartPLTo", field: "byPartPLTo", sorter: true },
    { title: "byPartSubLineFrom", field: "byPartSubLineFrom", sorter: true },
    { title: "byPartSubLineTo", field: "byPartSubLineTo", sorter: true },
    { title: "byPartProductClassFrom", field: "byPartProductClassFrom", sorter: true },
    { title: "byPartProductClassTo", field: "byPartProductClassTo", sorter: true },
    { title: "byPartPartCategoryFrom", field: "byPartPartCategoryFrom", sorter: true },
    { title: "byPartPartCategoryTo", field: "byPartPartCategoryTo", sorter: true },
  
    {
      title: "Action",
      width: 110,
      frozen: true,
      sorter: false,
      hozAlign: "center",
      formatter: function (cell) {
        let rowData = cell.getRow().getData();

        if (rowData.count_status == 9) {
          // Disabled edit and delete buttons: greyed out and not clickable
          let editButton = `<a style="padding:8px; opacity:0.5; pointer-events:none;"><img src="${HomeDirurl}/images/edit2.png" style="width:17px;height:17px" alt="Edit Disabled" title="Edit Disabled"/></a>`;
          let DeleteButton = `<a style="padding:8px; opacity:0.5; pointer-events:none;"><img src="${HomeDirurl}/images/trash2.png" style="width:17px;height:17px" alt="Delete Disabled" title="Delete Disabled"/></a>`;
          return editButton + DeleteButton;
        }

        // Active buttons for other statuses
        let editButton = `<a style="padding:8px" onclick="editCountScreen(${rowData.scan_count_num})" href="#" data-bs-toggle="modal"><img src="${HomeDirurl}/images/edit2.png" style="width:17px;height:17px" alt="Edit" title="Edit this Record"/></a>`;
        let DeleteButton = `<a style="padding:8px" onclick="confirmDeleteCountScreen(${rowData.scan_count_num})" href="#" data-bs-toggle="modal"><img src="${HomeDirurl}/images/trash2.png" style="width:17px;height:17px" alt="Delete" title="Delete this Record"/></a>`;

        return editButton + DeleteButton;
      }
      ,
    },

  ],

});

async function reviewOrApproveCount(id) {
  let data = table.getData();

  let rowData = data.find(function (value, index) {
    if (value.scan_count_num == id) return value;
  });
  if (rowData.count_status == 0) {
    await updateStatusOfCount(rowData);
    table.replaceData();
  } else if (rowData.count_status > 0) {
    window.location = `${HomeDirurl}/INV/review_count.php?count_num=${rowData.scan_count_num}`;
  }
}

function viewCountScreen(scan_count_num) {
  window.location = `${HomeDirurl}/INV/review_count.php?count_num=${scan_count_num}&viewOnly=d-none`;
}

//edit count

async function editCountScreen(id) {
  isEditMode = true; // Set before showing the modal
  $("#createCountModalLabel").html("Update Schedule");

  let data = table.getData();
  let rowData = data.find(value => value.scan_count_num == id);

  console.log("rowData", rowData);
  createCountModal.show(); // Triggers show.bs.modal

  await showCurrentDataOfBatch(id);
  document.getElementById("getBinAndPartsDetailsData")?.click();
  document.getElementById("getPartsDetailsData")?.click();
}

async function confirmDeleteCountScreen(id) {
  const result = await Swal.fire({
    title: "Delete Schedule Confirmation?",
    html: "Are you sure you want to delete this<b> schedule?</b><br><br>" +
      "Please note that this action will remove associated counts from this scheduler <br>" ,
    
    //html: "Are you sure you want to delete this<b> schedule?</b><br><br>",
    icon: "error",
    position: "top",
    showCancelButton: true,
    confirmButtonColor: "#3085d6",
    cancelButtonColor: "#d33",
    confirmButtonText: "Ok",
  });

  if (result.isConfirmed) {
    await deleteCurrentDataOfInvSchedular(id);

    Swal.fire({
      title: "Deleted!",
      text: "Schedule has been Deleted",
      icon: "success",
      position: "center",
    }).then(() => {
      table.replaceData();
    });
  }
}

async function deleteCurrentDataOfInvSchedular(scan_count_num) {
  console.log("scan_count_num", scan_count_num);

  let batch = await fetchData({
    action: "deleteByCountNumINVScheduler",
    count_num: scan_count_num,
    companyID: $("#company").val(),
  });

  console.log("batch", batch);
  if (!batch) return;
}

async function showCurrentDataOfBatch(scan_count_num) {
  console.log("scan_count_num", scan_count_num);
  let batch = await fetchData({
    action: "getBatchByCountNum",
    count_num: scan_count_num,
    companyID: $("#company").val(),
    isInVSchedulaterCount: true,
  });
  console.log("showCurrentDataOfBatch batch", batch);
  if (!batch) return;
  // let buttonhtml = `
  
  // <button type="button" class="btn btn-primary create-cron-batch-btn"
  //           data-scan-count-num="${scan_count_num}">Create First Batch</button> 
  // <button type="button" id="updatebtncreateCount" class="btn btn-secondary"
  //                       onclick="updatecount(${scan_count_num})"
  //                       style="background: #3955B8;">Update Schedule</button>

  //                       `;

  let buttonhtml = `
  <button type="button" id="updatebtncreateCount" class="btn btn-secondary"
                        onclick="updatecount(${scan_count_num})"
                        style="background: #3955B8;">Update Schedule</button>

                        `;

  $("#buttoncontainer").empty();
  $("#buttoncontainer").html(buttonhtml);
  // $("#buttoncontainer").html(buttonhtml1);

  $("#occurance").val(batch.count_type);
  document
    .getElementById("occurance")
    ?.dispatchEvent(new CustomEvent("change", { bubbles: true }));
  let repeat_every = batch.repeat_every;
  $("#sunday").prop("checked", repeat_every?.includes("Sun"));
  $("#monday").prop("checked", repeat_every?.includes("Mon"));
  $("#tuesday").prop("checked", repeat_every?.includes("Tue"));
  $("#wednesday").prop("checked", repeat_every?.includes("Wed"));
  $("#thursday").prop("checked", repeat_every?.includes("Thu"));
  $("#friday").prop("checked", repeat_every?.includes("Fri"));
  $("#saturday").prop("checked", repeat_every?.includes("Sat"));
  $("#radioByBin").prop("checked", batch.by_bin_or_part == 0);
  $("#radioByPart").prop("checked", batch.by_bin_or_part == 1);
  if (batch.by_bin_or_part == 0) {
    $("#by-bin-or-part-container").html(byBinContainer());
  }
  if (batch.by_bin_or_part == 1) {
    $("#by-bin-or-part-container").html(byPartContainer());
  }
  $("#byBinZone").val(batch.byBinZone ? batch.byBinZone : "");
  $("#aisle").val(batch.aisle ? batch.aisle : "");
  $("#section").val(batch.section ? batch.section : "");
  $("#byBinFrom").val(batch.byBinFrom ? batch.byBinFrom : "");
  $("#byBinTo").val(batch.byBinTo ? batch.byBinTo : "");
  $("#count-name").val(batch.count_name);
  $("#radioByBin").prop("disabled", true);
  $("#radioByPart").prop("disabled", true);
  // Get selected dates
  $("#byPartPLFrom").val(batch.byPartPLFrom ? batch.byPartPLFrom : "");
  $("#byPartPLTo").val(batch.byPartPLTo ? batch.byPartPLTo : "");
  $("#byPartPartCategoryFrom").val(batch.byPartPartCategoryFrom ? batch.byPartPartCategoryFrom : "");
  $("#byPartPartCategoryTo").val(batch.byPartPartCategoryTo ? batch.byPartPartCategoryTo : "");
  $("#byPartProductClassFrom").val(batch.byPartProductClassFrom ? batch.byPartProductClassFrom : "");
  $("#byPartProductClassTo").val(batch.byPartProductClassTo ? batch.byPartProductClassTo : "");
  $("#byPartSubLineFrom").val(batch.byPartSubLineFrom ? batch.byPartSubLineFrom : "");
  $("#byPartSubLineTo").val(batch.byPartSubLineTo ? batch.byPartSubLineTo : "");
  
  $("#occurance").prop("disabled", true);
  //   $("#fromDate").prop("disabled", true);

  $("#fromDate")?.datepicker("setDate", new Date(batch.create_date));
  $("#toDate")?.datepicker("setDate", new Date(batch.due_date));
  document
    .getElementById("fromDate")
    ?.dispatchEvent(new CustomEvent("change", { bubbles: true }));
  document
    .getElementById("toDate")
    ?.dispatchEvent(new CustomEvent("change", { bubbles: true }));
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

async function fetchDataforCreateCron(body) {
  let respose = await fetch($("#rest-url-cron-batch").val(), {
    method: "POST",
    headers: { "Content-Type": "application/json" },
    body: JSON.stringify(body),
  });
  let data = await respose.json();
  return data;
}

async function updateStatusOfCount(rowdata) {
  const response = await fetch($("#rest-url").val(), {
    method: "POST",
    headers: {
      "Content-Type": "application/json",
    },
    body: JSON.stringify({
      action: "updateStatusOfCount",
      scan_count_num: rowdata.scan_count_num,
      count_status: 1,
    }),
  });
  await response.text();
}

async function createCronBatchCount(scan_count_num) {
  const payload = {
    action: "createCronBatch", 
    inv_Scheduler_id: scan_count_num,
  };

  try {
    const response = await fetch($("#rest-url").val(), {
      method: "POST",
      headers: { "Content-Type": "application/json" },
      body: JSON.stringify(payload),
    });

    if (!response.ok) {
      throw new Error("Network error: " + response.statusText);
    }

    const data = await response.json();
    console.log("Response Data:", data); // Debugging log

    if (data && data.success) {
      Toast.fire({
        icon: "success",
        title: data.message,
      });
      createCountModal.hide();
      resetCreateCountFields();
    } else {
      Toast.fire({
        icon: "error",
        title: data.error || "Failed to save count. Please try again.",
      });
    }
  } catch (error) {
    console.error("Error saving count:", error);
    Toast.fire({
      icon: "error",
      title: "Failed to save count. Please try again.",
    });
  }
}

async function updatecount(scan_count_num) {
  const button = $("#updatebtncreateCount");
  button.prop("disabled", true).html('<i class="fa fa-spinner fa-spin"></i> Loading...');
  let wmsDefComp = $("#company").val(),
    UserID = $("#userID").val();

  let occurance = parseInt($("#occurance").val(), 10);
  let byType = $("input[name='byType']:checked").val();
  console.log("byType",byType);
  
  let countType = $("input[name='countType']:checked").val();
  console.log("countType",countType);
  
  let maxCount = $("#maxCountPerDay").val();
  let countName = $("#count-name").val();
  // Get selected dates
  let fromDate = $("#fromDate").datepicker("getDate");
  let toDate = $("#toDate").datepicker("getDate");
  console.log("getpicked fromDate", fromDate);
  console.log("getpicked toDate", toDate);
  
  // Validate required fields
  if (isNaN(occurance) || occurance < 1) {
    Toast.fire({
      icon: "error",
      title: "Please select a valid occurrence type.",
    });
    return;
  }
  if (!byType) {
    Toast.fire({
      icon: "error",
      title: "Please select a count type (by bin or parts).",
    });
    return;
  }
  if (!fromDate) {
    Toast.fire({ icon: "error", title: "Please select a valid 'From Date'." });
    return;
  }
  if (occurance > 1 && !toDate) {
    Toast.fire({ icon: "error", title: "Please select a valid 'To Date'." });
    return;
  }
  if (occurance > 1 && fromDate > toDate) {
    Toast.fire({
      icon: "error",
      title: "'From Date' cannot be later than 'To Date'.",
    });
    return;
  }

  if (occurance > 1 && !maxCount) {
    Toast.fire({ icon: "error", title: "Please enter a maximum count." });
    return;
  }

  const normalizedFromDate = normalizeDateToUTC(fromDate);
  const normalizedToDate = normalizeDateToUTC(toDate);

  const due_date = occurance == 1 ? normalizedFromDate : normalizedToDate;
  const create_date = normalizedFromDate;
  console.log("Normalized Dates:", { due_date, create_date });

  let byBinFrom = $("#byBinFrom").val();
  let byBinTo = $("#byBinTo").val();
  let byBinZone = $("#byBinZone").val();
  // let byPartPLFrom = $("#byPartPLFrom").val();
  let aisle = $("#aisle").val();
  let section = $("#section").val();
  let maxCountTotal = $("#maxCountTotal").val();
  let maxCountPerDay = $("#maxCountPerDay").val();
  let by_bin_or_part = $("#radioByBin").prop("checked") ? 0 : 1;
  console.log("by_bin_or_part123",by_bin_or_part);
  
  let byPartPartCategory = $("#byPartPartCategory").val();
  let byPartProductClass = $("#byPartProductClass").val();
  let byPartFrom = $("#byPartFrom").val();
  let byPartTo = $("#byPartTo").val();

  let byPartPLFrom = $("#byPartPLFrom").val();
  let byPartPLTo = $("#byPartPLTo").val();
  
  let byPartSubLineFrom = $("#byPartSubLineFrom").val();
  let byPartSubLineTo = $("#byPartSubLineTo").val();
  let byPartProductClassFrom = $("#byPartProductClassFrom").val();
  let byPartProductClassTo = $("#byPartProductClassTo").val();
  let byPartPartCategoryFrom = $("#byPartPartCategoryFrom").val();
  let byPartPartCategoryTo = $("#byPartPartCategoryTo").val();
  
  let repeat_every = "";
  if (occurance == 3) {
    repeat_every += !$("#sunday").prop("checked") ? "" : "Sun,";
    repeat_every += !$("#monday").prop("checked") ? "" : "Mon,";
    repeat_every += !$("#tuesday").prop("checked") ? "" : "Tue,";
    repeat_every += !$("#wednesday").prop("checked") ? "" : "Wed,";
    repeat_every += !$("#thursday").prop("checked") ? "" : "Thu,";
    repeat_every += !$("#friday").prop("checked") ? "" : "Fri,";
    repeat_every += !$("#saturday").prop("checked") ? "" : "Sat";
  } else if (occurance == 4) repeat_every += $("#dueByDate").val();
  else if (occurance == 5) repeat_every += $("#dueByMonth").val();
  // Prepare payload
  const payload = {
    action: "updatecount",
    countDetails: {
      recordid: scan_count_num,
      company: wmsDefComp,
      count_name: countName || "",
      create_by: UserID,
      create_date: create_date,
      due_date: due_date,
      count_type: occurance,
      count_status: 0,
      byType: countType,
      maxCount: maxCountTotal || 0,
      percount: maxCountPerDay || 0,
      repeat_every,
      byBinFrom: byBinFrom,
      byBinTo: byBinTo,
      byBinZone: byBinZone,
      aisle: aisle,
      section: section,
      byPartFrom: byPartFrom,
      byPartTo: byPartTo,
      byPartProductClass: byPartProductClass,
      byPartPartCategory: byPartPartCategory,
      byPartPLFrom:byPartPLFrom,
      byPartPLTo:byPartPLTo,
      byPartSubLineFrom:byPartSubLineFrom,
      byPartSubLineTo:byPartSubLineTo,
      byPartProductClassFrom:byPartProductClassFrom,
      byPartProductClassTo:byPartProductClassTo,
      byPartPartCategoryFrom:byPartPartCategoryFrom,
      byPartPartCategoryTo:byPartPartCategoryTo,
      by_bin_or_part: by_bin_or_part

    },
  };
  // Send request to the server
  try {
    const response = await fetch($("#rest-url").val(), {
      method: "POST",
      headers: { "Content-Type": "application/json" },
      body: JSON.stringify(payload),
    });
    if (!response.ok) {
      throw new Error("Failed to save count: " + response.statusText);
    }
    Toast.fire({
      icon: "success",
      title: "Schedule Updated successfully !",
    });
    createCountModal.hide();
    resetCreateCountFields();
  } catch (error) {
    console.error("Error saving count:", error);
    Toast.fire({
      icon: "error",
      title: "Failed to save count. Please try again.",
    });
  }
   finally {
    // Always re-enable button and restore text
    button.prop("disabled", false).html("Update Schedule");
    table.replaceData();
  }
  
}
// Function to fetch bin and parts details
  // async function getBinAndPartsDetails(
  //   zone,
  //   byBinFrom,
  //   byBinTo,
  //   aisle,
  //   section,
  //   is_by_bin
  // ) {
  //   const url = $("#rest-url").val();
  //   console.log("REST URL:", url); 

  //   const response = await fetch(url, {
  //     method: "POST",
  //     headers: {
  //       "Content-Type": "application/json",
  //     },
  //     body: JSON.stringify({
  //       action: "fetchBinData",
  //       zone: zone,
  //       byBinFrom: byBinFrom,
  //       aisle,
  //       section,
  //       byBinTo: byBinTo,
  //       is_by_bin,
  //     }),
  //   });

  //   if (!response.ok) {
  //     const errorText = await response.text();
  //     console.error(
  //       "Network response was not ok",
  //       response.statusText,
  //       errorText
  //     );
  //     return;
  //   }

  //   const data = await response.json();

  //   console.log("Distinct Bins:", data.distinctBins);
  //   console.log("Total Part Numbers:", data.totalPartNumbers);

  //   displayResults(data);
  // }

  async function getBinAndPartsDetails(zone, byBinFrom, byBinTo, aisle, section, is_by_bin) {
    const url = $("#rest-url").val();
    console.log("REST URL:", url);

    const requestBody = {
        action: "fetchBinData",
        is_by_bin: is_by_bin,
    };

    if (zone) requestBody.zone = zone;
    if (byBinFrom) requestBody.byBinFrom = byBinFrom;
    if (byBinTo) requestBody.byBinTo = byBinTo;
    if (aisle) requestBody.aisle = aisle;
    if (section) requestBody.section = section;

    try {
        const response = await fetch(url, {
            method: "POST",
            headers: { "Content-Type": "application/json" },
            body: JSON.stringify(requestBody),
        });

        if (!response.ok) {
            const errorText = await response.text();
            console.error("Network response was not ok", response.statusText, errorText);
            throw new Error("Network response was not ok");
        }

        const data = await response.json();
        console.log("data12345",data);
        
        console.log("Distinct Bins456:", data.distinctBins);
        console.log("Total Part Numbers:", data.totalPartNumbers);

        displayResults(data);
    } catch (error) {
        console.error("Error fetching bin and parts details:", error);
        throw error;
    }
}

function resetButton(button) {
    button.prop("disabled", false).html('Get Details');
}

//getPartsDeatils function code it is by part process

async function getPartsDetails(
  byPartPLFrom,
  byPartPLTo,
  byPartSubLineFrom,
  byPartSubLineTo,
  byPartProductClassFrom,
  byPartProductClassTo,
  byPartPartCategoryFrom,
  byPartPartCategoryTo,
  is_by_bin
) {
  const url = $("#rest-url").val();
  console.log("REST URL:", url);

  const response = await fetch(url, {
    method: "POST",
    headers: {
      "Content-Type": "application/json",
    },
    body: JSON.stringify({
      // action: "fetchBinData",
      action: "fetchPartData",
      byPartPLFrom: byPartPLFrom,
      byPartPLTo: byPartPLTo,
      byPartSubLineFrom: byPartSubLineFrom,
      byPartSubLineTo: byPartSubLineTo,
      byPartProductClassFrom: byPartProductClassFrom,
      byPartProductClassTo: byPartProductClassTo,
      byPartPartCategoryFrom: byPartPartCategoryFrom,
      byPartPartCategoryTo: byPartPartCategoryTo,
      is_by_bin: is_by_bin,
    }),
  });

  // Check if response is okay
  if (!response.ok) {
    const errorText = await response.text(); // Get error text
    console.error(
      "Network response was not ok",
      response.statusText,
      errorText
    );
    return;
  }

  // Parse JSON response
  const data = await response.json();

  console.log("No of Parts Class123:", data.distinctBins);
  console.log("No of Parts Category123:", data.totalPartNumbers);

  // Display results in the UI
  displayResults(data);
}

// Function to display results in the UI
function displayResults(data) {
  $("#distinct-bins").html(`Total Bins: ${data.distinctBins}`);
  $("#total-part-numbers").html(`Total Parts: ${data.totalPartType}`);
  // $("#maxCountTotal").val(data.totalPartNumbers);  
  $("#maxCountTotal").val(data.totalPartType);

  // Optionally log inventory data if needed
  console.log("Inventory Data:", data.inventoryData);
}
//

function displayInventoryData(data) {
  // This function can be used to update your UI with fetched data.
}

function resetCreateCountFeilds() {
  $("#occurance").val("-1");
  $("input[name='byType']:checked").attr("checked", "false");
  $("#maxCount")?.val("");
  $("#dueDateTime")?.val(null);
  $("#fromDate")?.val("");
  $("#toDate")?.val("");
  $("#day-of-week")?.val("");
  $("#dueByDate")?.val("");
  $("#dueByMonth")?.val("");

  $("#sunday").prop("checked", false);
  $("#monday").prop("checked", false);
  $("#tuesday").prop("checked", false);
  $("#wednesday").prop("checked", false);
  $("#thursday").prop("checked", false);
  $("#friday").prop("checked", false);
  $("#saturday").prop("checked", false);
}
$("#maxCountTotal")?.val("");
$("#maxCountPerDay")?.val("");

function calculateOccurrenceCounts() {
  const occurance = parseInt(document.getElementById("occurance")?.value, 0);

  // Reset global variables
  window.totalMonthlyCount = 0;
  window.totalWeeklyCount = 0;
  window.totalYearlyCount = 0;

  // Calculate based on occurrence type
  if (occurance == 3) {
    // Weekly occurrence
    window.totalWeeklyCount = calculateWeeksBetweenDates();
  } else if (occurance == 4) {
    // Monthly occurrence
    window.totalMonthlyCount = calculateMonthsBetweenDates();
    window.totalWeeklyCount = calculateWeeksBetweenDates();
  } else if (occurance == 5) {
    // Yearly occurrence
    window.totalYearlyCount = calculateYearsBetweenDates();
    window.totalMonthlyCount = calculateMonthsBetweenDates();
    window.totalWeeklyCount = calculateWeeksBetweenDates();
  }
}

function normalizeDateToUTC(date) {
  if (!date) return null;
  const normalizedDate = new Date(
    Date.UTC(date.getFullYear(), date.getMonth(), date.getDate())
  );
  return normalizedDate.toISOString().split("T")[0]; // Returns 'YYYY-MM-DD'
}

async function saveCreateCount() {
  let wmsDefComp = $("#company").val(),
    UserID = $("#userID").val();

  calculateOccurrenceCounts(); // Calculate any additional date ranges
  Swal.showLoading();

  // Retrieve values from the form
  let occurance = parseInt($("#occurance").val(), 10);
  let byType = $("input[name='byType']:checked").val();
  let countType = $("input[name='countType']:checked").val();
  console.log("countType", countType);
  let by_bin_or_part = $("#radioByBin").prop("checked") ? 0 : 1;
  console.log("by_bin_or_part", by_bin_or_part);

  let maxCount = $("#maxCountPerDay").val();
  let countName = $("#count-name").val();
  let byBinZone = $("#byBinZone").val();

  // Get selected dates
  let fromDate = $("#fromDate").datepicker("getDate");
  let toDate = $("#toDate").datepicker("getDate");
  console.log("getpicked fromDate", fromDate);
  console.log("getpicked toDate", toDate);

  if (getDeatilsbtn == false) {
    console.log("getDeatilsbtn", getDeatilsbtn);

    Toast.fire({
      icon: "error",
      title: "Please Click Get Details Button .",
    });
    return false;
  }
  if (!countName) {
    Toast.fire({
      icon: "error",
      title: "Please Enter Count Name.",
    });
    return;
  }
  // Validate required fields
  if (isNaN(occurance) || occurance < 1) {
    Toast.fire({
      icon: "error",
      title: "Please select a valid occurrence type.",
    });
    return;
  }

  if (!byType) {
    Toast.fire({
      icon: "error",
      title: "Please select a count type (by bin or parts).",
    });
    return;
  }

  if (!fromDate) {
    Toast.fire({ icon: "error", title: "Please select a valid 'From Date'." });
    return;
  }

  if (occurance > 1 && !toDate) {
    Toast.fire({ icon: "error", title: "Please select a valid 'To Date'." });
    return;
  }

  if (occurance > 1 && fromDate > toDate) {
    Toast.fire({
      icon: "error",
      title: "'From Date' cannot be later than 'To Date'.",
    });
    return;
  }

  if (occurance > 1 && !maxCount) {
    Toast.fire({ icon: "error", title: "Please enter a maximum count." });
    return;
  }

  //
  const normalizedFromDate = normalizeDateToUTC(fromDate);
  const normalizedToDate = normalizeDateToUTC(toDate);

  const due_date = occurance == 1 ? normalizedFromDate : normalizedToDate;
  const create_date = normalizedFromDate;

  console.log("Normalized Dates:", { due_date, create_date });

  let byBinFrom = $("#byBinFrom").val();
  let byBinTo = $("#byBinTo").val();
  let aisle = $("#aisle").val();
  let section = $("#section").val();

  let byPartFrom = $("#byPartFrom").val();
  let byPartTo = $("#byPartTo").val();
  let byPartProductClass = $("#byPartProductClass").val();
  let byPartPartCategory = $("#byPartPartCategory").val();

  //by part process
  let byPartPLFrom = $("#byPartPLFrom").val();
  let byPartPLTo = $("#byPartPLTo").val();
  let byPartSubLineFrom = $("#byPartSubLineFrom").val();
  let byPartSubLineTo = $("#byPartSubLineTo").val();
  let byPartProductClassFrom = $("#byPartProductClassFrom").val();
  let byPartProductClassTo = $("#byPartProductClassTo").val();
  let byPartPartCategoryFrom = $("#byPartPartCategoryFrom").val();
  let byPartPartCategoryTo = $("#byPartPartCategoryTo").val();
  let maxCountTotal = $("#maxCountTotal").val();

  // let maxCountTotal = $("#maxCountTotal").val(data.distinctBins);
  console.log("maxCountTotal", maxCountTotal);

  let maxCountPerDay = $("#maxCountPerDay").val();

  let repeat_every = "";
  if (occurance == 3) {
    repeat_every += !$("#sunday").prop("checked") ? "" : "Sun,";
    repeat_every += !$("#monday").prop("checked") ? "" : "Mon,";
    repeat_every += !$("#tuesday").prop("checked") ? "" : "Tue,";
    repeat_every += !$("#wednesday").prop("checked") ? "" : "Wed,";
    repeat_every += !$("#thursday").prop("checked") ? "" : "Thu,";
    repeat_every += !$("#friday").prop("checked") ? "" : "Fri,";
    repeat_every += !$("#saturday").prop("checked") ? "" : "Sat";
  } else if (occurance == 4) repeat_every += $("#dueByDate").val();
  else if (occurance == 5) repeat_every += $("#dueByMonth").val();

  // Prepare payload
  const payload = {
    action: "createSchedule",
    countDetails: {
      company: wmsDefComp,
      count_name: countName || "",
      create_by: UserID,
      create_date: create_date,
      due_date: due_date,
      count_type: occurance,
      count_status: 0,
      byType: countType,
      by_bin_or_part: by_bin_or_part,
      maxCount: maxCountTotal || 0,
      percount: maxCountPerDay || 0,
      byType,
      repeat_every,
      byBinFrom: byBinFrom,
      byBinTo: byBinTo,
      byBinZone: byBinZone,
      aisle: aisle,
      section: section,

      byPartFrom: byPartFrom,
      byPartTo: byPartTo,
      byPartProductClass: byPartProductClass,
      byPartPartCategory: byPartPartCategory,

      byPartPLFrom: byPartPLFrom,
      byPartPLTo: byPartPLTo,
      byPartSubLineFrom: byPartSubLineFrom,
      byPartSubLineTo: byPartSubLineTo,
      byPartProductClassFrom: byPartProductClassFrom,
      byPartProductClassTo: byPartProductClassTo,
      byPartPartCategoryFrom: byPartPartCategoryFrom,
      byPartPartCategoryTo: byPartPartCategoryTo,

    },
  };

  // Send request to the server
  try {
    const response = await fetch($("#rest-url").val(), {
      method: "POST",
      headers: { "Content-Type": "application/json" },
      body: JSON.stringify(payload),
    });

    if (!response.ok) {
      throw new Error("Failed to save count: " + response.statusText);
    }

    Toast.fire({
      icon: "success",
      title: "Count Schedule Created successfully !",
    });
    createCountModal.hide();
    resetCreateCountFields();
  } catch (error) {
    console.error("Error saving count:", error);
    Toast.fire({
      icon: "error",
      title: "Failed to save count. Please try again.",
    });
  }

  table.replaceData();
}

// Function to reset form fields
function resetCreateCountFields() {
  $("#occurance").val("-1");
  $("input[name='byType']:checked").prop("checked", false);
  $("#fromDate").datepicker("setDate", null);
  $("#toDate").datepicker("setDate", null);
  // $("#count-name, #maxCountTotal, #maxCountPerDay").val("");
  // $("#byBinFrom, #byBinTo, #byBinZone,#aisle,#section").val("");
  $("#byPartFrom, #byPartTo, #byPartProductClass, #byPartPartCategory").val("");

  $("#sunday").prop("checked", false);
  $("#monday").prop("checked", false);
  $("#tuesday").prop("checked", false);
  $("#wednesday").prop("checked", false);
  $("#thursday").prop("checked", false);
  $("#friday").prop("checked", false);
  $("#saturday").prop("checked", false);
  $("#distinct-bins").text("");
  $("#total-part-numbers").text("");

  $("#maxCountTotal").val("");
  $("#maxCountPerDay").val("");
  $("#count-name").val("");

  $("#byBinFrom").val("");
  $("#byBinTo").val(""); 
  $("#byBinZone").val("");
  $("#aisle").val("");
  $("#section").val("");
}

function fetchFilteredOrders() {
  console.log("fetchFilteredOrders called");

  // Read dates from inputs
  let inputStart = $("#startdate1")?.val();
  let inputEnd = $("#enddate1")?.val();

  // Read saved values from LocalStorage
  let lsStart = localStorage.getItem("wmsStartDate");
  let lsEnd = localStorage.getItem("wmsEndDate");

  // 1️⃣ Use LocalStorage first (if valid)
  let finalStart = lsStart && lsStart !== "" ? lsStart : inputStart;
  let finalEnd = lsEnd && lsEnd !== "" ? lsEnd : inputEnd;

  // 2️⃣ If both are still empty → apply default 1-day range
  if (!finalStart || !finalEnd) {
    let today = new Date();
    let yesterday = new Date();
    yesterday.setDate(today.getDate() - 1);

    finalStart = yesterday.toISOString().split("T")[0];
    finalEnd = today.toISOString().split("T")[0];
  }

  // 3️⃣ Save back to localStorage (ensure persistence)
  localStorage.setItem("wmsStartDate", finalStart);
  localStorage.setItem("wmsEndDate", finalEnd);

  console.log("Using Start:", finalStart);
  console.log("Using End:", finalEnd);

  // 4️⃣ Call Tabulator API
  table.setData(
    $("#rest-url").val(),
    {
      action: "getAllInvBatch",
      companyID: $("#company").val(),
      startDate: finalStart,
      endDate: finalEnd,
      searchtext: $("#searchboxid").val() || " ",
    },
    "POST"
  );
}
