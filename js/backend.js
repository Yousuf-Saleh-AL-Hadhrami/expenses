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

// $(function () {
//   $("#itemid2").on("change", function () {
//     let itemid2 = $(this).val();

//     $.ajax({
//       url: "ajax.php",
//       method: "post",
//       cache: false,
//       data: { Itemid: itemid2 },
//       dataType: "html",
//       success: function (data) {
//         $("#bid2").html(data);
//       },
//     });
//   });
// });

$(function () {

    // Fetch beneficiaries according to selected item

    $("#itemid2").on("change", function () {

        let itemid = $(this).val();

        // Reset beneficiaries
        $("#bid2")
            .empty()
            .append('<option value="">اختر المستفيد</option>')
            .val(null)
            .trigger("change");

        if (!itemid || itemid === "no") {
            return;
        }

        $.ajax({
            url: "ajax.php",
            type: "POST",
            data: {
                Itemid: itemid
            },
            dataType: "html",

            success: function (data) {

                // Load only beneficiaries related to selected item
                $("#bid2").html(data);

                // Refresh Select2 with the new options
                $("#bid2").val("").trigger("change");

            },

            error: function () {
                alert("حدث خطأ أثناء جلب المستفيدين");
            }
        });

    });

});

$(document).ready(function () {

    $("#bid2").select2({
        width: "100%",
        dir: "rtl",
        language: "ar",
        placeholder: "ابحث عن المستفيد",
        allowClear: true,
        minimumResultsForSearch: 0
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
  // Load initial data on page load
  expenses_ajax_search();
  updateExpensesTotal();

  $("#year").change(function () {
    updateExpensesTotal();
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

function updateExpensesTotal() {
  let year = $("#year").val();

  $.ajax({
    url: "expenses_ajax_search.php",
    method: "post",
    data: {
      action: "get_total",
      year: year,
    },
    dataType: "json",
    cache: false,
    success: function (response) {
      if (response && response.total !== undefined) {
        $("#total-search").text(response.total ? response.total : 0);
      }
    },
  });
}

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
      sender_id: senderId,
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
            '<div class="table-responsive" id="table-resposive">'
          );
          var table = $(
            '<table class="table table-hover table-striped table-bordered text-center" id="table1">'
          );
          var thead = $("<thead class='bg-primary text-white align-middle'>");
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
            var row = $('<tr class="bonds" style="vertical-align:middle;">');
            row.append("<td>" + (index + 1) + "</td>");
            row.append("<td>" + (item.id || "") + "</td>");
            row.append(
              '<td style="width:140px;">' + (item.computer_id || " ") + "</td>"
            );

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

            row.append('<td style="width:140px;">' + formattedDate + "</td>");
            row.append(
              '<td style="width:120px;">' + (item.full_name || "") + "</td>"
            );
            row.append(
              '<td style="width:120px;">' + (item.item_name || "") + "</td>"
            );
            row.append(
              '<td style="width:150px;">' +
                (item.money_expensed || "") +
                "</td>"
            );
            row.append(
              '<td style="width: 350px; mso-number-format:@">' +
                (item.note || "") +
                "</td>"
            );
            row.append(
              '<td style="width:120px;">' + (item.staff_name || "") + "</td>"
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

/*  Loans Page */

// Update loans totals based on year selection
function updateLoansTotals(fyear) {
  $.ajax({
    url: "loans_ajax_search.php",
    method: "post",
    data: {
      action: "get_totals",
      fyear: fyear,
    },
    dataType: "json",
    cache: false,
    success: function (response) {
      if (response) {
        $("#total-loans").text(response.totalLoans || 0);
        $("#total-support").text(response.totalSupport || 0);
        $("#total-vouchers").text(response.vouchersCount || 0);
      }
    },
  });
}

// AJAX search for loans
function loansAjaxSearch(fyear) {
  let month = $("#month").val() || "";
  let money = $("input[name='money']").val() || "";
  let applicant_name = $("input[name='applicant_name']").val() || "";
  let reason = $("input[name='reason']").val() || "";

  $.ajax({
    url: "loans_ajax_search.php",
    method: "post",
    data: {
      fyear: fyear,
      month: month,
      money: money,
      applicant_name: applicant_name,
      reason: reason,
    },
    dataType: "json",
    cache: false,
    success: function (response) {
      if (response && response.error) {
        $("#loans_table_body").html(
          "<tr><td colspan='17' class='text-center text-danger'>" +
            response.error +
            "</td></tr>"
        );
      } else if (response && response.data) {
        renderLoansTable(response.data, response.replacements || {});
      } else {
        $("#loans_table_body").html(
          "<tr><td colspan='17' class='text-center text-danger'>لا توجد نتائج</td></tr>"
        );
      }
    },
    error: function () {
      $("#loans_table_body").html(
        "<tr><td colspan='17' class='text-center text-danger'>خطأ في الاتصال بالخادم</td></tr>"
      );
    },
  });
}

// Render loans table rows
function renderLoansTable(loans, replacements) {
  let tbody = $("#loans_table_body");
  tbody.empty();

  if (!loans || loans.length === 0) {
    tbody.html(
      "<tr><td colspan='17' class='text-center text-danger'>لا توجد نتائج تطابق بحثك</td></tr>"
    );
    return;
  }

  loans.forEach(function (loan, index) {
    let row = $('<tr class="align-middle">');
    row.append("<td>" + (index + 1) + "</td>");
    row.append("<td>" + (loan.ref_no || "") + "</td>");
    row.append("<td>" + (loan.id + "/" + loan.fyear) + "</td>");
    row.append(
      "<td>" +
        (loan.date_taken
          ? new Date(loan.date_taken).toLocaleDateString("ar-SA")
          : "") +
        "</td>"
    );
    row.append("<td>" + (loan.reason || "") + "</td>");
    row.append("<td>" + (loan.money_lent || "") + "</td>");
    row.append("<td>" + (loan.receiver_name || "") + "</td>");
    row.append("<td>" + (loan.phone || "") + "</td>");
    row.append("<td>" + (loan.applicant_name || "") + "</td>");
    row.append("<td>" + (loan.claim_type || "") + "</td>");

    // Replacements section
    let key = loan.id + "_" + loan.fyear;
    let repls = replacements[key] || [];

    let replacement_date = "";
    let replacement_amount = "";
    let expense_id = "";

    if (repls && repls.length > 0) {
      replacement_date = repls
        .map((r) => r.replacement_date + " (" + r.method + ")")
        .join("<br>");
      replacement_amount = repls.map((r) => r.replacement_amount).join("<br>");
      expense_id = repls
        .map((r) => {
          if (r.expense_id) {
            return (
              '<a href="expenses.php?do=ViewExpense&id=' +
              r.expense_id +
              "&fyear=" +
              r.fyear +
              '">#' +
              r.expense_id +
              "</a>"
            );
          } else {
            return "-";
          }
        })
        .join("<br>");
    } else {
      replacement_date = loan.replacement_date || "";
      replacement_amount = loan.replacement_amount || "";
      expense_id = "-";
    }

    row.append("<td>" + replacement_date + "</td>");
    row.append("<td>" + replacement_amount + "</td>");
    row.append("<td>" + expense_id + "</td>");

    // Voucher status
    let voucherStatus = "";
    if (loan.flag === "أستلمت") {
      voucherStatus = "<span class='badge bg-success'>أستلمت</span>";
    } else if (loan.flag === "لم تستلم") {
      voucherStatus = "<span class='badge bg-danger'>لم تستلم</span>";
    }
    row.append("<td>" + voucherStatus + "</td>");

    // Loan status
    let loanStatus = "";
    if (loan.loan_status === "مكتمل") {
      loanStatus = "<span class='badge bg-success'>مكتمل</span>";
    } else {
      loanStatus = "-";
    }
    row.append("<td>" + loanStatus + "</td>");

    // Ministry deposit status
    let depositStatus = "";
    if (loan.claim_type === "سلفه بسند") {
      if (loan.credited === "تم الإيداع") {
        depositStatus = "<span class='badge bg-success'>تم الإيداع</span>";
      } else {
        depositStatus = "<span class='badge bg-danger'>لم يتم الإيداع</span>";
      }
    } else {
      depositStatus = "-";
    }
    row.append("<td>" + depositStatus + "</td>");

    // Actions
    let actions =
      '<a href="loans.php?do=Edit&id=' +
      loan.id +
      '" class="btn btn-outline-primary btn-sm"><i class="fa-solid fa-pen me-1" title="تعديل"></i></a> ';
    actions +=
      '<a href="loans.php?do=Delete&id=' +
      loan.id +
      "&fyear=" +
      loan.fyear +
      '" class="btn btn-outline-danger btn-sm" title="تفريغ بيانات السلفة" onclick="return confirm(\'هل أنت متأكد من تفريغ بيانات هذه السلفة؟\')"><i class="fa-solid fa-trash me-1"></i></a> ';
    actions +=
      '<a href="generate_receipt.php?id=' +
      loan.id +
      "&fyear=" +
      loan.fyear +
      '" class="btn btn-outline-success btn-sm" title="طباعة الإيصال"><i class="fa-solid fa-print me-1"></i></a> ';

    // Check if replacement is needed
    let existingTotal = 0;
    if (repls && repls.length > 0) {
      repls.forEach((r) => {
        existingTotal += parseFloat(r.replacement_amount || 0);
      });
    }
    let loanAmount = parseFloat(loan.money_lent || 0);
    if (existingTotal < loanAmount) {
      actions +=
        '<a href="replacement.php?id=' +
        loan.id +
        "&fyear=" +
        loan.fyear +
        '" class="btn btn-outline-warning btn-sm" title="إجراء الإستعاضة"><i class="fa-solid fa-exchange-alt me-1"></i></a> ';
    }

    actions +=
      '<a href="loans.php?do=ShowLoan&id=' +
      loan.id +
      "&fyear=" +
      loan.fyear +
      '" class="btn btn-outline-info btn-sm" title="عرض التفاصيل"><i class="fa-solid fa-eye me-1"></i></a>';

    row.append("<td>" + actions + "</td>");
    tbody.append(row);
  });
}

/* في صفحة السلف عند تغيير السنة سأقوم بتغيير إجمالي السلف

إجمالي الدعم

مؤيدات الصرف 

*/