// Utils
const HomeDirurl = document.getElementById("HomeDirurl") ? document.getElementById("HomeDirurl").value : '';

console.log("HomeDirurl",HomeDirurl);

function formatDate(dateString) {
    var date = new Date(dateString);
    var month = ("0" + (date.getMonth() + 1)).slice(-2);
    var day = ("0" + date.getDate()).slice(-2);
    var year = String(date.getFullYear()).slice(-2);
    return month + "/" + day + "/" + year;
  }
  
  function viewCountScreen(scan_count_num) {
    window.location.href = `${HomeDirurl}/INV/DashBordUI/DetailPages/InventoryReview.php?count_num=${scan_count_num}&viewOnly=d-none&inventory_details_page=true`;
  }
  
  function goBack() {
    window.history.back();
  }
  
  // Globals
  let filterCount = 0;
  const filtersContainer = document.getElementById('inventoryDetails-filters-container');
  const addFilterBtn = document.getElementById('inventoryDetails-add-filter-btn');
  const noFiltersText = document.getElementById('inventoryDetails-no-filters-text');
  const restUrl = document.getElementById("rest-url").value;
  const startDate = document.getElementById("start_date") ? document.getElementById("start_date").value : '';
  const endDate = document.getElementById("end_date") ? document.getElementById("end_date").value : '';
  const companyID = document.getElementById("companyid") ? document.getElementById("companyid").value : '';
  
  let fields = [];  // Store dynamic fields fetched
  console.log("fields",fields);
  
  let currentFilters = [];
console.log("currentFilters",currentFilters);

  const conditions = [
    { value: 'contains', label: 'Contains' },
    { value: 'equals', label: 'Equals' },
    { value: 'startswith', label: 'Begins With' },
    { value: 'endswith', label: 'Ends With' }
  ];
  
  // Fetch dynamic fields from API
 
  async function fetchFields() {
    const body = {
      action: "getAllInvScheduleDashboardForDetails",
      startDate,
      endDate,
      companyID,
      page: 1,
      size: 1,
      search: "",
      orderColumn: "scan_count_num",
      orderDir: "asc"
    };
  
    // The exact fields you want in the dropdown in same order
    const desiredFields = [
      "scan_count_num",
      "count_name",
      "totalpartsqty",
      "total_scanned_partsqty",
      "total_remaining_parts_count",
      // "assign_count",
      "count_status_description"
    ];
  
    // Optional label mapping if you want to customize label names
    const labelMapping = {
      scan_count_num: "ID",
      count_name: "Count Name",
      totalpartsqty: "Total Parts",
      total_scanned_partsqty: "Parts Scanned",
      total_remaining_parts_count: "Parts Remaining",
      // assign_count: "Assigned User",
      count_status_description: "Status"
    };
  
    try {
      const response = await fetch(restUrl, {
        method: "POST",
        headers: { "Content-Type": "application/json" },
        body: JSON.stringify(body)
      });
  
      const json = await response.json();
  
      if (json.data && json.data.length > 0) {
        const allKeys = Object.keys(json.data[0]);
        
        // Filter and order fields based on desiredFields
        return desiredFields.filter(field => allKeys.includes(field)).map(field => ({
          value: field,
          label: labelMapping[field] || field.charAt(0).toUpperCase() + field.slice(1).replace(/_/g, ' ')
        }));
      } else {
        // Fallback: map desiredFields with labels
        return desiredFields.map(field => ({
          value: field,
          label: labelMapping[field] || field.charAt(0).toUpperCase() + field.slice(1).replace(/_/g, ' ')
        }));
      }
    } catch (e) {
      console.error("Failed to fetch fields", e);
      // Fallback: map desiredFields with labels
      return desiredFields.map(field => ({
        value: field,
        label: labelMapping[field] || field.charAt(0).toUpperCase() + field.slice(1).replace(/_/g, ' ')
      }));
    }
  }
  
  // Generate filter row HTML with proper classes (no duplicate IDs)
  function getFilterRowHtml(id) {
    return `
      <div class="inventoryDetails-filter-row row align-items-center g-2" data-id="${id}">
        <div class="col-auto">
          <button type="button" class="inventoryDetails-cross-btn btn btn-sm " title="Remove filter" onclick="removeFilter(${id})">
            &times;
          </button>
        </div>
        <div class="col-md-3 col-6">
          <label class="visually-hidden" for="fieldSelect${id}">Field</label>
          <select id="fieldSelect${id}" class="form-select form-select-sm filterfieldColumnSelect" >
            ${fields.map(opt => `<option value="${opt.value}">${opt.label}</option>`).join('')}
          </select>
        </div>
        <div class="col-md-3 col-6">
          <label class="visually-hidden" for="conditionSelect${id}">Condition</label>
          <select id="conditionSelect${id}" class="form-select form-select-sm filterstaticColumn">
            ${conditions.map(opt => `<option value="${opt.value}">${opt.label}</option>`).join('')}
          </select>
        </div>
        <div class="col-md-3 col-8">
          <label class="visually-hidden" for="valueInput${id}">Value</label>
          <input id="valueInput${id}" type="text" class="form-control form-control-sm customfiltertext" placeholder="Enter value" required>
          <span class="required-msg" style="display:none; color:red; font-size:12px; margin-left:4px;">Required</span>
        </div>
      </div>
    `;
  }
  
  // Remove filter row by id
