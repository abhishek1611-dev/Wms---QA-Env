// ===============================
// Inventory / Schedule JS (ordering persistence + filters + assigned-user modal)
// ===============================

// Utils

var HomeDirurl = document.getElementById("HomeDirurl") ? document.getElementById("HomeDirurl").value : '';

function formatDate(dateString) {
  if (!dateString) return "";
  var date = new Date(dateString);
  var month = ("0" + (date.getMonth() + 1)).slice(-2);
  var day = ("0" + date.getDate()).slice(-2);
  var year = String(date.getFullYear()).slice(-2);
  return month + "/" + day + "/" + year;
}

function viewCountScreen(scan_count_num) {
  window.location.href = HomeDirurl + "/INV/DashBordUI/DetailPages/InventoryReview.php?count_num=" + encodeURIComponent(scan_count_num) + "&viewOnly=d-none&inventory_details_page=true";
}

function goBack() {
  window.history.back();
}

// Globals
var filterCount = 0;
var filtersContainer = document.getElementById('inventoryDetails-filters-container');
var addFilterBtn = document.getElementById('inventoryDetails-add-filter-btn');
var restUrl = document.getElementById("rest-url").value;
var startDate = document.getElementById("start_date") ? document.getElementById("start_date").value : '';
var endDate = document.getElementById("end_date") ? document.getElementById("end_date").value : '';
var companyID = document.getElementById("companyid") ? document.getElementById("companyid").value : '';

var fields = [];
var currentFilters = [];

var conditions = [
  { value: 'contains', label: 'Contains' },
  { value: 'equals', label: 'Equals' },
  { value: 'startswith', label: 'Begins With' },
  { value: 'endswith', label: 'Ends With' }
];

// Fetch fields (same as before)
function fetchFields() {
  var body = {
    action: "getAllInvScheduleDashboardForDetails",
  startDate: startDate,
  endDate: endDate,
  companyID: companyID,
  page: 1,
  size: 1,
  search: "",
  orderColumn: "scan_count_num",
  orderDir: "desc"
};

  var desiredFields = [
    "scan_count_num",
    "count_name",
  "totalpartsqty",
  "total_scanned_partsqty",
  "total_remaining_parts_count",
  "scan_completed_per",
  "count_status_description"
];

  var labelMapping = {
    scan_count_num: "ID",
    count_name: "Count Name",
  totalpartsqty: "Total Parts",
  total_scanned_partsqty: "Parts Scanned",
  total_remaining_parts_count: "Parts Remaining",
  scan_completed_per: "% Completed",
  count_status_description: "Status"
};

  return fetch(restUrl, {
    method: "POST",
    headers: { "Content-Type": "application/json" },
    body: JSON.stringify(body)
}).then(function (r) { return r.json(); }).then(function (json) {
  try {
    if (json && json.data && json.data.length > 0) {
      var allKeys = Object.keys(json.data[0]);
      var out = [];
      for (var i = 0; i < desiredFields.length; i++) {
        var f = desiredFields[i];
        if (allKeys.indexOf(f) !== -1) {
          out.push({ value: f, label: labelMapping[f] || f });
        }
      }
      if (out.length > 0) return out;
    }
  } catch (e) {
    // ignore parsing issues and fallback
  }
  // fallback
  var fallback = [];
  for (var j = 0; j < desiredFields.length; j++) {
    var ff = desiredFields[j];
    fallback.push({ value: ff, label: labelMapping[ff] || ff });
  }
  return fallback;
}).catch(function (err) {
  var fallback2 = [];
  for (var k = 0; k < desiredFields.length; k++) {
    var ffd = desiredFields[k];
    fallback2.push({ value: ffd, label: labelMapping[ffd] || ffd });
  }
  return fallback2;
});
}

