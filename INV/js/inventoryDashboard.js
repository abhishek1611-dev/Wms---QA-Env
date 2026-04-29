const HomeDirurl = $('#HomeDir').val();
const wmsInv = $("#wmsInv").val();
const groupId = document.getElementById("groupId")?.value;
const spriv_thru = document.getElementById("spriv_thru")?.value;
const groupIdNum = Number(groupId);
const sprivThruNum = Number(spriv_thru);

// ── Module-level state (read by DataTables ajax on every request) ─────────────
var start = moment().subtract(1, "days");
var end = moment();
var statusFilter = "";   // e.g. "2,3,4"  — empty = no filter

// ── Helper: viewCount / viewCountScreen ──────────────────────────────────────
function viewCount(countID, scan_count_num) {
  window.location = HomeDirurl + "/INV/inventory_schedule.php?scad_id=" + countID + "&count_num=" + scan_count_num;
}
function viewCountScreen(scan_count_num) {
  window.location = `${HomeDirurl}/INV/review_count.php?count_num=${scan_count_num}&viewOnly=d-none`;
}

// ── Date-range localStorage helpers ──────────────────────────────────────────
function saveDateRangeToLocalStorage(s, e) {
  localStorage.setItem('dashboardDateRange', JSON.stringify({
    start: s.format("YYYY-MM-DD"), end: e.format("YYYY-MM-DD")
  }));
}
function loadDateRangeFromLocalStorage() {
  try {
    const d = localStorage.getItem('dashboardDateRange');
    if (!d) return null;
    const { start: s, end: e } = JSON.parse(d);
    return { start: moment(s, "YYYY-MM-DD"), end: moment(e, "YYYY-MM-DD") };
  } catch (err) { return null; }
}
function clearDateRangeFromLocalStorage() {
  localStorage.removeItem('dashboardDateRange');
}

// ── Restore saved range (or default) ─────────────────────────────────────────
const storedRange = loadDateRangeFromLocalStorage();
if (storedRange) { start = storedRange.start; end = storedRange.end; }

