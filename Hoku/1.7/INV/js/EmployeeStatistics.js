// ===============================
// Utils and Globals
// ===============================
function goBack() {
  // window.location.href = `${HomeDirurl}/INV/DashBordUI/Dashboard.php`;
  window.history.back();
}
const HomeDirurl = document.getElementById("HomeDirurl")?.value || "";
const restUrl = document.getElementById("rest-url").value;
const startDate = document.getElementById("start_date") ? document.getElementById("start_date").value : '';
const endDate = document.getElementById("end_date") ? document.getElementById("end_date").value : '';

const companyID = document.getElementById("wmsDefComp")?.value || '';
console.log("Employee startDate",startDate);
console.log("Employee endDate",endDate);

let fields = []; 
let currentFilters = [];
let filterCount = 0;

const filtersContainer = document.getElementById("inventoryDetails-filters-container");
const addFilterBtn = document.getElementById("inventoryDetails-add-filter-btn");

// ===============================
// Field Order + Labels
// ===============================
const fieldOrder = [
  "user_id",
  "fullname",
  "paud_type",
  "last_acces"
];

const fieldMap = {
  user_id: "Employee ID",
  fullname: "Employee Name",
  paud_type: "Task",
  last_acces: "Last Active On",
};
const paudTypeMap = {
  "PIC": "Packing",
  "RCV": "Receiving",
  "MOV": "Move", 
  "ADJ": "Adjust",
  "INV": "Inventory Counts"
};

// ===============================
// Conditions for filtering
// ===============================
const conditions = [
  { value: "contains", label: "Contains" },
  { value: "equals", label: "Equals" },
  { value: "startswith", label: "Begins With" },
  { value: "endswith", label: "Ends With" }
];

// ===============================
// Fetch Fields for filters - static here
// ===============================
async function fetchFields() {
  return fieldOrder.map(k => ({ value: k, label: fieldMap[k] || k }));
}

// ===============================
// Generate filter row HTML
// ===============================
function getFilterRowHtml(id, selectedField = "", selectedType = "", selectedValue = "") {

  // Fields to exclude from dropdown
  const ignoredFields = ["fullname", "paud_type"];

  // Build dynamic field options EXCLUDING ignored fields
  const fieldsOptions = fields
    .filter(f => ignoredFields.indexOf(f.value) === -1) // PHP5-friendly JS syntax
    .map(f => `<option value="${f.value}"${f.value === selectedField ? " selected" : ""}>${f.label}</option>`)
    .join("");

  // Conditions dropdown (unchanged)
  const conditionsOptions = conditions
    .map(c => `<option value="${c.value}"${c.value === selectedType ? " selected" : ""}>${c.label}</option>`)
    .join("");

  return `
    <div class="inventoryDetails-filter-row row g-2 align-items-center mb-2" data-id="${id}">
      <div class="col-auto">
        <button type="button" class="btn btn-md" title="Remove filter" onclick="removeFilter(${id})">&times;</button>
      </div>
      <div class="col-md-3">
        <select class="form-select form-select-sm filterfieldColumnSelect">${fieldsOptions}</select>
      </div>
      <div class="col-md-3">
        <select class="form-select form-select-sm filterstaticColumn">${conditionsOptions}</select>
      </div>
      <div class="col-md-4">
        <input type="text" class="form-control form-control-sm customfiltertext" placeholder="Enter value" value="${selectedValue}">
      </div>
    </div>`;
}

// ===============================
// Remove filter row
// ===============================
function removeFilter(id) {
  const filterRow = filtersContainer.querySelector(`.inventoryDetails-filter-row[data-id="${id}"]`);
  if (filterRow) {
    filterRow.remove();
    checkFilters();
  }
}
window.removeFilter = removeFilter;

// ===============================
// Show/hide no filters text
// ===============================
function checkFilters() {
  const rows = filtersContainer.querySelectorAll(".inventoryDetails-filter-row");
  const noFiltersText = document.getElementById("inventoryDetails-no-filters-text");

  if (rows.length === 0) {
    if (!noFiltersText) {
      filtersContainer.innerHTML = `<div class="inventoryDetails-no-filters" id="inventoryDetails-no-filters-text">No Filters applied</div>`;
    }
  } else {
    if (noFiltersText) noFiltersText.remove();
  }
}

// ===============================
// Render current filters into modal
// ===============================
function renderFilters() {
  filtersContainer.innerHTML = "";
  if (currentFilters.length === 0) {
    filtersContainer.innerHTML = `<div class="inventoryDetails-no-filters" id="inventoryDetails-no-filters-text">No Filters applied</div>`;
  } else {
    currentFilters.forEach((filter, idx) => {
      filterCount = idx + 1;
      const div = document.createElement("div");
      div.innerHTML = getFilterRowHtml(filterCount, filter.field, filter.type, filter.value);
      const row = div.firstElementChild;
      filtersContainer.appendChild(row);
    });
  }
  checkFilters();
}

