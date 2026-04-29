// EmployeeStatistics.js (ES5-Compatible)
// NO arrow functions, NO Array.isArray, NO optional chaining

// ===============================
// Utils & Global DOM Values
// ===============================
function goBack() {
  window.history.back();
}

var HomeDirurl = document.getElementById("HomeDirurl")
  ? document.getElementById("HomeDirurl").value
  : "";

var restUrl = document.getElementById("rest-url")
  ? document.getElementById("rest-url").value
  : "";

var startDate = document.getElementById("start_date")
  ? document.getElementById("start_date").value
  : "";

var endDate = document.getElementById("end_date")
  ? document.getElementById("end_date").value
  : "";

var companyID = document.getElementById("wmsDefComp")
  ? document.getElementById("wmsDefComp").value
  : "";

console.log("Employee startDate", startDate);
console.log("Employee endDate", endDate);

var showActiveOnly = true;
var fields = [];
var currentFilters = [];
var filterCount = 0;

var filtersContainer = document.getElementById("inventoryDetails-filters-container");
var addFilterBtn = document.getElementById("inventoryDetails-add-filter-btn");

// ===============================
// Field config
// ===============================
var fieldOrder = ["user_id", "fullname", "paud_type", "last_acces"];

var fieldMap = {
  user_id: "Employee ID",
  fullname: "Employee Name",
  paud_type: "Task",
  last_acces: "Last Active On"
};

var paudTypeMap = {
  PIC: "Picking",
  MOV: "Packing",
  RCV: "Receiving",
  ADJ: "Adjust",
  FIX: "Adjust",
  INV: "Inventory Counts",
  NONE: "Other"
};

var conditions = [
  { value: "contains", label: "Contains" },
  { value: "equals", label: "Equals" },
  { value: "startswith", label: "Begins With" },
  { value: "endswith", label: "Ends With" }
];

var CONDITIONS_OPTIONS_HTML = "";
for (var c = 0; c < conditions.length; c++) {
  CONDITIONS_OPTIONS_HTML +=
    '<option value="' + conditions[c].value + '">' + conditions[c].label + "</option>";
}

var PAUD_TYPE_SELECT_HTML =
  '<select class="form-select form-select-sm paudTypeSelect">' +
  '<option value="PIC">Picking</option>' +
  '<option value="MOV">Packing</option>' +
  '<option value="RCV">Receiving</option>' +
  '<option value="ADJ">Adjust</option>' +
  '<option value="INV">Inventory Counts</option>' +
  "</select>";

// ===============================
// Fetch fields (static)
// ===============================
function fetchFields() {
  var arr = [];
  for (var i = 0; i < fieldOrder.length; i++) {
    arr.push({ value: fieldOrder[i], label: fieldMap[fieldOrder[i]] });
  }
  return arr;
}

// ===============================
// Create filter row HTML
// ===============================
function createFilterRowHTML(id, selectedField, selectedType, selectedValue) {
  if (!selectedField) selectedField = "";
  if (!selectedType) selectedType = "contains";
  if (!selectedValue) selectedValue = "";

  var ignoredFields = ["fullname"];

  var fieldOptions = "";
  for (var i = 0; i < fields.length; i++) {
    if (ignoredFields.indexOf(fields[i].value) === -1) {
      fieldOptions +=
        '<option value="' +
        fields[i].value +
        '" ' +
        (fields[i].value === selectedField ? "selected" : "") +
        ">" +
        fields[i].label +
        "</option>";
    }
  }

  var dynamicHtml = "";
  if (selectedField === "paud_type") {
    dynamicHtml = PAUD_TYPE_SELECT_HTML;
  } else {
    dynamicHtml =
      '<div class="d-flex gap-2 w-100">' +
      '<select class="form-select form-select-sm filterstaticColumn" style="max-width:150px;">';

    for (var j = 0; j < conditions.length; j++) {
      dynamicHtml +=
        '<option value="' +
        conditions[j].value +
        '" ' +
        (conditions[j].value === selectedType ? "selected" : "") +
        ">" +
        conditions[j].label +
        "</option>";
    }

    dynamicHtml +=
      "</select>" +
      '<input type="text" class="form-control form-control-sm customfiltertext" placeholder="Enter value" value="' +
      selectedValue +
      '">' +
      "</div>";
  }

  var html =
    '<div class="inventoryDetails-filter-row row g-2 align-items-center mb-2" data-id="' +
    id +
    '">' +
    '<div class="col-auto"><button type="button" class="btn btn-md" onclick="removeFilter(' +
    id +
    ')">&times;</button></div>' +
    '<div class="col-md-3">' +
    '<select class="form-select form-select-sm filterfieldColumnSelect">' +
    fieldOptions +
    "</select>" +
    "</div>" +
    '<div class="col-md-7 dynamic-filter-area">' +
    dynamicHtml +
    "</div>" +
    "</div>";

  return html;
}

