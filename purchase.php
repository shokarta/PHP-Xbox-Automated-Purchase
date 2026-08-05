<?php

	if (!defined('INTERNAL_CALL')) {
		header('Content-type: application/json');
	}

	require_once("config.php");
	require_once("tokenCheck.php");
	

	$params = [
		"market" => $GLOBALS['preferredMarket'],
		"language" => $GLOBALS['preferredLocale'],
		"appId" => "XEWeb",
		"appVersion" => "150.0.0.0",
		"appName" => "Play Xbox",
		"osVersion" => "19.0.0",
		"deviceFamily" => "Web",
		"deviceId" => null,
		"deviceType" => "Browser: edge",
		"clientName" => "XEWeb",
		"paymentsPartnerName" => "playxbox",
		"riskPartnerName" => "playxbox",
		"flowSource" => "BuyButton"
	];
		
	$header = [
		"Content-Type: application/json",
			
		"ms-cv: 0",
		"Referer: https://play.xbox.com",
			
		"x-ms-api-version: 1.0",
		"x-ms-iana-timezone-id: " . date_default_timezone_get(),
		"x-ms-timezone-offset-minutes: " . -(new DateTime())->getOffset() / 60,
		
		"Authorization: XBL3.0 x=" . json_decode(file_get_contents($GLOBALS["file"]["webToken"]), true)["DisplayClaims"]["xui"][0]["uhs"] . ";" . json_decode(file_get_contents($GLOBALS["file"]["webToken"]), true)["Token"],
		"Origin: https://play.xbox.com"
	];

	$post = [
		"productId" => $_GET["productId"],
		"campaignId" => "CloudGaming.Web",
		"includeOrderDocument" => false,
		"allowAsyncPurchase" => true,
		"callerApplicationId" => "edgewater_xgpusub"
	];

	$ch = curl_init();
		

	//curl_setopt($ch, CURLOPT_URL, "https://www.microsoft.com/store/purchase/buynowui/buynow?ms-cv=0&noCanonical=true&market=".$GLOBALS['preferredMarket']."&locale=".$GLOBALS['preferredLocale']."&clientName=XboxCom");
	//curl_setopt($ch, CURLOPT_URL, "https://www.microsoft.com/store/buynow?noCanonical=true&market=".$GLOBALS['preferredMarket']."&locale=".$GLOBALS['preferredLocale']."&clientName=XboxCom");
	curl_setopt($ch, CURLOPT_URL, "https://play.xbox.com/api/purchasecore/PurchaseFlow/createOrder?".http_build_query($params));
	curl_setopt($ch, CURLOPT_HTTPHEADER, $header);
	curl_setopt($ch, CURLOPT_POSTFIELDS, json_encode($post, JSON_UNESCAPED_SLASHES));
	curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
		
	$response = curl_exec($ch);
	$error = curl_error($ch);
	
	$array = json_decode($response, true);		// {"orderId":"6cf6d186-fff0-4fe6-bc85-947fb0448b79","productId":"C14W036LLXHF","skuId":"0001","availabilityId":"B1S8ZS4T615H","productKind":"Durable","scenario":"ImmediatelyPurchased"}
												// {"error":{"code":"AlreadyOwnsContent","classification":"User","message":"Error creating order: Processing of the HTTP request resulted in an error. StatusCode: Forbidden, Purchase : AlreadyOwnsContent : Purchase policy restricts user msa:914797979216726 from purchasing certain content multiple times"},"scenario":"Error"}
		
	if (isset($array['error']['code'])) {
		echo json_encode(["productId" => $_GET["productId"], "status" => "error", "code" => $array['error']['code']]);
	}
	else {
		echo json_encode(["productId" => $_GET["productId"], "status" => "success", "cartId" => $array['cartId']]);
	}
		
	curl_close($ch);

?>