// ── DataTable — server-side mode ──────────────────────────────────────────────
var table = $('#inventoryTable').DataTable({
  serverSide: true,
  processing: true,
  ajax: function (dtData, callback) {
    // Convert DataTables start/length → page number
    var page = Math.floor(dtData.start / dtData.length) + 1;

    // Safely extract sort column + direction BEFORE JSON.stringify
    // (dtData.order can be undefined in some DT versions and gets silently dropped)
    var orderCol = (dtData.order && dtData.order[0] !== undefined) ? dtData.order[0].column : 1;
    var orderDir = (dtData.order && dtData.order[0] !== undefined) ? dtData.order[0].dir : 'desc';

    $.ajax({
      url: $('#rest-url').val(),
      type: "POST",
      contentType: "application/json",
      dataType: "json",
      data: JSON.stringify({
        action: "getAllInvScheduleDashboard",
        startDate: start.format("YYYY-MM-DD"),
        endDate: end.format("YYYY-MM-DD"),
        companyID: $("#companyid").val(),
        page: page,
        limit: dtData.length,
        draw: dtData.draw,
        search: dtData.search.value,
        orderCol: orderCol,   // plain integer  e.g. 1
        orderDir: orderDir,   // plain string   'asc' | 'desc'
        statusFilter: statusFilter
      }),
      success: function (resp) {
        // Update dashboard cards with FULL-range counts (not just this page)
        fetchCountStatus(resp.statusCounts || {});

        callback({
          draw: resp.draw,
          recordsTotal: resp.recordsTotal || 0,
          recordsFiltered: resp.recordsFiltered || 0,
          data: resp.data || []
        });
      },
      error: function () {
        console.error("Error fetching dashboard data");
        callback({ draw: dtData.draw, recordsTotal: 0, recordsFiltered: 0, data: [] });
      }
    });
  },

  // ── Column definitions (replaces manual row.add) ──────────────────────────
  columns: [
    {
      data: null, orderable: false,
      render: function (data, type, row) {
        var safeRow = JSON.stringify(row).replace(/'/g, "&#39;");
        var viewBtn = '<a class="mx-2" onClick="viewCountScreen(' + row.scan_count_num + ')">'
          + '<img src="' + HomeDirurl + '/INV/images/view.png" style="width:25px;height:25px"/></a>';
        var approvBtn = (row.count_status == 0)
          ? '<a class="mx-2" onClick=\'reviewOrApproveCount(' + safeRow + ')\'>'
          + '<img src="' + HomeDirurl + '/INV/images/checkmark.png" style="width:25px;height:25px"/></a>'
          : '';
        return viewBtn + approvBtn;
      }
    },
    {
      data: 'scan_count_num',
      render: function (d) { return '<span style="text-align:right;display:block;">' + d + '</span>'; }
    },
    {
      data: null,
      render: function (d, t, row) { return row.count_name + ' ' + row.count_type_description + ' count'; }
    },
    {
      data: 'totalpartsqty',
      render: function (d) { return '<span style="text-align:right;display:block;">' + (d || 0) + '</span>'; }
    },
    {
      data: 'total_scanned_partsqty',
      render: function (d) { return '<span style="text-align:right;display:block;">' + (d || 0) + '</span>'; }
    },
    {
      data: 'total_remaining_parts_count',
      render: function (d) { return '<span style="text-align:right;display:block;">' + (d || 0) + '</span>'; }
    },
    {
      data: null,
      render: function (d, t, row) {
        return '<span class="btn ' + getStatusClass(row.count_status) + ' btn-sm">'
          + row.count_status_description + '</span>';
      }
    },
    {
      data: 'total_discrepancy',
      render: function (d) { return '<span style="text-align:right;display:block;">' + (d || 0) + '</span>'; }
    },
    {
      data: 'total_discrepancy_line_item',
      render: function (d) { return '<span style="text-align:right;display:block;">' + (d || 0) + '</span>'; }
    },
    {
      data: null,
      render: function (d, t, row) {
        return '<a href="#" class="assigned-user-link" data-scan-count-num="' + row.scan_count_num
          + '" style="text-decoration:underline;cursor:pointer;">' + (row.assign_count || '-') + '</a>';
      }
    },
    {
      data: 'create_date',
      render: function (d) { return formatDate(d); }
    },
    {
      data: 'due_date',
      render: function (d, t, row) {
        var cls = row.due_date_passed == 1 ? 'bg-danger' : '';
        return '<span class="' + cls + '">' + formatDate(d) + '</span>';
      }
    }
  ],

  paging: true,
  searching: true,
  ordering: true,
  lengthMenu: [5, 10, 25, 50, 100],
  pageLength: 10,
  order: [[1, "desc"]],
  layout: {
    topEnd: {
      buttons: [
        {
          extend: "pdfHtml5", text: "Export to PDF", title: "Inventory Count Report",
          orientation: "portrait", pageSize: "A4", className: "d-none"
        },
        {
          extend: "excelHtml5", text: "Export to Excel", title: "Inventory Count Report",
          className: "d-none"
        }
      ]
    }
  }
});

// ── Helper functions ──────────────────────────────────────────────────────────
function formatDate(dateString) {
  var d = new Date(dateString);
  var m = ("0" + (d.getMonth() + 1)).slice(-2);
  var dy = ("0" + d.getDate()).slice(-2);
  var y = String(d.getFullYear()).slice(-2);
  return m + "/" + dy + "/" + y;
}

function getStatusClass(status) {
  if ([0, 1, "0", "1"].includes(status)) return "btn-custom-upcoming";
  if ([2, 3, 4, "2", "3", "4"].includes(status)) return "btn-custom-progress";
  if (status == 5 || status == "5") return "btn-custom-recount";
  if (status == 8 || status == "8") return "btn-custom-error";
  if (status == 9 || status == "9") return "btn-custom-complete";
  return "btn-custom-unknown";
}

function fetchCountStatus(counts) {
  var progressCount = (counts[2] || 0) + (counts[3] || 0) + (counts[4] || 0);
  var upcoming = (counts[0] || 0) + (counts[1] || 0);
  var total = Object.values(counts).reduce(function (a, b) { return a + b; }, 0);

  $(".filterCard-progress   .card-value").text(progressCount);
  $(".filterCard-recount    .card-value").text(counts[5] || 0);
  $(".filterCard-error      .card-value").text(counts[8] || 0);
  $(".filterCard-upcoming   .card-value").text(upcoming);
  $(".filterCard-complete   .card-value").text(counts[9] || 0);
  $(".filterCard-total-count .card-value").text(total);
}

// ── Document ready ─────────────────────────────────────────────────────────────
$(document).ready(function () {

  // Search box → triggers server-side search
  $("#search-box").on("keyup", function () {
    table.search(this.value).draw();
  });

  // ── fetchData (shared for modals) ──────────────────────────────────────────
  async function fetchData(body) {
    const res = await fetch($("#rest-url").val(), {
      method: "POST",
      headers: { "Content-Type": "application/json" },
      body: JSON.stringify(body)
    });
    return await res.json();
  }

  // ── Assign-user modal ──────────────────────────────────────────────────────
  var dtUserTable;
  var selectedRows = [];
  var currentCountNum = null;

  const Toast1 = Swal.mixin({
    toast: true, position: 'top',
    showConfirmButton: false, timer: 3000, timerProgressBar: true
  });

  async function loadUserTable(countNum) {
    try {
      if ($.fn.DataTable.isDataTable('#userDataTable')) {
        $('#userDataTable').DataTable().clear().destroy();
        $('#userDataTable tbody').empty();
      }
      const usersData = await fetchData({
        action: "fetch_WEBUSERS", count_num: countNum,
        priv: sprivThruNum, group: groupIdNum
      });
      const dataArray = Array.isArray(usersData) ? usersData : Object.values(usersData || []);
      selectedRows = [];

      dtUserTable = $('#userDataTable').DataTable({
        data: dataArray,
        columns: [
          {
            data: null, orderable: false, className: 'dt-center',
            render: function (data, type, row, meta) {
              const checked = row.assigned == 1 ? 'checked' : '';
              return `<input type="checkbox" class="row-checkbox"
                data-user-id="${row.user_id}" data-row-index="${meta.row}" ${checked}>`;
            }
          },
          { data: "username" },
          { data: "first_name" },
          { data: "last_name" }
        ],
        pageLength: 5,
        lengthMenu: [[5, 10, 25, 50, 100], [5, 10, 25, 50, 100]],
        destroy: true,
        drawCallback: function () { $('#selectAllHeader').prop('checked', false); }
      });

      dataArray.forEach(u => { if (u.assigned == 1) selectedRows.push(u); });

      const anyAssigned = dataArray.some(u => u.assigned == 1);
      $('#assignStatus').text(anyAssigned ? 'Assigned to - Checked Below' : 'Assigned to - All Users');

      $('#userDataTable tbody')
        .off('change', '.row-checkbox')
        .on('change', '.row-checkbox', function () {
          const userId = Number($(this).attr('data-user-id'));
          const rowIdx = Number($(this).attr('data-row-index'));
          const rowDat = dtUserTable.row(rowIdx).data();
          const idx = selectedRows.findIndex(r => Number(r.user_id) === userId);
          if (this.checked && idx === -1) selectedRows.push(rowDat);
          else if (!this.checked && idx !== -1) selectedRows.splice(idx, 1);
        });

      $('#selectAllHeader').off('change').on('change', function () {
        const isChecked = this.checked;
        $('#userDataTable tbody .row-checkbox').prop('checked', isChecked).trigger('change');
        selectedRows = isChecked ? dtUserTable.rows().data().toArray() : [];
      });

    } catch (err) {
      console.error("Error loading user table:", err);
      alert("Failed to load user data.");
    }
  }

  $('#AssigntableModal').on('hidden.bs.modal', function () { selectedRows = []; });

  $('#submitSelected').on('click', async function () {
    if (selectedRows.length === 0) {
      if (!confirm('No users selected. This will assign all users. Continue?')) {
        setTimeout(() => location.reload(), 1000); return;
      }
    }
    const result = await Swal.fire({
      title: "Assign User Confirmation?",
      html: "Are you sure you want to assign the selected <b>users for this count?</b>",
      icon: "question", position: "top", showCancelButton: true,
      confirmButtonColor: "#3085d6", cancelButtonColor: "#d33",
      cancelButtonText: "Cancel", confirmButtonText: "Ok", reverseButtons: true,
      customClass: { popup: 'small-swal' }
    });
    if (!result.isConfirmed) { setTimeout(() => location.reload(), 1000); return; }

    const enrichedUsers = selectedRows.map(u => ({ user_id: u.user_id, username: u.username }));
    try {
      const response = await fetchData({
        action: "InsertAssignUser",
        company: $("#companyid").val(), count_num: currentCountNum, users: enrichedUsers
      });
      if (response && response.success) {
        $('#AssigntableModal').modal('hide');
        $('.modal-backdrop').remove();
        $('body').removeClass('modal-open');
        Toast1.fire({ icon: "success", title: "Selected users assigned successfully", position: 'center' });
        setTimeout(() => location.reload(), 1000);
      } else {
        Swal.fire({ title: "Error", text: response?.message || 'Unknown error', icon: "error" });
      }
    } catch (error) {
      Swal.fire({
        title: "Error", text: "Failed to assign users.", icon: "error",
        position: "top", customClass: { popup: 'small-swal' }
      });
    }
  });

  // ── updateStatusOfCount ────────────────────────────────────────────────────
  async function updateStatusOfCount(rowData) {
    await $.ajax({
      url: $('#rest-url').val(), type: "POST",
      dataType: "text", contentType: "application/json",
      data: JSON.stringify({
        action: "updateStatusOfCount",
        scan_count_num: rowData.scan_count_num, count_status: 1
      })
    });
  }

  // ── reviewOrApproveCount ───────────────────────────────────────────────────
  window.reviewOrApproveCount = async function (rowData) {
    if (rowData.count_status == 0) {
      const result = await Swal.fire({
        title: "Approve Confirmation?",
        html: "Are you sure you want to approve this <b>Count?</b>",
        icon: "question", position: "center", showCancelButton: true,
        confirmButtonColor: "#3085d6", cancelButtonColor: "#d33",
        cancelButtonText: "Cancel", confirmButtonText: "Ok", reverseButtons: true
      });
      if (result.isConfirmed) {
        await updateStatusOfCount(rowData);
        currentCountNum = rowData.scan_count_num;
        Swal.fire({
          title: "Approved!", text: "Count Approved Successfully",
          icon: "success", position: "center"
        }).then(async () => {
          await loadUserTable(currentCountNum);
          $("#AssigntableModal").modal("show");
                      table.ajax.reload(null, false); // reload keeping current page
                    });
      }
    } else {
      window.location = HomeDirurl + "/INV/review_count.php?count_num=" + rowData.scan_count_num;
    }
  };

  // ── Date-range picker ──────────────────────────────────────────────────────
  $("#daterangeselector").daterangepicker({
    startDate: start, endDate: end,
    ranges: {
      "Today": [moment(), moment()],
      "Yesterday": [moment().subtract(1, "days"), moment().subtract(1, "days")],
      "Last 7 Days": [moment().subtract(6, "days"), moment()],
      "Last 30 Days": [moment().subtract(29, "days"), moment()]
    }
  }, function (s, e) {
    start = s; end = e;
    saveDateRangeToLocalStorage(s, e);
    $("#daterangeselector").val(s.format("MMMM D, YYYY") + " - " + e.format("MMMM D, YYYY"));
    statusFilter = "";  // clear any card filter when date changes
    table.ajax.reload();
  });

  $("#daterangeselector").val(start.format("MMMM D, YYYY") + " - " + end.format("MMMM D, YYYY"));

  $("#clearfilter").on("click", function () {
    clearDateRangeFromLocalStorage();
    start = moment().subtract(1, "days");
    end = moment();
    statusFilter = "";
    $("#daterangeselector").data('daterangepicker').setStartDate(start);
    $("#daterangeselector").data('daterangepicker').setEndDate(end);
    $("#daterangeselector").val(start.format("MMMM D, YYYY") + " - " + end.format("MMMM D, YYYY"));
    table.ajax.reload();
  });

  // ── Dashboard card filters ─────────────────────────────────────────────────
  function applyStatusFilter(filter) {
    statusFilter = filter;
    table.search("").draw();  // reset text search, reload table
  }
  $(".filterCard-progress").on("click", function () { applyStatusFilter("2,3,4"); });
  $(".filterCard-upcoming").on("click", function () { applyStatusFilter("0,1"); });
  $(".filterCard-recount").on("click", function () { applyStatusFilter("5"); });
  $(".filterCard-error").on("click", function () { applyStatusFilter("8"); });
  $(".filterCard-complete").on("click", function () { applyStatusFilter("9"); });
  $(".filterCard-total-count").on("click", function () { applyStatusFilter(""); });

  // ── Export buttons ─────────────────────────────────────────────────────────
  $("#btn-generatePdf").on("click", function (e) { e.preventDefault(); table.button(0).trigger(); });
  $("#btn-generateExcel").on("click", function (e) { e.preventDefault(); table.button(1).trigger(); });

  // ── Search-filter (in-table search goes to server) ─────────────────────────
  $("#searchfilter").on("click", function () { table.ajax.reload(); });

  // ── Scanning user list modal ───────────────────────────────────────────────
  $('#inventoryTable').off('click', '.assigned-user-link')
    .on('click', '.assigned-user-link', async function (e) {
      e.preventDefault();
      await loadScanningUserList($(this).data('scan-count-num'));
      new bootstrap.Modal(document.getElementById('scanningUserModal')).show();
    });

  async function loadScanningUserList(countNum) {
    try {
      $('#scanningUserLoading').show();
      $('#scanningUserEmpty').addClass('d-none').text("");
      $('#scanningUserTable tbody').empty();

      if ($.fn.DataTable.isDataTable('#scanningUserTable')) {
        $('#scanningUserTable').DataTable().clear().destroy();
      }

      const response = await $.ajax({
        url: $('#rest-url').val(), type: "POST",
        dataType: "json", contentType: "application/json",
        data: JSON.stringify({ action: "scanningUserList", count_num: countNum })
      });

      $('#scanningUserLoading').hide();

      if (response && response.length > 0) {
        $('#scanningUserEmpty').addClass('d-none');
        const tbody = $('#scanningUserTable tbody');
        response.forEach(u => {
          tbody.append(`<tr><td>${u.username}</td><td>${u.first_name}</td><td>${u.last_name}</td></tr>`);
        });
        $('#scanningUserTable').DataTable({
          paging: true, searching: true, ordering: true,
          lengthMenu: [5, 10, 25, 50], pageLength: 5, destroy: true
        });
      } else {
        $('#scanningUserEmpty').removeClass('d-none').text("No users have scanned this count yet.");
      }
    } catch (err) {
      $('#scanningUserLoading').hide();
      $('#scanningUserEmpty').removeClass('d-none').text("Error loading users.");
      console.error("Failed to load scanning user list", err);
    }
  }

}); // end document.ready