// ===============================
// Remove filter row
// ===============================
function removeFilter(id) {
  var row = filtersContainer.querySelector(
    '.inventoryDetails-filter-row[data-id="' + id + '"]'
  );
  if (row) row.parentNode.removeChild(row);
  checkFilters();
}
window.removeFilter = removeFilter;

// ===============================
// Check filters
// ===============================
function checkFilters() {
  var rows = filtersContainer.querySelectorAll(".inventoryDetails-filter-row");
  var noText = document.getElementById("inventoryDetails-no-filters-text");

  if (rows.length === 0) {
    if (!noText) {
      filtersContainer.innerHTML =
        '<div id="inventoryDetails-no-filters-text">No Filters applied</div>';
    }
  } else {
    if (noText) noText.parentNode.removeChild(noText);
  }
}

// ===============================
// Render filters
// ===============================
function renderFilters() {
  filtersContainer.innerHTML = "";
  if (currentFilters.length === 0) {
    filtersContainer.innerHTML =
      '<div id="inventoryDetails-no-filters-text">No Filters applied</div>';
  } else {
    for (var i = 0; i < currentFilters.length; i++) {
      var html = createFilterRowHTML(
        i + 1,
        currentFilters[i].field,
        currentFilters[i].type,
        currentFilters[i].value
      );
      var wrap = document.createElement("div");
      wrap.innerHTML = html;
      filtersContainer.appendChild(wrap.firstChild);
    }
  }
  checkFilters();
}

// ===============================
// Add Filter
// ===============================
addFilterBtn.onclick = function () {
  if (!fields.length) fields = fetchFields();

  filterCount++;
  var html = createFilterRowHTML(filterCount, fields[0].value, "contains", "");
  var wrap = document.createElement("div");
  wrap.innerHTML = html;
  filtersContainer.appendChild(wrap.firstChild);

  checkFilters();
};

// ===============================
// Dynamic switch (paud_type vs normal)
// ===============================
document.addEventListener("change", function (e) {
  var t = e.target;
  if (!t) return;

  if (t.className.indexOf("filterfieldColumnSelect") !== -1) {
    var row = t.closest(".inventoryDetails-filter-row");
    var dynamicArea = row.querySelector(".dynamic-filter-area");
    var field = t.value;

    if (field === "paud_type") {
      dynamicArea.innerHTML = PAUD_TYPE_SELECT_HTML;
    } else {
      dynamicArea.innerHTML =
        '<div class="d-flex gap-2 w-100">' +
        '<select class="form-select form-select-sm filterstaticColumn" style="max-width:150px;">' +
        CONDITIONS_OPTIONS_HTML +
        "</select>" +
        '<input type="text" class="form-control form-control-sm customfiltertext" placeholder="Enter value">' +
        "</div>";
    }
  }
});

