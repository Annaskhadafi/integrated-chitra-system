<?php session_start();?>
<!DOCTYPE html>
<html lang="en">
  <?php 
    include "header.php"; // call sectionhead.php as library
    require_once __DIR__ . '/job_order.php';

    function repair_jobcard_pdf_filename_url($workOrder)
    {
        $parts = array(
            $workOrder['wo'] ?? '',
            $workOrder['tire_sn'] ?? '',
            $workOrder['customer'] ?? '',
            $workOrder['site'] ?? ''
        );

        $parts = array_map(function($value) {
            $value = preg_replace('/\s+/', ' ', trim((string) $value));
            return preg_replace('/[\/\\\\:*?"<>|]/', '', $value);
        }, $parts);

        $parts = array_filter($parts, function($value) {
            return $value !== '';
        });

        $filename = implode('-', $parts);
        return ($filename !== '' ? $filename : 'Repair Jobcard') . '.pdf';
    }

    function h($value)
    {
        return htmlspecialchars((string) ($value ?? ''), ENT_QUOTES, 'UTF-8');
    }
  ?>
  <body class="nav-md repair-jobcard-print-page">
    <div class="container body">
      <div class="main_container">
        <?php 
          include "template_menu.php";
        ?>
        <!-- page content -->
        <div class="right_col" role="main">
          <div class="">
                <?php 
                    $idwo = $_GET['id'] ?? '';
                    $found = jobcard_query($koneksi3, 'SELECT * FROM work_order WHERE id_wo = ? LIMIT 1', array($idwo));
                    $data = $found[0] ?? array();
                    $jobcard = jobcard_data($koneksi3, $idwo);
                    $remark = $data['remark'] ?? '';
                    $pdfUrl = 'repair_jobcard_pdf.php/' . rawurlencode(repair_jobcard_pdf_filename_url($data)) . '?id=' . urlencode($idwo);
                ?>
            <div class="clearfix"></div>
            <div class="row">
              <div class="col">
                <div class="x_panel">
                  <div class="x_title">
                    <h2>Repair Jobcard : <u><?php echo h($data['wo'] ?? ''); ?></u></h2>
                    <img src="images/cp_logo.png" alt="Logo">
                  </div>
                  <div class="x_content">
                    <section class="content invoice">
                      <!-- info row -->
                      <div class="row invoice-info">
                        <div class="col-sm-4 invoice-col">
                          <address>
                            <table>
                              <tr>
                                <td style="width: 100px;"><strong>Customer</strong></td>
                                <td>: <?php echo h($data['customer'] ?? ''); ?></td>
                              </tr>
                              <tr>
                                <td><strong>Project</strong></td>
                                <td>: <?php echo h($data['site'] ?? ''); ?></td>
                              </tr>
                              <tr>
                                <td><strong>Serial Number</strong></td>
                                <td>: <?php echo h($data['tire_sn'] ?? ''); ?></td>
                              </tr>
                            </table>
                          </address>
                        </div>

                        <div class="col-sm-4 invoice-col">
                          <address>
                            <table>
                              <tr>
                                <td style="width: 100px;"><strong>Tyre Brand</strong></td>
                                <td>: <?php echo h($data['brand'] ?? ''); ?></td>
                              </tr>
                              <tr>
                                <td><strong>Tyre Pattern</strong></td>
                                <td>: <?php echo h($data['pattern'] ?? ''); ?></td>
                              </tr>
                              <tr>
                                <td><strong>Tyre Size</strong></td>
                                <td>: <?php echo h($data['size'] ?? ''); ?></td>
                              </tr>
                              <tr>
                                <td><strong>Tyre Type</strong></td>
                                <td>: <?php echo h($data['type'] ?? ''); ?></td>
                              </tr>
                            </table>
                          </address>
                        </div>

                        <div class="col-sm-4 invoice-col">
                          <address>
                            <table>
                              <tr>
                                <td style="width: 110px;"><strong>Wo Date</strong></td>
                                <td>: <?php echo h($data['wo_date'] ?? ''); ?></td>
                              </tr>
                              <tr>
                                <td><strong>Progress Date</strong></td>
                                <td>: <?php echo h($jobcard['progress_date']); ?></td>
                              </tr>
                              <tr>
                                <td><strong>Finish Date</strong></td>
                                <td>: <?php echo h($jobcard['finish_date']); ?></td>
                              </tr>
                              <tr>
                                <td><strong>Injury</strong></td>
                                <td>: <?php echo h($remark); ?></td>
                              </tr>
                            </table>
                          </address>
                        </div>
                      </div>
                      <!-- /.row -->

                      <!-- Table row -->
                      <div class="row">
                        <div class="table-responsive" style="width: 100%;">
                            <?php
                                foreach ($jobcard['processes'] as $proseske_val => $jobs) {
                                ?>
                                  <table class="table table-striped">
                                    <thead>
                                      <tr>
                                        <th colspan="7" style="background: #f2f2f2; font-weight: bold; border: 1px solid #666;">Process #<?php echo h($proseske_val); ?></th>
                                      </tr>
                                      <tr>
                                        <th style="width: 15%;">Injuries</th>
                                        <th style="width: 12%;">Date</th>
                                        <th style="width: 15%;">Process</th>
                                        <th style="width: 21%;">Material</th>
                                        <th style="width: 10%;">Qty</th>
                                        <th style="width: 13%;">Duration (Min)</th>
                                        <th style="width: 14%;">Manpower</th>
                                      </tr>
                                    </thead>
                                    <tbody>
                                        <?php
                                            $total_time = 0;
                                            foreach ($jobs as $row) {
                                                $job = $row['job'];
                                                $time = (float) $row['time'];
                                                $total_time += $time;
                                                ?>
                                                <tr>
                                                    <td><?php if($job=='Dimensi Luka'){ echo h($row['note']); } elseif($job=='Skiving') { echo h($remark); } ?></td>
                                                    <td><?php echo h($row['tanggal']); ?></td>
                                                    <td><?php if ($time == 0){ echo "<s>".h($job)."</s>"; } else { echo h($job); } ?></td>
                                                    <td><?php echo h($row['material_text']); ?></td>
                                                    <td><?php echo h($row['qty_text']); ?></td>
                                                    <td><?php echo h($row['time']); ?></td>
                                                    <td><?php echo h($row['person']); ?></td>
                                                </tr>
                                            <?php
                                            }
                                        ?>
                                        <tr style="background-color: #fafafa;">
                                            <td></td>
                                            <td></td>
                                            <td></td>
                                            <td></td>
                                            <td style="text-align: right;"><strong>Total Duration:</strong></td>
                                            <td><strong><?php echo number_format($total_time/60,2); ?></strong></td>
                                            <td><strong>Hours</strong></td>
                                        </tr> 
                                    </tbody>
                                  </table>
                                <?php    
                                }
                            ?>
                        </div>
                      </div>
                      <!-- /.row -->

                      <!-- Footer Area -->
                      <div class="repair-print-footer">
                        <div class="repair-print-sign">
                          <p class="lead">Quality Check:</p>
                          <div class="repair-sign-box"></div>
                          <p style="margin-top: 5px; font-size: 11px;">Sign</p>
                        </div>
                        
                        <div class="repair-print-material">
                            <table class="table table-striped" style="margin: 0;">
                                <thead>
                                    <tr>
                                        <th>Material Summary</th>
                                        <th>Qty</th>
                                        <th>Uom</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <?php if (count($jobcard['summary']) > 0): ?>
                                        <?php foreach ($jobcard['summary'] as $value): ?>
                                            <tr>
                                                <td><?php echo h($value['material']); ?></td>
                                                <td><?php echo h($value['qty']); ?></td>
                                                <td><?php echo h($value['uom']); ?></td>
                                            </tr>
                                        <?php endforeach; ?>
                                    <?php else: ?>
                                        <tr>
                                            <td colspan="3" style="text-align: center; color: #999;">No material used</td>
                                        </tr>
                                    <?php endif; ?>
                                </tbody>
                            </table>
                        </div>
                      </div>
                      <!-- /.row -->

                      <!-- Tombol Print di Web Web Screen -->
                      <div class="row no-print" style="margin-top: 20px;">
                        <div class="col-xs-12">
                          <a
                            class="btn btn-default"
                            href="<?php echo h($pdfUrl); ?>"
                            target="_blank"
                            rel="noopener"
                          >
                            <i class="fa fa-print"></i> Print Jobcard
                          </a>
                        </div>
                      </div>
                    </section>
                  </div>
                </div>
              </div>
            </div>
          </div>
        </div>
        <!-- /page content -->
      </div>
    </div>

    <!-- jQuery & Bootstrap -->
    <script src="../vendors/jquery/dist/jquery.min.js"></script>
    <script src="../vendors/bootstrap/dist/js/bootstrap.bundle.min.js"></script>
    <script src="../build/js/custom.min.js"></script>
  </body>
</html>
