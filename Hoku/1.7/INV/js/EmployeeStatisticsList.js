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
    "job_type",
    "total_time",
    "total_items",
    "qty",
    "item_scanned",
    "qty_scanned",
    "errors",
    "errors_found"
  ];
  
  const fieldMap = {
    job_type: "Job Type",
    total_time: "Total Time (hrs)",
    total_items: "Total Items",
    qty: "Qty",
    item_scanned: "Items Scanned",
    qty_scanned: "Qty Scanned",
    errors: "Errors",
    errors_found: "Errors Found"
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
    const fieldsOptions = fields
      .map(f => `<option value="${f.value}"${f.value === selectedField ? " selected" : ""}>${f.label}</option>`)
      .join("");
  
    const conditionsOptions = conditions
      .map(c => `<option value="${c.value}"${c.value === selectedType ? " selected" : ""}>${c.label}</option>`)
      .join("");
  
    return `
      <div class="inventoryDetails-filter-row row g-2 align-items-center mb-2" data-id="${id}">
        <div class="col-auto">
          <button type="button" class="btn btn-md " title="Remove filter" onclick="removeFilter(${id})">&times;</button>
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
    $("#inventoryTable").DataTable().draw(false);
    const modalInstance = bootstrap.Modal.getInstance(document.getElementById("exampleModal"));
    if (modalInstance) modalInstance.hide();
  });
  
  // ===============================
  // Static data for display
  // ===============================
  const staticData = [
    {
      job_type: "PIC",
      total_time: 2.5,
      total_items: 100,
      qty: 80,
      item_scanned: 75,
      qty_scanned: 60,
      errors: 0,
      errors_found: 0
    },
    {
      job_type: "RCV",
      total_time: 1.2,
      total_items: 50,
      qty: 45,
      item_scanned: 40,
      qty_scanned: 38,
      errors: 0,
      errors_found: 0
    }
  ];
  
  // Optional mapping for job_type display
  const paudTypeMap = {
    "PIC": "Pick/Pack",
    "RCV": "Receiving",
    "MOV": "Move",
    "ADJ": "Adjust",
    "INV": "Inventory Counts"
  };
  
  // ===============================
  // Initialize DataTable with static data
  // ===============================
  $(document).ready(() => {
    fields = fieldOrder.map(f => ({ value: f, label: fieldMap[f] || f }));
    renderFilters();
  
    $("#inventoryTable").DataTable({
      data: staticData,
      columns: fieldOrder.map(f => {
        if (f === "job_type") {
          return {
            data: f,
            title: fieldMap[f] || f,
            defaultContent: "",
            render: function(data, type, row) {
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
      pageLength: 10,
      searching: false,
      processing: false,
      serverSide: false,
      order: [[0, "asc"]],
      language: {
        processing: "Loading data...",
        emptyTable: "No data available",
        zeroRecords: "No matching records found"
      }
    });
  });
  