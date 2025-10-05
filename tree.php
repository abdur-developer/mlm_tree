<?php
include('connect.php');

$nodeid = isset($_GET['repID']) ? $_GET['repID'] : null;

if (!$nodeid) {
    die("Error: repID not provided");
}

// Function to count child nodes
function child_data_count($parentID, $con) {
    $stmt = $con->prepare("SELECT COUNT(*) as count FROM mlm_rep WHERE parentID = ?");
    $stmt->bind_param("i", $parentID);
    $stmt->execute();
    $result = $stmt->get_result()->fetch_assoc();
    $stmt->close();
    return $result['count'];
}

// Function to get child data
function child_data($parentID, $con) {
    $stmt = $con->prepare("
        SELECT a.*, b.name as sponsorName, c.name as parentName 
        FROM mlm_rep a 
        LEFT JOIN mlm_rep b ON a.sponsorID = b.recordID 
        LEFT JOIN mlm_rep c ON a.parentID = c.recordID 
        WHERE a.parentID = ?
    ");
    $stmt->bind_param("i", $parentID);
    $stmt->execute();
    $result = $stmt->get_result()->fetch_all(MYSQLI_ASSOC);
    $stmt->close();
    return $result;
}

// Function to get tree data
function tree_data($nodeid, $con) {
    $stmt = $con->prepare("SELECT * FROM mlm_rep WHERE recordID = ? AND repID = ?");
    $stmt->bind_param("ii", $_GET['nodeID'], $nodeid);
    $stmt->execute();
    $result = $stmt->get_result()->fetch_assoc();
    $stmt->close();

    $data = [];
    if ($result) {
        if ($result['leg']) {
            $data['left'] = $result['name'];
            $data['right'] = '';
            $data['leftID'] = $result['repID'];
            $data['rightID'] = '';
        } else {
            $data['right'] = $result['name'];
            $data['left'] = '';
            $data['rightID'] = $result['repID'];
            $data['leftID'] = '';
        }
        $data['recordID'] = $result['recordID'];
        $data['child_data_count'] = child_data_count($result['recordID'], $con);
    }
    return $data;
}
?>
<!DOCTYPE html>
<html lang="en">
	<head>
		<meta charset="utf-8">
		<meta http-equiv="X-UA-Compatible" content="IE=edge">
		<meta name="viewport" content="width=device-width, initial-scale=1">
		<meta name="description" content="">
		<meta name="author" content="">
		<title>Mlml Website - Tree</title>
		<link href="vendor/bootstrap/css/bootstrap.min.css" rel="stylesheet">
		<link href="vendor/metisMenu/metisMenu.min.css" rel="stylesheet">
		<link href="dist/css/sb-admin-2.css" rel="stylesheet">
		<link href="vendor/font-awesome/css/font-awesome.min.css" rel="stylesheet" type="text/css">
	</head>
	<body>
		<div id="wrapper">
			<div id="page-wrapper">
				<div class="container-fluid">
					<div class="row">
						<div class="col-lg-12"></div>
					</div>
					<div class="row">
						<div class="col-lg-12">
							<div class="table-responsive">
								<table class="table" align="center" border="0" style="text-align:center">
									<tr height="150">
										<?php
										$data = tree_data($nodeid, $con);
										?>
										<td></td>
										<td colspan="2"><i class="fa fa-user fa-4x" style="color:#1430B1"></i><p><?php echo htmlspecialchars($nodeid); ?></p></td>
										<td></td>
									</tr>
									<?php if ($data['child_data_count']): ?>
										<tr height="150">
											<?php
											$childData = child_data($data['recordID'], $con);
											$first_left_user = $first_right_user = '';
											$first_left_user_id = $first_right_user_id = null;

											foreach ($childData as $value) {
												if ($value['leg']) {
													$first_right_user = $value['name'];
													$first_right_user_id = $value['recordID'];
												} else {
													$first_left_user = $value['name'];
													$first_left_user_id = $value['recordID'];
												}
											}
											?>
											<td colspan="2">
												<?php if ($first_left_user): ?>
													<a href="javascript:void(0);">
														<i class="fa fa-user fa-4x" style="color:#D520BE"></i>
														<p><?php echo htmlspecialchars($first_left_user); ?></p>
													</a>
												<?php else: ?>
													<i class="fa fa-user fa-4x" style="color:#D520BE"></i>
												<?php endif; ?>
											</td>
											<td colspan="2">
												<?php if ($first_right_user): ?>
													<a href="javascript:void(0);">
														<i class="fa fa-user fa-4x" style="color:#D520BE"></i>
														<p><?php echo htmlspecialchars($first_right_user); ?></p>
													</a>
												<?php else: ?>
													<i class="fa fa-user fa-4x" style="color:#D520BE"></i>
												<?php endif; ?>
											</td>
										</tr>
									<?php endif; ?>

									<tr height="150">
										<?php
										$second_left_user = $second_right_user = $third_left_user = $third_right_user = '';
										$second_left_user_id = $second_right_user_id = $third_left_user_id = $third_right_user_id = null;

										// Getting second-level child data
										$second_level_data_left = child_data($first_left_user_id, $con);
										foreach ($second_level_data_left as $value) {
											if ($value['leg']) {
												$second_left_user = $value['name'];
												$second_left_user_id = $value['recordID'];
											} else {
												$second_right_user = $value['name'];
												$second_right_user_id = $value['recordID'];
											}
										}

										$second_level_data_right = child_data($first_right_user_id, $con);
										foreach ($second_level_data_right as $value) {
											if ($value['leg']) {
												$third_left_user = $value['name'];
												$third_left_user_id = $value['recordID'];
											} else {
												$third_right_user = $value['name'];
												$third_right_user_id = $value['recordID'];
											}
										}
										?>

										<!-- Second and Third Level Users -->
										<td>
											<?php if ($second_left_user): ?>
												<a href="tree.php?search-id=<?php echo htmlspecialchars($second_left_user); ?>">
													<i class="fa fa-user fa-4x" style="color:#361515"></i>
													<p><?php echo htmlspecialchars($second_left_user); ?></p>
												</a>
											<?php else: ?>
												<i class="fa fa-user fa-4x" style="color:#361515"></i>
											<?php endif; ?>
										</td>
										<td>
											<?php if ($second_right_user): ?>
												<a href="tree.php?search-id=<?php echo htmlspecialchars($second_right_user); ?>">
													<i class="fa fa-user fa-4x" style="color:#361515"></i>
													<p><?php echo htmlspecialchars($second_right_user); ?></p>
												</a>
											<?php else: ?>
												<i class="fa fa-user fa-4x" style="color:#361515"></i>
											<?php endif; ?>
										</td>
										<td>
											<?php if ($third_left_user): ?>
												<a href="tree.php?search-id=<?php echo htmlspecialchars($third_left_user); ?>">
													<i class="fa fa-user fa-4x" style="color:#361515"></i>
													<p><?php echo htmlspecialchars($third_left_user); ?></p>
												</a>
											<?php else: ?>
												<i class="fa fa-user fa-4x" style="color:#361515"></i>
											<?php endif; ?>
										</td>
										<td>
											<?php if ($third_right_user): ?>
												<a href="tree.php?search-id=<?php echo htmlspecialchars($third_right_user); ?>">
													<i class="fa fa-user fa-4x" style="color:#361515"></i>
													<p><?php echo htmlspecialchars($third_right_user); ?></p>
												</a>
											<?php else: ?>
												<i class="fa fa-user fa-4x" style="color:#361515"></i>
											<?php endif; ?>
										</td>
									</tr>
								</table>
							</div>
						</div>
					</div>
				</div>
			</div>
		</div>

		<!-- jQuery -->
		<script src="vendor/jquery/jquery.min.js"></script>
		<!-- Bootstrap Core JavaScript -->
		<script src="vendor/bootstrap/js/bootstrap.min.js"></script>
		<!-- Metis Menu Plugin JavaScript -->
		<script src="vendor/metisMenu/metisMenu.min.js"></script>
		<!-- Custom Theme JavaScript -->
		<script src="dist/js/sb-admin-2.js"></script>
	</body>
</html>
