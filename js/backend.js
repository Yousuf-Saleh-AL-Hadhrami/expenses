// Confirmation Message On Button

$(".confirm").click(function () {
  return confirm("هل ترغب بحذف البيانات ؟");
});

/*  Benificiaries Page

    // Search By Beneficiary Name or Id

*/

$(document).ready(function () {
  let previousTableHTML = "";

  previousTableHTML = $("#show_beneficiaries").html();

  $("#bdetails").on("input", function () {
    let bdetails = $(this).val();

    if (bdetails === "") {
      $("#show_beneficiaries").html(previousTableHTML);
    } else {
      $.ajax({
        url: "ajax.php",
        method: "post",
        dataType: "html",
        cache: false,
        data: { bdetails: bdetails },
        success: function (data) {
          $("#show_beneficiaries").html(data);
        },
        error: function (one) {},
      });
    }
  });
});

/********************************************************************* */

// Fetch The Items According to the Beneficary_Type

$(function () {
  $("#bnumber").on("change", function () {
    let btype = $(this).val();

    $.ajax({
      url: "ajax.php",
      method: "post",
      cache: false, // Removed quotes around false
      data: { Btype: btype }, // Added a space after the colon
      dataType: "html",
      success: function (data) {
        $("#itemid2").html(data); // Added '#' before 'expense_type'
      },
    });
  });
});

/********************************************************************* */

// Fetch The Benificaires Names According to the typeid

$(function () {
  $("#itemid2").on("change", function () {
    let itemid2 = $(this).val();

    $.ajax({
      url: "ajax.php",
      method: "post",
      cache: false,
      data: { Itemid: itemid2 },
      dataType: "html",
      success: function (data) {
        $("#bid2").html(data);
      },
    });
  });
});

/********************************************************************* */

// Search Item Name By Name

$(function () {
  let previousTableHTML = "";

  previousTableHTML = $("#show_items").html();

  $("#itemName").on("input", function () {
    let itemName = $(this).val();

    if (itemName === "") {
      $("#show_items").html(previousTableHTML);
    } else {
      // Debounce the search (optional)
      let timerId;
      clearTimeout(timerId);
      timerId = setTimeout(function () {
        // Send AJAX request after a delay
        $.ajax({
          url: "ajax.php",
          method: "post",
          cache: false,
          data: { itemName: itemName },
          dataType: "html",
          success: function (data) {
            $("#show_items").html(data);
          },
          error: function (jqXHR, textStatus, errorThrown) {
            // Handle AJAX errors (optional)
            console.error("AJAX Error:", textStatus, errorThrown);
            $("#show_items").html(
              '<div class="alert alert-danger">Error: Search failed!</div>'
            );
          },
        });
      }, 250); // Adjust delay as needed (in milliseconds)
    }
  });
});

/********************************************************************* */

/*  Expense Page */

// Ajax Search to fetch the beneficiary Id AND number In expenses Page
$(document).ready(function () {
  $("#year").change(function () {
    expenses_ajax_search();
  });

  $("#month").change(function () {
    expenses_ajax_search();
  });

  $("#expense_type").change(function () {
    expenses_ajax_search();
  });

  $("#computer").on("input", function () {
    expenses_ajax_search();
  });

  $("#bond").on("input", function () {
    expenses_ajax_search();
  });

  $("#money").on("input", function () {
    expenses_ajax_search();
  });

  $("#fullname").on("input", function () {
    expenses_ajax_search();
  });

  $("#bonds").on("input", function () {
    expenses_ajax_search();
  });

  $("#reason").on("input", function () {
    expenses_ajax_search();
  });

  $("#random_bonds").on("input", function () {
    expenses_ajax_search();
  });

    $("#sender_id").on("input", function () {
    expenses_ajax_search();
  });
});

