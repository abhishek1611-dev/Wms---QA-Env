// ===============================
// PutawayList - DataTable client
// ===============================
const HomeDirurl = document.getElementById("HomeDirurl")?.value || "";
const restUrl = document.getElementById("rest-url").value;

const startDate = document.getElementById("start_date")?.value || '';
const endDate = document.getElementById("end_date")?.value || '';
const toteId = document.getElementById("tote_id")?.value || "";
const companyID = document.getElementById("wmsDefComp") ? document.getElementById("wmsDefComp").value : '';

function goBack() {
    window.history.back();
}

let fields = [];
let currentFilters = [];
let filterCount = 0;

const filtersContainer = document.getElementById("inventoryDetails-filters-container");
const addFilterBtn = document.getElementById("inventoryDetails-add-filter-btn");

// visible fields (order & labels)
const fieldOrder = [
  "Tote",
  "Type",
  "MainBin",
  "PL",
  "PartNumber",
  "PartDesc",
  "Qty",
  "partUOM"
];

const fieldMap = {
  Tote: "Tote",
  Type: "Type",
  MainBin: "MainBin",
  PL: "PL",
  PartNumber: "Part Number",
  PartDesc: "Part Description",
  Qty: "Qty",
  partUOM: "UOM"
};

// Map visible names -> DB column names
const viewToDbMap = {
  Tote: "tote_code",
  Type: "tote_type",
  MainBin: "primary_bin",
  PL: "p_l",
  PartNumber: "part_number",
  PartDesc: "part_desc",
  Qty: "tote_qty",
  partUOM: "unit_of_measure"
};

// Conditions
const conditions = [
  { value: "contains", label: "Contains" },
  { value: "equals", label: "Equals" },
  { value: "startswith", label: "Begins With" },
  { value: "endswith", label: "Ends With" },
  { value: "gte", label: "Greater or equal" },
  { value: "lte", label: "Less or equal" }
];

// FetchFields returns UI field list (we just use fieldOrder)
async function fetchFields() {
  try {
    // you may call server to get dynamic fields; here we return static mapping
    return fieldOrder.map(k => ({ value: k, label: fieldMap[k] || k }));
  } catch (e) {
    console.error("fetchFields failed", e);
    return fieldOrder.map(k => ({ value: k, label: fieldMap[k] || k }));
  }
}

