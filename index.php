<!DOCTYPE html>
<html>
	<head>
		<title>Xbox Free Item Acquirer</title>
		<link rel="icon" type="image/x-icon" href="Xbox_icon.ico">
		<style>
		* {
			font-family: Arial, sans-serif !important;
			font-size: 10pt !important;
		}
		</style>
	</head>
	<body>

<?php

$start = microtime(true);

define('INTERNAL_CALL', true);

require_once("config.php");
require_once("tokenCheck.php");


	// INITIAL LOAD OF OWNED GAMES AND ITEMS
	$ownedProducts = getOwnedItems();
		$ownedGames = array_column($ownedProducts['Games'], 'productId');
		$ownedItems = array_column($ownedProducts['Durables'], 'productId');
	
	$purchasedItems = [];
	$availableItems = getAvailableGames();
	$freeItems = getFreeItems();




	function parseMoney($value) {
		if ($value === null || trim($value) === '') { return false; }
		
		// Remove currency symbols, spaces, NBSP, etc.
		$value = preg_replace('/[^\d,.\-]/u', '', $value);

		$lastDot   = strrpos($value, '.');
		$lastComma = strrpos($value, ',');

		// Both comma and dot present
		if ($lastDot !== false && $lastComma !== false) {
			if ($lastDot > $lastComma) {
				// 1,234.56
				$value = str_replace(',', '', $value);
			}
			else {
				// 1.234,56
				$value = str_replace('.', '', $value);
				$value = str_replace(',', '.', $value);
			}
		}
		// Only comma present
		elseif ($lastComma !== false) {
			$value = str_replace(',', '.', $value);
		}

		return (float)$value;
	}
	
	function getOwnedItems() {
		ob_start();
		include 'ownedItems.php';
		$response = ob_get_clean();
		$array = json_decode($response, true);
		$array["Durables"][] = ["productId" => "C29LML3XCBJZ", "skuId" => "0010"];		// bug fix of never showip up re-aquiring ingame gold: https://play.xbox.com/products/C29LML3XCBJZ/ryse-son-of-rome-in-game-gold
		return $array;
	}
	
	function triggerPurchase($gameStoreId) {
		$_GET['productId'] = $gameStoreId;
		ob_start();
		include 'purchase.php';
		$response = ob_get_clean();
		$array = json_decode($response, true);

		if ($array["status"] === "success") {
			$purchased = true;
			$comment = $array["cartId"];
			$bgcolor = "lime";
			file_put_contents('alreadyPurchased.txt', $gameStoreId . PHP_EOL, FILE_APPEND);
		}
		else if ($array["status"] === "error") {
			if ($array["code"] === "AlreadyOwnsContent") {
				$purchased = true;
				$comment = "Already purchased";
				$bgcolor = "lime";
				file_put_contents('alreadyPurchased.txt', $gameStoreId . PHP_EOL, FILE_APPEND);
			}
			else {
				$purchased = false;
				$comment = $array["code"];
				$bgcolor = "red";
			}
		}
		else {
			$purchased = false;
			$comment = $array["status"] . ": " . $array["code"];
			$bgcolor = "red";
		}
				
		return ["purchased" => $purchased, "comment" => $comment, "bgcolor" => $bgcolor];
	}
	
	function triggerDataCheck($gameStoreId) {
		$_GET['productId'] = $gameStoreId;
		ob_start();
		include 'itemData.php';
		$response = ob_get_clean();
		$array = json_decode($response, true);

		if (in_array('CloudPlay', array_column($array['productActions'][0]['productActions'], 'actionType'), true)) {
			$purchased = false;
			$comment = "Streamable";
			$bgcolor = "yellow";
		}
		else {
			$purchased = false;
			$comment = "";
			$bgcolor = "white";
		}

		return ["purchased" => $purchased, "comment" => $comment, "bgcolor" => $bgcolor];
	}



	
	// GET LIST OF OWNED GAMES
	function getAvailableGames() {
		$tempArray = [];
		
		// Games for TOKEN
		$header = [
			"Content-Type: application/json",
			"Authorization: ".json_decode(file_get_contents($GLOBALS["file"]["xcloudToken"]), true)["tokenType"]." ".json_decode(file_get_contents($GLOBALS["file"]["xcloudToken"]), true)["gsToken"]
		];

		$ch = curl_init();
		
		curl_setopt($ch, CURLOPT_URL, current(array_column(array_filter(json_decode(file_get_contents($GLOBALS["file"]["xcloudToken"]), true)["offeringSettings"]["regions"], fn($r) => $r["isDefault"]), "baseUri")) . "/v2/titles");
		curl_setopt($ch, CURLOPT_HTTPHEADER, $header);
		curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);

		$response = curl_exec($ch);
		$error = curl_error($ch);
		
		curl_close($ch);
		
		$array = json_decode($response, true);
		foreach ($array['results'] as $item) {
			$productId = strtoupper($item['details']['productId']);
			if (!in_array($productId, $tempArray)) { $tempArray[] = $productId; }
		}


		
		// Games for ULTIMATE
		$ch = curl_init();
		
		curl_setopt($ch, CURLOPT_URL, "https://catalog.gamepass.com/sigls/v2?id=97c6c862-d28a-4907-a3d5-c401f2296a53&market=".$GLOBALS['preferredMarket']."&language=".$GLOBALS['preferredLocale']);
		//curl_setopt($ch, CURLOPT_HTTPHEADER, $header);
		curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);

		$response = curl_exec($ch);
		$error = curl_error($ch);
		
		curl_close($ch);
		
		$array = json_decode($response, true);
		foreach (array_slice($array, 1) as $item) {
			$productId = strtoupper($item['id']);
			if (!in_array($productId, $tempArray)) { $tempArray[] = $productId; }
		}


		
		// Games for CLOUD
		$ch = curl_init();
		
		curl_setopt($ch, CURLOPT_URL, "https://catalog.gamepass.com/sigls/v2?id=29a81209-df6f-41fd-a528-2ae6b91f719c&market=".$GLOBALS['preferredMarket']."&language=".$GLOBALS['preferredLocale']);
		//curl_setopt($ch, CURLOPT_HTTPHEADER, $header);
		curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);

		$response = curl_exec($ch);
		$error = curl_error($ch);
		
		curl_close($ch);
		
		$array = json_decode($response, true);
		foreach (array_slice($array, 1) as $item) {
			$productId = strtoupper($item['id']);
			if (!in_array($productId, $tempArray)) { $tempArray[] = $productId; }
		}

		
		
		// GAMES and ITEMS from https://collections.mp.microsoft.com/v8.0/collections/b2bLicensePreview
		foreach ($ownedGames as $item) {
			if (!in_array($item, $tempArray)) { $tempArray[] = $item; }
		}
		foreach ($ownedItems as $item) {
			if (!in_array($item, $tempArray)) { $tempArray[] = $item; }
		}
		
		
		
		return $tempArray;
	}
	// GET LIST OF OWNED GAMES
	
	
	
	
	
	// GET LIST OF FREE ITEMS
	function getFreeItems() {
		$header = [
			"Content-Type: application/json",
			"ms-cv: " . $GLOBALS["preferredCorrelationVector"],
			"calling-app-name: " . $GLOBALS["preferredCallingAppName"],
			"calling-app-version: " . $GLOBALS["preferredCallingAppVersion"]
		];

		$post = [
			"Products" => $GLOBALS["availableItems"]
		];

		$ch = curl_init();
		
		curl_setopt($ch, CURLOPT_URL, "https://catalog.gamepass.com/v3/products?market=".$GLOBALS['preferredMarket']."&language=".$GLOBALS['preferredLocale']."&hydration=MobileDetailsForConsole");
		curl_setopt($ch, CURLOPT_HTTPHEADER, $header);
		curl_setopt($ch, CURLOPT_POSTFIELDS, json_encode($post, JSON_UNESCAPED_SLASHES));
		curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
		
		$response = curl_exec($ch);
		$error = curl_error($ch);
		
		curl_close($ch);
		
		$array = json_decode($response, true);
		
		$tempArray = [];
		foreach ($array['Products'] as $item) {
			$gameStoreId = strtoupper($item['StoreId']);
			$gameProductTitle = $item['ProductTitle'];
			$gameOriginalPrice = $item['Price']['MSRP'];
			$gameSalePrice = $item['Price']['SalePrice'];
			
			$itemStoreId = null;
			$itemProductTitle = null;
			$itemOriginalPrice = null;
			$itemSalePrice = null;
			
			$purchased = false;
			$comment = null;
			$bgcolor = "white";
			

			if (in_array($gameStoreId, $GLOBALS["ownedGames"], true)) {
				$purchased = true;
				$comment = "Previously purchased";
				$bgcolor = "lime";
			}
			else {
				if (parseMoney($gameOriginalPrice) === 0.0 || parseMoney($gameSalePrice) === 0.0) {
					$data = triggerPurchase($gameStoreId);
					$purchased = $data["purchased"];
					$comment = $data["comment"];
					$bgcolor = $data["bgcolor"];
					
					$purchasedItems[] = $gameStoreId;
				}
				// in this program we dont check if game is playable/installable, we only here look for free items which we can aquire !!!
				//else {
				//	$data = triggerDataCheck($gameStoreId);
				//	$purchased = $data["purchased"];
				//	$comment = $data["comment"];
				//	$bgcolor = $data["bgcolor"];
				//}
			}

			
			array_push($tempArray, Array(
				"type" => "game",
				"gameStoreId" => $gameStoreId,
				"gameProductTitle" => $gameProductTitle,
				"gameOriginalPrice" => $gameOriginalPrice,
				"gameSalePrice" => $gameSalePrice,
				"itemStoreId" => $itemStoreId,
				"itemProductTitle" => $itemProductTitle,
				"itemOriginalPrice" => $itemOriginalPrice,
				"itemSalePrice" => $itemSalePrice,
				"purchased" => $purchased,
				"comment" => $comment,
				"bgcolor" => $bgcolor
			));
				
			
			foreach ($item['InitialAddOnProducts'] as $itemInitial) {
			
				$itemStoreId = strtoupper($itemInitial['StoreId']);
				$itemProductTitle = $itemInitial['ProductTitle'];
				$itemOriginalPrice = $itemInitial['ApproximatePrice']['MSRP'];
				$itemSalePrice = $itemInitial['ApproximatePrice']['SalePrice'];
				
				$purchased = false;
				$comment = null;
				$bgcolor = "white";
			

				if (in_array($itemStoreId, $GLOBALS["ownedItems"], true)) {
					$purchased = true;
					$comment = "Previously purchased";
					$bgcolor = "lime";
				}
				else {
					if (parseMoney($itemOriginalPrice) === 0.0 || parseMoney($itemSalePrice) === 0.0) {
						$data = triggerPurchase($itemStoreId);
						$purchased = $data["purchased"];
						$comment = $data["comment"];
						$bgcolor = $data["bgcolor"];
						
						$purchasedItems[] = $itemStoreId;
					}
					// in this program we dont check if game is playable/installable, we only here look for free items which we can aquire !!!
					//else {
					//	$data = triggerDataCheck($itemStoreId);
					//	$purchased = $data["purchased"];
					//	$comment = $data["comment"];
					//	$bgcolor = $data["bgcolor"];
					//}
				}
			
			
				array_push($tempArray, Array(
					"type" => "item",
					"gameStoreId" => $gameStoreId,
					"gameProductTitle" => $gameProductTitle,
					"gameOriginalPrice" => $gameOriginalPrice,
					"gameSalePrice" => $gameSalePrice,
					"itemStoreId" => $itemStoreId,
					"itemProductTitle" => $itemProductTitle,
					"itemOriginalPrice" => $itemOriginalPrice,
					"itemSalePrice" => $itemSalePrice,
					"purchased" => $purchased,
					"comment" => $comment,
					"bgcolor" => $bgcolor
				));
				
			}
			
		}
		
		if (count($tempArray) === 0) {
			echo $response;
		}
		
		return $tempArray;
	}
	// GET LIST OF FREE ITEMS
	



	// SORT final results
	$listGames = [];
	$listItems = [];
	
	// split data
	foreach ($freeItems as $item) {
		if ($item['type'] === 'game') { $listGames[] = $item; $array_games[] = $item['gameStoreId']; }
		elseif ($item['type'] === 'item') { $listItems[] = $item; $array_items[] = $item['itemStoreId']; }
	}
	
	// Sort games by title
	usort($listGames, function ($a, $b) {
		return strcasecmp($a['gameProductTitle'], $b['gameProductTitle']);
	});
	
	// Sort item by gameStoreId => itemProductTitle => itemOriginalPrice => itemSalePrice
	// NOTE: many itemStoreId are duplicated because you can buy same item under several games
	usort($listItems, function($a, $b) {
		return strcasecmp($a['gameStoreId'], $b['gameStoreId'])
			?: strcasecmp($a['itemProductTitle'], $b['itemProductTitle'])
			?: $a['itemOriginalPrice'] <=> $b['itemOriginalPrice']
			?: $a['itemSalePrice'] <=> $b['itemSalePrice'];
	});

	// GENERATE one array containing games and items already sorted
	$freeItems = [];
	foreach ($listGames as $game) {
		$freeItems[] = $game;		// Add game first
		
		foreach ($listItems as $item) {
			if ($item['gameStoreId'] === $game['gameStoreId']) { $freeItems[] = $item; }
		}
	}

