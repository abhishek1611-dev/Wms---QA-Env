// ===============================
// Utils and Globals
// ===============================
function goBack() {
  window.history.back();
}

const HomeDirurl = document.getElementById("HomeDirurl")?.value || "";
const restUrl = document.getElementById("rest-url")?.value || "";
const startDate = document.getElementById("start_date")?.value || "";
const endDate = document.getElementById("end_date")?.value || "";
const companyID = document.getElementById("wmsDefComp")?.value || "";
const user_id = document.getElementById("user_id")?.value || "";

console.log("Employee startDate", startDate);
console.log("Employee endDate", endDate);

let fields = [];
let currentFilters = [];
let filterCount = 0;

const filtersContainer = document.getElementById("inventoryDetails-filters-container");
const addFilterBtn = document.getElementById("inventoryDetails-add-filter-btn");

// ===============================
// Field Order + Labels
// ===============================
const fieldOrder = [
  "paud_type",
  "elapsed_time",
  "total_parts_item",
  "total_paud_qty",
  "errors",
  "errors_found"
];

const fieldMap = {
  paud_type: "Job Type",
  elapsed_time: "Total Time",
  total_parts_item: "Total Items",
  total_paud_qty: "Qty",
  errors: "Errors",
  errors_found: "Errors Found"
};

// ===============================
// Conditions
// ===============================
const conditions = [
  { value: "contains", label: "Contains" },
  { value: "equals", label: "Equals" },
  { value: "startswith", label: "Begins With" },
  { value: "endswith", label: "Ends With" }
];

// ===============================
// Fetch Fields (static)
// ===============================
async function fetchFields() {
  return fieldOrder.map(k => ({ value: k, label: fieldMap[k] || k }));
}

// ===============================
// Filter Row HTML
// ===============================
function getFilterRowHtml(id, selectedField = "", selectedType = "", selectedValue = "") {
  const fieldsOptions = fields
    .map(f => `<option value="${f.value}" ${f.value === selectedField ? "selected" : ""}>${f.label}</option>`)
    .join("");

  const conditionsOptions = conditions
    .map(c => `<option value="${c.value}" ${c.value === selectedType ? "selected" : ""}>${c.label}</option>`)
    .join("");

  return `
    <div class="inventoryDetails-filter-row row g-2 align-items-center mb-2" data-id="${id}">
      <div class="col-auto">
        <button type="button" class="btn btn-md" onclick="removeFilter(${id})">&times;</button>
      </div>
      <div class="col-md-3">
        <select class="form-select form-select-sm filterfieldColumnSelect">${fieldsOptions}</select>
      </div>
      <div class="col-md-3">
        <select class="form-select form-select-sm filterstaticColumn">${conditionsOptions}</select>
      </div>
      <div class="col-md-4">
        <input type="text" class="form-control form-control-sm customfiltertext" value="${selectedValue}">
      </div>
    </div>`;
}

// ===============================
// Remove Filter
// ===============================
function removeFilter(id) {
  const row = filtersContainer.querySelector(`.inventoryDetails-filter-row[data-id="${id}"]`);
  if (row) row.remove();
  checkFilters();
}
window.removeFilter = removeFilter;

// ===============================
// Check Filters
// ===============================
function checkFilters() {
  const rows = filtersContainer.querySelectorAll(".inventoryDetails-filter-row");
  const noText = document.getElementById("inventoryDetails-no-filters-text");

  if (!rows.length && !noText) {
    filtersContainer.innerHTML = `<div id="inventoryDetails-no-filters-text">No Filters applied</div>`;
  }
  if (rows.length && noText) noText.remove();
}

// ===============================
// Render Filters
// ===============================
function renderFilters() {
  filtersContainer.innerHTML = "";
  if (!currentFilters.length) {
    filtersContainer.innerHTML = `<div id="inventoryDetails-no-filters-text">No Filters applied</div>`;
  } else {
    currentFilters.forEach((f, i) => {
      const wrap = document.createElement("div");
      wrap.innerHTML = getFilterRowHtml(i + 1, f.field, f.type, f.value);
      filtersContainer.appendChild(wrap.firstElementChild);
    });
  }
  checkFilters();
}

