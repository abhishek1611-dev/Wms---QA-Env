// ===============================
// Utils and variables
// ===============================
const HomeDirurl = document.getElementById("HomeDirurl")?.value || "";
const restUrl = document.getElementById("rest-url").value;

const startDate = document.getElementById("start_date")?.value || '';
const endDate = document.getElementById("end_date")?.value || '';
const user_analytics_dash = document.getElementById("user_analytics_dash") ? document.getElementById("user_analytics_dash").value : '';
const user_id = document.getElementById("user_id") ? document.getElementById("user_id").value : '';
console.log("user_analytics_dash", user_analytics_dash);

// Navigate back helper 
function goBack() {
  window.history.back();
}

// =============================== 
// Field order and labels matching backend response
// ===============================

const fieldOrder = [
  "host_order_num",
  "order_stat_text", 
  "elapsed",
  "name",
  "priority",
  "num_lines",
  "qty_picked",
  "zero_picked",      
  "qtyPickedTotal",   // combined display like "5/10"  
  "pct_completion",
  "ship_via",
  "cust_po_num",
  "zones"

];
const rightAlignFields = [
  'host_order_num',
  'elapsed',
  'priority',
  'num_lines',
  'qty_picked',
  'zero_picked',
  'qtyPickedTotal',
  'pct_completion'
];
const fieldMap = { 
  host_order_num: "Order ID",
  elapsed: "Elapsed",
  name: "Customer",
  priority: "Priority",
  ship_via: "Via",
  cust_po_num: "PO#",
  zones: "Zones",
  num_lines: "Lines",
  qty_picked: "Lines Picked",
  zero_picked: "Lines Pending",
  qtyPickedTotal: "Qty Picked/Total", 
  pct_completion: "Qty % Completion",
  order_stat_text: "Status"
};

// Packing Columns
const packingFieldOrder = [
  "elapsed",
  "host_order_num",
  "order_stat_text",
  "ship_via",
  "priority",
  "zones",
  "num_lines",
  "order_type",
  "cust_po_num",
  "customer_id",
  "name"
];

const packingFieldMap = {
  elapsed: "Elapsed",
  host_order_num: "Order ID",
  order_stat_text: "Status",
  ship_via: "Ship Via",
  priority: "Priority",
  zones: "Zones",
  num_lines: "Lines",
  order_type: "Type",
  cust_po_num: "PO Number",
  customer_id: "Customer ID",
  name: "Name"
};

// ===============================
// Filter modal related variables and functions
// ===============================
let currentFilters = [];
let filterCount = 0;
const filtersContainer = document.getElementById("inventoryDetails-filters-container");
const addFilterBtn = document.getElementById("inventoryDetails-add-filter-btn");

// Condition options
const numericConditions = [
  { value: "gte", label: "Greater or Equal" },
  { value: "lte", label: "Less or Equal" }
];

const stringConditions = [
  { value: "contains", label: "Contains" },
  { value: "equals", label: "Equals" },
  { value: "startswith", label: "Begins With" },
  { value: "endswith", label: "Ends With" }
];

// Returns condition options html based on field type
function getConditionsOptions(field) {
  if (field === "elapsed" || field === "elapsed_minutes") {
    return numericConditions.map(c => `<option value="${c.value}">${c.label}</option>`).join("");
  }
  return stringConditions.map(c => `<option value="${c.value}">${c.label}</option>`).join("");
}

// Generate filter row HTML, defaulting conditions to stringConditions.
// Condition options update dynamically on field select change via onFieldChange.

const allFields = [...new Set([...fieldOrder, ...packingFieldOrder])];

const allFieldMap = {
  ...fieldMap,
  ...packingFieldMap
};