// Filter helpers
function getFilterRowHtml(id) {
  var optionsHtml = "";
  for (var i = 0; i < fields.length; i++) {
    optionsHtml += '<option value="' + fields[i].value + '">' + fields[i].label + '</option>';
  }
  var condHtml = "";
  for (var j = 0; j < conditions.length; j++) {
    condHtml += '<option value="' + conditions[j].value + '">' + conditions[j].label + '</option>';
  }
  var html = ''
    + '<div class="inventoryDetails-filter-row row align-items-center g-2" data-id="' + id + '">'
    + '<div class="col-auto"><button type="button" class="inventoryDetails-cross-btn btn btn-sm" title="Remove filter" onclick="removeFilter(' + id + ')">&times;</button></div>'
    + '<div class="col-md-3 col-6"><select class="form-select form-select-sm filterfieldColumnSelect">' + optionsHtml + '</select></div>'
    + '<div class="col-md-3 col-6"><select class="form-select form-select-sm filterstaticColumn">' + condHtml + '</select></div>'
    + '<div class="col-md-3 col-8"><input type="text" class="form-control form-control-sm customfiltertext" placeholder="Enter value" required><span class="required-msg" style="display:none;color:red;font-size:12px;margin-left:4px;">Required</span></div>'
    + '</div>';
  return html;
}

function removeFilter(id) {
  var row = document.querySelector('.inventoryDetails-filter-row[data-id="' + id + '"]');
  if (row) {
    row.classList.remove("show");
  setTimeout(function () {
    if (row.parentNode) row.parentNode.removeChild(row);
    checkFilters();
  }, 120);
} else {
  checkFilters();
}
}
window.removeFilter = removeFilter;

function checkFilters() {
  var rows = filtersContainer.querySelectorAll('.inventoryDetails-filter-row');
  var noFiltersEl = document.getElementById('inventoryDetails-no-filters-text');
  if (!rows || rows.length === 0) {
    if (!noFiltersEl) {
      filtersContainer.innerHTML = '<div class="inventoryDetails-no-filters" id="inventoryDetails-no-filters-text">No Filters applied</div>';
    } else {
    noFiltersEl.style.display = 'block';
  }
} else {
    if (noFiltersEl) noFiltersEl.style.display = 'none';
  }
}

addFilterBtn.onclick = function () {
  filterCount++;
  var div = document.createElement('div');
  div.innerHTML = getFilterRowHtml(filterCount);
  var row = div.firstElementChild;
  filtersContainer.appendChild(row);
  requestAnimationFrame(function () { row.classList.add("show"); });
  checkFilters();
};

var filterModalTrigger = document.querySelector('[data-bs-target="#exampleModal"]');
if (filterModalTrigger) {
  filterModalTrigger.addEventListener('click', function () {
    fetchFields().then(function (f) {
      fields = f || [];
      if (!fields || fields.length === 0) {
      fields = [
        { value: 'scan_count_num', label: 'ID' },
        { value: 'count_name', label: 'Count Name' },
        { value: 'totalpartsqty', label: 'Total Parts' }
      ];
    }
    filtersContainer.innerHTML = '<div class="inventoryDetails-no-filters" id="inventoryDetails-no-filters-text">No Filters applied</div>';
    filterCount = 0;
    checkFilters();
    renderFilters();
  });
});
}

function renderFilters() {
  filtersContainer.innerHTML = '';
  if (!currentFilters || currentFilters.length === 0) {
    filtersContainer.innerHTML = '<div class="inventoryDetails-no-filters" id="inventoryDetails-no-filters-text">No Filters applied</div>';
    return;
  }
  for (var i = 0; i < currentFilters.length; i++) {
    filterCount = i + 1;
    var div = document.createElement('div');
    div.innerHTML = getFilterRowHtml(filterCount);
    var row = div.firstElementChild;
    var selField = row.querySelector('.filterfieldColumnSelect');
    var selCond = row.querySelector('.filterstaticColumn');
    var valInput = row.querySelector('.customfiltertext');
    if (selField && selCond && valInput) {
      selField.value = currentFilters[i].field || '';
      selCond.value = currentFilters[i].type || '';
      valInput.value = currentFilters[i].value || '';
    }
    filtersContainer.appendChild(row);
    requestAnimationFrame((function (r) { return function () { r.classList.add("show"); }; })(row));
  }
  checkFilters();
}