// Build filter row html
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
          <select class="form-select form-select-sm filterfieldColumnSelect">
            ${fieldsOptions}
          </select>
        </div>
        <div class="col-md-3">
          <select class="form-select form-select-sm filterstaticColumn">
            ${conditionsOptions}
          </select>
        </div>
        <div class="col-md-4">
          <input type="text" class="form-control form-control-sm customfiltertext" placeholder="Enter value" value="${selectedValue}">
        </div>
      </div>
    `;
  }
  
function removeFilter(id) {
  const filterRow = document.querySelector(`.inventoryDetails-filter-row[data-id="${id}"]`);
  if (filterRow) filterRow.remove();
  checkFilters();
}
window.removeFilter = removeFilter;

function checkFilters() {
  const rows = filtersContainer.querySelectorAll(".inventoryDetails-filter-row");
  const noText = document.getElementById("inventoryDetails-no-filters-text");
  if (rows.length === 0) {
    if (!noText) {
      filtersContainer.innerHTML = `
        <div class="inventoryDetails-no-filters" id="inventoryDetails-no-filters-text">
          No Filters applied
        </div>`;
    }
  } else {
    if (noText) noText.remove();
  }
}

function renderFilters() {
    filtersContainer.innerHTML = '';
    if (currentFilters.length === 0) {
      filtersContainer.innerHTML = `
        <div class="inventoryDetails-no-filters" id="inventoryDetails-no-filters-text">
          No Filters applied
        </div>`;
    } else {
        currentFilters.forEach((filter, idx) => {
            filterCount = idx + 1;
            const div = document.createElement('div');
            div.innerHTML = getFilterRowHtml(
              filterCount,
              filter.viewField,  // ✅ use UI field for rendering dropdown
              filter.type,
              filter.value
            );
            const row = div.firstElementChild;
            filtersContainer.appendChild(row);
          });
          
    }
  }
  
// Modal trigger to initialize fields
document.addEventListener('DOMContentLoaded', function() {
  const filterModalTrigger = document.querySelector('[data-bs-target="#exampleModal"]');
  if (filterModalTrigger) {
    filterModalTrigger.addEventListener("click", async () => {
      fields = await fetchFields();
      renderFilters();
    });
  }
});

// Add filter button
document.addEventListener('DOMContentLoaded', function() {
  const addFilterButton = document.getElementById("inventoryDetails-add-filter-btn");
  if (addFilterButton) {
    addFilterButton.addEventListener('click', async function() {
      if (!fields || fields.length === 0) fields = await fetchFields();
      if (!fields || fields.length === 0) {
        alert("No fields available to filter. Please reload modal.");
        return;
      }
      filterCount++;
      const noFiltersText = document.getElementById("inventoryDetails-no-filters-text");
      if (noFiltersText) noFiltersText.remove();
      const newFilterHtml = getFilterRowHtml(filterCount);
      const wrapper = document.createElement("div");
      wrapper.innerHTML = newFilterHtml;
      const row = wrapper.firstElementChild;
      if (fields.length > 0) row.querySelector('.filterfieldColumnSelect').value = fields[0].value;
      row.querySelector('.filterstaticColumn').value = "contains";
      row.querySelector('.customfiltertext').value = "";
      filtersContainer.appendChild(row);
    });
  }
});

// Apply filters (transform to DB fields)
document.addEventListener('DOMContentLoaded', function() {
  const filterSubmitBtn = document.getElementById("filterSubmitdata");
  if (filterSubmitBtn) {
    filterSubmitBtn.addEventListener('click', function() {
      const rows = document.querySelectorAll(".inventoryDetails-filter-row");
      currentFilters = [];
      rows.forEach(r => {
        const viewField = r.querySelector(".filterfieldColumnSelect").value;
        const type = r.querySelector(".filterstaticColumn").value;
        const value = r.querySelector(".customfiltertext").value.trim();
        if (viewField && type && value) {
          const dbField = viewToDbMap[viewField] || viewField;
          currentFilters.push({ field: dbField, viewField, type, value });
        }
        
      });
      $("#inventoryTable").DataTable().ajax.reload();
      const modal = bootstrap.Modal.getInstance(document.getElementById("exampleModal"));
      if (modal) modal.hide();
    });
  }
});

// Fetch table data
async function fetchInventoryData({ page, size, search, orderColumn, orderDir, draw }) {
  try {
    // If orderColumn is view name, map it to DB column
    let orderDb = orderColumn;
    if (viewToDbMap[orderColumn]) orderDb = viewToDbMap[orderColumn];

    // Build request body
    const body = {
      action: "PutAwayToteList",
      tote_id: toteId,
      startDate,
      endDate,
      page,
      size,
      search,
      orderColumn: orderDb,
      orderDir,
      filters: currentFilters,
      company: companyID,
      draw: draw // pass draw for echo back
    };

    console.log("Request body:", body);

    const response = await fetch(restUrl, {
      method: "POST",
      headers: { "Content-Type": "application/json" },
      body: JSON.stringify(body)
    });

    if (!response.ok) {
      throw new Error(`HTTP error! status: ${response.status}`);
    }

    const json = await response.json();
    return json;
  } catch (error) {
    console.error("fetchInventoryData failed:", error);
    return {
      recordsTotal: 0,
      recordsFiltered: 0,
      data: [],
      draw: draw || 0
    };
  }
}

// Init DataTable
$(document).ready(() => {
  $("#inventoryTable").DataTable({
    searching: false,
    processing: true,
    serverSide: true,
    pageLength: 10,
    ajax: async (data, cb, settings) => {
      try {
        const page = Math.floor(data.start / data.length) + 1;
        const order = data.order && data.order[0] ? data.order[0] : { column: 0, dir: "asc" };
        // `data.columns[order.column].data` is the field name we set in columns definition below
        const orderColumnView = data.columns[order.column]?.data || fieldOrder[0];
        const orderDir = order.dir || "asc";

        const json = await fetchInventoryData({
          page,
          size: data.length,
          search: data.search.value,
          orderColumn: orderColumnView,
          orderDir,
          draw: data.draw
        });

        // Ensure data is an array
        let rows = [];
        if (json && json.data) {
          // Old-style array check: has length property and is not a string
          if (typeof json.data.length === "number" && typeof json.data !== "string") {
            rows = json.data;
          } else if (typeof json.data === "object" && json.data !== null) {
            // Convert object to array (manual push, as Object.values is not supported in old JS)
            var temp = [];
            for (var key in json.data) {
              if (json.data.hasOwnProperty(key)) {
                temp.push(json.data[key]);
              }
            }
            rows = temp;
          }
        }
        
        cb({
          draw: json.draw || data.draw,
          recordsTotal: json.recordsTotal || 0,
          recordsFiltered: json.recordsFiltered || 0,
          data: rows
        });
      } catch (error) {
        console.error("DataTable AJAX Error:", error);
        cb({
          draw: data.draw,
          recordsTotal: 0,
          recordsFiltered: 0,
          data: [],
          error: error.message
        });
      }
    },
    columns: fieldOrder.map(f => ({
      data: f,    // our server will return rows with keys matching these visible names
      title: fieldMap[f] || f,
      defaultContent: "",
      orderable: true,
      searchable: false
    })),
    order: [[0, 'asc']],
    language: {
      processing: "Loading data...",
      emptyTable: "No data available",
      zeroRecords: "No matching records found"
    }
  });
});

// Global error logging
window.addEventListener('error', function(e) {
  console.error('Global Error:', e.error || e);
});
window.addEventListener('unhandledrejection', function(e) {
  console.error('Unhandled Promise Rejection:', e.reason);
});

// initialize fields
document.addEventListener('DOMContentLoaded', async function() {
  try {
    fields = await fetchFields();
    console.log("Fields initialized:", fields);
  } catch (error) {
    console.error("Failed to initialize fields:", error);
  }
});
