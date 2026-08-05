<?php

	require_once("config.php");


function checkExpirationDate($file) {
	$json = file_get_contents($file);
	$data = json_decode($json, true);
	
	if (isset($data["NotAfter"])) {
		$dateString = $data["NotAfter"];
		$date = strToTime($dateString);
	}
	else if (isset($data["expires_in"])) {
		$date = filemtime($file) + $data["expires_in"];
	}
	else if (isset($data["durationInSeconds"])) {
		$date = filemtime($file) + $data["durationInSeconds"];
	}
	else {
		echo "ERROR in checkExpirationDate('". $file ."')" . "<br>";
		return true;
	}

	if (time() > ($date + 60)) {
		return true;
	}
	else {
		return false;
	}
}


	$needRefresh = false;	


	$file["userToken"] = "tokens/userToken.json";
	$file["msalToken"] = "tokens/msalToken.json";
	$file["xstsToken"] = "tokens/xstsToken.json";
	$file["webToken"] = "tokens/webToken.json";
	$file["gssvToken"] = "tokens/gssvToken.json";
	$file["xhomeToken"] = "tokens/xhomeToken.json";
	$file["xcloudToken"] = "tokens/xcloudToken.json";



	// check expiration of tokens
	foreach ($file as $key => $value) {
		if (checkExpirationDate($value)) {		// true if is expired
			$needRefresh = true;
			break;
		}
	}
	