// ===============================
// Apply Filters (OK button)
// ===============================
document.getElementById("filterSubmitdata").onclick = function () {
  var rows = filtersContainer.querySelectorAll(".inventoryDetails-filter-row");
  currentFilters = [];

  for (var i = 0; i < rows.length; i++) {
    var row = rows[i];
    var field = row.querySelector(".filterfieldColumnSelect").value;
    var type = "";
    var value = "";

    if (field === "paud_type") {
      var sel = row.querySelector(".paudTypeSelect");
      value = sel ? sel.value : "";
      type = "equals";
    } else {
      var typeEl = row.querySelector(".filterstaticColumn");
      var valEl = row.querySelector(".customfiltertext");
      type = typeEl ? typeEl.value : "";
      value = valEl ? valEl.value : "";
    }

    if (field && type && value) {
      currentFilters.push({ field: field, type: type, value: value });
    }
  }

  $("#inventoryTable").DataTable().ajax.reload(null, false);

  var modal = bootstrap.Modal.getInstance(document.getElementById("exampleModal"));
  if (modal) modal.hide();
};

// ===============================
// Fetch server data
// ===============================
function fetchInventoryData(options) {
  return fetch(restUrl, {
    method: "POST",
    headers: { "Content-Type": "application/json" },
    body: JSON.stringify(options)
  }).then(function (resp) {
    return resp.json();
  });
}

// ===============================
// DataTable init
// ===============================
$(document).ready(function () {
  document.getElementById("activeEmployeeCard").onclick = function () {
    showActiveOnly = true;
    $("#inventoryTable").DataTable().ajax.reload();
  };

  document.getElementById("totalEmployeeCard").onclick = function () {
    showActiveOnly = false;
    $("#inventoryTable").DataTable().ajax.reload();
  };

  fields = fetchFields();
  renderFilters();

  $("#inventoryTable").DataTable({
    processing: true,
    serverSide: true,
    searching: false,

    ajax: function (data, callback) {
      var page = Math.floor(data.start / data.length) + 1;

      var order = data.order && data.order.length ? data.order[0] : { column: 0, dir: "asc" };
      var orderColumn =
        data.columns[order.column] && data.columns[order.column].data
          ? data.columns[order.column].data
          : fieldOrder[0];

      var opts = {
        action: "employeeStatistics",
        page: page,
        size: data.length,
        search: data.search.value,
        orderColumn: orderColumn,
        orderDir: order.dir,
        companyID: companyID,
        filters: currentFilters,
        startDate: startDate,
        endDate: endDate,
        activeOnly: showActiveOnly,
        draw: data.draw,
        order: []
      };

      fetchInventoryData(opts)
        .then(function (json) {
          var rows = [];

          if (json && json.data && typeof json.data.length === "number") {
            rows = json.data;
          }

          callback({
            draw: json.draw,
            recordsTotal: json.recordsTotal,
            recordsFiltered: json.recordsFiltered,
            data: rows
          });
        })
        .catch(function (err) {
          console.error("DataTable Error:", err);
          callback({
            draw: data.draw,
            recordsTotal: 0,
            recordsFiltered: 0,
            data: []
          });
        });
    },

    columns: [
      {
        data: "user_id",
        title: fieldMap.user_id,
        render: function (data) {
          return (
            '<a href="' +
            HomeDirurl +
            "/INV/DashBordUI/DetailPages/EmployeeStatisticsList.php" +
            "?user_id=" + encodeURIComponent(data) +
            "&startDate=" + encodeURIComponent(startDate) +
            "&endDate=" + encodeURIComponent(endDate) +
            '">' +
            data +
            "</a>"
          );
        }
      },
      { data: "fullname", title: fieldMap.fullname },
      {
        data: "paud_type",
        title: fieldMap.paud_type,
        render: function (d) {

          if (!d) {
            return "Other";
          }

          // Normalize case safely (ES5)
          var key = String(d).toUpperCase();

          if (paudTypeMap[key]) {
            return paudTypeMap[key];
          }

          return key;
        }

      },
      { data: "last_acces", title: fieldMap.last_acces }
    ],

    order: [[fieldOrder.indexOf("last_acces"), "DESC"]]
  });
});