// ===============================
// Add Filter
// ===============================
addFilterBtn.addEventListener("click", async () => {
  if (!fields.length) fields = await fetchFields();
  filterCount++;
  const wrap = document.createElement("div");
  wrap.innerHTML = getFilterRowHtml(filterCount, fields[0].value, "contains", "");
  filtersContainer.appendChild(wrap.firstElementChild);
  checkFilters();
});

// ===============================
// Apply Filters
// ===============================
document.getElementById("filterSubmitdata").addEventListener("click", () => {
  const rows = filtersContainer.querySelectorAll(".inventoryDetails-filter-row");
  currentFilters = [];

  rows.forEach(row => {
    const field = row.querySelector(".filterfieldColumnSelect").value;
    const type = row.querySelector(".filterstaticColumn").value;
    const value = row.querySelector(".customfiltertext").value.trim();
    if (field && type && value) {
      currentFilters.push({ field, type, value });
    }
  });

  $("#inventoryTable").DataTable().ajax.reload(null, false);

  const modal = bootstrap.Modal.getInstance(document.getElementById("exampleModal"));
  if (modal) modal.hide();
});

// ===============================
// Fetch Server Data
// ===============================
function fetchInventoryData(options) {
  return fetch(restUrl, {
    method: "POST",
    headers: { "Content-Type": "application/json" },
    body: JSON.stringify(options)
  }).then(resp => resp.json());
}

// ===============================
// Job Type Map
// ===============================
const paudTypeMap = {
  PIC: "Picking",
  RCV: "Receiving",
  MOV: "Putaway",
  ADJ: "Adjust",
  INV: "Inventory Counts"
};

// ===============================
// DataTable Init (SERVER SIDE)
// ===============================
$(document).ready(() => {
  fields = fieldOrder.map(f => ({ value: f, label: fieldMap[f] || f }));
  renderFilters();

  $("#inventoryTable").DataTable({
    processing: true,
    serverSide: true,
    searching: false,

    ajax: function (data, callback) {
      const page = Math.floor(data.start / data.length) + 1;
      const order = data.order[0] || { column: 0, dir: "asc" };
      const orderColumn = data.columns[order.column]?.data || fieldOrder[0];

      const opts = {
        action: "employeeStatisticsList",
        page: page,
        size: data.length,
        search: data.search.value,
        orderColumn: orderColumn,
        orderDir: order.dir,
        companyID: companyID,
        filters: currentFilters,
        startDate: startDate,
        endDate: endDate,
        user_id: user_id
      };

      fetchInventoryData(opts)
        .then(json => {
          callback({
            draw: data.draw,
            recordsTotal: json.recordsTotal || 0,
            recordsFiltered: json.recordsFiltered || 0,
            data: json.data || []
          });
        })
        .catch(() => {
          callback({
            draw: data.draw,
            recordsTotal: 0,
            recordsFiltered: 0,
            data: []
          });
        });
    },
    columns: fieldOrder.map(function (f) {

      // Job Type column
      if (f === "paud_type") {
        return {
          data: f,
          title: fieldMap[f],
          defaultContent: "",
          render: function (data) {
            return paudTypeMap[data] || data;
          }
        };
      }

      // Errors & Errors Found → always show 0
      if (f === "errors" || f === "errors_found") {
        return {
          data: f,
          title: fieldMap[f],
          defaultContent: "0",
          render: function (data) {
            return data ?? 0;
          }
        };
      }

      // All other columns
      return {
        data: f,
        title: fieldMap[f],
        defaultContent: ""
      };
    }),

    order: [[0, "asc"]],
    language: {
      processing: "Loading data...",
      emptyTable: "No data available",
      zeroRecords: "No matching records found"
    }
  });
});
