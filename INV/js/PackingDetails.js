// ===============================
// Utils and variables
// ===============================
const HomeDirurl = document.getElementById("HomeDirurl")?.value || "";
const restUrl = document.getElementById("rest-url").value;

const startDate = document.getElementById("start_date")?.value || '';
const endDate = document.getElementById("end_date")?.value || '';

// Navigate back helper
function goBack() {
  window.history.back();
}

// ===============================
// Field order and labels matching backend response
// ===============================
const fieldOrder = [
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

const fieldMap = {
  elapsed: "Elapsed",
  host_order_num: "Order ID",
  ship_via: "Ship Via",
  priority: "Priority",
  zones: "Zones",
  num_lines: "Lines",
  order_type:"Type",
  cust_po_num: "PO Number",
  customer_id:"Customer ID",
  name: "Name",
  order_stat_text: "Status"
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
//     { value: "contains", label: "Contains" },
//   { value: "equals", label: "Equals" },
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
function getFilterRowHtml(id) {
    const fieldsOptions = fieldOrder.map(f => `<option value="${f}">${fieldMap[f] || f}</option>`).join("");
    return `
      <div class="inventoryDetails-filter-row row g-2 align-items-center mb-2" data-id="${id}">
        <div class="col-auto">
          <button type="button" class="btn btn-md" onclick="removeFilter(${id})">&times;</button>
        </div>
        <div class="col-md-3">
          <select class="form-select form-select-sm filterfieldColumnSelect" onchange="onFieldChange(this)">${fieldsOptions}</select>
        </div>
        <div class="col-md-3 filterConditionSelectWrapper">
          <select class="form-select form-select-sm filterstaticColumn"></select>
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
}

async function fetchFields() {
    return fieldOrder.map(k => ({ value: k, label: fieldMap[k] || k }));
  }
window.removeFilter = removeFilter;

// Called on field select change - update condition select options based on field type
// Called on field select change - update condition select options based on field type
window.onFieldChange = function(selectElem) {
    const row = selectElem.closest('.inventoryDetails-filter-row');
    const condWrapper = row.querySelector('.filterConditionSelectWrapper');
    const fieldValue = selectElem.value;
  
    // Replace entire select with options appropriate for the field
    condWrapper.innerHTML = `<select class="form-select form-select-sm filterstaticColumn"></select>`;
    const condSelect = condWrapper.querySelector('select');
    const optionsHtml = getConditionsOptions(fieldValue);
    condSelect.innerHTML = optionsHtml;
  };
  
// Render current filters into modal
// When rendering saved filters, set field first, then initialize conditions and values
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
        const fieldSelect = row.querySelector('.filterfieldColumnSelect');
        fieldSelect.value = filter.field || '';
        filtersContainer.appendChild(row);
  
        // Populate condition options for this field
        onFieldChange(fieldSelect);
  
        // Set previously selected condition and input value after population
        row.querySelector('.filterstaticColumn').value = filter.type || '';
        row.querySelector('.customfiltertext').value = filter.value || '';
      });
    }
  }

// When adding a new filter row, call onFieldChange immediately so conditions show correctly
addFilterBtn.addEventListener('click', () => {
    filterCount++;
    const noFiltersText = document.getElementById("inventoryDetails-no-filters-text");
    if (noFiltersText) noFiltersText.remove();
    const newFilterDiv = document.createElement('div');
    newFilterDiv.innerHTML = getFilterRowHtml(filterCount);
    const row = newFilterDiv.firstElementChild;
    filtersContainer.appendChild(row);
    const fieldSelect = row.querySelector('.filterfieldColumnSelect');
    onFieldChange(fieldSelect);
  });

// When user clicks OK/apply filters button
document.getElementById('filterSubmitdata').addEventListener('click', () => {
  const rows = filtersContainer.querySelectorAll('.inventoryDetails-filter-row');
  currentFilters = [];
  rows.forEach(row => {
    const field = row.querySelector('.filterfieldColumnSelect').value;
    const type = row.querySelector('.filterstaticColumn').value;
    const value = row.querySelector('.customfiltertext').value.trim();
    if (field && type && value) currentFilters.push({ field, type, value });
  });
  $('#inventoryTable').DataTable().ajax.reload();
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
  const orderStat = 2; // fixed orderStat as per requirement

  const page = Math.floor(data.start / data.length) + 1;
  const size = data.length;

  const orderColumnIndex = data.order && data.order.length ? data.order[0].column : 0;
  const orderColumn = fieldOrder[orderColumnIndex] || 'order_num';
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
    filters: currentFilters,
    search: data.search?.value || ''
  };

  try {
    const response = await fetch(restUrl, {
      method: 'POST',
      headers: { 'Content-Type': 'application/json' },
      body: JSON.stringify(postBody)
    });

    if (!response.ok) throw new Error(`HTTP error! status: ${response.status}`);
    const result = await response.json();

    let rows = [];
    if (result && result.data) {
      // Old-style array check: has length property and not a string
      if (typeof result.data.length === "number" && typeof result.data !== "string") {
        rows = result.data;
      }
    }
    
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

// ===============================
// Initialize DataTable
// ===============================
$(document).ready(function() {
  $('#exampleModal').on('show.bs.modal', async function() {
    await fetchFields(); // If you want dynamic fetch, else not needed
    renderFilters();
  });

  $('#inventoryTable').DataTable({
    processing: true,
    serverSide: true,
    searching: false,
    ajax: fetchPickingData,
    columns: fieldOrder.map(f => {
      // Fields to right-align
      const rightAlignFields = [
        'host_order_num', 'elapsed', 'priority', 'num_lines',
        'qty_picked', 'zero_picked', 'qtyPickedTotal', 'pct_completion'
      ];

      if (f === 'order_stat_text') { // Status field formatting
        return {
          data: f,
          title: fieldMap[f] || f,
          className: rightAlignFields.includes(f) ? 'text-right' : '',
          createdCell: function (td, cellData, rowData) {
            if (rowData.order_stat == "1") {
              td.style.backgroundColor = "#FFAAAA";
            }
            else if (rowData.order_stat == "-2") {
              td.style.backgroundColor = "#E699FF";
            }
            else if (rowData.order_stat == "3") {
              td.style.backgroundColor = "#FFD9B3";
            }
            else {
              td.style.backgroundColor = ""; // no background
            }

            td.style.color = "#000";
            td.style.fontWeight = "500";
          },
          render: (data, type) => data == null ? "" : data
        };
      } 
        // Order ID: clickable link + right align if applicable
      else if (f === 'host_order_num') { 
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
        // Default rendering + conditional right align
      else {
        return {
          data: f,
          title: fieldMap[f] || f,
          className: rightAlignFields.includes(f) ? 'text-right' : '',
          render: (data, type) => (data === null || data === undefined) ? "" : data
        };
      }
    }),

    order: [[0, 'asc']],
    language: {
      processing: "Loading data...",
      emptyTable: "No data available",
      zeroRecords: "No matching records found"
    }
  });
  
});
