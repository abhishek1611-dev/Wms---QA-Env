// ===============================
// Utils
// ===============================
const HomeDirurl = document.getElementById("HomeDirurl")?.value || "";
const toPutAwaySumCount = parseInt(document.getElementById("toPutAwaySumCount")?.value || 0);

console.log("toPutAwaySumCount", toPutAwaySumCount);

const restUrl = document.getElementById("rest-url").value;

const startDate = document.getElementById("start_date")?.value || '';
const endDate = document.getElementById("end_date")?.value || '';
const companyID = document.getElementById("wmsDefComp") ? document.getElementById("wmsDefComp").value : '';
const putawayPercentWithDecimal = document.getElementById("putawayPercentWithDecimal") ? document.getElementById("putawayPercentWithDecimal").value : '0';
const totalQtyReceived = document.getElementById("totalQtyReceived") ? document.getElementById("totalQtyReceived").value : '0';

function goBack() {
  window.history.back();
}

let fields = [];
let currentFilters = [];
let filterCount = 0;

const filtersContainer = document.getElementById("inventoryDetails-filters-container");
const addFilterBtn = document.getElementById("inventoryDetails-add-filter-btn");

// ===============================
// Field Order + Labels (corrected based on backend response)
// ===============================
const fieldOrder = [
    "zone",
  "totecode",
    "tote_type",
    "zone_desc",
    "everyToteCount",
    "toteQtySum",    
  "tote_lastused",
  "elapsed_time",     // NEW
  "paud_percent"      // NEW
  ];
  
  const fieldMap = {
    zone:"Zone",
    totecode: "Tote Name",
    tote_type: "Tote Type",
    zone_desc: "Last Location", 
    everyToteCount:"# of Parts"  ,
    toteQtySum: "Total Quantity",
    tote_lastused: "Last Adjusted",
    elapsed_time: "Elapsed",        // NEW
    paud_percent: "% Completed"  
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
// Fetch Fields
// ===============================

const displayFields = [
    "zone",
    "tote_id",
    "tote_type",
    "zone_desc",
    "everyToteCount",
    "toteQtySum",
  "tote_lastused",
  "elapsed_time",
  "paud_percent"
  ];
  
  const displayFieldMap = {
    zone:"Zone",
    tote_id: "Tote Code",
    tote_type: "Tote Type",
    zone_desc: "Last Location",
    everyToteCount	:"#Of Parts",
    toteQtySum: "Total Quantity",
    tote_lastused: "Last Used",
    elapsed_time: "Elapsed",
    paud_percent: "% Completed"
  };
   
async function fetchFields() {
  try {
    const body = {  
      action: "putAway_Dashboard", 
      startDate, 
      endDate, 
      page: 1, 
      size: 1,
      company: companyID,
      toPutAwaySumCount: toPutAwaySumCount,
      putawayPercentWithDecimal: putawayPercentWithDecimal,
      totalQtyReceived: totalQtyReceived
    };

    const response = await fetch(restUrl, {
      method: "POST",
      headers: { "Content-Type": "application/json" },
      body: JSON.stringify(body)
    });

    // Check if response is ok
    if (!response.ok) {
      throw new Error(`HTTP error! status: ${response.status}`);
    }

    // Get response text first to check for parsing errors
    const responseText = await response.text();
    
    // Try to parse JSON
    let json;
    try {
      json = JSON.parse(responseText);
    } catch (parseError) {
      console.error("JSON Parse Error:", parseError);
      console.error("Response Text:", responseText);
      throw new Error("Invalid JSON response from server");
    }

    // ✅ Always return predefined fieldOrder
    return fieldOrder.map(k => ({ value: k, label: fieldMap[k] || k }));
  } catch (e) {
    console.error("fetchFields failed", e);
    return fieldOrder.map(k => ({ value: k, label: fieldMap[k] || k }));
  }
}

// ===============================
// Build Filter Row
// ===============================
function getFilterRowHtml(id) {
  const fieldsOptions = fields
    .map(f => `<option value="${f.value}">${f.label}</option>`)
    .join("");

  const conditionsOptions = conditions
    .map(c => `<option value="${c.value}">${c.label}</option>`)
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
        <input type="text" class="form-control form-control-sm customfiltertext" placeholder="Enter value">
      </div>
    </div>
  `;
}

// ===============================
// Filter Utils
// ===============================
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
      div.innerHTML = getFilterRowHtml(filterCount);
      const row = div.firstElementChild;
      row.querySelector('.filterfieldColumnSelect').value = filter.field || '';
      row.querySelector('.filterstaticColumn').value = filter.type || '';
      row.querySelector('.customfiltertext').value = filter.value || '';
      filtersContainer.appendChild(row);
    });
  }
} 

// ===============================
// Modal Events
// ===============================
document.addEventListener('DOMContentLoaded', function() {
  const filterModalTrigger = document.querySelector('[data-bs-target="#exampleModal"]');
  if (filterModalTrigger) {
    filterModalTrigger.addEventListener("click", async () => {
      fields = await fetchFields();
      renderFilters();
    });
  }
});

// ===============================
// Add Filter Button
// ===============================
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

// ===============================
// Apply Filters
// ===============================
document.addEventListener('DOMContentLoaded', function() {
  const filterSubmitBtn = document.getElementById("filterSubmitdata");
  if (filterSubmitBtn) {
    filterSubmitBtn.addEventListener('click', function() {
      const rows = document.querySelectorAll(".inventoryDetails-filter-row");
      currentFilters = [];
      rows.forEach(r => {
        const field = r.querySelector(".filterfieldColumnSelect").value;
        const type = r.querySelector(".filterstaticColumn").value;
        const value = r.querySelector(".customfiltertext").value.trim();
        if (field && type && value) currentFilters.push({ field, type, value });
      });
      $("#inventoryTable").DataTable().ajax.reload();
      const modal = bootstrap.Modal.getInstance(document.getElementById("exampleModal"));
      if (modal) modal.hide();
    });
  }
});

// ===============================
// Fetch Table Data with Error Handling
// ===============================
async function fetchInventoryData({ page, size, search, orderColumn, orderDir }) {
  try {
    const body = {
      action: "putAway_Dashboard",
      startDate,
      endDate,
      page,
      size,
      search,
      orderColumn,
      orderDir,
      filters: currentFilters,
      company: companyID,
      toPutAwaySumCount: toPutAwaySumCount,
      putawayPercentWithDecimal: putawayPercentWithDecimal,
      totalQtyReceived: totalQtyReceived   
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

    // Get response text first
    const responseText = await response.text();
    console.log("Response text:", responseText);

    // Try to parse JSON
    let json;
    try {
      json = JSON.parse(responseText);
    } catch (parseError) {
      console.error("JSON Parse Error:", parseError);
      console.error("Response Text:", responseText);
      throw new Error("Invalid JSON response from server");
    }

    return json;
  } catch (error) {
    console.error("fetchInventoryData failed:", error);
    // Return empty response structure
    return {
      recordsTotal: 0,
      recordsFiltered: 0,
      data: {}
    };
  }
}

// ===============================
// Init DataTable with Improved Error Handling
// ===============================
$(document).ready(() => {
    $("#inventoryTable").DataTable({
      processing: true,
      serverSide: true,
      searching: false,
      ajax: async (data, cb, settings) => {
        try {
          const page = Math.floor(data.start / data.length) + 1;
          const order = data.order[0] || {};
          const orderColumn = data.columns[order.column]?.data || "tote_id";
          const orderDir = order.dir || "asc";
    
          const json = await fetchInventoryData({
            page,
            size: data.length,
            search: data.search.value,
            orderColumn,
            orderDir
          });

          console.log("Received JSON:", json);
    
          // ✅ Convert object → array with proper error handling
          let rows = [];
          if (json && json.data) {
            if (typeof json.data.length === "number"  && typeof json.data !== "string") {
                // It is an array or array-like
                rows = json.data;
            } else if (typeof json.data === "object" && json.data !== null) {
                // Convert plain object to array (for-in loop for compatibility)
                var temp = [];
                for (var key in json.data) {
                    if (json.data.hasOwnProperty(key)) {
                        temp.push(json.data[key]);
                    }
                }
                rows = temp;
            }
        }
        
          console.log("Processed rows:", rows);
    
          cb({
            draw: data.draw,
            recordsTotal: json.recordsTotal || 0,
            recordsFiltered: json.recordsFiltered || 0,
            data: rows
          });
        } catch (error) {
          console.error("DataTable AJAX Error:", error);
          // Return empty result on error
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
        data: f,
        title: fieldMap[f] || f,
        defaultContent: "", 
        className: ['tote_id', 'everyToteCount', 'toteQtySum'].includes(f) ? 'text-right' : '',
        render: function(data, type, row) {
          if (data === null || data === undefined) {
            return "";
          }
      
          // Make tote_id clickable
          // if (f === "tote_id") {
          //   const url = `${HomeDirurl}/INV/DashBordUI/DetailPages/PutAwayToteList.php?tote_id=${encodeURIComponent(data)}`;
          //   return `<a href="${url}" style="text-decoration: none;">${data}</a>`;
          // }
          // Make totecode clickable but pass tote_id in URL
          if (f === "totecode") {
            const toteId = row.tote_id; // 👈 key part
            const url = `${HomeDirurl}/INV/DashBordUI/DetailPages/PutAwayToteList.php?tote_id=${encodeURIComponent(toteId)}`;
            return `<a href="${url}" style="text-decoration: none;">${data}</a>`;
          }

          // Format date as MM/DD/YYYY
          if (f === "tote_lastused" && data) {
            try {
              const d = new Date(data);
              let hours = d.getHours();
              const minutes = String(d.getMinutes()).padStart(2, '0');
              const ampm = hours >= 12 ? "PM" : "AM";
              hours = hours % 12 || 12; // convert 0 → 12 in 12-hour format
              const mm = String(d.getMonth() + 1).padStart(2, '0');
              const dd = String(d.getDate()).padStart(2, '0');
              const yyyy = d.getFullYear();
              return `${mm}/${dd}/${yyyy} ${hours}:${minutes} ${ampm}`;
            } catch (e) {
              return data;
            }
          }
          if (f === "paud_percent") {
            if (data === null || data === undefined) return "";
            return `${data}%`;
          }
          return data;
        }
      }))
      
      ,
      
      error: function(xhr, error, code) {
        console.error("DataTable Error:", error, code);
        console.error("XHR:", xhr);
      },
      language: {
        processing: "Loading data...",
        emptyTable: "No data available",
        zeroRecords: "No matching records found"
      }
    });
});

// ===============================
// Additional Error Handling
// ===============================
window.addEventListener('error', function(e) {
  console.error('Global Error:', e.error);
});

window.addEventListener('unhandledrejection', function(e) {
  console.error('Unhandled Promise Rejection:', e.reason);
});

// ===============================
// Initialize fields on page load
// ===============================
document.addEventListener('DOMContentLoaded', async function() {
  try {
    fields = await fetchFields();
    console.log("Fields initialized:", fields);
  } catch (error) {
    console.error("Failed to initialize fields:", error);
  }
});