var filterSubmitBtn = document.getElementById('filterSubmitdata');
if (filterSubmitBtn) {
  filterSubmitBtn.addEventListener('click', function () {
    var rows = document.querySelectorAll('.inventoryDetails-filter-row');
    var newFilters = [];
    var invalid = false;
    for (var ri = 0; ri < rows.length; ri++) {
      var row = rows[ri];
      var fieldSel = row.querySelector('.filterfieldColumnSelect');
      var condSel = row.querySelector('.filterstaticColumn');
      var valEl = row.querySelector('.customfiltertext');
      var requiredMsg = row.querySelector('.required-msg');
      var fval = fieldSel ? fieldSel.value.trim() : '';
      var tval = condSel ? condSel.value.trim() : '';
      var vval = valEl ? valEl.value.trim() : '';
      if (!fval || !tval || !vval) {
        if (valEl) valEl.classList.add('is-invalid');
        if (requiredMsg) requiredMsg.style.display = 'inline';
        invalid = true;
      } else {
        if (valEl) valEl.classList.remove('is-invalid');
        if (requiredMsg) requiredMsg.style.display = 'none';
        newFilters.push({ field: fval, type: tval, value: vval });
      }
    }
    if (invalid) {
      var firstInvalid = document.querySelector('.customfiltertext.is-invalid');
      if (firstInvalid) firstInvalid.focus();
      return;
    }
    currentFilters = newFilters;
    if (window.currentTable) {
      try { window.currentTable.ajax.reload(); } catch (e) { console.error(e); }
    }
    try {
      var modal = bootstrap.Modal.getInstance(document.getElementById('exampleModal'));
      if (modal) modal.hide();
    } catch (e) { }
  });
}

// API wrapper
function fetchInventoryData(params) {
  var body = {
    action: "getAllInvScheduleDashboardForDetails",
  startDate: startDate,
  endDate: endDate,
  companyID: companyID,
  page: params.page,
  size: params.size,
  search: params.search,
  orderColumn: params.orderColumn,
  orderDir: params.orderDir,
  filters: params.filters || []
};
  return fetch(restUrl, {
    method: "POST",
    headers: { "Content-Type": "application/json" },
    body: JSON.stringify(body)
}).then(function (r) { return r.json(); });
}

// Sorting persistence helpers
var SORT_STORAGE_KEY = "invSchedule_sort";
function saveSortToStorage(colName, dir) {
  try { localStorage.setItem(SORT_STORAGE_KEY, JSON.stringify({ col: colName, dir: dir })); } catch (e) { }
}
function readSortFromStorage() {
  try {
    var raw = localStorage.getItem(SORT_STORAGE_KEY);
    if (!raw) return null;
    return JSON.parse(raw);
  } catch (e) { return null; }
}