function getFilterRowHtml(id) {
  const fieldsOptions = allFields
    .map(f => `<option value="${f}">${allFieldMap[f] || f}</option>`)
    .join("");

  const conditionsOptions = stringConditions
    .map(c => `<option value="${c.value}">${c.label}</option>`)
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
        <input type="text" class="form-control form-control-sm customfiltertext" placeholder="Enter value">
      </div>
    </div>`;
}

// Remove filter row
function removeFilter(id) {
  const el = document.querySelector(`.inventoryDetails-filter-row[data-id="${id}"]`);
  if (el) el.remove();
  checkFilters();
}
window.removeFilter = removeFilter;

// Show/hide No Filters applied text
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

// Render current filters into modal
function renderFilters() {
  filtersContainer.innerHTML = '';
  if (currentFilters.length === 0) {
    filtersContainer.innerHTML = `<div class="inventoryDetails-no-filters" id="inventoryDetails-no-filters-text">No Filters applied</div>`;
  } else {
    currentFilters.forEach((filter, idx) => {
      filterCount = idx + 1;
      const div = document.createElement('div');
      div.innerHTML = getFilterRowHtml(filterCount);
      const row = div.firstElementChild;
      filtersContainer.appendChild(row);

      const fieldSelect = row.querySelector('.filterfieldColumnSelect');
      const condSelect = row.querySelector('.filterstaticColumn');

      fieldSelect.value = filter.field || '';
      // Update condition options according to field
      condSelect.innerHTML = getConditionsOptions(fieldSelect.value);
      condSelect.value = filter.type || '';
      row.querySelector('.customfiltertext').value = filter.value || '';
    });
  }
  checkFilters();
}

// Change handler for filter field select
function onFieldChange(selectElem) {
  const row = selectElem.closest('.inventoryDetails-filter-row');
  const condSelect = row.querySelector('.filterstaticColumn');
  const selectedField = selectElem.value;
  condSelect.innerHTML = getConditionsOptions(selectedField);
}
window.onFieldChange = onFieldChange;

// Set up event delegation for dynamic field selects change event
filtersContainer.addEventListener('change', (event) => {
  if (event.target.classList.contains('filterfieldColumnSelect')) {
    onFieldChange(event.target);
  }
});

// Add new filter row on button click
addFilterBtn.addEventListener('click', () => {
  filterCount++;
  const noFiltersText = document.getElementById("inventoryDetails-no-filters-text");
  if (noFiltersText) noFiltersText.remove();
  const newFilterDiv = document.createElement('div');
  newFilterDiv.innerHTML = getFilterRowHtml(filterCount);
  filtersContainer.appendChild(newFilterDiv.firstElementChild);

  // Initialize conditions for default selected field
  const newRow = filtersContainer.querySelector(`.inventoryDetails-filter-row[data-id="${filterCount}"]`);
  const fieldSelect = newRow.querySelector('.filterfieldColumnSelect');
  onFieldChange(fieldSelect);
});

// On clicking OK/apply filters button
document.getElementById('filterSubmitdata').addEventListener('click', () => {
  const rows = filtersContainer.querySelectorAll('.inventoryDetails-filter-row');
  currentFilters = [];

  rows.forEach(row => {
    const field = row.querySelector('.filterfieldColumnSelect').value;
    const type = row.querySelector('.filterstaticColumn').value;
    const value = row.querySelector('.customfiltertext').value.trim();

    if (field && type && value) {
      currentFilters.push({ field, type, value });
    }
  });

  // ✅ Picking reload
  $('#inventoryTable').DataTable().ajax.reload();

  // ✅ Packing reload (THIS WAS MISSING)
  if (user_analytics_dash == 1 && $.fn.DataTable.isDataTable('#packingTable')) {
    $('#packingTable').DataTable().ajax.reload();
  }

  const modal = bootstrap.Modal.getInstance(document.getElementById('exampleModal'));
  if (modal) modal.hide();
});

// ===============================
// DataTable AJAX fetch function
// ===============================
async function fetchPickingData(data, callback) {
  const startDate = document.getElementById('start_date').value || '';
  const endDate = document.getElementById('end_date').value || '';
  const company = document.getElementById('wmsDefComp').value || '';
  const orderStat = 3; 

  const page = Math.floor(data.start / data.length) + 1; 
  const size = data.length;

  const orderColumnIndex = data.order && data.order.length ? data.order[0].column : 0;
  const orderColumn = fieldOrder[orderColumnIndex] || 'host_order_num';
  const orderDir = (data.order && data.order.length && data.order[0].dir) || 'asc';

  const postBody = { 
    action: "pickingDetails",
    start_date: startDate,
    end_date: endDate,
    company: Number(company),
    order_stat: orderStat,
    page,
    size,
    orderColumn,
    orderDir,
    filters: currentFilters.filter(f => fieldOrder.includes(f.field)),
    search: data.search?.value || '',
    user_analytics_dash: user_analytics_dash,
    user_id: user_id,
   pickingUser: true
  };

  try {
    const response = await fetch(restUrl, {
      method: 'POST',
      headers: { 'Content-Type': 'application/json' },
      body: JSON.stringify(postBody)
    });

    if (!response.ok) throw new Error(`HTTP error! status: ${response.status}`);
    const result = await response.json();

    const rows = (result.data && typeof result.data.length === "number" && typeof result.data !== "string") ? result.data : [];

    callback({
      draw: data.draw,
      recordsTotal: result.recordsTotal || rows.length,
      recordsFiltered: result.recordsFiltered || rows.length,
      data: rows
    });
  } catch (error) {
    console.error('Fetch error:', error);
    callback({
      draw: data.draw,
      recordsTotal: 0,
      recordsFiltered: 0,
      data: []
    });
  }
}

//Packing Code 

async function fetchPackingData(data, callback) {

  const startDate = document.getElementById('start_date').value || '';
  const endDate = document.getElementById('end_date').value || '';
  const company = document.getElementById('wmsDefComp').value || '';

  const orderStat = 2; // ✅ Packing

  const page = Math.floor(data.start / data.length) + 1;
  const size = data.length;

  const orderColumnIndex = data.order?.[0]?.column || 0;
  const orderColumn = packingFieldOrder[orderColumnIndex] || 'host_order_num';
  const orderDir = data.order?.[0]?.dir || 'asc';

  const postBody = {
    action: "pickingDetails", // same API
    start_date: startDate,
    end_date: endDate,
    company: Number(company),
    order_stat: orderStat,
    page,
    size,
    orderColumn,
    orderDir,
    filters: currentFilters.filter(f => packingFieldOrder.includes(f.field)),
    search: data.search?.value || '',
    user_analytics_dash: user_analytics_dash,
    user_id: user_id,
 packingUser: true
  };

  try {
    const response = await fetch(restUrl, {
      method: 'POST',
      headers: { 'Content-Type': 'application/json' },
      body: JSON.stringify(postBody)
    });

    const result = await response.json();

    const rows = (result.data && typeof result.data.length === "number" && typeof result.data !== "string")
      ? result.data
      : [];

    callback({
      draw: data.draw,
      recordsTotal: result.recordsTotal || rows.length,
      recordsFiltered: result.recordsFiltered || rows.length,
      data: rows
    });

  } catch (error) {
    console.error("Packing Fetch Error:", error);
    callback({
      draw: data.draw,
      recordsTotal: 0,
      recordsFiltered: 0,
      data: []
    });
  }
}

// ===============================
// Initialize DataTable
// ===============================
$(document).ready(function() {
  $('#exampleModal').on('show.bs.modal', async function() {
    await fetchFields();
    renderFilters();
  });

  $('#inventoryTable').DataTable({
    processing: true,
    serverSide: true,
    searching: false,
    ajax: fetchPickingData,
    columns: fieldOrder.map(f => {
      const className = rightAlignFields.includes(f) ? 'text-right' : '';

      if (f === 'host_order_num') {
        return {
          data: f,
          title: fieldMap[f] || f,
          className,
          render: (data, type, row) => {
            if (data == null) return "";
            const url = `${HomeDirurl}/INV/DashBordUI/DetailPages/PickingDetailsList.php?order_id=${encodeURIComponent(data)}`;
            return `<a href="${url}" style="text-decoration: none;">${data}</a>`;
          }
        };
      }

      if (f === 'order_stat_text') {
        return {
          data: f,
          title: fieldMap[f] || f,
          className,
          createdCell: function (td, cellData, rowData) {

            if (rowData.order_stat == "1") {
              td.style.backgroundColor = "#FFAAAA";
            }
            else if (rowData.order_stat == "-2") {
              td.style.backgroundColor = "#E699FF";
            }
            else {
              td.style.backgroundColor = "#D1FADB";
            }

            td.style.color = "#000";
            td.style.fontWeight = "500";
          }, 
          render: (data, type) => data == null ? "" : data
        };
      }

      return {
        data: f,
        title: fieldMap[f] || f,
        className,
        render: (data, type) => {
          if (data == null) return "";
          if (f === "pct_completion") return data + "%";
          return data;
        }
      };
    }),
    order: [[0, 'asc']],
    language: {
      processing: "Loading data...",
      emptyTable: "No data available",
      zeroRecords: "No matching records found"
    }
  });
  if (user_analytics_dash == 1) {

    $('#packingTable').DataTable({
      processing: true,
      serverSide: true,
      searching: false,
      ajax: fetchPackingData,

      columns: packingFieldOrder.map(f => {
        const className = rightAlignFields.includes(f) ? 'text-right' : '';

        if (f === 'order_stat_text') {
          return {
            data: f,
            title: packingFieldMap[f] || f,
            className,
            createdCell: function (td, cellData, rowData) {
              if (rowData.order_stat == "1") {
                td.style.backgroundColor = "#FFAAAA";
              } else if (rowData.order_stat == "-2") {
                td.style.backgroundColor = "#E699FF";
              } else {
                td.style.backgroundColor = "#FFD9B3";
              }
            }
          };
        } else if (f === 'host_order_num') {
          return {
            data: f,
            title: fieldMap[f] || f,
            className: rightAlignFields.includes(f) ? 'text-right' : '',
            render: (data, type, row) => {
              if (data === null || data === undefined) return "";
              const url = `${HomeDirurl}/INV/DashBordUI/DetailPages/PackingDetailsList.php?order_id=${encodeURIComponent(data)}`;
              return `<a href="${url}" style="text-decoration: none;">${data}</a>`;
            }
          };
        }

        return {
          data: f,
          title: packingFieldMap[f] || f,
          className,
          render: (data) => data ?? ""
        };
      }),

      order: [[0, 'asc']],
      language: {
        processing: "Loading packing data...",
        emptyTable: "No packing data available"
      }
    });
  }
});
