<?php
http_response_code(isset($_GET['code']) ? (int)$_GET['code'] : 500);
$code = http_response_code();
$messages = [
	403 => 'Forbidden',
	404 => 'Not Found',
	500 => 'Internal Server Error'
];
$message = $messages[$code] ?? 'Error';
?>
<!DOCTYPE html>
<html lang="en">
<head>
	<meta charset="UTF-8" />
	<meta name="viewport" content="width=device-width, initial-scale=1.0" />
	<title><?php echo $code; ?> - <?php echo htmlspecialchars($message); ?></title>
	<link rel="stylesheet" href="../assets/css/style.css" />
</head>
<body style="font-family: Arial, sans-serif; padding: 2rem;">
	<h1><?php echo $code; ?> - <?php echo htmlspecialchars($message); ?></h1>
	<p>You can return to the <a href="index.php">home page</a> or try the <a href="login.php">login page</a>.</p>
</body>
</html>
