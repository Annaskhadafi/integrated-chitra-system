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
                    $idwo_sql = mysqli_real_escape_string($koneksi3, $idwo);
                    $perintah = mysqli_query($koneksi3, "SELECT * FROM work_order WHERE id_wo='$idwo_sql'");
                    $data = mysqli_fetch_array($perintah) ?: array();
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
                                <?php
                                    $perintah = mysqli_query($koneksi3, "SELECT DATE(date) AS date FROM job WHERE wo='$idwo_sql' AND job='Skiving' ORDER BY date ASC LIMIT 1");
                                    $row = mysqli_fetch_array($perintah);
                                    $progress_date = $row['date'] ?? '';
                                    $perintah = mysqli_query($koneksi3, "SELECT DATE(date) AS date FROM job WHERE wo='$idwo_sql' AND job='Painting' ORDER BY date DESC LIMIT 1");
                                    $row = mysqli_fetch_array($perintah);
                                    $finish_date = $row['date'] ?? '';
                                ?>
                                <td><strong>Progress Date</strong></td>
                                <td>: <?php echo h($progress_date); ?></td>
                              </tr>
                              <tr>
                                <td><strong>Finish Date</strong></td>
                                <td>: <?php echo h($finish_date); ?></td>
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
                                // Di luar loop proses agar summary mencakup SEMUA proses
                                $material_summary = array();

                                $perintah1 = mysqli_query($koneksi3, "SELECT DISTINCT proseske FROM job WHERE wo='$idwo_sql' ORDER BY proseske ASC");
                                while($data1 = mysqli_fetch_array($perintah1)){
                                    $proseske_val = $data1['proseske'];
                                    $proseske_sql = mysqli_real_escape_string($koneksi3, (string) $proseske_val);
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
                                        <th style="width: 25%;">Material</th>
                                        <th style="width: 10%;">Qty</th>
                                        <th style="width: 13%;">Duration (Min)</th>
                                        <th style="width: 10%;">Manpower</th>
                                      </tr>
                                    </thead>
                                    <tbody>
                                        <?php
                                            $material = array();
                                            $satuan = array();
                                            $jmlh = array();
                                            $perintah2 = mysqli_query($koneksi3, "SELECT 
                                                                                  b.material_name,
                                                                                  b.smu, 
                                                                                  a.qty,
                                                                                  CONCAT(a.wo, a.job, a.proseske) AS kunci 
                                                                                FROM job a
                                                                                LEFT JOIN material_stock b ON a.material = b.id_matstock
                                                                                WHERE a.wo = '$idwo_sql' AND a.proseske = '$proseske_sql'");
                                            while ($data2 = mysqli_fetch_array($perintah2)) {
                                                $kunci = $data2['kunci'];
                                                $nama = trim((string) ($data2['material_name'] ?? ''));
                                                $smu = trim((string) ($data2['smu'] ?? ''));
                                                $qty = is_numeric($data2['qty']) ? (float) $data2['qty'] : 0;

                                                if ($nama === '') {
                                                    continue;
                                                }

                                                $material[$kunci] = isset($material[$kunci]) ? $material[$kunci] . ", " . $nama : $nama;
                                                $jmlh[$kunci] = ($jmlh[$kunci] ?? 0) + $qty;
                                                $satuan[$kunci] = $smu;

                                                $summary_key = $nama . '|' . $smu;
                                                if (!isset($material_summary[$summary_key])) {
                                                    $material_summary[$summary_key] = array(
                                                        'material' => $nama,
                                                        'qty' => 0,
                                                        'uom' => $smu
                                                    );
                                                }
                                                $material_summary[$summary_key]['qty'] += $qty;
                                            }

                                            $total_time = 0;
                                            $perintah3 = mysqli_query($koneksi3, "SELECT DISTINCT wo, job, DATE(date) AS date, time, person, note, proseske,
                                                                                  CONCAT(wo, job, proseske) AS kunci  
                                                                                  FROM job 
                                                                                  WHERE wo='$idwo_sql' AND proseske = '$proseske_sql'
                                                                                  ORDER BY " . JOB_ORDER_SQL . ", date ASC");
                                            while($data3 = mysqli_fetch_array($perintah3)){
                                                $job = $data3['job'];
                                                $time = (float) $data3['time'];
                                                $kunci = $data3['kunci'];
                                                $total_time += $time;
                                                ?>
                                                <tr>
                                                    <td><?php if($job=='Dimensi Luka'){ echo h($data3['note']); } elseif($job=='Skiving') { echo h($remark); } ?></td>
                                                    <td><?php echo h($data3['date']); ?></td>
                                                    <td><?php if ($time == 0){ echo "<s>".h($job)."</s>"; } else { echo h($job); } ?></td>
                                                    <td><?php echo h($material[$kunci] ?? '-'); ?></td>
                                                    <td><?php echo h(($jmlh[$kunci] ?? 0) . " " . ($satuan[$kunci] ?? "")); ?></td>
                                                    <td><?php echo h($data3['time']); ?></td>
                                                    <td><?php echo h($data3['person']); ?></td>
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
                                    <?php if (count($material_summary) > 0): ?>
                                        <?php foreach ($material_summary as $value): ?>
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