//echo "needRefresh = " . json_encode($needRefresh) . "<br><br>";
	

	if ($needRefresh) {
		file_put_contents($file["userToken"], getUserToken());
		file_put_contents($file["msalToken"], getMsalToken());
		file_put_contents($file["webToken"], singleXstsToken("http://mp.microsoft.com/" , "https://xsts.auth.xboxlive.com/xsts/authorize"));	
		file_put_contents($file["xstsToken"], singleXstsToken("http://xboxlive.com/" , "https://xsts.auth.xboxlive.com/xsts/authorize"));
		file_put_contents($file["gssvToken"], singleXstsToken("http://gssv.xboxlive.com/", "https://xsts.auth.xboxlive.com/xsts/authorize"));
		file_put_contents($file["xhomeToken"], getXhomeToken());
		file_put_contents($file["xcloudToken"], getXcloudToken());
	}
	
	
	
	
	
	// USER Token
	function getUserToken() {			// settingsData.xbox_client_id, settingsData.userToken["refresh_token"]
		$header = [
			"Content-Type: application/x-www-form-urlencoded",
			"Cache-Control: no-store, must-revalidate, no-cache"
		];
		
		$post = [
			"client_id" => $GLOBALS["xboxClientId"],			// settingsData.xbox_client_id
			"rediret_uri" => "https://www.xbox.com/auth/msa?action=loggedIn&locale_hint=" . $preferredLocale,			// "https://www.xbox.com/auth/msa/blank.html",
			"scope" => "xboxlive.signin openid profile offline_access",		// xboxlive.signinopenid // https://consentservice.microsoft.com/checkin/UnifiedUserConsent.Read
			"grant_type" => "refresh_token",
			"x-client-SKU" => "msal.js.browser",
			"x-client-VER" => "3.20.0",		// 		3.7.0 // 3.20.0
			"client_info" => "1",
			"x-ms-lib-capability" => "retry-after, h429",
			"x-client-current-telemetry" => "",
			"x-client-last-telemetry" => "",
			//"client-request-id" => "88b66f1a-fab6-4330-a4b7-5385050d739c",
			//"claims" => "{\"id_token\":{\"xms_agvs\":{\"essential\":false}}}",
			"X-AnchorMailbox" => "",
			"refresh_token" => json_decode(file_get_contents($GLOBALS["file"]["userToken"]), true)["refresh_token"]		// settingsData.userToken["refresh_token"]
		];

		$ch = curl_init();
		
		curl_setopt($ch, CURLOPT_URL, "https://login.microsoftonline.com/consumers/oauth2/v2.0/token");
		curl_setopt($ch, CURLOPT_HTTPHEADER, $header);
		curl_setopt($ch, CURLOPT_POSTFIELDS, http_build_query($post));
		curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
		
		$response = curl_exec($ch);
		$error = curl_error($ch);
		
		curl_close($ch);
		
		return $response;
	}
	

	// MSAL Token
	function getMsalToken() {			// settingsData.xbox_client_id, settingsData.userToken["refresh_token"]
		$header = [
			"Content-Type: application/json",
			"x-xbl-contract-version: 1",
			"Origin: https://www.xbox.com",
			"Referer: https://www.xbox.com/",
			"ms-cv: 0",
			"User-Agent: Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/150.0.0.0 Safari/537.36 Edg/150.0.0.0"
		];
		
		$post = [
			"Properties" => [
				"AuthMethod" => "RPS",
				"RpsTicket" => "d=" . json_decode(file_get_contents($GLOBALS["file"]["userToken"]), true)["access_token"],			// settingsData.userToken["access_token"]
				"SiteName" => "user.auth.xboxlive.com"
			],
			"RelyingParty" => "http://auth.xboxlive.com",
			"TokenType" => "JWT"
		];

		$ch = curl_init();
		
		curl_setopt($ch, CURLOPT_URL, "https://user.auth.xboxlive.com/user/authenticate");
		curl_setopt($ch, CURLOPT_HTTPHEADER, $header);
		curl_setopt($ch, CURLOPT_POSTFIELDS, json_encode($post, JSON_UNESCAPED_SLASHES));
		curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
		
		$response = curl_exec($ch);
		$error = curl_error($ch);
		
		curl_close($ch);
		
//echo "msalToken:<br>";
//echo $response . "<br>";
//echo "-----------------------------<br>";
		
		return $response;
	}
	

	// Single XSTS Token
	function singleXstsToken($relyingParty, $url) {			// settingsData.xstsToken["token"]
		$header = [
			"Content-Type: application/json",
			"Cache-Control: no-cache",
			"x-xbl-contract-version: 1",
			"Origin: https://www.xbox.com",
			"Referer: https://www.xbox.com/",
			"Accept: */*",
			"ms-cv: 0",
			"User-Agent: Mozilla/5.0 (Macintosh; Intel Mac OS X 10_15_7) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/131.0.0.0 Safari/537.36"
		];
		
		$post = [
			"Properties" => [
				"SandboxId" => "RETAIL",
				"UserTokens" => array(json_decode(file_get_contents($GLOBALS["file"]["msalToken"]), true)["Token"])
			],
			"RelyingParty" => $relyingParty,
			"TokenType" => "JWT"
		];

		$ch = curl_init();
		
		curl_setopt($ch, CURLOPT_URL, $url);
		curl_setopt($ch, CURLOPT_HTTPHEADER, $header);
		curl_setopt($ch, CURLOPT_POSTFIELDS, json_encode($post, JSON_UNESCAPED_SLASHES));
		curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
		
		$response = curl_exec($ch);
		$error = curl_error($ch);
		
		curl_close($ch);
		
//		echo $relyingParty . " // " . $url . "<br>";
//		echo $response . "<br>";
//		echo "-----------------------------<br>";
		
		return $response;
	}
	
	
	// XHOME Token
	function getXhomeToken() {			// settingsData.gssvToken["token"]
		$header = [
			"Content-Type: application/json",
			"Cache-Control: no-store, must-revalidate, no-cache",
			"x-gssv-client: XboxComBrowser"
		];
		
		$post = [
			"token" => json_decode(file_get_contents($GLOBALS["file"]["gssvToken"]), true)["Token"],			// settingsData.gssvToken["token"]
			"offeringId" => "xhome"
		];

		$ch = curl_init();
		
		curl_setopt($ch, CURLOPT_URL, "https://xhome.gssv-play-prod.xboxlive.com/v2/login/user");
		curl_setopt($ch, CURLOPT_HTTPHEADER, $header);
		curl_setopt($ch, CURLOPT_POSTFIELDS, json_encode($post, JSON_UNESCAPED_SLASHES));
		curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
		
		$response = curl_exec($ch);
		$error = curl_error($ch);
		
		curl_close($ch);
		
		return $response;
	}
	
	
	// XCLOUD Token
	function getXcloudToken() {			// settingsData.gssvToken["token"]
		$header = [
			"Content-Type: application/json",
			"Cache-Control: no-store, must-revalidate, no-cache",
			"x-gssv-client: XboxComBrowser"
		];
		
		$post = [
			"token" => json_decode(file_get_contents($GLOBALS["file"]["gssvToken"]), true)["Token"],			// settingsData.gssvToken["token"]
			"offeringId" => "xgpuweb"
		];

		$ch = curl_init();
		
		curl_setopt($ch, CURLOPT_URL, "https://xgpuweb.gssv-play-prod.xboxlive.com/v2/login/user");
		curl_setopt($ch, CURLOPT_HTTPHEADER, $header);
		curl_setopt($ch, CURLOPT_POSTFIELDS, json_encode($post, JSON_UNESCAPED_SLASHES));
		curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
		
		$response = curl_exec($ch);
		$error = curl_error($ch);
		
		curl_close($ch);
		
		return $response;
	}

?>