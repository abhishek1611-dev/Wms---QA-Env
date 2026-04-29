// PickingDetailsList.js
// Robust DataTables + Filters implementation for Inventory / Picking Details
// Corrected to map API response structure properly

// Utilities
function goBack() {
  window.history.back();
}

document.addEventListener("DOMContentLoaded", () => {
  // === DOM elements (safe reads) ===
  const HomeDirurlEl = document.getElementById("HomeDirurl");
  const restUrlEl = document.getElementById("rest-url");
  const companyIDE = document.getElementById("wmsDefComp");
  const orderNumEl = document.getElementById("order_id");

  const restUrl = restUrlEl ? restUrlEl.value : "";
  const companyID = companyIDE ? companyIDE.value : "";
  const orderNum = orderNumEl ? orderNumEl.value : "";

  if (!restUrl) {
    console.error("PickingDetailsList: rest-url element not found or empty. Check your page markup.");
  }

  // === Filter UI elements ===
  const filtersContainer = document.getElementById("inventoryDetails-filters-container");
  const addFilterBtn = document.getElementById("inventoryDetails-add-filter-btn");
  const filterSubmitBtn = document.getElementById("filterSubmitdata");

  // state
  let fields = [];
  let currentFilters = [];
  let filterCount = 0;

  // === Server field order (used for sending sort/filter to server) ===
  const serverFieldOrder = [
    "whse_loc",
    "part_number",
    "qty_ord",
    "qty2Pick",
    "qtyPicked"
  ];

  // Mapping for DataTables display
  const displayFieldOrder = [
    "whse_loc",
    "part_number_display",
    "qty_ord",
    "qty2Pick",
    "qtyPicked"
  ];

  const fieldMap = {
    whse_loc: "Bin",
    part_number: "Part #",
    qty_ord: "Ordered",
    qty2Pick: "2Pick",
    qtyPicked: "Picked"
  };

  // Conditions for filter UI
  const conditions = [
    { value: "contains", label: "Contains" },
    { value: "equals", label: "Equals" },
    { value: "startswith", label: "Begins With" },
    { value: "endswith", label: "Ends With" }
  ];

  // Initialize fields (for select options)
  function fetchFields() {
    return serverFieldOrder.map(k => ({ value: k, label: fieldMap[k] || k }));
  }

  // Build filter row html (returns element)
  function getFilterRowHtml(id, selectedField = "", selectedType = "", selectedValue = "") {
    const fieldsOptions = fields
      .map(f => `<option value="${f.value}"${f.value === selectedField ? " selected" : ""}>${f.label}</option>`)
      .join("");

    const conditionsOptions = conditions
      .map(c => `<option value="${c.value}"${c.value === selectedType ? " selected" : ""}>${c.label}</option>`)
      .join("");

    const wrapper = document.createElement("div");
    wrapper.className = "inventoryDetails-filter-row row g-2 align-items-center mb-2";
    wrapper.setAttribute("data-id", id);
    wrapper.innerHTML = `
      <div class="col-auto">
        <button type="button" class="btn btn-md  remove-filter-btn" title="Remove filter">&times;</button>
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
    `;

    // set selects to desired values
    wrapper.querySelector(".filterfieldColumnSelect").value = selectedField || fields[0].value;
    wrapper.querySelector(".filterstaticColumn").value = selectedType || "contains";

    // remove handler
    wrapper.querySelector(".remove-filter-btn").addEventListener("click", () => {
      wrapper.remove();
      checkFilters();
    });

    return wrapper;
  }

  // Check filters UI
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

  // Render currentFilters into modal
  function renderFilters() {
    filtersContainer.innerHTML = "";
    if (!currentFilters || currentFilters.length === 0) {
      filtersContainer.innerHTML = `<div class="inventoryDetails-no-filters" id="inventoryDetails-no-filters-text">No Filters applied</div>`;
      filterCount = 0;
    } else {
      currentFilters.forEach((filter, idx) => {
        filterCount = idx + 1;
        const rowEl = getFilterRowHtml(filterCount, filter.field, filter.type, filter.value);
        filtersContainer.appendChild(rowEl);
      });
    }
    checkFilters();
  }

  // Add filter button
  addFilterBtn && addFilterBtn.addEventListener("click", async () => {
    if (!fields || fields.length === 0) {
      fields = fetchFields();
      if (fields.length === 0) {
        alert("No filter fields available.");
        return;
      }
    }
    filterCount++;
    const newRow = getFilterRowHtml(filterCount, fields[0].value, "contains", "");
    const noFiltersTextEl = document.getElementById("inventoryDetails-no-filters-text");
    if (noFiltersTextEl) noFiltersTextEl.remove();
    filtersContainer.appendChild(newRow);
    checkFilters();
  });

  // OK button -> collect filters and reload table
  filterSubmitBtn && filterSubmitBtn.addEventListener("click", () => {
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

    // reload DataTable (if exists)
    const table = $("#inventoryTable").DataTable();
    if (table) {
      table.ajax.reload(null, false);
    }

    // hide modal safely
    try {
      const modalInstance = bootstrap.Modal.getInstance(document.getElementById("exampleModal"));
      if (modalInstance) modalInstance.hide();
    } catch (e) {
      // ignore
    }
  });

  // === Data fetching to server ===
  // === Data fetching to server ===
async function fetchInventoryData({ page, size, search, orderColumn, orderDir, draw }) {
  if (!restUrl) {
    return {
      draw: draw || 0,
      recordsTotal: 0,
      recordsFiltered: 0,
      data: []
    };
  } 

  const body = {
    action: "fetchOrderDashboard",
    page,
    size,
    search,
    orderColumn,
    orderDir,
    company: companyID,
    filters: currentFilters,
    scaninput: orderNum,
    process: "PACK"
  };

  try {
    const resp = await fetch(restUrl, {
      method: "POST",
      credentials: "include",
      headers: { "Content-Type": "application/json" },
      body: JSON.stringify(body)
    });

    if (!resp.ok) {
      console.error("fetchInventoryData: server responded with status", resp.status, resp.statusText);
      return {
        draw: draw || 0,
        recordsTotal: 0,
        recordsFiltered: 0,
        data: []
      };
    }

    const json = await resp.json();
    console.log("API Response:", json);
    return json;

  } catch (err) {
    console.error("fetchInventoryData: network/fetch error", err);
    return {
      draw: draw || 0,
      recordsTotal: 0,
      recordsFiltered: 0,
      data: []
    };
  }
}

  // Helper: normalize server data into array of rows with expected display keys
  function normalizeServerRows(json) {
    let rows = [];
    
    if (!json) {
      console.log("No JSON data received");
      return rows;
    }

    console.log("Normalizing data:", json);

    // Check if Items exists and is an object
    if (json.Items && typeof json.Items === "object") {
      // Convert Items object to array
      const itemsArray = Object.values(json.Items);
      
      rows = itemsArray.map(item => {
        // Combine p_l and part_number for display (p_l first)
        const partNumberDisplay = item.p_l && item.part_number
          ? `${item.p_l},${item.part_number}`
          : (item.p_l || item.part_number || "");

        return {
          whse_loc: item.whse_loc || "",
          part_number_display: partNumberDisplay,
          qty_ord: item.qty_ord != null ? item.qty_ord : 0,
          qty2Pick: item.qty2Pick != null ? item.qty2Pick : 0,
          qtyPicked: item.qtyPicked != null ? item.qtyPicked : 0
        };
      });

    } else if (json.data) {
      // Fallback: check if data property exists
      if (json.data && Object.prototype.toString.call(json.data) === "[object Array]") {
        rows = json.data.map(item => ({
          whse_loc: item.whse_loc || "",
          part_number_display: item.p_l && item.part_number
            ? item.p_l + "," + item.part_number
            : (item.p_l || item.part_number || ""),
          qty_ord: item.qty_ord != null ? item.qty_ord : 0,
          qty2Pick: item.qty2Pick != null ? item.qty2Pick : 0,
          qtyPicked: item.qtyPicked != null ? item.qtyPicked : 0
        }));
      }
    }

    console.log("Normalized rows:", rows);
    return rows;
  }

  // === Initialize filter UI fields and DataTable ===
  fields = fetchFields();
  renderFilters();

  // Build DataTable columns (use safe display keys)
  const columns = displayFieldOrder.map((key, idx) => {
    const serverKey = serverFieldOrder[idx];
    return {
      data: key,
      title: fieldMap[serverKey] || serverKey,
      defaultContent: ""
    };
  });

  // Initialize DataTable
  const dt = $("#inventoryTable").DataTable({
    processing: true,
    serverSide: true,
    searching: false,
    ajax: async (data, callback) => {
      const page = Math.floor(data.start / data.length) + 1;
      const order = data.order && data.order.length ? data.order[0] : { column: 0, dir: "asc" };

      const orderColumn = serverFieldOrder[order.column] || serverFieldOrder[0];
      const orderDir = order.dir || "asc";

      try {
        const json = await fetchInventoryData({
          page,
          size: data.length,
          search: data.search?.value || "",
          orderColumn,
          orderDir,
          draw: data.draw
        });

        // Normalize rows for display
        const normalizedRows = normalizeServerRows(json);

        // Use the number of items as total count
        const totalRecords = normalizedRows.length;

        callback({
          draw: json.draw || data.draw || 0,
          recordsTotal: json.recordsTotal || 0,
          recordsFiltered: json.recordsFiltered || 0,
          data: normalizedRows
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
    columns: columns,
    order: [[0, "asc"]],
    language: {
      processing: "Loading data...",
      emptyTable: "No data available",
      zeroRecords: "No matching records found"
    },
    lengthMenu: [10, 25, 50, 100]
  });

  // Expose table on window for debugging (optional)
  window._invTable = dt;
});