function expenses_ajax_search() {
  let year = $("#year").val();
  let month = $("#month").val();
  let etype = $("#expense_type").val();
  let computer = $("#computer").val();
  let bond = $("#bond").val();
  let money = $("#money").val();
  let fullname = $("#fullname").val();
  let bonds = $("#bonds").val();
  let reason = $("#reason").val();
  let randomBonds = $("#random_bonds").val();
  let senderId = $("#sender_id").val();

  $.ajax({
    url: "expenses_ajax_search.php",
    method: "post",
    data: {
      year: year,
      month: month,
      etype: etype,
      computer: computer,
      bond: bond,
      money: money,
      bonds: bonds,
      fullname: fullname,
      reason: reason,
      random_bonds: randomBonds,
      sender_id:senderId
    },
    dataType: "json",
    cache: false,
    success: function (response) {
      if (response.error) {
        var message = $(
          '<div class="alert alert-danger">' + response.error + "</div>"
        );
        $("#show_expenses").empty();
        $("#show_expenses").append(message);
      } else if (response.data) {
        let myObject = response.data;

        if (myObject.length > 0) {
          $("#show_expenses").empty();
          $(".alert").remove();

          // Create the button and main container
          var container = $('<div class="container-fluid">');
          var exportDiv = $('<div class="mb-3">');
          var button = $(`
  <button type="button" onclick="exportExpenses();" class="btn btn-success btn-sm">
    <i class="fas fa-file-excel"></i> تصدير لملف إكسل
  </button>
`);

          exportDiv.append(button);
          container.append(exportDiv);

          // Create the responsive table container
          var responsiveDiv = $(
            '<div class="table-responsive" style="max-height: 800px; overflow: auto;">'
          );
          var table = $(
            '<table class="table table-hover table-bordered" id="table1">'
          );
          var thead = $("<thead>");
          var tbody = $("<tbody>");

          // Create the table header
          var headerRow = $('<tr class="text-center">');
          headerRow.append('<th scope="col">م</th>');
          headerRow.append('<th scope="col">رقم السند</th>');
          headerRow.append('<th scope="col">رقم الحاسب</th>');
          headerRow.append('<th scope="col">تاريخ الإعداد</th>');
          headerRow.append('<th scope="col">المستفيد</th>');
          headerRow.append('<th scope="col">البند</th>');
          headerRow.append('<th scope="col">المبلغ</th>');
          headerRow.append('<th scope="col">بيان السند</th>');
          headerRow.append('<th scope="col">الموظف المعتمد</th>');
          thead.append(headerRow);
          table.append(thead);

          // Create table rows with data
          myObject.forEach(function (item, index) {
            var row = $('<tr class="text-center">');
            row.append("<td>" + (index + 1) + "</td>");
            row.append("<td>" + (item.id || "") + "</td>");
            row.append("<td>" + (item.computer_id || "") + "</td>");

            const createdDate = item.created_at
              ? new Date(item.created_at)
              : null;
            const formattedDate = createdDate
              ? createdDate.getDate().toString().padStart(2, "0") +
                "/" +
                (createdDate.getMonth() + 1).toString().padStart(2, "0") +
                "/" +
                createdDate.getFullYear()
              : "";

            row.append(
              '<td class="text-primary fw-bold">' + formattedDate + "</td>"
            );
            row.append("<td>" + (item.full_name || "") + "</td>");
            row.append("<td>" + (item.reason || "") + "</td>");
            row.append("<td>" + (item.money_expensed || "") + "</td>");
            row.append("<td>" + (item.note || "") + "</td>");
            row.append(
              '<td class="text-primary fw-bold">' +
                (item.staff_name || "") +
                "</td>"
            );
            tbody.append(row);
          });

          table.append(tbody);
          responsiveDiv.append(table);
          container.append(responsiveDiv);
          $("#show_expenses").append(container);
        } else {
          var message = $(
            '<div class="alert alert-danger">لا توجد نتائج تطابق بحثك</div>'
          );
          $("#show_expenses").empty();
          $("#show_expenses").append(message);
        }
      }
    },
    error: function (xhr, status, error) {
      var message = $(
        '<div class="alert alert-danger">حدث خطأ أثناء البحث. الرجاء المحاولة مرة أخرى.</div>'
      );
      $("#show_expenses").empty();
      $("#show_expenses").append(message);
    },
  });
}

///////////////////////////

function html_table_to_excel(type) {
  var data = document.getElementById("printable");

  var file = XLSX.utils.table_to_book(data, { sheet: "sheet1" });

  XLSX.write(file, { bookType: type, bookSST: true, type: "base64" });

  XLSX.writeFile(file, "file." + type);
}

function html_table_to_excel2(type) {
  var data = document.getElementById("table1");

  var file = XLSX.utils.table_to_book(data, { sheet: "sheet1" });

  XLSX.write(file, { bookType: type, bookSST: true, type: "base64" });

  XLSX.writeFile(file, "file." + type);
}

