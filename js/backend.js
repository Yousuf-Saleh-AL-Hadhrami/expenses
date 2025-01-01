
// Confirmation Message On Button

$('.confirm').click(function () {

  return confirm('هل ترغب بحذف البيانات ؟');

});

/*  Benificiaries Page

    // Search By Beneficiary Name or Id

*/

$(document).ready(function(){

let previousTableHTML = '';

 previousTableHTML = $('#show_beneficiaries').html();

$('#bdetails').on('input', function(){

  let bdetails = $(this).val();

  if(bdetails === ''){

  $("#show_beneficiaries").html(previousTableHTML);

  } else {

  $.ajax({
      url: "ajax.php",
      method: "post",
      dataType: 'html',
      cache: false,
      data:{bdetails: bdetails},
      success: function(data){

      $('#show_beneficiaries').html(data);

      }, error: function(one){

      }
  });

}

});
});



/********************************************************************* */

// Fetch The Items According to the Beneficary_Type

$(function(){
  $('#bnumber').on('change', function(){
    let btype = $(this).val();

    $.ajax({
      url: "ajax.php",
      method: "post",
      cache: false, // Removed quotes around false
      data: { Btype: btype }, // Added a space after the colon
      dataType: 'html',
      success: function (data){
        $('#itemid2').html(data); // Added '#' before 'expense_type'
      }
    });
  });
});


/********************************************************************* */

// Fetch The Benificaires Names According to the typeid 


$(function(){

  $('#itemid2').on('change', function(){

    let itemid2 = $(this).val();

    $.ajax({
      url: "ajax.php",
      method: "post",
      cache: false,
      data: { Itemid: itemid2 }, 
      dataType: 'html',
      success: function (data){
        $('#bid2').html(data);
      }
    });
  });
});


/********************************************************************* */


// Search Item Name By Name


$(function(){

  let previousTableHTML = '';

  previousTableHTML = $('#show_items').html();

  $('#itemName').on('input', function(){

    let itemName = $(this).val();

    if(itemName === ''){

    $("#show_items").html(previousTableHTML);
    
    } else {

    // Debounce the search (optional)
    let timerId;
    clearTimeout(timerId);
    timerId = setTimeout(function() {
      // Send AJAX request after a delay
      $.ajax({
        url: "ajax.php",
        method: "post",
        cache: false,
        data: { itemName: itemName },
        dataType: 'html',
        success: function (data){
          $('#show_items').html(data);
        },
        error: function(jqXHR, textStatus, errorThrown) {
          // Handle AJAX errors (optional)
          console.error("AJAX Error:", textStatus, errorThrown);
          $('#show_items').html('<div class="alert alert-danger">Error: Search failed!</div>');
        }
      });
    }, 250); // Adjust delay as needed (in milliseconds)

  }});

});



/********************************************************************* */



/*  Expense Page */

// Ajax Search to fetch the beneficiary Id AND number In expenses Page
$(document).ready(function() {

  $('#year').change(function() {
    expenses_ajax_search();
  });

  $('#month').change(function() {
    expenses_ajax_search();
  });

  $('#expense_type').change(function() {
    expenses_ajax_search();
  });

  $('#computer').on("input", function() {
    expenses_ajax_search();
  });

  $('#bond').on("input", function() {
    expenses_ajax_search();
  });

  $('#money').on("input", function() {
    expenses_ajax_search();
  });

  $('#fullname').on("input", function() {
    expenses_ajax_search();
  });


  $('#bonds').on("input", function() {
    expenses_ajax_search();
  });

  $('#reason').on('input', function() {
    expenses_ajax_search();
  });

});


