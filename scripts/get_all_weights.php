<?php

include_once dirname(__FILE__)."/../includes/database_functions.php";
$db_test = db::test_connection();

if(isset($db_test['error'])) {
	$return['error'] = $db_test['error'];
}
else {
	$db = new db();
	$weights = $db->get_all_values("SELECT * FROM WTR_WEIGHT ORDER BY date_added ASC");
	
	if(!isset($weights['error'])) {
		$return = $weights;
	}
	else {
		$return['error'] = $weights['error'];
	}
}

echo json_encode($return);

?>