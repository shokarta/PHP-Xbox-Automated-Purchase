<?php

	if (!defined('INTERNAL_CALL')) {
		header('Content-type: application/json');
	}

	require_once("config.php");
	require_once("tokenCheck.php");
	

	$header = [
		"ms-cv: 0",
		"Referer: https://www.xbox.com/",
		"x-ms-api-version: 1.0",
		"Authorization: XBL3.0 x=" . json_decode(file_get_contents($GLOBALS["file"]["webToken"]), true)["DisplayClaims"]["xui"][0]["uhs"] . ";" . json_decode(file_get_contents($GLOBALS["file"]["webToken"]), true)["Token"],
		"Origin: https://www.xbox.com"
	];

	$ch = curl_init();
		
	curl_setopt($ch, CURLOPT_URL, "https://emerald.xboxservices.com/xboxcomfd/PRODUCTaCTIONS/".$_GET["productId"]."?locale=".$GLOBALS['preferredLocale']);
	curl_setopt($ch, CURLOPT_HTTPHEADER, $header);
	curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
		
	$response = curl_exec($ch);
	$error = curl_error($ch);
	
	curl_close($ch);
	
	echo $response;
	
//	$array = json_decode($response, true);
	
//	$actionTypes = array_column($array['productActions'][0]['productActions'], 'actionType');
//	echo json_encode($actionTypes);

?>