// ===============================
// Add Filter button event binding
// ===============================
addFilterBtn.addEventListener("click", async () => {
  if (!fields || fields.length === 0) {
    fields = await fetchFields();
    if (fields.length === 0) {
      alert("No filter fields available.");
      return;
    }
  }
  filterCount++;
  const noFiltersTextEl = document.getElementById("inventoryDetails-no-filters-text");
  if (noFiltersTextEl) noFiltersTextEl.remove();
  const newFilterHtml = getFilterRowHtml(filterCount, fields[0].value, "contains", "");
  const wrapper = document.createElement("div");
  wrapper.innerHTML = newFilterHtml;
  filtersContainer.appendChild(wrapper.firstElementChild);
  checkFilters();
});

// ===============================
// Apply Filters (modal OK button)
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
  const modalInstance = bootstrap.Modal.getInstance(document.getElementById("exampleModal"));
  if (modalInstance) modalInstance.hide();
});

// ===============================
// Fetch Data with filters from server
// ===============================
async function fetchInventoryData({ page, size, search, orderColumn, orderDir, draw }) {
  const body = {
    action: "employeeStatistics",
    page,
    size,
    search,
    orderColumn,
    orderDir,
    companyID: companyID,
    filters: currentFilters,
    startDate,
    endDate,
    draw,
    order: [],
  };

  const response = await fetch(restUrl, {
    method: "POST",
    headers: { "Content-Type": "application/json" },
    body: JSON.stringify(body)
  });
  return await response.json();
}

// ===============================
// Initialize DataTable
// ===============================
$(document).ready(() => {
  // init fields and filters UI
  fields = fieldOrder.map(f => ({ value: f, label: fieldMap[f] || f }));
  renderFilters();

  $("#inventoryTable").DataTable({
    processing: true,
    serverSide: true,
    searching: false,

    ajax: async (data, callback) => {
      const page = Math.floor(data.start / data.length) + 1;
      const order = data.order && data.order.length ? data.order[0] : { column: 0, dir: "asc" };
      const orderColumn = data.columns[order.column]?.data || fieldOrder[0];
      const orderDir = order.dir || "asc";

      try {
        const json = await fetchInventoryData({

          page,
          size: data.length,
          search: data.search.value,
          orderColumn,
          orderDir,
          draw: data.draw  // pass draw for sync
        });

        let rows = [];
        if (json && json.data) {
          if (typeof json.data.length === "number" && typeof json.data !== "string") {
            rows = json.data;
          } else if (typeof json.data === "object" && json.data !== null) {
            rows = [];
            for (const key in json.data) {
              if (json.data.hasOwnProperty(key)) {
                rows.push(json.data[key]);
              }
            }
          }
        
        }
        
        callback({
          draw: json.draw,
          recordsTotal: json.recordsTotal || 0,
          recordsFiltered: json.recordsFiltered || 0,
          data: rows
        });
      } catch (error) {
        console.error("DataTables AJAX error:", error);
        callback({
          draw: data.draw,
          recordsTotal: 0,
          recordsFiltered: 0,
          data: []
        });
      }
    },
    columns: fieldOrder.map(f => {
      if (f === "user_id") {
        return {
          data: f,
          title: fieldMap[f] || f,
          defaultContent: "",
          render: function(data, type, row) {
            // Assuming HomeDirurl is available in this scope
            const url = `${HomeDirurl}/INV/DashBordUI/DetailPages/EmployeeStatisticsList.php?user_id=${encodeURIComponent(data)}`;
            return `<a href="${url}" style="text-decoration: none;">${data}</a>`;
          }
        };
      } else if (f === 'paud_type') {
        return {
          data: f,
          title: fieldMap[f] || f,
          defaultContent: '',
          render: function(data) {
            return paudTypeMap[data] || data;
          }
        };
      } else {
        return {
          data: f,
          title: fieldMap[f] || f,
          defaultContent: ""
        };
      }
    }),
    
    order: [[fieldOrder.indexOf("last_acces"), "DESC"]],

    language: {
      processing: "Loading data...",
      emptyTable: "No data available",
      zeroRecords: "No matching records found"
    },
    rowCallback: function(row, data, index) {
      const statusCell = $('td:eq(4)', row);  // status_flag is column index 4 (5th column)
      if (data.status_flag === "A") {
        statusCell.css({
          "background-color": "#A9F5BC",
          "color": "black",
          "font-weight": "600",
          "text-align": "center"
        });
        statusCell.text("Active");
      } else if (data.status_flag === "D") {
        statusCell.css({
          "background-color": "#FFAAAA",
          "color": "black",
          "font-weight": "600",
          "text-align": "center"
        });
        statusCell.text("Inactive");
      } else {
        statusCell.css({
          "background-color": "",
          "color": "",
          "font-weight": "",
          "text-align": ""
        });
        statusCell.text(data.status_flag || "");
      }
    }
    
  });
});