//echo count($listGames) . " // " . count($listItems) . "<br>";
	
	
	
	echo "INITIAL ownedGames: " . count($ownedGames) . "<br>";
	echo "INITIAL ownedItems: " . count($ownedItems) . "<br>";
	echo "availableItems: " . count($availableItems) . "<br>";
	echo "freeItems: " . count($freeItems) . "<br>";
	echo "purchasedItems: " . count($purchasedItems) . "<br>";
	
	// UPDATE LOAD OF OWNED GAMES AND ITEMS
	$ownedProducts = getOwnedItems();
		$ownedGames = array_column($ownedProducts['Games'], 'productId');
		$ownedItems = array_column($ownedProducts['Durables'], 'productId');

	echo "UPDATED ownedGames: " . count($ownedGames) . "<br>";
	echo "UPDATED ownedItems: " . count($ownedItems) . "<br>";
	
	
	echo "<table border=1>";
		
		echo "<tr>";
			echo "<td>Game StoreId</td>";
			echo "<td>Game Title</td>";
			echo "<td>Game MSRP</td>";
			echo "<td>Game Sale</td>";
			echo "<td>Item StoreId</td>";
			echo "<td>Item Title</td>";
			echo "<td>Item MSRP</td>";
			echo "<td>Item Sale</td>";
			echo "<td>Comment</td>";
		echo "</tr>";
			
		foreach ($freeItems as $item) {
			
			$gameOwned = in_array($item['gameStoreId'], $GLOBALS["ownedGames"], true) ? "bgcolor='lime'" : "bgcolor='white'";
			$itemOwned = in_array($item['itemStoreId'], $GLOBALS["ownedItems"], true) ? "bgcolor='lime'" : "bgcolor='white'";
		
			echo "<tr data-type='".$item['type']."' id='".($item['type']==="game" ? $item['gameStoreId'] : $item['itemStoreId'])."'>";
				echo "<td class='gameStoreId' ".$gameOwned."><a href='https://play.xbox.com/products/".$item['gameStoreId']."' target='_blank'>".$item['gameStoreId']."</a></td>";
				echo "<td class='gameProductTitle' ".$gameOwned.">".$item['gameProductTitle']."</td>";
				echo "<td class='gameOriginalPrice' ".$gameOwned.">".($item['type']==="game" ? parseMoney($item['gameOriginalPrice']) : "")."</td>";
				echo "<td class='gameSalePrice' ".$gameOwned.">".($item['type']==="game" ? parseMoney($item['gameSalePrice']) : "")."</td>";
				echo "<td class='itemStoreId' ".$itemOwned.">".($item['type']==="item" ? "<a href='https://play.xbox.com/products/".$item['itemStoreId']."' target='_blank'>".$item['itemStoreId']."</a>" : "")."</td>";
				echo "<td class='itemProductTitle' ".$itemOwned.">".($item['type']==="item" ? $item['itemProductTitle'] : "")."</td>";
				echo "<td class='itemOriginalPrice' ".$itemOwned.">".($item['type']==="item" ? parseMoney($item['itemOriginalPrice']) : "")."</td>";
				echo "<td class='itemSalePrice' ".$itemOwned.">".($item['type']==="item" ? parseMoney($item['itemSalePrice']) : "")."</td>";
				echo "<td class='comment'>".$item['comment']."</td>";
			echo "</tr>";

		}
	
	echo "</table>";
	
?>

	</body>
</html>