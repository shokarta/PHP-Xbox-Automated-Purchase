<?php

	if (!defined('INTERNAL_CALL')) {
		header('Content-type: application/json');
	}

	require_once("config.php");
	require_once("tokenCheck.php");
	

	$owned = [
		"GamesCount" => 0,
		"DurablesCount" => 0,
		"Games" => [],
		"Durables" => []
	];
	
	$continuationToken = null;

		$header = [
			"Content-Type: application/json; charset=utf-8",
			"Authorization: XBL3.0 x=" . json_decode(file_get_contents($GLOBALS["file"]["webToken"]), true)["DisplayClaims"]["xui"][0]["uhs"] . ";" . json_decode(file_get_contents($GLOBALS["file"]["webToken"]), true)["Token"],
			"Host: collections.mp.microsoft.com",
			"User-Agent: Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/150.0.0.0 Safari/537.36 Edg/150.0.0.0"
		];
		$post = [
			"maxPageSize" => 200,
			"excludeDuplicated" => true,
			"expandSatisfyingItems" => true,
			"market" => "neutral",
			"entitlementFilters" => ["*:Game", "*:Durable", "*:Consumable", "*:UnmanagedConsumable"]			// Game / Application / Durable / Consumable / UnmanagedConsumable / Pass		https://learn.microsoft.com/en-us/gaming/gdk/docs/store/commerce/service-to-service/microsoft-store-apis/xstore-v8-query-for-products?view=gdk-2604#product-type-values-and-meaning
		];

	do {
		if ($continuationToken !== null) { $post["continuationToken"] = $continuationToken; }		// include continuationToken if exist

		$ch = curl_init();
			
		curl_setopt($ch, CURLOPT_URL, "https://collections.mp.microsoft.com/v8.0/collections/b2bLicensePreview");
		curl_setopt($ch, CURLOPT_HTTPHEADER, $header);
		curl_setopt($ch, CURLOPT_POSTFIELDS, json_encode($post, JSON_UNESCAPED_SLASHES));
		curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
			
		$response = curl_exec($ch);
		$error = curl_error($ch);
		
		curl_close($ch);
		
		$array = json_decode($response, true);
		if (!empty($array["items"])) {
			foreach ($array['items'] as $item) {
				$entry = [
					//"productKind" => $item['productKind'],
					"productId" => strtoupper($item['productId']),
					"skuId" => $item['skuId']
				];
				
				switch ($item["productKind"]) {
					case "Game":
						if (!in_array($entry, $owned["Games"], true)) { $owned["Games"][] = $entry; }
					break;
					case "Durable":
						if (!in_array($entry, $owned["Durables"], true)) { $owned["Durables"][] = $entry; }
					break;
				}
			}
		}
		
		$continuationToken = $array["continuationToken"] ?? null;
	
	} while ($continuationToken !== null);
	
	
	$owned["GamesCount"] = count($owned["Games"]);
	$owned["DurablesCount"] = count($owned["Durables"]);
	//echo count($owned["Games"]) . " // " . count($owned["Durables"]);
	
	echo json_encode($owned, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES);

?>