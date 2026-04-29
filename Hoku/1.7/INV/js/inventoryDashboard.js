const HomeDirurl = $('#HomeDir').val();
// console.log("HomeDirurl1", HomeDirurl);
const wmsInv = $("#wmsInv").val();
// console.log("wmsInv", wmsInv);
const groupId = document.getElementById("groupId")?.value; // string
const spriv_thru = document.getElementById("spriv_thru")?.value; // string

// If you want numbers:
const groupIdNum = Number(groupId);
const sprivThruNum = Number(spriv_thru);

// console.log("groupId", groupId, "spriv_thru", spriv_thru);

function viewCount(countID, scan_count_num, from, to) {

  window.location = HomeDirurl + "/INV/inventory_schedule.php?scad_id=" + countID + "&count_num=" + scan_count_num;

}

function saveDateRangeToLocalStorage(start, end) {
  const value = {
    start: start.format("YYYY-MM-DD"),
    end: end.format("YYYY-MM-DD")
  };
  localStorage.setItem('dashboardDateRange', JSON.stringify(value));
  // Log the value after setting
  // console.log("Set localStorage dashboardDateRange:", localStorage.getItem('dashboardDateRange'));
}

function loadDateRangeFromLocalStorage() {
  const data = localStorage.getItem('dashboardDateRange');
  if (data) {
    try {
      const { start, end } = JSON.parse(data);
      return {
        start: moment(start, "YYYY-MM-DD"),
        end: moment(end, "YYYY-MM-DD")
      };
    } catch (e) {
      return null;
    }
  }
  return null;
}

function clearDateRangeFromLocalStorage() {
  localStorage.removeItem('dashboardDateRange');
  // console.log("Cleared localStorage dashboardDateRange");
}

function viewCountScreen(scan_count_num) {
  window.location = `${HomeDirurl}/INV/review_count.php?count_num=${scan_count_num}&viewOnly=d-none`;
}
var table = new DataTable("#inventoryTable", {  
  layout: { 
    topEnd: {
      buttons: [
        { 
          extend: "pdfHtml5",
          text: "Export to PDF",
          title: "Inventory Count Report",
          orientation: "portrait",
          pageSize: "A4",
          className: "d-none"
        },
        {
          extend: "excelHtml5",
          text: "Export to Excel",
          title: "Inventory Count Report",
          className: "d-none"
        }
      ]
    }
  },
  paging: true,
  searching: true,
  ordering: true,
  lengthMenu: [5, 10, 25, 50, 100],
  pageLength: 10,
  order: [[1, "desc"]]
});

// Start Scanning User List 

// End Scanning User List 