function expenses_ajax_search() {
  let year = $('#year').val();
  let month = $('#month').val();
  let etype = $('#expense_type').val();
  let computer = $('#computer').val();
  let bond = $('#bond').val();
  let money = $('#money').val();
  let fullname = $('#fullname').val();
  let bonds =  $('#bonds').val();
  let reason = $('#reason').val();

  // Hide the export button
  $("#export_button").css("display", "none");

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
    },
    dataType: "json",
    cache: false,
    success: function(response) {

      // Parse the response based on its structure
      if (response.error) {
        var message = $('<div class="alert alert-danger">' + response.error + '</div>');
        $("#show_expenses").empty();
        $('#show_expenses').append(message);
      } else if (response.data) {
        let myObject = response.data;

        if (myObject.length > 0) {
          // When there is data, remove the old table responsive
          $("#show_expenses").empty();
          $('.alert').remove();

          // Create a responsive div
          var button = $('<button type="button" id="button2" onclick="exportExpenses();"  class="btn btn-primary btn-sm">تصدير لملف إكسل</button>');
          var responsiveDiv = $('<div class="table-responsive mt-3" style="max-height: 800px; overflow:auto">');

          // Create the table element
          var table = $('<table class="table table-bordered table-striped users-table text-center" id="table1">');
          var thead = $('<thead>');
          var tbody = $('<tbody>');

          // Create the table header based on your provided structure
          var headerRow = $('<tr>');
          headerRow.append('<th>م</th>');
          headerRow.append('<th>رقم السند</th>');
          headerRow.append('<th>رقم الحاسب</th>');
          headerRow.append('<th>تاريخ الإعداد</th>');
          headerRow.append('<th>المستفيد</th>');
          headerRow.append('<th>البند</th>');
          headerRow.append('<th>المبلغ</th>');
          // headerRow.append('<th>الموظف المعتمد</th>');
          headerRow.append('<th>بيان السند</th>');
          // headerRow.append('<th>الحالة</th>');
          headerRow.append('</tr>');

          thead.append(headerRow);

          // Append the header to the table
          table.append(thead);

          // Create table rows with data
          myObject.forEach(function (item, index) {
            var row = $('<tr style="vertical-align:middle; background-color:white;">');
            row.append('<td>' + (index + 1) + '</td');
            row.append('<td>' + (item.id || "empty") + '</td>');
            let computer = item.computer_id !== null ? item.computer_id : ' ';
            let status = item.is_completed === null || item.is_completed === 0 ? '<span class="text-warning"></span>' : '<span class="text-white">مكتمل</i></span>';
            row.append('<td style="140px;">' + computer + '</td>');

            const createdDate = item.created_at ? new Date(item.created_at) : null;
            const formattedCreatedDate = createdDate ? createdDate.toISOString().split('T')[0] : ' ';
     
            row.append('<td style="width:140px; color:blue;">' + (formattedCreatedDate || "empty") + '</td>');
            row.append('<td style="120px;">' + (item.full_name !== null ? item.full_name : " ") + '</td>');
            row.append('<td style="350px;">' + (item.reason !== null ? item.reason : " ") + '</td>');
            row.append('<td style="150px;">' + (item.money_expensed !== null ? item.money_expensed : " ") + '</td>');

            var createdById = 'created_by_' + index;
            var updatedById = 'updated_by_' + index;
            var createdByName = item.created_by !== null ? (item.created_by.fname + ' ' + item.created_by.tname) : '';
            var updatedByName = item.updated_by !== null ? (item.updated_by.fname + ' ' + item.updated_by.tname) : '';

            // row.append('<td class="text-primary" id="' + (createdById ? createdById : '') + '">' + createdByName + '</td>');

            row.append('<td style="140px;">' + (item.note !== null ? item.note : " ") + '</td>');
            // row.append('<td style="background-color: #66C4BF; color:white !importnant;">' + status + '</td>');

            tbody.append(row);

            // Call the function to update created_by and updated_by for this row
            call(item.created_by, item.updated_by, createdById, updatedById);
          });

          // Append the rows to the table
          table.append(tbody);

          // Append the table to the responsive div
          responsiveDiv.append(table);


          // Append the responsive div to the 'show_expenses' div in your HTML
          $('#show_expenses').prepend(button);
          $('#show_expenses').append(responsiveDiv);
        } else {
          var message = $('<div class="alert alert-danger">لا توجد نتائج تطابق بحثك</div>');
          $("#show_expenses").empty();
          $('#show_expenses').append(message);
        }
      }
    },
    error: function(xhr, status, error) {
      // Handle errors here
      // console.error(xhr.responseText);
    }
  });
}

function call(created_by, updated_by, createdById, updatedById) {
  if (created_by !== null && created_by !== undefined) {
    $.ajax({
      url: "expenses_ajax_search.php",
      method: "post",
      data: { staffId: created_by },
      dataType: 'json',
      success: function(data) {
        // $('#' + createdById).text(data.fname + ' ' + data.tname);
      }
    });
  } else {
    // If created_by is null or undefined, set the content to an empty string
    // $('#' + createdById).text('');
  }

  if (updated_by !== null && updated_by !== undefined) {
    $.ajax({
      url: "expenses_ajax_search.php",
      method: "post",
      data: { staffId: updated_by },
      dataType: 'json',
      success: function(data) {
        // $('#' + updatedById).text(data.fname + ' ' + data.tname);
      }
    });
  } else {
    // If updated_by is null or undefined, set the content to an empty string
    // $('#' + updatedById).text('');
  }
}

///////////////////////////


function html_table_to_excel(type)
    {
        var data = document.getElementById('printable');

        var file = XLSX.utils.table_to_book(data, {sheet: "sheet1"});

        XLSX.write(file, { bookType: type, bookSST: true, type: 'base64' });

        XLSX.writeFile(file, 'file.' + type);
    }


    
function html_table_to_excel2(type)
{
    var data = document.getElementById('table1');

    var file = XLSX.utils.table_to_book(data, {sheet: "sheet1"});

    XLSX.write(file, { bookType: type, bookSST: true, type: 'base64' });

    XLSX.writeFile(file, 'file.' + type);
}


function exportPrintedBonds(){

    html_table_to_excel('xlsx');

}

function exportExpenses(){

  html_table_to_excel2('xlsx');

}


/************************************************ */

$(document).ready(function() {
  // When the year is changed
  $('#year').change(function() {
    // Get the selected year
    var selectedYear = $('#year').val();

    // Update the displayed year in the #financial_year div
    $('#financial_year').html(selectedYear);

    // Send AJAX request to get available bonds for the selected year
    $.ajax({
      url: 'ajax2.php', // URL to your PHP script that processes the request
      method: 'GET',
      data: { year: selectedYear, action: 'fetch_bonds' }, // Send the selected year to the server
      success: function(response) {
        // Update the #details div with the response data
        $('#details').html(response);
      },
      error: function() {
        alert('حدثت مشكلة لا يمكن جلب بيانات السندات المتاحة للحجز.');
      }
    });
  });
});
