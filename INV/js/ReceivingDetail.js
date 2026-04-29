
// ===============================
// Utils
// =============================== this is ReceivingDetail.js file
const HomeDirurl = document.getElementById("HomeDirurl")?.value || "";
const restUrl = document.getElementById("rest-url").value;
const restUrlDashboard = document.getElementById("rest-url-dashboard").value;
console.log("restUrl", restUrl);
const startDate = document.getElementById("start_date")?.value || '';
const endDate = document.getElementById("end_date")?.value || '';
const companyID = document.getElementById("wmsDefComp") ? document.getElementById("wmsDefComp").value : '';
const user_analytics_dash = document.getElementById("user_analytics_dash") ? document.getElementById("user_analytics_dash").value : '';
const user_id = document.getElementById("user_id") ? document.getElementById("user_id").value : '';
function goBack() {
  // window.location.href = `${HomeDirurl}/INV/DashBordUI/Dashboard.php`;
  window.history.back();
}

let fields = [];
let currentFilters = [];
let filterCount = 0;

const filtersContainer = document.getElementById("inventoryDetails-filters-container");
const addFilterBtn = document.getElementById("inventoryDetails-add-filter-btn");

// ===============================
// Field Order + Labels
// ===============================

const fieldOrder = [
  "host_po_num",  // PO#
  "vendor",
  // "name",
  "Batches",      // User (will show usernames from batchUsers)
  "elapse_time",  // Elapsed (new column)
  "qty_completion",
  "statDesc",
  "lineItems",
  "qty_ord",
  "prevRecvd",
  "thisRecvd",
  "openQty",
  "Stocked"
];

const fieldMap = {
  host_po_num: "Doc#",
  vendor: "Vendor",
  // name: "Name",
  Batches: "Users",
  elapse_time: "Elapsed",
  qty_completion: "% Completion",
  statDesc: "Status",

  lineItems: "Line",
  qty_ord: "Qty Ord",
  prevRecvd: "Prev Recvd",
  thisRecvd: "This Recvd",
  openQty: "Open Qty",
  Stocked: "Stocked"
};

const tooltipMap = {
  host_po_num: "Doc#",
  vendor: "Vendor",
  // name: "Name",
  Batches: "User Details",
  elapse_time: "Elapsed Time",
  qty_completion: "% Completion",
  statDesc: "Status",

  lineItems: "Number of Lines",
  qty_ord: "Quantity Ordered",
  prevRecvd: "Previously Received Quantity",
  thisRecvd: "Quantity Received This Time",
  openQty: "Open Quantity Remaining",
  Stocked: "Stocked Quantity"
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
async function fetchFields() {
  try {
    const body = {
      action: "getOpenBatches1_Dashboard",
      startDate,
      endDate,
      page: 1,
      size: 1,
      company: companyID,
      vendor: "",
      host_po_num: "",
      postatus: "< 4",
      typeSearch: "%",
      user_analytics_dash: user_analytics_dash,
      user_id: user_id

    };
    const response = await fetch(restUrl, {
      method: "POST",
      headers: { "Content-Type": "application/json" },
      body: JSON.stringify(body)
    });
    const json = await response.json();
    console.log("receiving json", json);

    let rows = [];
    if (json && json.data) {
      // Old-style array detection: has .length and is not a string
      if (typeof json.data.length === "number" && typeof json.data !== "string") {
        rows = json.data;
      } else if (typeof json.data === "object" && json.data !== null) {
        // Manual object to array conversion
        rows = [];
        for (var key in json.data) {
          if (json.data.hasOwnProperty(key)) {
            rows.push(json.data[key]);
          }
        }
      }
    }
    
    // ✅ Use explicit sequence + labels
    return fieldOrder
      .filter(k => rows.length > 0 && k in rows[0])
      .map(k => ({ value: k, label: fieldMap[k] || k }));
  } catch (e) {
    console.error("fetchFields failed", e);
    return [];
  }
}

// ===============================
// Build Filter Row
// ===============================
function getFilterRowHtml(id) {
  // Exclude "Batches" and "elapse_time" fields from filter dropdown
  const filteredFields = fields.filter(f => f.value !== "Batches" && f.value !== "elapse_time");

  const fieldsOptions = filteredFields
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
      // ❌ Remove these two reset lines, or only reset if user clicks a "Reset" button!
      // currentFilters = [];
      // filterCount = 0;
      renderFilters();
    });
  }
});

