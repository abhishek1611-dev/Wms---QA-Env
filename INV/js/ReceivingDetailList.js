// ===============================
// PutawayDetail1 - DataTable client
// ===============================
const HomeDirurl = document.getElementById("HomeDirurl")?.value || "";
const restUrl = document.getElementById("rest-url").value;

const startDate = document.getElementById("start_date")?.value || '';
const endDate = document.getElementById("end_date")?.value || '';
const wms_po_num = document.getElementById("wms_po_num")?.value || "";
const batchId = document.getElementById("batch")?.value || "";
const companyID = document.getElementById("wmsDefComp") ? document.getElementById("wmsDefComp").value : '';

// Navigation
function goBack() {
  window.history.back();
}

let fields = [];
let currentFilters = [];
let filterCount = 0;

const filtersContainer = document.getElementById("inventoryDetails-filters-container");
const addFilterBtn = document.getElementById("inventoryDetails-add-filter-btn");

// Columns definition
const fieldOrder = [
  "poi_line_num",
  "p_l",
  "part_number",
  "part_desc",
  "uom",
  "qty_ord",
  "qty_recvd",
  "qtyStocked",
  "pack_id",
  "line_type"
];

const fieldMap = {
  poi_line_num: "Line#",
  p_l: "P/L",
  part_number: "Part Number",
  part_desc: "Description",
  uom: "UOM",
  qty_ord: "Ordered",
  qty_recvd: "Recvd so Far",
  qtyStocked: "Stocked",
  pack_id: "Tote/Bin",
  line_type: "Type"
};

// Map visible UI fields to DB columns for filtering/sorting
const viewToDbMap = {
  poi_line_num: "poi_line_num",
  p_l: "p_l",
  part_number: "part_number",
  part_desc: "part_desc",
  uom: "uom",
  qty_ord: "qty_ord",
  qty_recvd: "qty_recvd",
  qtyStocked: "qtyStocked",
  pack_id: "pack_id",
  line_type: "line_type"
};

// Conditions for filters
const conditions = [
  { value: "contains", label: "Contains" },
  { value: "equals", label: "Equals" },
  { value: "startswith", label: "Begins With" },
  { value: "endswith", label: "Ends With" },
  { value: "gte", label: "Greater or equal" },
  { value: "lte", label: "Less or equal" }
];

// Fetch UI filter fields, static here but can be dynamic
async function fetchFields() {
  try {
    return fieldOrder.map(k => ({ value: k, label: fieldMap[k] || k }));
  } catch (e) {
    console.error("fetchFields failed", e);
    return fieldOrder.map(k => ({ value: k, label: fieldMap[k] || k }));
  }
}

// Build filter row HTML for dynamic filter UI