function html_table_to_excel3(type) {
  var data = document.getElementById("loans");

  var file = XLSX.utils.table_to_book(data, { sheet: "sheet1" });

  XLSX.write(file, { bookType: type, bookSST: true, type: "base64" });

  XLSX.writeFile(file, "file." + type);
}

function exportPrintedBonds() {
  html_table_to_excel("xlsx");
}

function exportExpenses() {
  html_table_to_excel2("xlsx");
}

function exportLoans() {
  html_table_to_excel3("xlsx");
}

/************************************************ */

$(document).ready(function () {
  // When the year is changed
  $("#year").change(function () {
    // Get the selected year
    var selectedYear = $("#year").val();

    // Update the displayed year in the #financial_year div
    $("#financial_year").html(selectedYear);

    // Send AJAX request to get available bonds for the selected year
    $.ajax({
      url: "ajax2.php", // URL to your PHP script that processes the request
      method: "GET",
      data: { year: selectedYear, action: "fetch_bonds" }, // Send the selected year to the server
      success: function (response) {
        // Update the #details div with the response data
        $("#details").html(response);
      },
      error: function () {
        alert("حدثت مشكلة لا يمكن جلب بيانات السندات المتاحة للحجز.");
      },
    });
  });
});

/************************************************** */

$(document).ready(function () {
  $("#date_sent").datetimepicker({
    timepicker: false, // إخفاء اختيار الوقت
    format: "Y-m-d", // تنسيق التاريخ yyyy-mm-dd
    scrollInput: false, // منع التمرير داخل الحقل
  });
});

$(document).ready(function () {
  $("#replacement_date").datetimepicker({
    timepicker: false, // إخفاء اختيار الوقت
    format: "Y-m-d", // تنسيق التاريخ yyyy-mm-dd
    scrollInput: false, // منع التمرير داخل الحقل
  });
});

$(document).ready(function () {
  $("#date_taken").datetimepicker({
    timepicker: false, // إخفاء اختيار الوقت
    format: "Y-m-d", // تنسيق التاريخ yyyy-mm-dd
    scrollInput: false, // منع التمرير داخل الحقل
  });
});

$(document).ready(function () {
  $("#date_returned").datetimepicker({
    timepicker: false, // إخفاء اختيار الوقت
    format: "Y-m-d", // تنسيق التاريخ yyyy-mm-dd
    scrollInput: false, // منع التمرير داخل الحقل
  });
});

$(document).ready(function () {
  $("#replacment_date_1").datetimepicker({
    timepicker: false, // إخفاء اختيار الوقت
    format: "Y-m-d", // تنسيق التاريخ yyyy-mm-dd
    scrollInput: false, // منع التمرير داخل الحقل
  });
});

$(document).ready(function () {
  $("#replacment_date_2").datetimepicker({
    timepicker: false, // إخفاء اختيار الوقت
    format: "Y-m-d", // تنسيق التاريخ yyyy-mm-dd
    scrollInput: false, // منع التمرير داخل الحقل
  });
});

$(document).ready(function () {
  $("#replacment_date_3").datetimepicker({
    timepicker: false, // إخفاء اختيار الوقت
    format: "Y-m-d", // تنسيق التاريخ yyyy-mm-dd
    scrollInput: false, // منع التمرير داخل الحقل
  });
});

$(document).ready(function () {
  $(".replacement_date_multiple").datetimepicker({
    timepicker: false, // إخفاء اختيار الوقت
    format: "Y-m-d", // تنسيق التاريخ yyyy-mm-dd
    scrollInput: false, // منع التمرير داخل الحقل
  });
});

// get applicants

$(document).ready(function () {
  $("#applicant_type_id").change(function () {
    var type_id = $(this).val();
    if (type_id) {
      $.ajax({
        url: "get_applicants.php",
        type: "GET",
        data: { type_id: type_id },
        dataType: "json",
        success: function (data) {
          var options = '<option value="">اختر المتقدم</option>';
          $.each(data, function (i, applicant) {
            options +=
              '<option value="' +
              applicant.id +
              '">' +
              applicant.applicant_name +
              "</option>";
          });
          $("#applicant_id").html(options);
        },
      });
    } else {
      $("#applicant_id").html(
        '<option value="">اختر نوع المتقدم أولاً</option>'
      );
    }
  });
});