// Remove filter row by id
function removeFilter(id) {
  const row = document.querySelector(`.inventoryDetails-filter-row[data-id="${id}"]`);
  if (row) {
    row.classList.remove("show");
    setTimeout(() => {
      row.remove();
      checkFilters(); // <-- call after removal
    }, 250);
  } else {
    checkFilters();
  }
}
window.removeFilter = removeFilter;

  // Add filter row on clicking Add Filter button
  addFilterBtn.onclick = function () {
    filterCount++;
    const div = document.createElement('div');
    div.innerHTML = getFilterRowHtml(filterCount);
    const row = div.firstElementChild;
    filtersContainer.appendChild(row);
    requestAnimationFrame(() => row.classList.add("show"));
    checkFilters();
  };
  
  // Show/hide "No Filters applied" text
  function checkFilters() {
    const rows = filtersContainer.querySelectorAll('.inventoryDetails-filter-row');
    const noFiltersTextEl = document.getElementById('inventoryDetails-no-filters-text');
  
    if (rows.length === 0) {
      if (!noFiltersTextEl) {
        // Re-insert the "No Filters applied" div
        filtersContainer.innerHTML = `
          <div class="inventoryDetails-no-filters" id="inventoryDetails-no-filters-text">
            No Filters applied
          </div>
        `;
      } else {
        noFiltersTextEl.style.display = 'block';
      }
    } else {
      if (noFiltersTextEl) noFiltersTextEl.style.display = 'none';
    }
  }
  
  // Fetch initial fields and reset filters when modal opens
  document.querySelector('[data-bs-target="#exampleModal"]').addEventListener('click', async () => {
    fields = await fetchFields();
  
    if (fields.length === 0) {
      fields = [
        { value: 'Name', label: 'Name' },
        { value: 'Type', label: 'Type' },
        { value: 'Code', label: 'Code' }
      ];
    }
  
    filtersContainer.innerHTML = '<div class="inventoryDetails-no-filters" id="inventoryDetails-no-filters-text">No Filters applied</div>';
    filterCount = 0;
    checkFilters();
    renderFilters();
  });
  
  // Consolidated API fetch function for reuse
  async function fetchInventoryData({
    page = 1,
    size = 20,
    search = '',
    orderColumn = 'scan_count_num',
    orderDir = 'asc',
    filters = []
  } = {}) {
    const body = {
      action: "getAllInvScheduleDashboardForDetails",
      startDate,
      endDate,
      companyID,
      page,
      size,
      search,
      orderColumn,
      orderDir,
      filters
    };
  
    try {
      const response = await fetch(restUrl, {
        method: "POST",
        headers: { "Content-Type": "application/json" },
        body: JSON.stringify(body)
      });
      return await response.json();
      console.log("response",response);
      
    } catch (error) {
      console.error("Error fetching inventory data:", error);
      return { data: [], recordsTotal: 0, recordsFiltered: 0 };
    }
  }
  
  // Initialize your DataTable with ajax using fetchInventoryData
  document.addEventListener("DOMContentLoaded", () => {
    const tableElement = document.getElementById("inventoryTable");
    if (!tableElement) return;
  
    let currentTable = new DataTable(tableElement, {
      processing: true,
      serverSide: true,
      searching: false,
      paging: true,
      ajax: async (data, callback) => {
        const page = Math.floor(data.start / data.length) + 1;
        let orderColumn = "scan_count_num";
        let orderDir = "desc";
  
        if (data.order && data.order.length > 0) {
          const order = data.order[0];
          if (order && data.columns[order.column]) {
            orderColumn = data.columns[order.column].data || orderColumn;
            orderDir = order.dir || orderDir;
          }
        }
  
        const json = await fetchInventoryData({
            page,
            size: data.length,
            search: data.search.value,
            orderColumn,
            orderDir,
            filters: currentFilters  // <-- use the saved filters here
          });
          
          if (json.data && typeof json.data.length === "number") {
            for (var i = 0; i < json.data.length; i++) {
                json.data[i].formattedCreateDate = formatDate(json.data[i].create_date);
            }
        }
        
        console.log("json",json);
        
        callback({
          draw: data.draw,
          recordsTotal: json.recordsTotal || 0,
          recordsFiltered: json.recordsFiltered || 0,
          data: json.data || []
        });
      },
      columns: [
        {
          data: "scan_count_num",
          orderable: true,
          render: function(data, type, row) {
            return `<a href="javascript:void(0)" onclick="viewCountScreen('${data}')" class="no-underline" title="View this count">${data}</a>`;

          }
        },        
        { data: "count_name", orderable: true },
        { data: "totalpartsqty", orderable: true },
        { data: "total_scanned_partsqty", orderable: true },
        { data: "total_remaining_parts_count", orderable: true },
        {
          data: "assign_count",
          orderable: true,
          render: function(data, type, row) {
            return `<a href="#" class="assigned-user-link" data-scan-count-num="${row.scan_count_num}" style="font-weight:bold;text-decoration:none;cursor:pointer;">
                      ${data != null ? data : "-"}
                    </a>`;
          }
        },
        
        { data: "formattedCreateDate", orderable: true },
        {
          data: "count_status_description",
          createdCell: function (td, cellData, rowData) {
            let bg = "#D1FADB";
            switch (parseInt(rowData.count_status)) {
              case 2: bg = "#FFFF99"; break;
              case 1: bg = "#B3E0FF"; break;
              case 5: bg = "#FFD9B3"; break;
              case 9: bg = "#D1FADB"; break;
              default: bg = "#D1FADB";
            }
            td.style.background = bg;
            td.style.color = "#000";
            td.style.fontWeight = "500";  // normal weight (not bold)
            td.style.fontSize = "14px";   // example font size
          }
        }
        
      ]
    });
  
    // Filter modal OK button click handler
   
    document.getElementById('filterSubmitdata').addEventListener('click', function() {
      const filterRows = document.querySelectorAll('.inventoryDetails-filter-row');
      const filters = [];
      let invalidFilter = false;
    
      filterRows.forEach(row => {
        const fieldSelect = row.querySelector('.filterfieldColumnSelect');
        const typeSelect = row.querySelector('.filterstaticColumn');
        const valueInput = row.querySelector('.customfiltertext');
        const requiredMsg = row.querySelector('.required-msg');
        const valueVal = valueInput.value.trim();
    
        if (!fieldSelect.value.trim() || !typeSelect.value.trim() || !valueVal) {
          valueInput.classList.add('is-invalid');
          requiredMsg.style.display = 'inline';
          invalidFilter = true;
        } else {
          valueInput.classList.remove('is-invalid');
          requiredMsg.style.display = 'none';
          filters.push({
            field: fieldSelect.value.trim(),
            type: typeSelect.value.trim(),
            value: valueVal
          });
        }
      });
    
      if (invalidFilter) {
        const firstInvalid = document.querySelector('.customfiltertext.is-invalid');
        if (firstInvalid) firstInvalid.focus();
        return;
      }
    
      currentFilters = filters;
      currentTable.ajax.reload();
      const modal = bootstrap.Modal.getInstance(document.getElementById('exampleModal'));
      modal.hide();
    });
    
  });
 
  function renderFilters() {
    filtersContainer.innerHTML = '';
    if (currentFilters.length === 0) {
      filtersContainer.innerHTML = `
        <div class="inventoryDetails-no-filters" id="inventoryDetails-no-filters-text">
          No Filters applied
        </div>
      `;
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
        requestAnimationFrame(() => row.classList.add("show"));
      });
    }
  }
  