// DataTable init
document.addEventListener("DOMContentLoaded", function () {
  var tableElement = document.getElementById("inventoryTable");
  if (!tableElement) return;

  var persisted = readSortFromStorage();
  var persistedCol = persisted && persisted.col ? persisted.col : null;
  var persistedDir = persisted && persisted.dir ? persisted.dir : null;

  // initialize DataTable
  var currentTable = new DataTable(tableElement, {
    processing: true,
    serverSide: true,
    searching: false,
    paging: true,
  ajax: async function (data, callback) {
    var page = Math.floor(data.start / data.length) + 1;

    var orderColumn = "scan_count_num";
    var orderDir = "desc";
    console.log("orderDir", orderDir);

    // If DataTables provided an order -> use it and persist
    if (data.order && data.order.length > 0) {
      try {
        var order = data.order[0];
        var colIndex = order.column;
        if (data.columns && data.columns[colIndex]) {
          var colObj = data.columns[colIndex];
          if (colObj.name && colObj.name !== "") {
            orderColumn = colObj.name;
          } else if (colObj.data && colObj.data !== "") {
            orderColumn = colObj.data;
          } else if (persistedCol) {
            orderColumn = persistedCol;
          }
        } else {
          if (persistedCol) orderColumn = persistedCol;
        }
        orderDir = (order.dir && order.dir.toLowerCase() === "asc") ? "asc" : "desc";
        console.log("orderDir1", orderDir);
        // persist this user choice
        saveSortToStorage(orderColumn, orderDir);
      } catch (e) {
        // fallback to persisted if exists
        if (persistedCol) orderColumn = persistedCol;
        orderDir = (persistedDir && persistedDir.toLowerCase() === "asc") ? "asc" : "desc";
      }
    } else {
      // DataTables didn't send order (happens on reload). Try to read live table order first (API),
      // then fallback to persisted storage, then final fallback to scan_count_num.
      try {
        if (window.currentTable && typeof window.currentTable.order === "function") {
          var liveOrder = window.currentTable.order();
          if (liveOrder && liveOrder.length > 0) {
            // liveOrder is array like [[colIndex, dir]]
            var li = liveOrder[0];
            var liveIdx = li[0];
            var liveDir = li[1];
            if (data.columns && data.columns[liveIdx]) {
              var liveColObj = data.columns[liveIdx];
              if (liveColObj.name && liveColObj.name !== "") {
                orderColumn = liveColObj.name;
              } else if (liveColObj.data && liveColObj.data !== "") {
                orderColumn = liveColObj.data;
              } else if (persistedCol) {
                orderColumn = persistedCol;
              }
              orderDir = (String(liveDir).toLowerCase() === "asc") ? "asc" : "desc";
              // persist
              saveSortToStorage(orderColumn, orderDir);
            } else {
              // fallback to persisted if live index not found
              if (persistedCol) {
                orderColumn = persistedCol;
                orderDir = (persistedDir && persistedDir.toLowerCase() === "asc") ? "asc" : "desc";
              } else {
                orderColumn = "scan_count_num";
                orderDir = "desc";
              }
            }
          } else {
            // no liveOrder -> fallback to persisted
            if (persistedCol) {
              orderColumn = persistedCol;
              orderDir = (persistedDir && persistedDir.toLowerCase() === "asc") ? "asc" : "desc";
            } else {
              orderColumn = "scan_count_num";
              orderDir = "desc";
            }
          }
        } else {
          // no window.currentTable yet -> persisted fallback
          if (persistedCol) {
            orderColumn = persistedCol;
            orderDir = (persistedDir && persistedDir.toLowerCase() === "asc") ? "asc" : "desc";
          } else {
            orderColumn = "scan_count_num";
            orderDir = "desc";
          }
        }
      } catch (e) {
        if (persistedCol) {
          orderColumn = persistedCol;
          orderDir = (persistedDir && persistedDir.toLowerCase() === "asc") ? "asc" : "desc";
        } else {
          orderColumn = "scan_count_num";
          orderDir = "desc";
        }
      }
    }

    // Fetch server page
    var json = { data: [], recordsTotal: 0, recordsFiltered: 0 };
    try {
      json = await fetchInventoryData({
        page: page,
        size: data.length,
        search: (data.search && data.search.value) ? data.search.value : "",
        orderColumn: orderColumn,
        orderDir: orderDir,
        filters: currentFilters
      });
    } catch (err) {
      console.error("fetchInventoryData error", err);
    }

    // Format rows for display
    if (json && json.data && typeof json.data.length === "number") {
      for (var i = 0; i < json.data.length; i++) {
        try { json.data[i].formattedCreateDate = formatDate(json.data[i].create_date); } catch (e) { json.data[i].formattedCreateDate = ""; }
        try { json.data[i].first_date_counted = json.data[i].first_date_counted ? formatDate(json.data[i].first_date_counted) : ""; } catch (e) { json.data[i].first_date_counted = ""; }
      }
    }

    callback({
      draw: data.draw,
      recordsTotal: (json && json.recordsTotal) ? json.recordsTotal : 0,
      recordsFiltered: (json && json.recordsFiltered) ? json.recordsFiltered : 0,
      data: (json && json.data) ? json.data : []
    });
  },

  // Ensure stable names are present on columns so we can map index->name
  columns: [
    { data: "scan_count_num", name: "scan_count_num", orderable: true, render: function (d) { return '<a href="javascript:void(0)" onclick="viewCountScreen(\'' + String(d).replace(/'/g, "\\'") + '\')" class="no-underline">' + d + '</a>'; } },
    { data: "count_name", name: "count_name", orderable: true },
    { data: "first_date_counted", name: "first_date_counted", orderable: true },
    { data: "elapsed_minutes", name: "elapsed_minutes", orderable: true },
    { data: "totalpartsqty", name: "totalpartsqty", orderable: true },
    { data: "total_scanned_partsqty", name: "total_scanned_partsqty", orderable: true },
    { data: "total_remaining_parts_count", name: "total_remaining_parts_count", orderable: true },
    {
      data: "scan_completed_per",
      name: "scan_completed_per",
      orderable: true,
      render: function (data, type) {
        if (data === null || data === undefined || data === "") return "";

        // Keep numeric value for sorting/filtering
        if (type === "sort" || type === "type") {
          return Number(data);
        }

        // Display with %
        return data + " %";
      }
    },

    { data: "assign_count", name: "assign_count", orderable: true, render: function (d, t, r) { return '<a href="#" class="assigned-user-link" data-scan-count-num="' + (r.scan_count_num) + '" style="font-weight:bold;text-decoration:none;cursor:pointer;">' + (d != null ? d : "-") + '</a>'; } },
    { data: "formattedCreateDate", name: "create_date", orderable: true },
    {
      data: "count_status_description", name: "count_status_description", orderable: true, createdCell: function (td, cellData, rowData) {
        var bg = "#D1FADB";
        try {
          switch (parseInt(rowData.count_status)) {
            case 2: bg = "#FFFF99"; break;
            case 1: bg = "#B3E0FF"; break;
            case 5: bg = "#FFD9B3"; break;
            case 9: bg = "#D1FADB"; break;
            default: bg = "#D1FADB";
          }
        } catch (e) { bg = "#D1FADB"; }
        td.style.background = bg;
        td.style.color = "#000";
        td.style.fontWeight = "500";
        td.style.fontSize = "14px";
      }
    }
  ]
});

  // expose for external usage
  window.currentTable = currentTable;
});

// Assigned-user-link / scanned user list (unchanged)
$(document).on('click', '.assigned-user-link', async function (e) {
  e.preventDefault();
  var scanCountNum = $(this).data('scan-count-num');
  await loadScanningUserList(scanCountNum);
  var modal = new bootstrap.Modal(document.getElementById('scanningUserModal'));
  modal.show();
});

async function loadScanningUserList(countNum) {
  var tbody = $('#scanningUserTable tbody');
  var emptyMsg = $('#scanningUserEmpty');
  tbody.empty();
  emptyMsg.addClass('d-none').text('');
  $('#scanningUserTable').removeClass('d-none');

  emptyMsg.removeClass('d-none').html('<span>Loading...</span>');

  try {
  var response = await $.ajax({
    url: $('#rest-url').val(),
    type: "POST",
    dataType: "json",
    contentType: "application/json",
    data: JSON.stringify({
      action: "scanningUserList",
      count_num: countNum
    })
  });

  if (response && response.length > 0) {
    emptyMsg.addClass('d-none');
    tbody.empty();
    for (var i = 0; i < response.length; i++) {
      var user = response[i];
      tbody.append('<tr><td>' + (user.username || "") + '</td><td>' + (user.first_name || "") + '</td><td>' + (user.last_name || "") + '</td></tr>');
    }

    if ($.fn.DataTable.isDataTable('#scanningUserTable')) {
      $('#scanningUserTable').DataTable().destroy();
    }
    $('#scanningUserTable').DataTable({
      paging: true,
      searching: true,
      ordering: true,
      lengthMenu: [5, 10, 25, 50],
      pageLength: 5,
      destroy: true
    });

    $('#scanningUserTable').removeClass('d-none');
  } else {
    emptyMsg.removeClass('d-none').text("No users have scanned this count yet..");
    $('#scanningUserTable').addClass('d-none');
  }
} catch (error) {
  emptyMsg.removeClass('d-none').text("Failed to load users.");
  $('#scanningUserTable').addClass('d-none');
  console.error(error);
}
}