// ===============================
// Add Filter Button
// ===============================
document.addEventListener('DOMContentLoaded', function () {
  const addFilterButton = document.getElementById("inventoryDetails-add-filter-btn");
  if (addFilterButton) {
    addFilterButton.addEventListener('click', async function () {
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
document.addEventListener('DOMContentLoaded', function () {
  const filterSubmitBtn = document.getElementById("filterSubmitdata");
  if (filterSubmitBtn) {
    filterSubmitBtn.addEventListener('click', function () {
      const rows = document.querySelectorAll(".inventoryDetails-filter-row");
      currentFilters = [];
      rows.forEach(r => {
        const field = r.querySelector(".filterfieldColumnSelect").value;
        const type = r.querySelector(".filterstaticColumn").value;
        const value = r.querySelector(".customfiltertext").value.trim();
        if (field && type && value) currentFilters.push({ field, type, value });
      });
      $("#inventoryTable").DataTable().ajax.reload();
      bootstrap.Modal.getInstance(document.getElementById("exampleModal")).hide();
    });
  }
});

// ===============================
// Fetch Table Data 
// ===============================
async function fetchInventoryData({ page, size, search, orderColumn, orderDir }) {
  const body = {
    action: "getOpenBatches1_Dashboard",
    startDate,
    endDate,
    page,
    size,
    search,
    orderColumn,
    orderDir,
    filters: currentFilters,
    company: 1,
    vendor: "",
    host_po_num: "",
    postatus: "< 4",
    typeSearch: "%",
    user_analytics_dash: user_analytics_dash,
    user_id: user_id
  };
  const response = await fetch(restUrl, {
    method: "POST",
    headers: { "Content-Type": "application/json" },
    body: JSON.stringify(body)
  });
  return await response.json();
}

// ===============================
// Init DataTable
// ===============================
// ===============================
// Initialize DataTable
// ===============================
function isArray(obj) {
  return Object.prototype.toString.call(obj) === '[object Array]';
}

$(document).ready(function () {
  fetchFields().then(f => fields = f);

  var table = $("#inventoryTable").DataTable({
    processing: true,
    serverSide: true,
    searching: false,
    ajax: async function (data, callback) {
      var page = Math.floor(data.start / data.length) + 1;
      var order = data.order && data.order.length > 0 ? data.order[0] : null;
      var orderColumn = order ? data.columns[order.column].data : null;
      var orderDir = order ? order.dir : null;

      var json = await fetchInventoryData({
        page: page,
        size: data.length,
        search: data.search.value,
        orderColumn: orderColumn,
        orderDir: orderDir
      });

      var rows = [];
      if (json && json.data) {
        rows = isArray(json.data) ? json.data : Object.values(json.data);
      }

      callback({
        draw: data.draw,
        recordsTotal: json.recordsTotal || rows.length,
        recordsFiltered: json.recordsFiltered || rows.length,
        data: rows
      });
    },

    columns: fieldOrder.map(function (f) {
      return {
        data: f,
        title: fieldMap[f] || f,
        className: ['host_po_num', 'Batches', 'qty_completion', 'statDesc', 'lineItems', 'qty_ord', 'prevRecvd', 'thisRecvd', 'openQty', 'Stocked'].includes(f) ? 'text-right' : '',
        render: function (data, type, row) {
          if (!data) data = "";

          if (f === "host_po_num") {
            var wmsPoNum = encodeURIComponent(row.wms_po_num || "");
            var batch = encodeURIComponent(row.Batches || "");
            var url = HomeDirurl + "/INV/DashBordUI/DetailPages/ReceivingDetailList.php?wms_po_num=" + wmsPoNum + "&batch=" + batch;
            return '<a href="' + url + '" style="text-decoration:none;" title="View details for ' + data + '">' + data + '</a>';
          }

          if (f === "Batches") {
            if (row.batchUsers && isArray(row.batchUsers) && row.batchUsers.length > 0) {
              // Get batch_num - assuming common batch_num in all users or in row.Batches
              var batchNum = row.Batches || "";
              return `<a href="javascript:void(0);" class="batchUserLink" data-batch-num="${batchNum}">` +
                row.batchUsers.map(function (u) {
                  var fullName = (u.first_name || "").trim() + " " + (u.last_name || "").trim();
                  return fullName.trim() || u.username || "";
                }).join(", ") +
                '</a>';
            }
            return "";
          }

          if (f === "elapse_time") {
            if (row.batchUsers && isArray(row.batchUsers) && row.batchUsers.length > 0) {
              return row.batchUsers[0].elapse_time || "";
            }
            return "";
          }

          var tooltipText = tooltipMap[f] || (fieldMap[f] || f);
          return '<span title="' + tooltipText + '" data-bs-toggle="tooltip">' + data + '</span>';
        }
      };
    }),
    rowCallback: function (row, data) {
      // Clear any previous background on the status cell only
      var statusColIndex = fieldOrder.indexOf("statDesc");
      var $statusCell = $(row).find('td').eq(statusColIndex);
      $statusCell.css('background-color', '');

      // Apply background color to status cell based on po_status
      if (data.po_status == 2) {
        $statusCell.css('background-color', '#d9edf7');
      } else if (data.po_status == 1) {
        $statusCell.css('background-color', '#dff0d8');
      }
    }

    ,
    order: [[0, "asc"]],
    language: {
      processing: "Loading data...",
      emptyTable: "No data available",
      zeroRecords: "No matching records found"
    },
    initComplete: function () {
      $('#inventoryTable thead th').each(function(index, th) {
        var key = fieldOrder[index];
        var tt = tooltipMap[key] || fieldMap[key] || key;
        $(th).attr('title', tt).attr('data-bs-toggle', 'tooltip');
      });
      var tooltipTriggerList = [].slice.call(document.querySelectorAll('[data-bs-toggle="tooltip"]'));
      tooltipTriggerList.map(function(el) {
        return new bootstrap.Tooltip(el);
      });
    },
    drawCallback: function() {
      var tooltipTriggerList = [].slice.call(document.querySelectorAll('[data-bs-toggle="tooltip"]'));
      tooltipTriggerList.map(function(el) {
        return new bootstrap.Tooltip(el);
      });
    }
  });
});

// Refactor filter apply to reload DataTable with filters
document.getElementById("filterSubmitdata")?.addEventListener("click", () => {
  const rows = document.querySelectorAll(".inventoryDetails-filter-row");
  currentFilters = [];
  rows.forEach(row => {
    const field = row.querySelector(".filterfieldColumnSelect").value;
    const type = row.querySelector(".filterstaticColumn").value;
    const value = row.querySelector(".customfiltertext").value.trim();
    if (field && type && value) {
      currentFilters.push({ field, type, value });
    }
  });

  const table = $("#inventoryTable").DataTable();
  table.ajax.reload(null, false);
  table.on('draw', function() {
    var tooltipTriggerList = [].slice.call(document.querySelectorAll('[data-bs-toggle="tooltip"]'));
    tooltipTriggerList.map(function (el) {
      return new bootstrap.Tooltip(el);
    });
  });
  
  $(document).ready(() => {
    $('[data-bs-toggle="tooltip"]').tooltip();
  });
  // Hide modal after applying filters
  const modalInstance = bootstrap.Modal.getInstance(document.getElementById("exampleModal"));
  if (modalInstance) modalInstance.hide();
});

// Start BatchUserModal Code

// Function to clear & populate modal table
function populateBatchUserModal(users) {
  var tbody = $("#BatchUserTable tbody");
  tbody.empty();

  if (!users || users.length === 0) {
    tbody.append('<tr><td colspan="3" class="text-center">No users found.</td></tr>');
    return;
  }

  users.forEach(function (user) {
    var row = `<tr>
      <td>${user.username || ""}</td>
      <td>${user.first_name || ""}</td>
      <td>${user.last_name || ""}</td>
    </tr>`;
    tbody.append(row);
  });
}

$(document).on('click', '.batchUserLink', function () {
  var batchNum = $(this).data('batch-num');
  if (!batchNum) return;

  // Show loading, hide empty message and table initially
  $("#BatchUserLoading").show();
  $("#BatchUserEmpty").addClass('d-none').text('');
  $("#scanningUserTable tbody").empty();

  // Show the modal
  var batchUserModal = new bootstrap.Modal(document.getElementById('BatchUserModal'));
  batchUserModal.show();

  // Call API
  fetch(restUrlDashboard, {
    method: 'POST',
    headers: { 'Content-Type': 'application/json' },
    body: JSON.stringify({
      action: "BatchUserList",
      batch_num: batchNum
    })
  })
    .then(response => response.json())
    .then(data => {
      $("#BatchUserLoading").hide();

      if (data.status === "success" && data.users && data.users.length > 0) {
        populateBatchUserModal(data.users);
        $("#BatchUserEmpty").addClass('d-none').text('');
      } else {
        $("#BatchUserEmpty").removeClass('d-none').text('No users found for batch ' + batchNum);
      }
    })
    .catch(error => {
      $("#BatchUserLoading").hide();
      $("#BatchUserEmpty").removeClass('d-none').text('Error loading user list');
      console.error("Fetch batch users error:", error);
    });
});
// Start BatchUserModal Code