// Start Scnned User List code 

$(document).on('click', '.assigned-user-link', async function(e) {
  e.preventDefault();
  const scanCountNum = $(this).data('scan-count-num');
  await loadScanningUserList(scanCountNum);

  const modal = new bootstrap.Modal(document.getElementById('scanningUserModal'));
  modal.show();
});

async function loadScanningUserList(countNum) {
  const tbody = $('#scanningUserTable tbody');
  const emptyMsg = $('#scanningUserEmpty');
  tbody.empty();
  emptyMsg.addClass('d-none').text('');
  $('#scanningUserTable').removeClass('d-none');
  
  // Show loading message/spinner if needed
  emptyMsg.removeClass('d-none').html('<span>Loading...</span>');
  
  try {
    const response = await $.ajax({
      url: $('#rest-url').val(),
      type: "POST",
      dataType: "json",
      contentType: "application/json",
      data: JSON.stringify({
        action: "scanningUserList",
        count_num: countNum
      })
    });
    console.log("scan response",response);
    
    if (response && response.length > 0) {
      emptyMsg.addClass('d-none');
      tbody.empty();
      response.forEach(user => {
        tbody.append(`
          <tr>
            <td>${user.username}</td>
            <td>${user.first_name}</td>
            <td>${user.last_name}</td>
          </tr>
        `);
      });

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
      emptyMsg.removeClass('d-none').text("No users assigned to this count.");
      $('#scanningUserTable').addClass('d-none');
    }
  } catch (error) {
    emptyMsg.removeClass('d-none').text("Failed to load users.");
    $('#scanningUserTable').addClass('d-none');
    console.error(error);
  }
}

  // End Scanned User List Code
  // document.querySelector('[data-bs-target="#exampleModal"]').addEventListener('click', async () => {
  
  // });
  