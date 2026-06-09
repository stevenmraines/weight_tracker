<?php

if(file_get_contents("php://input") !== '') {
	include_once dirname(__FILE__)."/../../includes/database_functions.php";
	$db_test = db::test_connection();

	if(isset($db_test['error'])) {
		$return['error'] = $db_test['error'];
	}
	else {
		$db = new db();
		
		$post = json_decode(file_get_contents('php://input'));
		
		$query = "INSERT INTO WTR_WEIGHT SET weight=" . $db->clean_string($post->weight);
		
		$insert_id = $db->insert_into_table($query);
		
		if(!isset($insert_id['error'])) {
			$return['insert_id'] = $insert_id;
		}
		else {
			$return['insert_id']['error'] = $insert_id['error'];
		}
	}

	echo json_encode($return);
}

?>