$(document).ready(function () {
  $("#search-box").on("keyup", function () {
    table.search(this.value).draw();
  });

  function formatDate(dateString) {
    var date = new Date(dateString);
    var month = ("0" + (date.getMonth() + 1)).slice(-2);
    var day = ("0" + date.getDate()).slice(-2);
    var year = String(date.getFullYear()).slice(-2);
    return month + "/" + day + "/" + year;
  }

  function getCreateByName(usersData) {
    // Ensure usersData is an array
    if (Object.prototype.toString.call(usersData) !== '[object Array]') {
      usersData = Object.values(usersData);
    }

    var totalUsers = usersData.length;
    var assignedUsers = [];
    for (var i = 0; i < totalUsers; i++) {
      if (usersData[i].assigned == 1) {
        assignedUsers.push(usersData[i]);
      }
    }
    var assignedCount = assignedUsers.length;

    if (assignedCount === 0 || assignedCount === totalUsers) {
      return "ALL";
    } else if (assignedCount === 1) {
      var first = assignedUsers[0].first_name || "";
      var last = assignedUsers[0].last_name || "";
      var firstCap = first.charAt(0).toUpperCase() + first.slice(1);
      var lastInitial = last ? (last.charAt(0).toUpperCase()) : "";
      return firstCap + (lastInitial ? " " + lastInitial : "");
    } else {
      return "Multiple";
    }
  }


function getStatusClass(status) {
  if (status == 0 || status == 1 || status == "0" || status == "1") return "btn-custom-upcoming";
  if ([2, 3, 4, "2", "3", "4"].includes(status)) return "btn-custom-progress";
  if (status == 5 || status == "5") return "btn-custom-recount";
  if (status == 8 || status == "8") return "btn-custom-error";
  if (status == 9 || status == "9") return "btn-custom-complete";
  return "btn-custom-unknown";
}



  function fetchInventoryData(startDate, endDate) {
    // console.log("Fetching data for:", startDate, "to", endDate);
    $.ajax({
      url: $('#rest-url').val(),
      type: "POST",
      dataType: "json",
      contentType: "application/json",
      data: JSON.stringify({
        action: "getAllInvScheduleDashboard",
        startDate: startDate,
        endDate: endDate,
        companyID: $("#companyid").val()
      }),

      success: function (data) {
        //console.log("Raw Response Data:", data);

        var countTypeCounts = {};
        if (data && data.length > 0) {
          $.each(data, function (index, item) {

            if (countTypeCounts[item.count_status]) {
              countTypeCounts[item.count_status]++;
            } else {
              countTypeCounts[item.count_status] = 1;
            }
          });
        }

        // console.log("countTypeCounts:", countTypeCounts);
        fetchCountStatus(countTypeCounts);

        table.clear().draw(); // 🟢 Always force clear AND draw
        if (data && data.length > 0) {
          data.forEach(function (item) {
          // format the data
            var formattedCreateDate = formatDate(item.create_date);
            var formattedDueDate = formatDate(item.due_date);
            var dueDateClass = item.due_date_passed == 1 ? "bg-danger" : "";

            var statusClass = getStatusClass(item.count_status);

            var viewButton = '<a id="view-btn-' + item.scan_count_num + '" class="mx-2"  onClick="viewCountScreen(' + item.scan_count_num + ')">' +
              '<img src="' + HomeDirurl + '/INV/images/view.png" style="width:25px;height:25px" alt="View" border="0" title="View this count"/>' +
              '</a>';

            var approveButton = (item.count_status == 0) ?
              '<a id="approve-btn-' + item.scan_count_num + '" class="mx-2" onClick=\'reviewOrApproveCount(' + JSON.stringify(item) + ')\'>'
              + '<img src="' + HomeDirurl + '/INV/images/checkmark.png" style="width:25px;height:25px" alt="Approve" border="0" title="Approve this count"/></a>' : '';

            var buttons = viewButton + " " + approveButton;
            var assignedUserBtn = `<a href="#" class="assigned-user-link" data-scan-count-num="${item.scan_count_num}" style="text-decoration:underline; cursor:pointer;">
            ${item.assign_count || "-"}
          </a>`;

            table.row.add([
              buttons,
              '<span style="text-align: right; display: block;">' + (item.scan_count_num || "-") + '</span>',
              item.count_name + " " + item.count_type_description + " count",
              '<span style="text-align: right; display: block;">' + (item.totalpartsqty || "0") + '</span>',
              '<span style="text-align: right; display: block;">' + (item.total_scanned_partsqty || "0") + '</span>',
              '<span style="text-align: right; display: block;">' + (item.total_remaining_parts_count || "0") + '</span>',
              '<span class="btn ' + statusClass + ' btn-sm">' + item.count_status_description + '</span>',
              assignedUserBtn,
              formattedCreateDate,
              '<span class="' + dueDateClass + '">' + formattedDueDate + '</span>'
            ]);

          });

          table.draw(); // 🟢 Draw after all rows added
        } else {
          // console.log("No data available or data is not an array.");
        }
      },
      error: function (xhr, status, error) {
        // console.error("Error fetching data:", xhr.responseText);
      }
    });
  }

  var dtUserTable;
  var selectedRows = [];
  let currentCountNum = null; // ✅ Declare once globally at the top

  const Toast1 = Swal.mixin({
    toast: true,
    position: 'top',
    showConfirmButton: false,
    timer: 3000,
    timerProgressBar: true,
  });

  // async function fetchData(body) {
  //   const res = await fetch("http://localhost/wms/servers/CreateBatchCount_srv.php", {
  //     method: "POST",
  //     headers: { "Content-Type": "application/json" },
  //     body: JSON.stringify(body),
  //   });
  //   return await res.json();
  // }
  async function fetchData(body) {
    let respose = await fetch($("#rest-url").val(), {
      method: "POST",
      headers: { "Content-Type": "application/json" },
      body: JSON.stringify(body),
    });
    let data = await respose.json();
    return data;
  }
  async function loadUserTable(countNum) {
    try {
      // destroy existing table if present
      if ($.fn.DataTable.isDataTable('#userDataTable')) {
        $('#userDataTable').DataTable().clear().destroy();
        $('#userDataTable tbody').empty();
      }

      const companyID = $("#companyid").val();
      const usersData = await fetchData({
        action: "fetch_WEBUSERS",
        count_num: countNum,
        priv: sprivThruNum,
        group: groupIdNum
      });

      // Normalize to array
      const dataArray = Array.isArray(usersData) ? usersData : Object.values(usersData || []);

      // Reset selectedRows before building table
      selectedRows = [];

      // Build DataTable
      dtUserTable = $('#userDataTable').DataTable({
        data: dataArray,
        columns: [
          {
            data: null,
            orderable: false,
            className: 'dt-center',
            render: function (data, type, row, meta) {
              // create a checkbox with data attributes so we can find the row later
              const checked = row.assigned == 1 ? 'checked' : '';
              return `<input type="checkbox" class="row-checkbox" data-user-id="${row.user_id}" data-row-index="${meta.row}" ${checked}>`;
            }
          },
          { data: "username" },
          { data: "first_name" },
          { data: "last_name" }
        ],
        pageLength: 5,
        lengthMenu: [[5, 10, 25, 50, 100], [5, 10, 25, 50, 100]],
        destroy: true,
        drawCallback: function () {
          // Uncheck the header select-all by default on each draw
          $('#selectAllHeader').prop('checked', false);
        }
      });

      // Populate selectedRows from assigned flag
      dataArray.forEach(user => {
        if (user.assigned == 1) {
          selectedRows.push(user);
        }
      });

      // Set header text status
      const anyAssigned = dataArray.some(user => user.assigned == 1);
      if (anyAssigned) {
        $('#assignStatus').text('Assigned to - Checked Below');
      } else {
        $('#assignStatus').text('Assigned to - All Users');
      }

      // Delegated event: individual row checkbox change
      $('#userDataTable tbody').off('change', '.row-checkbox').on('change', '.row-checkbox', function () {
        const userId = Number($(this).attr('data-user-id'));
        const rowIndex = Number($(this).attr('data-row-index'));
        const rowData = dtUserTable.row(rowIndex).data();

        const existingIndex = selectedRows.findIndex(r => Number(r.user_id) === userId);

        if (this.checked && existingIndex === -1) {
          selectedRows.push(rowData);
        } else if (!this.checked && existingIndex !== -1) {
          selectedRows.splice(existingIndex, 1);
        }
      });

      // Header select-all behaviour
      $('#selectAllHeader').off('change').on('change', function () {
        const isChecked = this.checked;
        // Set all row checkboxes visually
        $('#userDataTable tbody .row-checkbox').prop('checked', isChecked).trigger('change');
        // If checked, selectedRows should contain all rows
        if (isChecked) {
          selectedRows = dtUserTable.rows().data().toArray();
        } else {
          selectedRows = [];
        }
      });

      // Ensure the function resolves after draw (so awaiting it is reliable)
      return Promise.resolve();

    } catch (err) {
      console.error("Error loading user table:", err);
      alert("Failed to load user data.");
      return Promise.reject(err);
    }
  }

  $('#AssigntableModal').on('hidden.bs.modal', function () {
    selectedRows = [];
  });

  $('#submitSelected').on('click', async function () {
    if (selectedRows.length === 0) {
      if (!confirm('No users selected. This will assign all users. Continue?')) {
        return;
      }
    }

    const result = await Swal.fire({
      title: "Assign User Confirmation?",
      html: "Are you sure you want to assign the  selected<b> users for this count??</b><br><br>",

      icon: "question",
      position: "top",
      showCancelButton: true,
      confirmButtonColor: "#3085d6",
      cancelButtonColor: "#d33",
      cancelButtonText: "Cancel",
      confirmButtonText: "Ok",
      reverseButtons: true,
      customClass: {
        popup: 'small-swal'
      }
    });

    if (result.isConfirmed) {
      const enrichedUsers = selectedRows.map(user => ({
        user_id: user.user_id,
        username: user.username
      }));

      const companyID = $("#companyid").val();
      const countNum = currentCountNum; // ✅ Use the global variable correctly

      // console.log("data", enrichedUsers);
      // console.log("companyID", companyID);
      // console.log("countNum", countNum);

      try {
        const response = await fetchData({
          action: "InsertAssignUser",
          company: companyID,
          count_num: countNum,
          users: enrichedUsers
        });
        // console.log("response", response);

        if (response?.success) {
          $('#AssigntableModal').modal('hide');
          $('.modal-backdrop').remove();
          $('body').removeClass('modal-open');

          Toast1.fire({
            icon: "success",
            title: "Selected users assigned successfully",
            position: 'center'
          });

          $("#assign-user-btn").text("Selected users assigned successfully");

          // Optional reload
          setTimeout(() => {
            location.reload();
          }, 1500);

        } else {
          Swal.fire({
            title: "Error",
            text: response?.message || 'Unknown error',
            icon: "error",
          });
        }

      } catch (error) {
        // console.error("Error submitting:", error);
        Swal.fire({
          title: "Error",
          text: "Failed to assign users.",
          position: "top",
          icon: "error",
          customClass: {
            popup: 'small-swal'
          }
        });
      }
    }
  });

  async function updateStatusOfCount(rowData) {
    try {
      const response = await $.ajax({
        url: $('#rest-url').val(),
        type: "POST",
        dataType: "text",
        contentType: "application/json",
        data: JSON.stringify({
          action: "updateStatusOfCount",
          scan_count_num: rowData.scan_count_num,
          count_status: 1
        })
      });
      // console.log("Status update successful:", response);
    } catch (error) {
      // console.error("Error updating status:", error);
    }
  }

  window.reviewOrApproveCount = async function (rowData) {
    // console.log("Selected Row Data:", rowData);

    if (rowData.count_status == 0) {
      const result = await Swal.fire({
        title: "Approve Confirmation?",
        html: "Are you sure you want to approve this <b>Count?</b><br><br>",
        icon: "question",
        position: "center",
        showCancelButton: true,
        confirmButtonColor: "#3085d6",
        cancelButtonColor: "#d33",
        cancelButtonText: "Cancel",
        confirmButtonText: "Ok",
        reverseButtons: true
      });

      if (result.isConfirmed) {
        try {
          await updateStatusOfCount(rowData);
          currentCountNum = rowData.scan_count_num; // ✅ Save globally
          $("#approve-btn-" + rowData.scan_count_num).remove();

          Swal.fire({
            title: "Approved!",
            text: "Count Approved Successfully",
            icon: "success",
            position: "center"
          }).then(async () => {
            await loadUserTable(currentCountNum);
            $("#AssigntableModal").modal("show");
          });

        } catch (error) {
        // console.error("Error updating status:", error);
        }
      }
    } else if (rowData.count_status > 0) {
      window.location = HomeDirurl + "/INV/review_count.php?count_num=" + rowData.scan_count_num;
    }
  };

  function fetchCountStatus(countTypeCounts) {
    var progressCount =
      (countTypeCounts[2] || 0) +
      (countTypeCounts[3] || 0) + 
      (countTypeCounts[4] || 0);
    var totalCount =
      (countTypeCounts[0] || 0) +
      (countTypeCounts[1] || 0) +
      (countTypeCounts[2] || 0) +
      (countTypeCounts[3] || 0) +
      (countTypeCounts[4] || 0) +
      (countTypeCounts[5] || 0) +
      (countTypeCounts[6] || 0) +
      (countTypeCounts[7] || 0) +
      (countTypeCounts[8] || 0) +
      (countTypeCounts[9] || 0);

    var upcoming = (countTypeCounts[0] || 0) + (countTypeCounts[1] || 0);
    // console.log("upcoming", upcoming);

    $(".filterCard-progress .card-value").text(progressCount);
    $(".filterCard-recount .card-value").text(countTypeCounts[5] || 0);
    $(".filterCard-error .card-value").text(countTypeCounts[8] || 0);
    $(".filterCard-upcoming .card-value").text(upcoming);
    $(".filterCard-complete .card-value").text(countTypeCounts[9] || 0); 
    $(".filterCard-total-count .card-value").text(
      totalCount
      // (countTypeCounts[2] || 0) + (countTypeCounts[3] || 0) +
      // (countTypeCounts[4] || 0) + (countTypeCounts[5] || 0) +
      // (countTypeCounts[8] || 0) + (countTypeCounts[9] || 0)
    ); 
  }
  // 1. Load stored range or use default let storedRange = loadDateRangeFromLocalStorage();
  let storedRange = loadDateRangeFromLocalStorage();
  let start = storedRange ? storedRange.start : moment().subtract(1, "days");
  let end = storedRange ? storedRange.end : moment();

  // 2. Initialize daterangepicker
  $("#daterangeselector").daterangepicker({
    startDate: start,
    endDate: end,
    ranges: {
      "Today": [moment(), moment()],
      "Yesterday": [moment().subtract(1, "days"), moment().subtract(1, "days")],
      "Last 7 Days": [moment().subtract(6, "days"), moment()],
      "Last 30 Days": [moment().subtract(29, "days"), moment()]
    }
  }, function (start, end) {
    // Fires on any selection (including presets)
    saveDateRangeToLocalStorage(start, end);
    $("#daterangeselector").val(start.format("MMMM D, YYYY") + " - " + end.format("MMMM D, YYYY"));
    fetchInventoryData(start.format("YYYY-MM-DD"), end.format("YYYY-MM-DD"));
  });

  // 3. Set the input value on page load (so it displays correctly)
  $("#daterangeselector").val(start.format("MMMM D, YYYY") + " - " + end.format("MMMM D, YYYY"));

  // 4. On clear, remove from storage and reset
  $("#clearfilter").on("click", function () {
    clearDateRangeFromLocalStorage();
    let defaultStart = moment().subtract(1, "days");
    let defaultEnd = moment();
    $("#daterangeselector").data('daterangepicker').setStartDate(defaultStart);
    $("#daterangeselector").data('daterangepicker').setEndDate(defaultEnd);
    $("#daterangeselector").val(defaultStart.format("MMMM D, YYYY") + " - " + defaultEnd.format("MMMM D, YYYY"));
    fetchInventoryData(defaultStart.format("YYYY-MM-DD"), defaultEnd.format("YYYY-MM-DD"));
  });

  // 5. Initial fetch
  fetchInventoryData(start.format("YYYY-MM-DD"), end.format("YYYY-MM-DD"));
  function filterColumn(value) {
    table.column(6).search(value, true, false).draw();
  }

  $(".filterCard-progress").on("click", function () {
    //2,3,4
    filterColumn("Being Counted|Awaiting Review|Review");
  });
  $(".filterCard-upcoming").on("click", function () {
    //0,1
    filterColumn("Being Created|Count Approved");
  });
  $(".filterCard-recount").on("click", function () {
    //5
    filterColumn("Recount");
  });
  $(".filterCard-error").on("click", function () {
    //8
    filterColumn("Error");
  });
  $(".filterCard-complete").on("click", function () {
    //9
    filterColumn("Complete");
  });
  $(".filterCard-total-count").on("click", function () {
    filterColumn("");
  });

  $("#btn-generatePdf").on("click", function (e) {
    e.preventDefault();
    table.button(0).trigger();
  });

  $("#btn-generateExcel").on("click", function (e) {
    e.preventDefault();
    table.button(1).trigger();
  });

  $("#btn-generateCsv").on("click", function (e) {
    e.preventDefault();
    table.button(2).trigger();
  });

  // Start Scanning model user list
  // Open Scanning User List modal when clicking link
  $('#inventoryTable').off('click', '.assigned-user-link').on('click', '.assigned-user-link', async function (e) {
    e.preventDefault();
    const scanCountNum = $(this).data('scan-count-num');

    // Load user list into the modal table
    await loadScanningUserList(scanCountNum);

    // Show the modal (Bootstrap 5)
    const modal = new bootstrap.Modal(document.getElementById('scanningUserModal'));
    modal.show();
  });

  // Load Scanning User List for given count_num

  async function loadScanningUserList(countNum) {
    try {
      // Show loading spinner/message
      $('#scanningUserLoading').show();
      $('#scanningUserEmpty').addClass('d-none').text("");  // reset no data/error message
      $('#scanningUserTable tbody').empty(); // clear old rows if any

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

      // Hide loading message
      $('#scanningUserLoading').hide();

      // Destroy existing DataTable if initialized
      if ($.fn.DataTable.isDataTable('#scanningUserTable')) {
        $('#scanningUserTable').DataTable().clear().destroy();
      }

      if (response && response.length > 0) {
        // Hide "no data" message and populate rows
        $('#scanningUserEmpty').addClass('d-none');

        const tbody = $('#scanningUserTable tbody');
        response.forEach(user => {
          tbody.append(`
            <tr>
              <td>${user.username}</td>
              <td>${user.first_name}</td>
              <td>${user.last_name}</td>
            </tr>
          `);
        });

        // Initialize DataTable
        $('#scanningUserTable').DataTable({
          paging: true,
          searching: true,
          ordering: true,
          lengthMenu: [5, 10, 25, 50],
          pageLength: 5,
          destroy: true
        });
      } else {
        // Show "no users assigned" message if empty response
        $('#scanningUserEmpty').removeClass('d-none').text("No users have scanned this count yet.");
      }

    } catch (error) {
      $('#scanningUserLoading').hide();
      $('#scanningUserEmpty').removeClass('d-none').text("Error loading users.");
      console.error("Failed to load scanning user list", error);
    }
  }

  // End Scanning model user list

});
