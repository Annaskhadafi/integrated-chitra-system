<?php 
include_once "koneksi.php";
include_once "auth_check.php";
require_access($koneksi, array(), array(3)); 
?>
<!DOCTYPE html>
<html lang="en">
  <?php 
    include "header.php"; // call sectionhead.php as library
  ?>
  <body class="nav-md work-order-list-page">
    <div class="container body">
      <div class="main_container">
        <?php 
          include "template_menu.php";
          $tahunini = date('Y');
          $tahun = $_GET['year'] ?? $tahunini;
          if (!preg_match('/^\d{4}$/', $tahun)) {
            $tahun = $tahunini;
          }
          $loc = $_GET['loc'] ?? '';
          $locParam = $loc !== '' ? '&amp;loc=' . urlencode($loc) : '';
          $workOrderBreadcrumb = $loc !== '' ? $loc . ' Work Order' : 'All Work Order';
        ?>
        <!-- Top Nav / Breadcrumb -->
        <?php if (isset($idsection) && (int)$idsection == 3) { ?>
            <div class="top_nav">
                <div class="nav_menu repair-top-nav">
                    <div class="nav toggle">
                      <a id="menu_toggle" title="Toggle Sidebar"><i class="fa fa-bars"></i></a>
                    </div>
                    <div class="repair-top-nav-breadcrumb">
                        <i class="fa fa-clipboard" style="color: #9ca3af; font-size: 16px;"></i>
                        <a href="halamanics.php" class="app-name">Integrated Chitra System</a>
                        <span class="repair-breadcrumb-separator">/</span>
                        <span>Tire Repair Jobcard</span>
                        <span class="repair-breadcrumb-separator">/</span>
                        <span>Work Order Update</span>
                        <span class="repair-breadcrumb-separator">/</span>
                        <span class="current"><?php echo htmlspecialchars($workOrderBreadcrumb); ?></span>
                    </div>
                </div>
            </div>
        <?php } else { ?>
            <div class="top_nav">
                <div class="nav_menu">
                    <div class="nav toggle">
                      <a id="menu_toggle"><i class="fa fa-bars"></i></a>
                    </div>
                  <li class="nav navbar-nav navbar-left"><h3 style="">Integrated Chitra System</h3></li>
                </div>
            </div>
        <?php } ?>
        <?php if($name!=""){ ?>
        <!-- page content -->        
        <div class="right_col" role="main">
          <div class="">
            <div class="row">
              <div class="col-md-12 col-sm-12 col-xs-12">
                <div class="x_panel">
                  <div class="x_content">
                    <div class="x_title">
                        <div class="clearfix"></div>
                            <div class="row">
                                <div class="col-md-12 col-sm-6 col-xs-6">
                                    <div class="x_panel wo-list-card">
                                        <div class="x_content wo-list-content">
                                            <div class="x_title wo-list-header">
                                                <h3>Work order list </h3>  
                                            </div>                  
                                            <div class="wo-table-wrapper">
                                            <div class="btn-group wo-year-filter wo-toolbar-year-filter">
                                                <button type="button" class="btn btn-primary wo-year-filter-label"><?php echo $tahun; ?></button>
                                                <button type="button" class="btn btn-primary dropdown-toggle" data-toggle="dropdown" aria-expanded="false">
                                                    <span class="caret"></span>
                                                    <span class="sr-only">Toggle Dropdown</span>
                                                </button>
                                                <ul class="dropdown-menu" role="menu">
                                                  <li><a href="repair_halamanwo.php?year=<?php echo $tahunini;?><?php echo $locParam; ?>" data-wo-year="<?php echo $tahunini; ?>"><?php echo $tahunini; ?></a>
                                                  </li>
                                                  <li><a href="repair_halamanwo.php?year=<?php echo $tahunini-1;?><?php echo $locParam; ?>" data-wo-year="<?php echo $tahunini-1; ?>"><?php echo $tahunini-1; ?></a>
                                                  </li>
                                                  <li><a href="repair_halamanwo.php?year=<?php echo $tahunini-2;?><?php echo $locParam; ?>" data-wo-year="<?php echo $tahunini-2; ?>"><?php echo $tahunini-2; ?></a>
                                                  </li>
                                                  <li><a href="repair_halamanwo.php?year=<?php echo $tahunini-3;?><?php echo $locParam; ?>" data-wo-year="<?php echo $tahunini-3; ?>"><?php echo $tahunini-3; ?></a>
                                                  </li>
                                                </ul>
                                            </div>
                                            <table id="datatable-buttons" class="table table-striped table-bordered">
                                                <thead>
                                                    <tr>
                                                      <th class="wo-expand-col"></th>
                                                      <th>No</th>
                                                      <th>Work_order</th>
                                                      <th>Wo_date</th>
                                                      <th>SN</th>
                                                      <th>Injury</th>
                                                      <th>Job</th>
                                                      <th>Status</th>
                                                      <th>Customer</th>
                                                      <th>Site</th>
                                                      <th>Rcv_date</th>
                                                      <th>Insp_date</th>
                                                      <th>Size</th>
                                                      <th>Finish_dte</th>
                                                      <th>Invoice</th>
                                                      <th>Invoice Date</th>
                                                      <th>Repair_Loc</th>
                                                      <th>Create_by</th>
                                                      <th>Type</th>
                                                      <th class="wo-action-col">Action</th>
                                                    </tr>
                                                 </thead>
                                                <tbody></tbody>
                                            </table>
                                            </div>
                                            <div class="modal fade" id="editWorkOrderModal" tabindex="-1" role="dialog" aria-labelledby="editWorkOrderModalLabel" aria-hidden="true">
                                              <div class="modal-dialog" role="document">
                                                <div class="modal-content">
                                                  <form id="editWorkOrderForm" action="repair_updatewo.php" method="POST">
                                                    <div class="modal-header">
                                                      <button type="button" class="close" data-dismiss="modal" aria-label="Close"><span aria-hidden="true">&times;</span></button>
                                                      <h4 class="modal-title" id="editWorkOrderModalLabel">Edit Work Order</h4>
                                                    </div>
                                                    <div class="modal-body">
                                                      <input type="hidden" name="idwo" value="">
                                                      <input type="hidden" name="status" value="">
                                                      <div class="form-group">
                                                        <label for="editModalWo">Work Order</label>
                                                        <input type="text" class="form-control" id="editModalWo" name="wo" value="" required>
                                                      </div>
                                                      <div class="form-group">
                                                        <label for="editModalWoDate">Date</label>
                                                        <input type="date" class="form-control" id="editModalWoDate" name="date" value="" required>
                                                      </div>
                                                      <div class="form-group">
                                                        <label for="editModalInv">Invoice</label>
                                                        <input type="text" class="form-control" id="editModalInv" name="inv" value="">
                                                      </div>
                                                      <div class="form-group">
                                                        <label for="editModalInvDate">Invoice Date</label>
                                                        <input type="date" class="form-control" id="editModalInvDate" name="invdate" value="">
                                                      </div>
                                                    </div>
                                                    <div class="modal-footer">
                                                      <button type="submit" class="btn btn-success">Simpan</button>
                                                      <button type="button" class="btn btn-secondary" data-dismiss="modal">Batal</button>
                                                    </div>
                                                  </form>
                                                </div>
                                              </div>
                                            </div>
                                        </div>
                                    </div>
                                </div> 
                            </div>
          </div>
        </div>
                </div>
              </div>
            </div>
          </div>
        </div>
        <!-- /page content -->
        <!-- modal edit data tire inventory -->
        <?php } ?>
    <!-- footer content -->
    <footer>
      <div class="pull-right">
        Repair Jobcard
      </div>
      <div class="clearfix">
      </div>
    </footer>
    <!-- /footer content -->
       <!-- jQuery -->
    <script src="../vendors/jquery/dist/jquery.min.js"></script>
    <!-- Bootstrap -->
    <script src="../vendors/bootstrap/dist/js/bootstrap.min.js"></script>
    <!-- FastClick -->
    <script src="../vendors/fastclick/lib/fastclick.js"></script>
    <!-- NProgress -->
    <script src="../vendors/nprogress/nprogress.js"></script>
    <!-- iCheck -->
    <script src="../vendors/iCheck/icheck.min.js"></script>
    <!-- Datatables -->
    <script src="../vendors/jszip/dist/jszip.min.js"></script>
    <script src="../vendors/datatables.net/js/jquery.dataTables.min.js"></script>
    <script src="../vendors/datatables.net-bs/js/dataTables.bootstrap.min.js"></script>
    <script src="../vendors/datatables.net-buttons/js/dataTables.buttons.min.js"></script>
    <script src="../vendors/datatables.net-buttons-bs/js/buttons.bootstrap.min.js"></script>
    <script src="../vendors/datatables.net-buttons/js/buttons.flash.min.js"></script>
    <script src="../vendors/datatables.net-buttons/js/buttons.html5.min.js"></script>
    <script src="../vendors/datatables.net-buttons/js/buttons.print.min.js"></script>
    <script src="../vendors/datatables.net-fixedheader/js/dataTables.fixedHeader.min.js"></script>
    <script src="../vendors/datatables.net-keytable/js/dataTables.keyTable.min.js"></script>
    <script src="../vendors/datatables.net-responsive/js/dataTables.responsive.min.js"></script>
    <script src="../vendors/datatables.net-responsive-bs/js/responsive.bootstrap.js"></script>
    <script src="../vendors/datatables.net-scroller/js/datatables.scroller.min.js"></script>
    <script src="../vendors/pdfmake/build/pdfmake.min.js"></script>
    <script src="../vendors/pdfmake/build/vfs_fonts.js"></script>
    <!-- Custom Theme Scripts -->
    <script src="../build/js/custom.min.js"></script>
    <!-- Datatables -->
    <script>
      $(document).ready(function() {
        var currentYear = <?php echo json_encode((string) ($tahun ?? date('Y'))); ?>;
        var currentLoc = <?php echo json_encode(trim((string) ($loc ?? ''))); ?>;
        var currentUserName = <?php echo json_encode((string) ($name ?? '')); ?>;
        var currentMaxDate = <?php echo json_encode(date('Y-m-d')); ?>;
        var rowsById = {};

        function escapeHtml(value, fallback) {
          var str = (value === null || value === undefined || value === '')
            ? (fallback !== undefined ? fallback : '')
            : String(value);
          return str
            .replace(/&/g, '&amp;')
            .replace(/</g, '&lt;')
            .replace(/>/g, '&gt;')
            .replace(/"/g, '&quot;')
            .replace(/'/g, '&#39;');
        }

        function jobcardPdfFilename(data) {
          var parts = [data.wo, data.tire_sn, data.customer, data.site].map(function(value) {
            return (value || '').toString().replace(/\s+/g, ' ').trim().replace(/[\/\\:*?"<>|]/g, '');
          }).filter(function(value) {
            return value !== '';
          });

          return (parts.length ? parts.join('-') : 'Repair Jobcard') + '.pdf';
        }

        function jobcardPdfUrl(data) {
          return 'repair_jobcard_pdf.php/' + encodeURIComponent(jobcardPdfFilename(data)) + '?id=' + encodeURIComponent(data.id_wo || '');
        }

        function toDetailData(data) {
          return {
            detailId: data.id_wo || '',
            detailWorkOrder: data.wo || '',
            detailSize: data.size || '',
            detailSn: data.tire_sn || '',
            detailInjury: data.injury || '',
            detailJob: data.job_type || '',
            detailType: data.type || '',
            detailCustomer: data.customer || '',
            detailSite: data.site || '',
            detailReceivedDate: data.received_date || '',
            detailInspectDate: data.inspect_date || '',
            detailWoDate: data.wo_date || '',
            detailFinishDate: data.finish_date || '-',
            detailInvoice: data.invoice || '',
            detailInvoiceDate: data.invoice_date || '',
            detailRepairLoc: data.store_loc || '',
            detailCreateBy: data.createby || '',
            detailStatus: data.status || '',
            detailStatusClass: data.statusClass || '',
            detailPdfUrl: data.pdf_url || jobcardPdfUrl(data),
            detailAction: data.detailAction || 'none'
          };
        }

        function detailActionHtml(rowData) {
          var id = escapeHtml(rowData.detailId);
          var pdfUrl = rowData.detailPdfUrl || jobcardPdfUrl({
            id_wo: rowData.detailId,
            wo: rowData.detailWorkOrder,
            tire_sn: rowData.detailSn,
            customer: rowData.detailCustomer,
            site: rowData.detailSite
          });

          if (rowData.detailAction === 'complete') {
            return '' +
              '<span class="wo-detail-actions">' +
                '<button type="button" class="btn btn-sm btn-primary wo-edit-btn" data-id="' + id + '" title="Edit">' +
                  '<i class="fa fa-pencil"></i>' +
                '</button>' +
                '<a href="repair_jobcard.php?id=' + encodeURIComponent(rowData.detailId || '') + '" class="btn btn-sm btn-primary">Detail</a>' +
                '<a href="' + escapeHtml(pdfUrl) + '" target="_blank" rel="noopener" class="btn btn-sm btn-primary" title="Print PDF">' +
                  '<i class="fa fa-print"></i>' +
                '</a>' +
              '</span>';
          }

          if (rowData.detailAction === 'progress') {
            return '' +
              '<button type="button" class="btn btn-sm btn-primary wo-edit-btn" data-id="' + id + '" title="Edit">' +
                '<i class="fa fa-pencil"></i>' +
              '</button>';
          }

          return '<span class="text-muted">-</span>';
        }

        function detailItemHtml(label, value, valueHtml) {
          return '' +
            '<div class="wo-detail-label">' + escapeHtml(label, '-') + '</div>' +
            '<div class="wo-detail-value">' + (valueHtml || escapeHtml(value, '-')) + '</div>';
        }

        function formatWorkOrderDetail(rowData) {
          var statusClass = escapeHtml(rowData.detailStatusClass);
          var statusText = escapeHtml(rowData.detailStatus, '-');

          return '' +
            '<div class="wo-detail-panel">' +
              '<div class="wo-detail-section-title">Work Order Detail</div>' +
              '<div class="wo-detail-grid">' +
                detailItemHtml('Work_order', rowData.detailWorkOrder) +
                detailItemHtml('Wo_date', rowData.detailWoDate) +
                detailItemHtml('SN', rowData.detailSn) +
                detailItemHtml('Injury', rowData.detailInjury) +
                detailItemHtml('Job', rowData.detailJob) +
                detailItemHtml('Status', rowData.detailStatus, '<span class="wo-status-badge wo-status-' + statusClass + '">' + statusText + '</span>') +
                detailItemHtml('Customer', rowData.detailCustomer) +
                detailItemHtml('Site', rowData.detailSite) +
                detailItemHtml('Rcv_date', rowData.detailReceivedDate) +
                detailItemHtml('Insp_date', rowData.detailInspectDate) +
                detailItemHtml('Size', rowData.detailSize) +
                detailItemHtml('Finish_dte', rowData.detailFinishDate) +
                detailItemHtml('Invoice', rowData.detailInvoice) +
                detailItemHtml('Invoice Date', rowData.detailInvoiceDate) +
                detailItemHtml('Repair_Loc', rowData.detailRepairLoc) +
                detailItemHtml('Create_by', rowData.detailCreateBy) +
                detailItemHtml('Type', rowData.detailType) +
                detailItemHtml('Action', '', detailActionHtml(rowData)) +
              '</div>' +
            '</div>';
        }

        var exportHeaders = [
          'No', 'Work_order', 'Wo_date', 'SN', 'Injury', 'Job', 'Status',
          'Customer', 'Site', 'Rcv_date', 'Insp_date', 'Size', 'Finish_dte',
          'Invoice', 'Invoice Date', 'Repair_Loc', 'Create_by', 'Type'
        ];
        var exportColumnIndexes = [1, 2, 3, 4, 5, 6, 7, 8, 9, 10, 11, 12, 13, 14, 15, 16, 17, 18];

        function buildExportPayload(rows) {
          var body = (rows || []).map(function(row) {
            var showInvoice = (row.status === 'Complete' || row.status === 'Progress');
            return [
              row.no !== undefined && row.no !== null ? String(row.no) : '',
              row.wo || '',
              row.wo_date || '',
              row.tire_sn || '',
              row.injury || '',
              row.job_type || '',
              row.status || '',
              row.customer || '',
              row.site || '',
              row.received_date || '',
              row.inspect_date || '',
              row.size || '',
              row.finish_date || '-',
              showInvoice ? (row.invoice || '') : '',
              showInvoice ? (row.invoice_date || '') : '',
              row.store_loc || '',
              row.createby || '',
              row.type || ''
            ];
          });

          return {
            header: exportHeaders.slice(),
            footer: null,
            body: body
          };
        }

        function fetchAllFilteredRows(dt) {
          var params = $.extend(true, {}, dt.ajax.params() || {});
          params.start = 0;
          params.length = -1;
          params.year = currentYear;
          params.loc = currentLoc;

          return $.ajax({
            url: 'repair_halamanwo_data.php',
            type: 'GET',
            data: params,
            dataType: 'json'
          });
        }

        function renderPrintWindow(printWin, dt, config, exportData) {
          var title = typeof config.title === 'function' ? config.title() : (config.title || '*');
          if (title.indexOf('*') !== -1) {
            title = $.trim(title.replace('*', $('title').text()));
          }

          var rowHtml = function(cells, tag) {
            var out = '<tr>';
            for (var i = 0; i < cells.length; i++) {
              out += '<' + tag + '>' + escapeHtml(cells[i]) + '</' + tag + '>';
            }
            return out + '</tr>';
          };

          var tableHtml = '<table class="' + escapeHtml(dt.table().node().className) + '">';
          if (config.header !== false) {
            tableHtml += '<thead>' + rowHtml(exportData.header, 'th') + '</thead>';
          }
          tableHtml += '<tbody>';
          for (var j = 0; j < exportData.body.length; j++) {
            tableHtml += rowHtml(exportData.body[j], 'td');
          }
          tableHtml += '</tbody></table>';

          var headHtml = '<title>' + escapeHtml(title) + '</title>';
          var parser = document.createElement('a');
          $('style, link').each(function() {
            var el = $(this).clone()[0];
            if (el.nodeName.toLowerCase() === 'link') {
              parser.href = el.href;
              el.href = parser.href;
            }
            headHtml += el.outerHTML;
          });

          printWin.document.open();
          printWin.document.write('<!DOCTYPE html><html><head>' + headHtml + '</head><body></body></html>');
          printWin.document.close();
          printWin.document.body.innerHTML = '<h1>' + escapeHtml(title) + '</h1><div>' + (config.message || '') + '</div>' + tableHtml;
          if (typeof config.customize === 'function') {
            config.customize(printWin);
          }
          setTimeout(function() {
            if (config.autoPrint !== false) {
              printWin.focus();
              printWin.print();
              printWin.close();
            }
          }, 250);
        }

        function makeServerSideExportButton(extendType, extKey, labelText) {
          return {
            extend: extendType,
            className: 'btn-sm',
            exportOptions: {
              columns: exportColumnIndexes,
              orthogonal: 'export'
            },
            action: function(e, dt, button, config) {
              var self = this;
              var origButton = $.fn.dataTable.ext.buttons[extKey];
              var pageInfo = dt.page.info();
              var currentCount = dt.rows({ page: 'current' }).count();

              if (!origButton || !origButton.action) {
                return;
              }

              if (pageInfo.recordsDisplay <= currentCount) {
                origButton.action.call(self, e, dt, button, config);
                return;
              }

              var $btn = $(button);
              var originalHtml = $btn.html();

              if (extKey === 'print') {
                var printWin = window.open('', '');
                if (!printWin) {
                  alert('Mohon izinkan pop-up browser untuk mencetak seluruh data.');
                  return;
                }
                printWin.document.open();
                printWin.document.write('<p style="font-family:sans-serif;padding:24px;">Memuat seluruh data untuk dicetak...</p>');
                printWin.document.close();

                $btn.addClass('disabled').text('Loading...');
                fetchAllFilteredRows(dt).done(function(res) {
                  var exportPayload = buildExportPayload(res && res.data ? res.data : []);
                  renderPrintWindow(printWin, dt, config, exportPayload);
                }).fail(function() {
                  printWin.close();
                  alert('Gagal memuat data untuk dicetak.');
                }).always(function() {
                  $btn.removeClass('disabled').html(originalHtml);
                });
                return;
              }

              $btn.addClass('disabled').text('Loading...');
              fetchAllFilteredRows(dt).done(function(res) {
                var exportPayload = buildExportPayload(res && res.data ? res.data : []);

                if (extKey === 'copyHtml5') {
                  var newline = /\bWindows\b/.test(navigator.userAgent) ? '\r\n' : '\n';
                  var lines = [exportPayload.header.join('\t')];
                  for (var r = 0; r < exportPayload.body.length; r++) {
                    lines.push(exportPayload.body[r].join('\t'));
                  }
                  var tsv = lines.join(newline);
                  var showCopyFallback = function() {
                    var $hidden = $('<div/>').css({ height: 1, width: 1, overflow: 'hidden', position: 'fixed', top: 0, left: 0 });
                    var $ta = $('<textarea readonly/>').val(tsv).appendTo($hidden);
                    var $msg = $('<span>Tekan <i>Ctrl</i> atau <i>&#8984;</i> + <i>C</i> untuk menyalin data tabel ke clipboard.<br><br>Klik pesan ini atau tekan Escape untuk menutup.</span>').append($hidden);
                    dt.buttons.info('Copy to clipboard', $msg, 0);
                    $ta[0].focus();
                    $ta[0].select();
                    var $info = $msg.closest('.dt-button-info');
                    var closeInfo = function() {
                      $info.off('click.buttons-copy');
                      $(document).off('.buttons-copy');
                      dt.buttons.info(false);
                    };
                    $info.on('click.buttons-copy', closeInfo);
                    $(document).on('keydown.buttons-copy', function(ev) {
                      if (ev.keyCode === 27) closeInfo();
                    }).on('copy.buttons-copy cut.buttons-copy', closeInfo);
                  };

                  if (navigator.clipboard && navigator.clipboard.writeText) {
                    navigator.clipboard.writeText(tsv).then(function() {
                      dt.buttons.info('Copy to clipboard', 'Copied ' + exportPayload.body.length + ' rows to clipboard', 2000);
                    }).catch(showCopyFallback);
                  } else {
                    showCopyFallback();
                  }
                  return;
                }

                var origExportData = dt.buttons.exportData;
                dt.buttons.exportData = function() {
                  return exportPayload;
                };
                try {
                  origButton.action.call(self, e, dt, button, config);
                } finally {
                  dt.buttons.exportData = origExportData;
                }
              }).fail(function() {
                alert('Gagal mengekspor data ' + labelText + '.');
              }).always(function() {
                $btn.removeClass('disabled').html(originalHtml);
              });
            }
          };
        }

        function textColumnDef(fieldName) {
          return {
            data: fieldName,
            render: function(val, type) {
              if (type === 'display') {
                return escapeHtml(val);
              }
              return val || '';
            }
          };
        }

        var handleDataTableButtons = function() {
          if ($("#datatable-buttons").length) {
            $.fn.dataTable.ext.errMode = 'none';

            var workOrderTable = $("#datatable-buttons").DataTable({
              dom: '<"wo-dt-toolbar"Bf>r<"wo-table-scroll"t>ip',
              processing: true,
              serverSide: true,
              deferRender: true,
              searchDelay: 450,
              language: {
                processing: '<i class="fa fa-spinner fa-spin"></i> Memuat data work order...',
                loadingRecords: 'Memuat data...',
                zeroRecords: 'Data tidak ditemukan',
                emptyTable: 'Tidak ada data work order'
              },
              ajax: {
                url: 'repair_halamanwo_data.php',
                type: 'GET',
                data: function(d) {
                  d.year = currentYear;
                  d.loc = currentLoc;
                },
                error: function(xhr) {
                  if (xhr.status === 401) {
                    alert('Sesi login Anda telah berakhir. Silakan login kembali.');
                    window.location.href = 'login.php';
                    return;
                  }
                  $('#datatable-buttons tbody').html(
                    '<tr><td colspan="20" class="text-center text-danger" style="padding:20px;">Gagal memuat data work order. Silakan muat ulang halaman.</td></tr>'
                  );
                }
              },
              buttons: [
                makeServerSideExportButton('copy', 'copyHtml5', 'Copy'),
                makeServerSideExportButton('csv', 'csvHtml5', 'CSV'),
                makeServerSideExportButton('excel', 'excelHtml5', 'Excel'),
                makeServerSideExportButton('pdfHtml5', 'pdfHtml5', 'PDF'),
                makeServerSideExportButton('print', 'print', 'Print')
              ],
              scrollX: false,
              responsive: false,
              autoWidth: false,
              paging: true,
              pageLength: 10,
              lengthMenu: [[10, 25, 50, 100, -1], [10, 25, 50, 100, "All"]],
              order: [[ 1, "desc" ]],
              columns: [
                {
                  data: null,
                  orderable: false,
                  searchable: false,
                  className: 'wo-expand-cell',
                  render: function(val, type, row) {
                    if (type !== 'display' || row.status === 'w/ work_order') {
                      return '';
                    }
                    return '<button type="button" class="wo-expand-toggle" aria-expanded="false" title="Tampilkan detail">+</button>';
                  }
                },
                {
                  data: 'no',
                  searchable: false,
                  render: function(val) {
                    return val !== undefined && val !== null ? escapeHtml(val) : '';
                  }
                },
                {
                  data: 'wo',
                  render: function(val, type, row) {
                    if (type === 'display' && row.status === 'w/ work_order') {
                      return '<input type="text" class="wo-inline-input" name="wo" value="' + escapeHtml(val) + '" form="wo-update-form-' + escapeHtml(row.id_wo) + '" required>';
                    }
                    return type === 'display' ? escapeHtml(val) : (val || '');
                  }
                },
                {
                  data: 'wo_date',
                  render: function(val, type, row) {
                    if (type === 'display' && row.status === 'w/ work_order') {
                      return '<input type="date" class="wo-inline-input" name="date" value="' + escapeHtml(val) + '" max="' + escapeHtml(currentMaxDate) + '" form="wo-update-form-' + escapeHtml(row.id_wo) + '" required>';
                    }
                    return type === 'display' ? escapeHtml(val) : (val || '');
                  }
                },
                textColumnDef('tire_sn'),
                textColumnDef('injury'),
                {
                  data: 'job_type',
                  render: function(val, type, row) {
                    if (type === 'display') {
                      return '<span class="wo-job-badge wo-job-' + escapeHtml(row.statusClass) + '">' + escapeHtml(val) + '</span>';
                    }
                    return val || '';
                  }
                },
                {
                  data: 'status',
                  render: function(val, type, row) {
                    if (type === 'display') {
                      return '<span class="wo-status-badge wo-status-' + escapeHtml(row.statusClass) + '">' + escapeHtml(val) + '</span>';
                    }
                    return val || '';
                  }
                },
                textColumnDef('customer'),
                textColumnDef('site'),
                textColumnDef('received_date'),
                textColumnDef('inspect_date'),
                textColumnDef('size'),
                textColumnDef('finish_date'),
                {
                  data: 'invoice',
                  render: function(val, type, row) {
                    var visible = (row.status === 'Complete' || row.status === 'Progress');
                    if (!visible) return '';
                    return type === 'display' ? escapeHtml(val) : (val || '');
                  }
                },
                {
                  data: 'invoice_date',
                  render: function(val, type, row) {
                    var visible = (row.status === 'Complete' || row.status === 'Progress');
                    if (!visible) return '';
                    return type === 'display' ? escapeHtml(val) : (val || '');
                  }
                },
                textColumnDef('store_loc'),
                textColumnDef('createby'),
                textColumnDef('type'),
                {
                  data: null,
                  orderable: false,
                  searchable: false,
                  className: 'wo-action-cell',
                  render: function(val, type, row) {
                    if (type !== 'display') {
                      return '';
                    }
                    var idEscaped = escapeHtml(row.id_wo);
                    if (row.status === 'w/ work_order') {
                      return '' +
                        '<form id="wo-update-form-' + idEscaped + '" method="POST" action="repair_updatewo.php">' +
                          '<input type="hidden" name="name" value="' + escapeHtml(currentUserName) + '">' +
                          '<input type="hidden" name="idwo" value="' + idEscaped + '">' +
                          '<input type="hidden" name="status" value="Progress">' +
                        '</form>' +
                        '<button type="submit" class="btn btn-sm btn-primary" form="wo-update-form-' + idEscaped + '">' +
                          '<i class="fa fa-save"></i> Save' +
                        '</button>';
                    }
                    if (row.status === 'Complete') {
                      return '' +
                        '<span class="wo-action-group">' +
                          '<button type="button" class="btn btn-sm btn-primary wo-edit-btn" data-id="' + idEscaped + '" title="Edit">' +
                            '<i class="fa fa-pencil"></i>' +
                          '</button>' +
                          '<a href="repair_jobcard.php?id=' + encodeURIComponent(row.id_wo || '') + '" class="btn btn-sm btn-primary">Detail</a>' +
                          '<a href="' + escapeHtml(row.pdf_url || jobcardPdfUrl(row)) + '" target="_blank" rel="noopener" class="btn btn-sm btn-primary" title="Print PDF">' +
                            '<i class="fa fa-print"></i>' +
                          '</a>' +
                        '</span>';
                    }
                    if (row.status === 'Progress') {
                      return '' +
                        '<button type="button" class="btn btn-sm btn-primary wo-edit-btn" data-id="' + idEscaped + '" title="Edit">' +
                          '<i class="fa fa-pencil"></i>' +
                        '</button>';
                    }
                    return '';
                  }
                }
              ],
              createdRow: function(row, data) {
                var $tr = $(row);
                $tr.addClass('wo-data-row wo-row-status-' + (data.statusClass || 'default'));
                if (data.status === 'w/ work_order') {
                  $tr.addClass('wo-row-waiting');
                }
                $tr.data(toDetailData(data));
                if (data.id_wo) {
                  rowsById[String(data.id_wo)] = data;
                }
              },
              initComplete: function() {
                $('.wo-toolbar-year-filter').prependTo('.wo-dt-toolbar');
                refreshWorkOrderLayout(this.api());
              }
            });

            function refreshWorkOrderLayout(tableApi) {
              tableApi.columns.adjust();
              $('.right_col').css('min-height', '');
              $(window).trigger('resize');
            }

            workOrderTable.on('xhr.dt', function(e, settings, json) {
              rowsById = {};
              if (json && $.isArray(json.data)) {
                for (var i = 0; i < json.data.length; i++) {
                  if (json.data[i] && json.data[i].id_wo) {
                    rowsById[String(json.data[i].id_wo)] = json.data[i];
                  }
                }
              }
            });

            workOrderTable.on('draw.dt', function() {
              refreshWorkOrderLayout(workOrderTable);
            });

            $('.wo-year-filter').on('click', '.dropdown-menu a[data-wo-year]', function(event) {
              if (event.ctrlKey || event.metaKey || event.shiftKey || event.which === 2) {
                return;
              }
              event.preventDefault();
              var $link = $(this);
              var selectedYear = String($link.data('wo-year') || '');
              if (!selectedYear || selectedYear === currentYear) {
                return;
              }
              currentYear = selectedYear;
              $('.wo-year-filter-label').text(selectedYear);
              if (window.history && window.history.replaceState) {
                window.history.replaceState(null, '', $link.attr('href'));
              }
              workOrderTable.ajax.reload(null, true);
            });

            $(document).on('click', '.wo-edit-btn', function() {
              var id = String($(this).attr('data-id') || '');
              var rowData = rowsById[id] || null;
              var $modal = $('#editWorkOrderModal');

              if (!rowData) {
                var $tr = $(this).closest('tr');
                if ($tr.hasClass('child') || $tr.find('.wo-detail-panel').length) {
                  $tr = $tr.prev('tr');
                }
                var dtData = $tr.data() || {};
                rowData = {
                  id_wo: dtData.detailId || id,
                  status: dtData.detailStatus || 'Progress',
                  wo: dtData.detailWorkOrder || '',
                  wo_date: dtData.detailWoDate || '',
                  invoice: dtData.detailInvoice || '',
                  invoice_date: dtData.detailInvoiceDate || ''
                };
              }

              $modal.find('input[name="idwo"]').val(rowData.id_wo || id);
              $modal.find('input[name="status"]').val(rowData.status || 'Progress');
              $modal.find('input[name="wo"]').val(rowData.wo || '');
              $modal.find('input[name="date"]').val(rowData.wo_date || '');
              $modal.find('input[name="inv"]').val(rowData.invoice || '');
              $modal.find('input[name="invdate"]').val(rowData.invoice_date || '');
              $modal.modal('show');
            });

            function updateSavedInlineRow($tr, data) {
              var statusClass = escapeHtml(data.statusClass || 'progress');
              var statusText = escapeHtml(data.status || 'Progress');
              var id = escapeHtml(data.id_wo);
              var $cells = $tr.children('td');

              $tr.attr('class', function(index, className) {
                return (className || '')
                  .replace(/\bwo-row-waiting\b/g, '')
                  .replace(/\bwo-row-status-\S+/g, '')
                  .trim();
              });
              $tr.addClass('wo-row-status-' + statusClass);

              $cells.eq(0).html('<button type="button" class="wo-expand-toggle" aria-expanded="false" title="Tampilkan detail">+</button>');
              $cells.eq(2).text(data.wo || '');
              $cells.eq(6).html('<span class="wo-job-badge wo-job-' + statusClass + '">' + escapeHtml(data.job_type) + '</span>');
              $cells.eq(7).html('<span class="wo-status-badge wo-status-' + statusClass + '">' + statusText + '</span>');
              $cells.eq(3).text(data.wo_date || '');
              $cells.eq(12).text(data.size || '');
              $cells.eq(14).text(data.invoice || '');
              $cells.eq(15).text(data.invoice_date || '');
              $cells.eq(17).text(data.createby || '');
              $cells.eq(18).text(data.type || '');
              $cells.eq(19).html(
                '<button type="button" class="btn btn-sm btn-primary wo-edit-btn" data-id="' + id + '" title="Edit">' +
                  '<i class="fa fa-pencil"></i>' +
                '</button>'
              );

              $tr.data(toDetailData(data));
              if (data.id_wo) {
                rowsById[String(data.id_wo)] = data;
              }
              workOrderTable.ajax.reload(null, false);
            }

            $('#datatable-buttons tbody').on('submit', 'form[id^="wo-update-form-"]', function(event) {
              event.preventDefault();

              var form = this;
              var $form = $(form);
              var formId = $form.attr('id');
              var $row = $form.closest('tr');
              var $button = $('button[form="' + formId + '"]');
              var requestData = $form.serializeArray();

              $('[form="' + formId + '"]').not('button').each(function() {
                requestData = requestData.concat($(this).serializeArray());
              });
              requestData.push({ name: 'ajax', value: '1' });

              $button.data('original-html', $button.html());
              $button.prop('disabled', true).html('Saving...');

              $.ajax({
                url: $form.attr('action'),
                type: 'POST',
                data: $.param(requestData),
                dataType: 'json'
              }).done(function(response) {
                if (!response || !response.success) {
                  alert((response && response.message) || 'Gagal menyimpan WO.');
                  $button.prop('disabled', false).html($button.data('original-html'));
                  return;
                }

                updateSavedInlineRow($row, response);
                alert(response.message || 'Data WO berhasil disimpan.');
              }).fail(function(xhr) {
                var response = xhr.responseJSON || {};
                alert(response.message || 'Gagal menyimpan WO.');
                $button.prop('disabled', false).html($button.data('original-html'));
              });
            });

            $('#datatable-buttons tbody').on('click', '.wo-expand-toggle', function() {
              var $button = $(this);
              var tr = $button.closest('tr');
              var row = workOrderTable.row(tr);

              if (row.child.isShown()) {
                row.child.hide();
                tr.removeClass('shown');
                $button.removeClass('is-open').attr('aria-expanded', 'false').text('+').attr('title', 'Tampilkan detail');
              } else {
                row.child(formatWorkOrderDetail(tr.data())).show();
                tr.addClass('shown');
                $button.addClass('is-open').attr('aria-expanded', 'true').text('-').attr('title', 'Sembunyikan detail');
              }
            });
          }
        };

        TableManageButtons = function() {
          "use strict";
          return {
            init: function() {
              handleDataTableButtons();
            }
          };
        }();

        TableManageButtons.init();
      });
    </script>
    <script>
      $(function() {
        var currentLoc = <?php echo json_encode(trim((string) $loc)); ?>;
        var $woLinks = $('#sidebar-menu a[data-wo-menu-loc]');

        $woLinks.parent('li').removeClass('current-page');

        $woLinks.each(function() {
          var linkLoc = ($(this).data('wo-menu-loc') || '').toString();
          if (linkLoc.toLowerCase() === currentLoc.toLowerCase()) {
            $(this).parent('li').addClass('current-page');
          }
        });

        // Close sidebar when close button clicked on mobile
        $('#menu_toggle_close').on('click', function(e) {
          e.preventDefault();
          $('body').removeClass('nav-md').addClass('nav-sm');
        });
      });
    </script>
  </body>
</html>