function getFilterRowHtml(id, selectedField = "", selectedType = "", selectedValue = "") {
  // Exclude only 'qty_recvd' and 'line_type' from filter fields here
  const filteredFields = fields.filter(f => f.value !== "qty_recvd" && f.value !== "line_type");

  const fieldsOptions = filteredFields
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

// Remove filter row from UI
function removeFilter(id) {
  const filterRow = document.querySelector(`.inventoryDetails-filter-row[data-id="${id}"]`);
  if (filterRow) filterRow.remove();
  checkFilters();
}
window.removeFilter = removeFilter;

// Check if filters exist, toggle 'No filters applied' text accordingly
function checkFilters() {
  const rows = filtersContainer.querySelectorAll(".inventoryDetails-filter-row");
  const noText = document.getElementById("inventoryDetails-no-filters-text");
  if (rows.length === 0) {
    if (!noText) {
      filtersContainer.innerHTML = `<div class="inventoryDetails-no-filters" id="inventoryDetails-no-filters-text">No Filters applied</div>`;
    }
  } else {
    if (noText) noText.remove();
  }
}

// Render filters UI from currentFilters array
function renderFilters() {
  filtersContainer.innerHTML = '';
  if (currentFilters.length === 0) {
    filtersContainer.innerHTML = `<div class="inventoryDetails-no-filters" id="inventoryDetails-no-filters-text">No Filters applied</div>`;
  } else {
    currentFilters.forEach((filter, idx) => {
      filterCount = idx + 1;
      const div = document.createElement('div');
      div.innerHTML = getFilterRowHtml(filterCount, filter.viewField, filter.type, filter.value);
      const row = div.firstElementChild;
      filtersContainer.appendChild(row);
    });
  }
}

// Modal open event to load fields and render filters
document.addEventListener('DOMContentLoaded', function() {
  const filterModalTrigger = document.querySelector('[data-bs-target="#exampleModal"]');
  if (filterModalTrigger) {
    filterModalTrigger.addEventListener("click", async () => {
      fields = await fetchFields();
      renderFilters();
    });
  }
});

// Add filter button event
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

// Apply filters - gather them and reload DataTable, hide modal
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

// Fetch data from backend with filters, paging, sorting and other params
async function fetchInventoryData({ page, size, search, orderColumn, orderDir, draw }) {
  try {
    // Convert UI order column to DB field
    let orderDb = orderColumn;
    if (viewToDbMap[orderColumn]) orderDb = viewToDbMap[orderColumn];

    // Build request body as per backend API expectations
    const body = {
      action: "fetchDetail1ForDashboard",
      batch: batchId,
      startDate,
      endDate,
      page,
      size,
      search,
      orderColumn: orderDb,
      orderDir,
      filters: currentFilters,
     company: Number(companyID),  
      draw: draw,
      wms_po_num: wms_po_num
    };

    console.log("Request body:", body);

    const response = await fetch(restUrl, {
      method: "POST",
      headers: { "Content-Type": "application/json" },
      body: JSON.stringify(body)
    });

    if (!response.ok) throw new Error(`HTTP error! status: ${response.status}`);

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

// Initialize DataTable
$(document).ready(() => {
  $("#inventoryTable").DataTable({
  serverSide: true,
  processing: true,
  searching: false,
  pageLength: 10,
  ajax: async (data, callback) => {
    try {
      const page = Math.floor(data.start / data.length) + 1;
      const order = data.order && data.order.length > 0 ? data.order[0] : { column: 0, dir: "asc" };
      const orderColumnView = data.columns[order.column]?.data || fieldOrder[0];
      const orderDir = order.dir || "asc";

      // Call your fetchInventoryData method, which calls the API
      const json = await fetchInventoryData({
        page,
        size: data.length,
        search: data.search.value,
        orderColumn: orderColumnView,
        orderDir,
        draw: data.draw
      });

      // Your API returns an array, so convert to expected DataTables format
      let rows = [];
      if (Array.isArray(json)) {
        rows = json; // json is plain array of rows
      } else if (json && json.data) {
        rows = json.data;
      }

      callback({
        draw: data.draw,
        recordsTotal: rows.length,  // Replace with actual total count if available
        recordsFiltered: rows.length,  // Replace with actual filtered count if available
        data: rows
      });
    } catch (error) {
      console.error("AJAX error:", error);
      callback({
        draw: data.draw,
        recordsTotal: 0,
        recordsFiltered: 0,
        data: []
      });
    }
  },
    columns: fieldOrder.map(f => {
      // Special handling for Stocked column
      if (f === "qtyStocked") {
        return {
          data: f,
          title: fieldMap[f] || f,
          orderable: true,
          createdCell: function (td, cellData, rowData) {
            const qtyOrd = parseFloat(rowData.qty_ord) || 0;
            const stocked = parseFloat(cellData) || 0;

            // Reset color (important on redraw)
            td.style.backgroundColor = "";

            if (qtyOrd === stocked) {
              td.style.backgroundColor = "#d1fadb"; // ✅ Green (Correct)
            } else if (stocked < qtyOrd) {
              td.style.backgroundColor = "#FFAAAA"; // ❌ Red (Short)
            } else {
              td.style.backgroundColor = "#FFFF99"; // ⚠️ Yellow (Over)
            }

          }
        };
      }

      // Default columns
      return {
    data: f,
    title: fieldMap[f] || f,
    orderable: true
      };
    }),

  order: [[0, 'asc']],
  language: {
    emptyTable: "No data available",
    zeroRecords: "No matching records found"
  }
});

});

// Global error handling
window.addEventListener('error', e => console.error('Global Error:', e.error || e));
window.addEventListener('unhandledrejection', e => console.error('Unhandled Promise Rejection:', e.reason));

// Initialize filters UI fields on page load
document.addEventListener('DOMContentLoaded', async () => {
  try {
    fields = await fetchFields();
    console.log("Fields initialized:", fields);
  } catch (error) {
    console.error("Failed to initialize fields:", error);
  }
});
